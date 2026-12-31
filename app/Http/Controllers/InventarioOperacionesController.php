<?php

namespace App\Http\Controllers;

use App\Models\AlmacenesModel;
use App\Models\ArticulosModel;
use App\Models\MovimientoInventario;
use App\Models\OperacionInventario;
use App\Models\TiendasModel;
use App\Services\GeneradorCodigoDocumento;
use App\Services\ProteccionReservasInventario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventarioOperacionesController extends Controller
{
    public function index(): View
    {
        $tiendaId = $this->tiendaId();
        $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->orderBy('nombre_almacen')->get();
        $articulos = ArticulosModel::where('id_tienda', $tiendaId)->where('tipo_articulo', 'PRODUCTO')->orderBy('nombre_articulo')->get();
        $operaciones = OperacionInventario::where('id_tienda', $tiendaId)->latest()->limit(100)->get();

        return view('InventarioOperaciones.index', compact('almacenes', 'articulos', 'operaciones'));
    }

    public function ajustar(Request $request, GeneradorCodigoDocumento $generador): RedirectResponse
    {
        $datos = $request->validate([
            'id_almacen' => ['required', 'integer'],
            'id_articulo' => ['required', 'integer'],
            'stock_nuevo' => ['required', 'numeric', 'min:0'],
            'motivo' => ['required', 'string', 'max:250'],
        ]);
        $tienda = TiendasModel::findOrFail($this->tiendaId());
        $this->validarContexto($tienda->id_tienda, $datos['id_almacen'], $datos['id_articulo']);

        DB::transaction(function () use ($datos, $tienda, $generador) {
            $stock = DB::table('stock_almacenes')->where('id_almacen', $datos['id_almacen'])
                ->where('id_articulo', $datos['id_articulo'])->lockForUpdate()->first();
            $anterior = round((float) ($stock->stock_actual ?? 0), 4);
            $nuevo = round((float) $datos['stock_nuevo'], 4);
            $diferencia = round($nuevo - $anterior, 4);

            if ($diferencia === 0.0) {
                throw ValidationException::withMessages(['stock_nuevo' => 'El nuevo stock es igual al actual.']);
            }

            if ($diferencia < 0) {
                app(ProteccionReservasInventario::class)->validarSaldo(
                    $tienda->id_tienda, $datos['id_almacen'], $datos['id_articulo'], $nuevo, 'stock_nuevo'
                );
            }

            $operacion = OperacionInventario::create([
                'id_empresa' => $tienda->id_empresa,
                'id_tienda' => $tienda->id_tienda,
                'codigo' => $generador->siguiente($tienda->id_empresa, $tienda->id_tienda, 'AJUSTE_INVENTARIO', 'AJ'),
                'tipo' => 'AJUSTE',
                'id_almacen_origen' => $datos['id_almacen'],
                'motivo' => trim($datos['motivo']),
                'creado_por' => Auth::id(),
            ]);
            $detalle = $operacion->detalles()->create([
                'id_articulo' => $datos['id_articulo'],
                'cantidad' => abs($diferencia),
                'stock_anterior_origen' => $anterior,
                'stock_nuevo_origen' => $nuevo,
            ]);

            $this->guardarStock($datos['id_almacen'], $datos['id_articulo'], $nuevo);
            MovimientoInventario::create([
                'id_empresa' => $tienda->id_empresa,
                'id_tienda' => $tienda->id_tienda,
                'id_almacen' => $datos['id_almacen'],
                'id_articulo' => $datos['id_articulo'],
                'tipo' => 'AJUSTE',
                'direccion' => $diferencia > 0 ? 'ENTRADA' : 'SALIDA',
                'cantidad' => abs($diferencia),
                'stock_anterior' => $anterior,
                'stock_nuevo' => $nuevo,
                'origen_tipo' => 'AJUSTE_INVENTARIO',
                'origen_id' => $operacion->id,
                'origen_detalle_id' => $detalle->id,
                'descripcion' => $datos['motivo'],
                'creado_por' => Auth::id(),
            ]);
        });

        return back()->withSuccess('Ajuste de inventario registrado correctamente.');
    }

    public function trasladar(Request $request, GeneradorCodigoDocumento $generador): RedirectResponse
    {
        $datos = $request->validate([
            'id_almacen_origen' => ['required', 'integer', 'different:id_almacen_destino'],
            'id_almacen_destino' => ['required', 'integer'],
            'id_articulo' => ['required', 'integer'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'motivo' => ['required', 'string', 'max:250'],
        ]);
        $tienda = TiendasModel::findOrFail($this->tiendaId());
        $this->validarContexto($tienda->id_tienda, $datos['id_almacen_origen'], $datos['id_articulo']);
        $this->validarContexto($tienda->id_tienda, $datos['id_almacen_destino'], $datos['id_articulo']);

        DB::transaction(function () use ($datos, $tienda, $generador) {
            $cantidad = round((float) $datos['cantidad'], 4);
            $origen = DB::table('stock_almacenes')->where('id_almacen', $datos['id_almacen_origen'])
                ->where('id_articulo', $datos['id_articulo'])->lockForUpdate()->first();
            $destino = DB::table('stock_almacenes')->where('id_almacen', $datos['id_almacen_destino'])
                ->where('id_articulo', $datos['id_articulo'])->lockForUpdate()->first();
            $stockOrigen = round((float) ($origen->stock_actual ?? 0), 4);
            $stockDestino = round((float) ($destino->stock_actual ?? 0), 4);

            if ($cantidad > $stockOrigen) {
                throw ValidationException::withMessages(['cantidad' => 'El almacén de origen no tiene stock suficiente.']);
            }

            $nuevoOrigen = $stockOrigen - $cantidad;
            $nuevoDestino = $stockDestino + $cantidad;
            app(ProteccionReservasInventario::class)->validarSaldo(
                $tienda->id_tienda, $datos['id_almacen_origen'], $datos['id_articulo'], $nuevoOrigen, 'cantidad'
            );
            $operacion = OperacionInventario::create([
                'id_empresa' => $tienda->id_empresa,
                'id_tienda' => $tienda->id_tienda,
                'codigo' => $generador->siguiente($tienda->id_empresa, $tienda->id_tienda, 'TRASLADO_INVENTARIO', 'TR'),
                'tipo' => 'TRASLADO',
                'id_almacen_origen' => $datos['id_almacen_origen'],
                'id_almacen_destino' => $datos['id_almacen_destino'],
                'motivo' => trim($datos['motivo']),
                'creado_por' => Auth::id(),
            ]);
            $detalle = $operacion->detalles()->create([
                'id_articulo' => $datos['id_articulo'],
                'cantidad' => $cantidad,
                'stock_anterior_origen' => $stockOrigen,
                'stock_nuevo_origen' => $nuevoOrigen,
                'stock_anterior_destino' => $stockDestino,
                'stock_nuevo_destino' => $nuevoDestino,
            ]);
            $this->guardarStock($datos['id_almacen_origen'], $datos['id_articulo'], $nuevoOrigen);
            $this->guardarStock($datos['id_almacen_destino'], $datos['id_articulo'], $nuevoDestino);

            foreach ([
                [$datos['id_almacen_origen'], 'SALIDA', $stockOrigen, $nuevoOrigen, 'TRASLADO_SALIDA'],
                [$datos['id_almacen_destino'], 'ENTRADA', $stockDestino, $nuevoDestino, 'TRASLADO_ENTRADA'],
            ] as [$almacenId, $direccion, $anterior, $nuevo, $origenTipo]) {
                MovimientoInventario::create([
                    'id_empresa' => $tienda->id_empresa, 'id_tienda' => $tienda->id_tienda,
                    'id_almacen' => $almacenId, 'id_articulo' => $datos['id_articulo'],
                    'tipo' => 'TRASLADO', 'direccion' => $direccion, 'cantidad' => $cantidad,
                    'stock_anterior' => $anterior, 'stock_nuevo' => $nuevo,
                    'origen_tipo' => $origenTipo, 'origen_id' => $operacion->id,
                    'origen_detalle_id' => $detalle->id, 'descripcion' => $datos['motivo'],
                    'creado_por' => Auth::id(),
                ]);
            }
        });

        return back()->withSuccess('Traslado procesado correctamente.');
    }

    private function guardarStock(int $almacenId, int $articuloId, float $cantidad): void
    {
        DB::table('stock_almacenes')->updateOrInsert(
            ['id_almacen' => $almacenId, 'id_articulo' => $articuloId],
            ['stock_actual' => $cantidad, 'fecha_creacion' => now(), 'creado_por' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]
        );
    }

    private function validarContexto(int $tiendaId, int $almacenId, int $articuloId): void
    {
        abort_unless(AlmacenesModel::where('id_tienda', $tiendaId)->where('id_almacen', $almacenId)->exists(), 422);
        abort_unless(ArticulosModel::where('id_tienda', $tiendaId)->where('tipo_articulo', 'PRODUCTO')->where('id_articulo', $articuloId)->exists(), 422);
    }

    private function tiendaId(): int
    {
        return (int) session('tienda_actual');
    }
}
