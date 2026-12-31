<?php

namespace App\Services;

use App\Models\EventoSuscripcion;
use App\Models\PagoSuscripcion;
use App\Models\PlanSuscripcion;
use App\Models\Suscripcion;
use App\Models\TiendasModel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionSuscripciones
{
    public function crearPrueba(TiendasModel $tienda, int $dias, ?User $actor = null, ?CarbonImmutable $inicio = null): Suscripcion
    {
        if ($dias < 1 || $dias > 365) {
            throw ValidationException::withMessages(['dias' => 'La duración debe estar entre 1 y 365 días.']);
        }

        return DB::transaction(function () use ($tienda, $dias, $actor, $inicio) {
            $inicio ??= CarbonImmutable::now('UTC');
            $vence = $inicio->addDays($dias);
            $suscripcion = Suscripcion::query()->lockForUpdate()->firstOrNew(['id_tienda' => $tienda->id_tienda]);
            $anteriores = $suscripcion->exists ? $suscripcion->getAttributes() : null;
            $estadoAnterior = $suscripcion->estado;

            $suscripcion->fill([
                'plan_id' => null,
                'estado' => Suscripcion::PRUEBA,
                'estado_anterior' => $estadoAnterior,
                'inicia_en' => $inicio,
                'vence_en' => $vence,
                'prueba_vence_en' => $vence,
                'ultima_renovacion_en' => null,
                'proxima_renovacion_en' => null,
                'migrada' => false,
                'gestionada_por' => $actor?->id,
            ])->save();

            $this->auditar($suscripcion, $suscripcion->wasRecentlyCreated ? 'PRUEBA_CREADA' : 'PRUEBA_REASIGNADA', $estadoAnterior, Suscripcion::PRUEBA, $anteriores, $suscripcion->fresh()->getAttributes(), $actor);

            return $suscripcion->fresh();
        });
    }

    public function evaluarVencimiento(int $tiendaId): ?Suscripcion
    {
        return DB::transaction(function () use ($tiendaId) {
            $suscripcion = Suscripcion::query()->where('id_tienda', $tiendaId)->lockForUpdate()->first();
            if (! $suscripcion) {
                return null;
            }

            $ahora = CarbonImmutable::now('UTC');
            if (in_array($suscripcion->estado, [Suscripcion::PRUEBA, Suscripcion::ACTIVA], true)
                && $suscripcion->vence_en !== null
                && $ahora->gte($suscripcion->vence_en)) {
                $anterior = $suscripcion->estado;
                $datosAnteriores = $suscripcion->getAttributes();
                $suscripcion->forceFill(['estado_anterior' => $anterior, 'estado' => Suscripcion::VENCIDA])->save();
                $this->auditar($suscripcion, 'VENCIMIENTO_AUTOMATICO', $anterior, Suscripcion::VENCIDA, $datosAnteriores, $suscripcion->fresh()->getAttributes());
            }

            return $suscripcion->fresh('plan');
        });
    }

    public function extenderPrueba(Suscripcion $suscripcion, int $dias, User $actor): Suscripcion
    {
        if ($dias < 1 || $dias > 365) {
            throw ValidationException::withMessages(['dias' => 'La extensión debe estar entre 1 y 365 días.']);
        }

        return DB::transaction(function () use ($suscripcion, $dias, $actor) {
            $bloqueada = Suscripcion::query()->lockForUpdate()->findOrFail($suscripcion->id);
            if (! in_array($bloqueada->estado, [Suscripcion::PRUEBA, Suscripcion::VENCIDA], true) || $bloqueada->prueba_vence_en === null) {
                throw ValidationException::withMessages(['suscripcion' => 'Solo se pueden extender suscripciones de prueba.']);
            }

            $anteriores = $bloqueada->getAttributes();
            $estadoAnterior = $bloqueada->estado;
            $base = $bloqueada->vence_en && $bloqueada->vence_en->isFuture()
                ? CarbonImmutable::instance($bloqueada->vence_en)
                : CarbonImmutable::now('UTC');
            $vence = $base->addDays($dias);
            $bloqueada->forceFill([
                'estado_anterior' => $estadoAnterior,
                'estado' => Suscripcion::PRUEBA,
                'vence_en' => $vence,
                'prueba_vence_en' => $vence,
                'gestionada_por' => $actor->id,
            ])->save();
            $this->auditar($bloqueada, 'PRUEBA_EXTENDIDA', $estadoAnterior, Suscripcion::PRUEBA, $anteriores, $bloqueada->fresh()->getAttributes(), $actor);

            return $bloqueada->fresh('plan');
        });
    }

    public function renovar(Suscripcion $suscripcion, PlanSuscripcion $plan, array $datos, User $actor): PagoSuscripcion
    {
        try {
            return DB::transaction(function () use ($suscripcion, $plan, $datos, $actor) {
            $existente = PagoSuscripcion::query()->where('clave_idempotencia', $datos['clave_idempotencia'])->first();
            if ($existente) {
                if ($existente->suscripcion_id !== $suscripcion->id) {
                    throw ValidationException::withMessages(['clave_idempotencia' => 'La solicitud de renovación ya fue utilizada.']);
                }
                return $existente;
            }

            $bloqueada = Suscripcion::query()->lockForUpdate()->findOrFail($suscripcion->id);
            $dias = (int) ($datos['periodo_dias'] ?? $plan->duracion_dias);
            if ($dias < 1 || $dias > 3660) {
                throw ValidationException::withMessages(['periodo_dias' => 'El período debe estar entre 1 y 3660 días.']);
            }

            $ahora = CarbonImmutable::now('UTC');
            $base = $bloqueada->vence_en && $bloqueada->vence_en->gt($ahora)
                ? CarbonImmutable::instance($bloqueada->vence_en)
                : $ahora;
            $nuevoVencimiento = $base->addDays($dias);
            $anteriores = $bloqueada->getAttributes();
            $estadoAnterior = $bloqueada->estado;

            $pago = PagoSuscripcion::create([
                'suscripcion_id' => $bloqueada->id,
                'clave_idempotencia' => $datos['clave_idempotencia'],
                'monto' => $datos['monto'],
                'moneda' => strtoupper($datos['moneda'] ?? $plan->moneda),
                'periodo_dias' => $dias,
                'pagado_en' => $datos['pagado_en'] ?? $ahora,
                'referencia' => $datos['referencia'] ?? null,
                'notas' => $datos['notas'] ?? null,
                'registrado_por' => $actor->id,
            ]);

            $bloqueada->forceFill([
                'plan_id' => $plan->id,
                'estado_anterior' => $estadoAnterior,
                'estado' => Suscripcion::ACTIVA,
                'inicia_en' => $bloqueada->inicia_en ?? $ahora,
                'vence_en' => $nuevoVencimiento,
                'ultima_renovacion_en' => $ahora,
                'proxima_renovacion_en' => $nuevoVencimiento,
                'migrada' => false,
                'gestionada_por' => $actor->id,
            ])->save();
            $this->auditar($bloqueada, 'RENOVACION_REGISTRADA', $estadoAnterior, Suscripcion::ACTIVA, $anteriores, $bloqueada->fresh()->getAttributes(), $actor);

            return $pago->fresh();
            }, 3);
        } catch (QueryException $exception) {
            // Una restricción única protege también dos solicitudes concurrentes.
            // La segunda recibe el pago ya confirmado en vez de generar otra renovación.
            $existente = PagoSuscripcion::query()
                ->where('clave_idempotencia', $datos['clave_idempotencia'])
                ->where('suscripcion_id', $suscripcion->id)
                ->first();
            if ($existente) {
                return $existente;
            }
            throw $exception;
        }
    }

    public function suspender(Suscripcion $suscripcion, User $actor): Suscripcion
    {
        return $this->cambiarEstado($suscripcion, Suscripcion::SUSPENDIDA, 'SUSCRIPCION_SUSPENDIDA', $actor);
    }

    public function cancelar(Suscripcion $suscripcion, User $actor): Suscripcion
    {
        return $this->cambiarEstado($suscripcion, Suscripcion::CANCELADA, 'SUSCRIPCION_CANCELADA', $actor);
    }

    public function reactivar(Suscripcion $suscripcion, User $actor): Suscripcion
    {
        return DB::transaction(function () use ($suscripcion, $actor) {
            $bloqueada = Suscripcion::query()->lockForUpdate()->findOrFail($suscripcion->id);
            if ($bloqueada->estado !== Suscripcion::SUSPENDIDA) {
                throw ValidationException::withMessages(['suscripcion' => 'Solo una suscripción suspendida puede reactivarse.']);
            }

            $destino = $bloqueada->vence_en === null || $bloqueada->vence_en->isFuture()
                ? ($bloqueada->estado_anterior === Suscripcion::PRUEBA ? Suscripcion::PRUEBA : Suscripcion::ACTIVA)
                : Suscripcion::VENCIDA;

            return $this->guardarCambioEstado($bloqueada, $destino, 'SUSCRIPCION_REACTIVADA', $actor);
        });
    }

    private function cambiarEstado(Suscripcion $suscripcion, string $estado, string $tipo, User $actor): Suscripcion
    {
        return DB::transaction(function () use ($suscripcion, $estado, $tipo, $actor) {
            $bloqueada = Suscripcion::query()->lockForUpdate()->findOrFail($suscripcion->id);
            return $this->guardarCambioEstado($bloqueada, $estado, $tipo, $actor);
        });
    }

    private function guardarCambioEstado(Suscripcion $suscripcion, string $estado, string $tipo, User $actor): Suscripcion
    {
        $anterior = $suscripcion->estado;
        $datosAnteriores = $suscripcion->getAttributes();
        $suscripcion->forceFill([
            'estado_anterior' => $anterior,
            'estado' => $estado,
            'gestionada_por' => $actor->id,
        ])->save();
        $this->auditar($suscripcion, $tipo, $anterior, $estado, $datosAnteriores, $suscripcion->fresh()->getAttributes(), $actor);
        return $suscripcion->fresh('plan');
    }

    private function auditar(Suscripcion $suscripcion, string $tipo, ?string $anterior, ?string $nuevo, ?array $datosAnteriores, ?array $datosNuevos, ?User $actor = null): void
    {
        EventoSuscripcion::create([
            'suscripcion_id' => $suscripcion->id,
            'id_tienda' => $suscripcion->id_tienda,
            'tipo' => $tipo,
            'estado_anterior' => $anterior,
            'estado_nuevo' => $nuevo,
            'datos_anteriores' => $datosAnteriores,
            'datos_nuevos' => $datosNuevos,
            'realizado_por' => $actor?->id,
            'ip' => request()?->ip(),
        ]);
    }
}
