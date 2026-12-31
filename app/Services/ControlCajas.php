<?php

namespace App\Services;

use App\Models\Historial_CajasModel;
use App\Models\Metodos_PagosModel;
use App\Models\{RestauranteMesa, TiendasModel, VentaEnEspera};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ControlCajas
{
    public function pendientesCierre(int $tiendaId): array
    {
        // Incluye cuentas de días anteriores y de cualquier usuario de la sucursal.
        $cuentas = VentaEnEspera::where('id_tienda', $tiendaId)->where('estado', 'PENDIENTE')
            ->orderBy('created_at')->get(['id', 'mesa_id', 'nombre', 'created_at']);
        $pendientes = $cuentas->mapWithKeys(fn ($cuenta) => [
            $cuenta->mesa_id ? 'mesa:'.$cuenta->mesa_id : 'cuenta:'.$cuenta->id => [
                'nombre' => $cuenta->nombre, 'es_mesa' => $cuenta->mesa_id !== null,
                'desde' => $cuenta->created_at?->timezone('America/Caracas')->format('d/m/Y H:i'),
            ],
        ]);
        // Una mesa ocupada también bloquea aunque su cuenta haya quedado inconsistente.
        foreach (RestauranteMesa::where('id_tienda', $tiendaId)->whereNotNull('cuenta_abierta_id')->get(['id', 'nombre']) as $mesa) {
            if (!$pendientes->has('mesa:'.$mesa->id)) {
                $pendientes->put('mesa:'.$mesa->id, ['nombre' => $mesa->nombre, 'es_mesa' => true, 'desde' => null]);
            }
        }
        return ['total' => $pendientes->count(), 'mesas' => $pendientes->where('es_mesa', true)->count(),
            'cuentas' => $pendientes->where('es_mesa', false)->count(), 'detalle' => $pendientes->values()->take(10)->all()];
    }

    public function totales(Historial_CajasModel $historial): Collection
    {
        $tiendaId = (int) $historial->caja->id_tienda;
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get()->keyBy('id_metodo');
        $bancos = app(GestionBancos::class);
        $grupos = [];
        $iniciar = function (string $moneda) use (&$grupos) {
            $grupos[$moneda] ??= ['moneda' => $moneda, 'fondo_inicial' => 0, 'total_ventas' => 0, 'total_efectivo' => 0,
                'total_banco' => 0, 'total_otros' => 0, 'cambio' => 0, 'abonos_efectivo' => 0, 'pagos_efectivo' => 0, 'efectivo_teorico' => 0];
        };
        $monedaApertura = $historial->moneda_apertura ?: 'SIN_MONEDA';
        $iniciar($monedaApertura);
        $grupos[$monedaApertura]['fondo_inicial'] = round((float) $historial->dinero_remanente, 2);
        foreach ($historial->fondos_apertura ?? [] as $codigo => $monto) {
            $iniciar($codigo);
            $grupos[$codigo]['fondo_inicial'] = round((float) $monto, 2);
        }
        $ventas = DB::table('punto_venta')->where('id_tienda', $tiendaId)->where('id_historial_caja', $historial->getKey())
            ->whereNotIn('estatus', ['ANULADO', 'CANCELADO', 'EN ESPERA', 'PENDIENTE'])->get();
        $pagos = DB::table('punto_venta_detalles_pagos')->whereIn('id_venta', $ventas->pluck('id_venta'))->get()->groupBy('id_venta');
        foreach ($ventas as $venta) {
            $moneda = $venta->moneda_operacion ?: $monedaApertura;
            $iniciar($moneda);
            $grupos[$moneda]['total_ventas'] += round((float) $venta->total, 2);
            $grupos[$moneda]['cambio'] += round((float) ($venta->cambio ?? 0), 2);
            foreach ($pagos->get($venta->id_venta, collect()) as $pago) {
                $tipo = $pago->tipo_cobro ?: $bancos->tipo($metodos->get($pago->id_metodo));
                $campo = match ($tipo) { 'EFECTIVO' => 'total_efectivo', 'BANCO' => 'total_banco', default => 'total_otros' };
                $grupos[$moneda][$campo] += round((float) $pago->cantidad, 2);
            }
        }
        $abonos = DB::table('movimientos_cartera')->where('id_tienda', $tiendaId)
            ->where('id_historial_caja', $historial->getKey())->where('tipo', 'ABONO')
            ->whereNotIn('id', DB::table('movimientos_cartera')->whereNotNull('movimiento_reversado_id')->select('movimiento_reversado_id'))->get();
        foreach ($abonos as $abono) {
            if (($abono->tipo_cobro ?: $bancos->tipo($metodos->get($abono->id_metodo))) !== 'EFECTIVO') continue;
            $iniciar($abono->moneda);
            $grupos[$abono->moneda][$abono->cuenta_cobrar_id ? 'abonos_efectivo' : 'pagos_efectivo'] += round((float) $abono->monto + (float) $abono->igtf_monto, 2);
        }
        return collect($grupos)->map(function ($fila) {
            $fila['efectivo_teorico'] = round($fila['fondo_inicial'] + $fila['total_efectivo'] - $fila['cambio'] + $fila['abonos_efectivo'] - $fila['pagos_efectivo'], 2);
            foreach ($fila as $campo => $valor) if ($campo !== 'moneda') $fila[$campo] = round($valor, 2);
            return $fila;
        })->values();
    }

    public function cerrar(int $historialId, int $tiendaId, int $actor, array $datos): Historial_CajasModel
    {
        return DB::transaction(function () use ($historialId, $tiendaId, $actor, $datos) {
            // Misma secuencia de bloqueo que abrir/cobrar mesas y guardar cuentas.
            TiendasModel::whereKey($tiendaId)->lockForUpdate()->firstOrFail();
            $historial = Historial_CajasModel::whereHas('caja', fn ($query) => $query->where('id_tienda', $tiendaId))
                ->lockForUpdate()->findOrFail($historialId);
            if ($historial->estatus !== 'ABIERTA') {
                throw ValidationException::withMessages(['caja' => 'Esta caja ya fue cerrada.']);
            }
            $pendientes = $this->pendientesCierre($tiendaId);
            if ($pendientes['total'] > 0) {
                throw ValidationException::withMessages(['cuentas_abiertas' =>
                    'No puedes cerrar la caja: quedan '.$pendientes['total'].' cuentas o mesas abiertas en esta sucursal. Cobra o anula esas cuentas primero, incluidas las de días anteriores.']);
            }
            $esperados = $this->totales($historial);
            $recuentos = collect($datos['recuentos'] ?? []);
            if ($recuentos->isEmpty() && $esperados->count() === 1 && isset($datos['efectivo_recuento'])) {
                $recuentos = collect([['moneda' => $esperados->first()['moneda'],
                    'efectivo_recuento' => $datos['efectivo_recuento'], 'efectivo_remanente' => $datos['efectivo_remanente'] ?? 0]]);
            }
            if ($recuentos->pluck('moneda')->duplicates()->isNotEmpty()
                || $recuentos->pluck('moneda')->sort()->values()->all() !== $esperados->pluck('moneda')->sort()->values()->all()) {
                throw ValidationException::withMessages(['recuentos' => 'Cuenta el efectivo de cada moneda del cierre. Actualiza los totales si hubo nuevas ventas.']);
            }
            $contados = $recuentos->keyBy('moneda');
            $resumen = $esperados->map(function ($fila) use ($contados) {
                $conteo = $contados[$fila['moneda']];
                $contado = round((float) $conteo['efectivo_recuento'], 2);
                $remanente = round((float) ($conteo['efectivo_remanente'] ?? 0), 2);
                if ($contado < 0 || $remanente < 0 || $remanente > $contado) {
                    throw ValidationException::withMessages(['recuentos' => 'El fondo que dejas en caja no puede ser mayor que el efectivo contado.']);
                }
                $diferencia = round($contado - $fila['efectivo_teorico'], 2);
                return [...$fila, 'efectivo_recuento' => $contado, 'efectivo_remanente' => $remanente,
                    'efectivo_retirado' => round($contado - $remanente, 2), 'diferencia' => $diferencia,
                    'resultado' => $diferencia < 0 ? 'FALTANTE' : ($diferencia > 0 ? 'SOBRANTE' : 'CUADRADA')];
            });
            $diferencias = $resumen->contains(fn ($fila) => abs($fila['diferencia']) >= .01);
            if ($diferencias && blank($datos['observaciones_cierre'] ?? null)) {
                throw ValidationException::withMessages(['observaciones_cierre' => 'Explica el faltante o sobrante antes de guardar el cierre para revisión.']);
            }
            $principal = $resumen->firstWhere('moneda', $historial->moneda_apertura) ?? $resumen->first();
            $historial->forceFill([
                'efectivo_teorico' => $principal['efectivo_teorico'], 'efectivo_recuento' => $principal['efectivo_recuento'],
                'efectivo_remanente' => $principal['efectivo_remanente'], 'efectivo_retirado' => $principal['efectivo_retirado'],
                'total_tarjeta' => $principal['total_banco'], 'total_efectivo' => $principal['total_efectivo'],
                'total_otros' => $principal['total_otros'], 'total_ventas' => $principal['total_ventas'],
                'total_contado' => $principal['efectivo_recuento'], 'diferencia' => $principal['diferencia'],
                'resumen_cierre' => $resumen->all(), 'cerrada_en' => now(), 'cerrada_por' => $actor,
                'observaciones_cierre' => $datos['observaciones_cierre'] ?? null,
                'revision_cierre' => $diferencias ? 'PENDIENTE' : 'CUADRADA', 'estatus' => 'CERRADA',
            ])->save();
            return $historial;
        });
    }
}
