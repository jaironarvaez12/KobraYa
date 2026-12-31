<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProteccionReservasInventario
{
    /** Se invoca dentro de la transacción, después de bloquear la existencia física. */
    public function validarSaldo(int $tiendaId, int $almacenId, int $articuloId, float $saldoNuevo, string $campo): void
    {
        // Lectura con bloqueo para observar las reservas vigentes después del bloqueo de stock.
        $reservado = round((float) DB::table('reservas_inventario')
            ->where('id_tienda', $tiendaId)->where('id_almacen', $almacenId)->where('id_articulo', $articuloId)
            ->where('estado', 'ACTIVA')->where('vence_en', '>', now())
            ->orderBy('id')->lockForUpdate()->get(['cantidad'])->sum('cantidad'), 4);

        if ($reservado > 0 && round($saldoNuevo, 4) < $reservado) {
            throw ValidationException::withMessages([
                $campo => 'Esta operación utilizaría mercancía reservada para pedidos web pendientes. Reduce la cantidad o revisa esos pedidos antes de continuar.',
            ]);
        }
    }
}
