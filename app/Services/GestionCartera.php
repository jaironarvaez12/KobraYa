<?php

namespace App\Services;

use App\Models\CuentaCobrar;
use App\Models\CuentaPagar;
use App\Models\MovimientoCartera;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GestionCartera
{
    public function crearCuentaCobrar(array $datos): CuentaCobrar
    {
        return DB::transaction(function () use ($datos) {
            $cuenta = CuentaCobrar::query()->create($this->datosCuenta($datos));
            $this->registrarApertura($cuenta);

            return $cuenta;
        });
    }

    public function crearCuentaPagar(array $datos): CuentaPagar
    {
        return DB::transaction(function () use ($datos) {
            $cuenta = CuentaPagar::query()->create($this->datosCuenta($datos));
            $this->registrarApertura($cuenta);

            return $cuenta;
        });
    }

    public function registrarAbono(Model $cuenta, array $datos): MovimientoCartera
    {
        return DB::transaction(function () use ($cuenta, $datos) {
            $cuenta = $cuenta->newQuery()->lockForUpdate()->findOrFail($cuenta->getKey());

            if (MovimientoCartera::query()->where('clave_idempotencia', $datos['clave_idempotencia'])->exists()) {
                throw ValidationException::withMessages(['monto' => 'Este abono ya fue procesado. Actualiza la página antes de intentarlo otra vez.']);
            }

            $monto = round((float) $datos['monto'], 2);
            $saldoAnterior = round((float) $cuenta->saldo, 2);
            if ($monto <= 0 || $monto > $saldoAnterior) {
                throw ValidationException::withMessages(['monto' => 'El abono debe ser mayor que cero y no puede superar el saldo pendiente.']);
            }

            $igtf = !empty($datos['id_metodo']) && $cuenta instanceof CuentaCobrar
                ? app(ImpuestoIgtf::class)->pagos((int) $cuenta->id_tienda, [(object) ['id_metodo' => $datos['id_metodo'], 'cantidad' => $monto]], $monto)
                : ['base' => 0, 'porcentaje' => 0, 'monto' => 0];
            $saldoNuevo = round($saldoAnterior - $monto, 2);
            $movimiento = MovimientoCartera::query()->create(array_merge(
                $this->referenciaCuenta($cuenta),
                [
                    'id_empresa' => $cuenta->id_empresa,
                    'id_tienda' => $cuenta->id_tienda,
                    'igtf_base' => $igtf['base'], 'igtf_porcentaje' => $igtf['porcentaje'], 'igtf_monto' => $igtf['monto'],
                    'tipo' => 'ABONO',
                    'fecha' => $datos['fecha'],
                    'moneda' => $cuenta->moneda,
                    'tasa_cambio' => $datos['tasa_cambio'] ?? $cuenta->tasa_cambio,
                    'monto' => $monto,
                    'saldo_anterior' => $saldoAnterior,
                    'saldo_nuevo' => $saldoNuevo,
                    'id_metodo' => $datos['id_metodo'] ?? null,
                    'referencia' => $datos['referencia'] ?? null,
                    'observaciones' => $datos['observaciones'] ?? null,
                    'clave_idempotencia' => $datos['clave_idempotencia'],
                    'creado_por' => $datos['creado_por'],
                ]
            ));

            if (!empty($datos['id_metodo'])) {
                $bancos = app(GestionBancos::class);
                $bancos->prepararPago($movimiento, (int) $cuenta->id_tienda);
                if (!empty($datos['id_historial_caja'])) {
                    $historial = \App\Models\Historial_CajasModel::whereHas('caja', fn ($q) => $q->where('id_tienda', $cuenta->id_tienda))
                        ->where('estatus', 'ABIERTA')->lockForUpdate()->findOrFail($datos['id_historial_caja']);
                    $movimiento->id_historial_caja = $historial->getKey();
                }
                $movimiento->save();
                $fechaBcv = Carbon::parse($datos['fecha'])->timezone('America/Caracas')->toDateString();
                $bcv = app(TasaBcv::class)->vigente($fechaBcv)?->bs_por_usd;
                $bancos->porCuenta((int) $cuenta->id_tienda, $movimiento->cuenta_bancaria_id, round($monto + $igtf['monto'], 2),
                    $cuenta->moneda, $bcv, 'ABONO', (int) $movimiento->id, (int) $datos['creado_por'],
                    $cuenta instanceof CuentaCobrar ? 'ENTRADA' : 'SALIDA');
            }

            $cuenta->update(['saldo' => $saldoNuevo, 'estado' => $this->estado($saldoNuevo, $cuenta->fecha_vencimiento)]);
            $this->actualizarOrigen($cuenta);

            return $movimiento;
        });
    }

    public function reversar(MovimientoCartera $movimiento, int $usuarioId): MovimientoCartera
    {
        return DB::transaction(function () use ($movimiento, $usuarioId) {
            $movimiento = MovimientoCartera::query()->lockForUpdate()->findOrFail($movimiento->id);
            if ($movimiento->tipo !== 'ABONO' || $movimiento->movimiento_reversado_id !== null) {
                throw ValidationException::withMessages(['movimiento' => 'Solo se pueden reversar abonos vigentes.']);
            }
            if (MovimientoCartera::query()->where('movimiento_reversado_id', $movimiento->id)->exists()) {
                throw ValidationException::withMessages(['movimiento' => 'Este abono ya fue reversado.']);
            }

            $cuenta = $movimiento->cuenta_cobrar_id
                ? CuentaCobrar::query()->lockForUpdate()->findOrFail($movimiento->cuenta_cobrar_id)
                : CuentaPagar::query()->lockForUpdate()->findOrFail($movimiento->cuenta_pagar_id);

            app(GestionBancos::class)->reversarOrigen((int) $cuenta->id_tienda, 'ABONO', (int) $movimiento->id, $usuarioId);

            $saldoAnterior = round((float) $cuenta->saldo, 2);
            $saldoNuevo = round($saldoAnterior + (float) $movimiento->monto, 2);
            if ($saldoNuevo > round((float) $cuenta->monto_original, 2)) {
                throw ValidationException::withMessages(['movimiento' => 'El reverso produciría un saldo superior al monto original.']);
            }

            $reverso = MovimientoCartera::query()->create(array_merge(
                $this->referenciaCuenta($cuenta),
                [
                    'id_empresa' => $cuenta->id_empresa,
                    'id_tienda' => $cuenta->id_tienda,
                    'tipo' => 'REVERSO',
                    'fecha' => now(),
                    'moneda' => $cuenta->moneda,
                    'tasa_cambio' => $movimiento->tasa_cambio,
                    'monto' => $movimiento->monto,
                    'saldo_anterior' => $saldoAnterior,
                    'saldo_nuevo' => $saldoNuevo,
                    'referencia' => $movimiento->referencia,
                    'observaciones' => 'Reverso del movimiento #'.$movimiento->id,
                    'movimiento_reversado_id' => $movimiento->id,
                    'clave_idempotencia' => (string) Str::uuid(),
                    'creado_por' => $usuarioId,
                ]
            ));

            $cuenta->update(['saldo' => $saldoNuevo, 'estado' => $this->estado($saldoNuevo, $cuenta->fecha_vencimiento)]);
            $this->actualizarOrigen($cuenta);

            return $reverso;
        });
    }

    public function sincronizar(int $empresaId, int $tiendaId, int $usuarioId): array
    {
        $moneda = DB::table('monedas')->where('id_tienda', $tiendaId)->where('es_principal', true)->value('abreviatura_moneda') ?: 'VES';
        $tasa = (float) (DB::table('monedas')->where('id_tienda', $tiendaId)->where('abreviatura_moneda', $moneda)->value('tasa_cambio') ?: 1);
        $creadasCobrar = 0;
        $creadasPagar = 0;

        DB::transaction(function () use ($empresaId, $tiendaId, $usuarioId, $moneda, $tasa, &$creadasCobrar, &$creadasPagar) {
            DB::table('punto_venta')->where('id_tienda', $tiendaId)->orderBy('id_venta')->get()->each(function ($venta) use ($empresaId, $tiendaId, $usuarioId, $moneda, $tasa, &$creadasCobrar) {
                $saldo = max(0, round(max((float) ($venta->por_pagar ?? 0), (float) $venta->total - (float) ($venta->total_pagado ?? 0)), 2));
                if ($saldo <= 0) {
                    return;
                }
                $fecha = Carbon::parse($venta->fecha_creacion ?? now());
                $dias = (int) (DB::table('clientes')->where('id_cliente', $venta->id_cliente)->value('dias') ?: 0);
                $cuenta = CuentaCobrar::query()->firstOrCreate(
                    ['id_tienda' => $tiendaId, 'origen_tipo' => 'VENTA', 'origen_id' => $venta->id_venta],
                    [
                        'id_empresa' => $empresaId, 'id_cliente' => $venta->id_cliente,
                        'numero_documento' => $venta->codigo_venta ?: 'VENTA-'.$venta->id_venta,
                        'fecha_emision' => $fecha->toDateString(), 'fecha_vencimiento' => $fecha->copy()->addDays($dias)->toDateString(),
                        'moneda' => $moneda, 'tasa_cambio' => $tasa, 'monto_original' => $venta->total,
                        'saldo' => $saldo, 'estado' => $this->estado($saldo, $fecha->copy()->addDays($dias)),
                        'descripcion' => 'Saldo importado desde venta existente.', 'creado_por' => $usuarioId,
                    ]
                );
                if ($cuenta->wasRecentlyCreated) {
                    $this->registrarApertura($cuenta);
                    $creadasCobrar++;
                }
            });

            DB::table('comp_pedidos')->where('id_tienda', $tiendaId)->orderBy('id_pedido')->get()->each(function ($compra) use ($empresaId, $tiendaId, $usuarioId, $moneda, $tasa, &$creadasPagar) {
                $saldo = max(0, round((float) $compra->total - (float) ($compra->cantidad_pago ?? 0), 2));
                if ($saldo <= 0) {
                    return;
                }
                $fecha = Carbon::parse($compra->fecha ?? $compra->fecha_creacion ?? now());
                $cuenta = CuentaPagar::query()->firstOrCreate(
                    ['id_tienda' => $tiendaId, 'origen_tipo' => 'COMPRA', 'origen_id' => $compra->id_pedido],
                    [
                        'id_empresa' => $empresaId, 'id_proveedor' => $compra->id_proveedor,
                        'numero_documento' => $compra->codigo_compra ?: 'COMPRA-'.$compra->id_pedido,
                        'fecha_emision' => $fecha->toDateString(), 'fecha_vencimiento' => $fecha->toDateString(),
                        'moneda' => $moneda, 'tasa_cambio' => $tasa, 'monto_original' => $compra->total,
                        'saldo' => $saldo, 'estado' => $this->estado($saldo, $fecha),
                        'descripcion' => 'Saldo importado desde compra existente.', 'creado_por' => $usuarioId,
                    ]
                );
                if ($cuenta->wasRecentlyCreated) {
                    $this->registrarApertura($cuenta);
                    $creadasPagar++;
                }
            });
        });

        return ['cobrar' => $creadasCobrar, 'pagar' => $creadasPagar];
    }

    private function datosCuenta(array $datos): array
    {
        $monto = round((float) $datos['monto_original'], 2);

        return array_merge($datos, [
            'origen_tipo' => $datos['origen_tipo'] ?? 'MANUAL',
            'origen_id' => $datos['origen_id'] ?? null,
            'moneda' => strtoupper($datos['moneda']),
            'tasa_cambio' => (float) ($datos['tasa_cambio'] ?? 1),
            'monto_original' => $monto,
            'saldo' => $monto,
            'estado' => $this->estado($monto, Carbon::parse($datos['fecha_vencimiento'])),
        ]);
    }

    private function registrarApertura(Model $cuenta): void
    {
        MovimientoCartera::query()->create(array_merge($this->referenciaCuenta($cuenta), [
            'id_empresa' => $cuenta->id_empresa,
            'id_tienda' => $cuenta->id_tienda,
            'tipo' => 'APERTURA',
            'fecha' => $cuenta->fecha_emision->startOfDay(),
            'moneda' => $cuenta->moneda,
            'tasa_cambio' => $cuenta->tasa_cambio,
            'monto' => $cuenta->saldo,
            'saldo_anterior' => 0,
            'saldo_nuevo' => $cuenta->saldo,
            'observaciones' => 'Apertura del saldo en cartera.',
            'clave_idempotencia' => (string) Str::uuid(),
            'creado_por' => $cuenta->creado_por,
        ]));
    }

    private function referenciaCuenta(Model $cuenta): array
    {
        return $cuenta instanceof CuentaCobrar
            ? ['cuenta_cobrar_id' => $cuenta->id, 'cuenta_pagar_id' => null]
            : ['cuenta_cobrar_id' => null, 'cuenta_pagar_id' => $cuenta->id];
    }

    private function estado(float $saldo, Carbon|string $vencimiento): string
    {
        if ($saldo <= 0.004) {
            return 'PAGADA';
        }

        return Carbon::parse($vencimiento)->toDateString() < now('America/Caracas')->toDateString() ? 'VENCIDA' : 'PENDIENTE';
    }

    private function actualizarOrigen(Model $cuenta): void
    {
        if ($cuenta instanceof CuentaCobrar && $cuenta->origen_tipo === 'VENTA' && $cuenta->origen_id) {
            $pagado = round((float) $cuenta->monto_original - (float) $cuenta->saldo, 2);
            DB::table('punto_venta')->where('id_tienda', $cuenta->id_tienda)->where('id_venta', $cuenta->origen_id)->update([
                'total_pagado' => $pagado,
                'por_pagar' => $cuenta->saldo,
                'estado_pago' => $cuenta->saldo <= 0.004 ? 'PAGADO' : ($pagado > 0 ? 'PARCIAL' : 'NO PAGADO'),
                'updated_at' => now(),
            ]);
        }

        if ($cuenta instanceof CuentaPagar && $cuenta->origen_tipo === 'COMPRA' && $cuenta->origen_id) {
            $pagado = round((float) $cuenta->monto_original - (float) $cuenta->saldo, 2);
            DB::table('comp_pedidos')->where('id_tienda', $cuenta->id_tienda)->where('id_pedido', $cuenta->origen_id)->update([
                'cantidad_pago' => $pagado,
                'estado_pago' => $cuenta->saldo <= 0.004 ? 'PAGADO' : ($pagado > 0 ? 'PARCIAL' : 'NO PAGADO'),
                'updated_at' => now(),
            ]);
        }
    }
}
