<?php
namespace App\Services;

use App\Models\{GastoOperativo, GastoFijo, CajaChica, CuentaBancaria};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionGastos
{
    public function generar(int $tienda, string $periodo, int $actor): int
    {
        $mes = CarbonImmutable::createFromFormat('!Y-m', $periodo, 'America/Caracas');
        return DB::transaction(function () use ($tienda, $periodo, $actor, $mes) {
            $n = 0;
            foreach (GastoFijo::where('id_tienda', $tienda)->where('activo', true)->orderBy('id')->lockForUpdate()->get() as $fijo) {
                $g = GastoOperativo::firstOrCreate(['gasto_fijo_id' => $fijo->id, 'periodo' => $periodo], [
                    'id_empresa' => $fijo->id_empresa, 'id_tienda' => $tienda, 'tipo' => 'FIJO', 'concepto' => $fijo->concepto,
                    'categoria' => $fijo->categoria, 'moneda' => $fijo->moneda, 'monto' => $fijo->monto,
                    'fecha' => $mes->toDateString(), 'fecha_vencimiento' => $mes->day(min($fijo->dia_vencimiento, $mes->daysInMonth))->toDateString(),
                    'estado' => 'PENDIENTE', 'creado_por' => $actor]);
                $n += (int) $g->wasRecentlyCreated;
            }
            return $n;
        });
    }

    public function pagar(GastoOperativo $gasto, array $datos, int $actor): void
    {
        DB::transaction(function () use ($gasto, $datos, $actor) {
            $g = GastoOperativo::whereKey($gasto->id)->lockForUpdate()->firstOrFail();
            if ($g->estado !== 'PENDIENTE') $this->error('El gasto ya fue pagado o anulado.');
            $cuenta = null; $caja = null; $movimiento = null;
            if ($datos['origen_pago'] === 'BANCO') {
                $cuenta = CuentaBancaria::where('id_tienda', $g->id_tienda)->where('id_empresa', $g->id_empresa)->where('activa', true)->findOrFail($datos['cuenta_bancaria_id'] ?? 0);
                if ($cuenta->moneda !== $g->moneda) $this->error('Selecciona una cuenta en la misma moneda del gasto.');
                app(GestionBancos::class)->porCuenta((int) $g->id_tienda, $cuenta->id, (float) $g->monto, $g->moneda, null, 'GASTO', $g->id, $actor, 'SALIDA');
            } elseif ($datos['origen_pago'] === 'CAJA_CHICA') {
                $caja = CajaChica::where('id_tienda', $g->id_tienda)->where('id_empresa', $g->id_empresa)->where('activa', true)->lockForUpdate()->findOrFail($datos['caja_chica_id'] ?? 0);
                if ($caja->moneda !== $g->moneda) $this->error('La caja chica debe tener la misma moneda del gasto.');
                if ($g->monto > $caja->saldo_actual || ($caja->limite_egreso !== null && $g->monto > $caja->limite_egreso)) $this->error('La caja chica no tiene saldo o el gasto supera su límite de egreso.');
                $movimiento = $this->caja($caja, -(float) $g->monto, 'Pago de gasto #'.$g->id.' · '.$g->concepto, $actor);
            } elseif ($datos['origen_pago'] !== 'EXTERNO') $this->error('Selecciona el origen del pago.');
            $g->update(['estado' => 'PAGADO', 'origen_pago' => $datos['origen_pago'], 'cuenta_bancaria_id' => $cuenta?->id,
                'caja_chica_id' => $caja?->id, 'movimiento_caja_id' => $movimiento, 'referencia' => $datos['referencia'] ?? null,
                'pagado_en' => now(), 'pagado_por' => $actor]);
        });
    }

    public function anular(GastoOperativo $gasto, int $actor): void
    {
        DB::transaction(function () use ($gasto, $actor) {
            $g = GastoOperativo::whereKey($gasto->id)->lockForUpdate()->firstOrFail();
            if ($g->estado === 'ANULADO') $this->error('Este gasto ya fue anulado.');
            if ($g->estado === 'PAGADO') {
                app(GestionBancos::class)->reversarOrigen((int) $g->id_tienda, 'GASTO', $g->id, $actor);
                if ($g->caja_chica_id) $this->caja(CajaChica::where('id_tienda', $g->id_tienda)->lockForUpdate()->findOrFail($g->caja_chica_id), (float) $g->monto, 'Anulación del gasto #'.$g->id, $actor);
            }
            $g->update(['estado' => 'ANULADO', 'anulado_en' => now(), 'anulado_por' => $actor]);
        });
    }

    private function caja(CajaChica $caja, float $monto, string $concepto, int $actor): int
    {
        $nuevo = round((float) $caja->saldo_actual + $monto, 2);
        $movimiento = $caja->movimientos()->create(['tipo' => $monto < 0 ? 'EGRESO' : 'INGRESO', 'fecha' => now(), 'concepto' => mb_substr($concepto, 0, 250), 'monto' => abs($monto), 'saldo_anterior' => $caja->saldo_actual, 'saldo_nuevo' => $nuevo, 'creado_por' => $actor]);
        $caja->update(['saldo_actual' => $nuevo]); return $movimiento->id;
    }
    private function error(string $texto): never { throw ValidationException::withMessages(['gasto' => $texto]); }
}
