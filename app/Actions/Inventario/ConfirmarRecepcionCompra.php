<?php

namespace App\Actions\Inventario;

use App\Models\MovimientoInventario;
use App\Models\OrdenCompra;
use App\Models\OrdenCompraDetalle;
use App\Models\RecepcionCompra;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmarRecepcionCompra
{
    public function ejecutar(RecepcionCompra $recepcion, int $idUsuario): RecepcionCompra
    {
        return DB::transaction(function () use ($recepcion, $idUsuario) {
            $recepcion = RecepcionCompra::query()
                ->with('detalles')
                ->lockForUpdate()
                ->findOrFail($recepcion->id_recepcion_compra);

            if ($recepcion->estado !== 'BORRADOR') {
                throw ValidationException::withMessages([
                    'recepcion' => 'Esta recepción ya fue confirmada y no puede procesarse nuevamente.',
                ]);
            }

            if ($recepcion->detalles->isEmpty()) {
                throw ValidationException::withMessages([
                    'recepcion' => 'La recepción no contiene artículos.',
                ]);
            }

            foreach ($recepcion->detalles as $detalleRecepcion) {
                if (\App\Models\ArticulosModel::where('id_tienda', $recepcion->id_tienda)->whereKey($detalleRecepcion->id_articulo)->value('tipo_articulo') === 'COMPUESTO') {
                    throw ValidationException::withMessages(['recepcion' => 'Los kits no se reciben en inventario. Compra y recibe sus componentes físicos.']);
                }
                $detalleOrden = OrdenCompraDetalle::query()
                    ->lockForUpdate()
                    ->findOrFail($detalleRecepcion->id_orden_compra_detalle);

                if ($detalleOrden->id_orden_compra !== $recepcion->id_orden_compra) {
                    throw ValidationException::withMessages([
                        'recepcion' => 'La recepción contiene un detalle que no pertenece a la orden.',
                    ]);
                }

                $cantidad = round((float) $detalleRecepcion->cantidad, 4);
                $pendiente = round(
                    (float) $detalleOrden->cantidad - (float) $detalleOrden->cantidad_recibida,
                    4
                );

                if ($cantidad <= 0 || $cantidad > $pendiente) {
                    throw ValidationException::withMessages([
                        'recepcion' => "La cantidad recibida para {$detalleOrden->descripcion} supera la cantidad pendiente.",
                    ]);
                }

                if (\App\Models\ArticulosModel::where('id_tienda', $recepcion->id_tienda)
                    ->whereKey($detalleRecepcion->id_articulo)->value('tipo_articulo') === 'SERVICIO') {
                    $detalleOrden->update(['cantidad_recibida' => round((float) $detalleOrden->cantidad_recibida + $cantidad, 4)]);
                    continue;
                }

                $stock = DB::table('stock_almacenes')
                    ->where('id_almacen', $recepcion->id_almacen)
                    ->where('id_articulo', $detalleRecepcion->id_articulo)
                    ->lockForUpdate()
                    ->first();

                $stockAnterior = round((float) ($stock->stock_actual ?? 0), 4);
                $stockNuevo = round($stockAnterior + $cantidad, 4);

                if ($stock) {
                    DB::table('stock_almacenes')
                        ->where('id_almacen', $recepcion->id_almacen)
                        ->where('id_articulo', $detalleRecepcion->id_articulo)
                        ->update([
                            'stock_actual' => $stockNuevo,
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('stock_almacenes')->insert([
                        'id_almacen' => $recepcion->id_almacen,
                        'id_articulo' => $detalleRecepcion->id_articulo,
                        'stock_actual' => $stockNuevo,
                        'fecha_creacion' => now(),
                        'creado_por' => (string) $idUsuario,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                MovimientoInventario::query()->create([
                    'id_empresa' => $recepcion->id_empresa,
                    'id_tienda' => $recepcion->id_tienda,
                    'id_almacen' => $recepcion->id_almacen,
                    'id_articulo' => $detalleRecepcion->id_articulo,
                    'tipo' => 'ENTRADA_COMPRA',
                    'direccion' => 'ENTRADA',
                    'cantidad' => $cantidad,
                    'stock_anterior' => $stockAnterior,
                    'stock_nuevo' => $stockNuevo,
                    'origen_tipo' => RecepcionCompra::class,
                    'origen_id' => $recepcion->id_recepcion_compra,
                    'origen_detalle_id' => $detalleRecepcion->id_recepcion_compra_detalle,
                    'descripcion' => "Recepción {$recepcion->codigo}",
                    'creado_por' => $idUsuario,
                ]);

                $detalleOrden->update([
                    'cantidad_recibida' => round((float) $detalleOrden->cantidad_recibida + $cantidad, 4),
                ]);
            }

            $orden = OrdenCompra::query()->lockForUpdate()->findOrFail($recepcion->id_orden_compra);
            $tienePendientes = OrdenCompraDetalle::query()
                ->where('id_orden_compra', $orden->id_orden_compra)
                ->whereColumn('cantidad_recibida', '<', 'cantidad')
                ->exists();

            $orden->update([
                'estado' => $tienePendientes ? 'PARCIALMENTE_RECIBIDA' : 'RECIBIDA',
            ]);

            $recepcion->update([
                'estado' => 'CONFIRMADA',
                'fecha_recepcion' => now(),
                'confirmado_por' => $idUsuario,
            ]);

            return $recepcion->fresh(['detalles', 'orden']);
        });
    }
}
