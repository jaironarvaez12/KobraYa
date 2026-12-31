<?php

namespace App\Http\Controllers;

use App\Models\AlmacenesModel;
use App\Models\ClientesModel;
use App\Models\TiendasModel;
use App\Models\VentaEnEspera;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VentasEnEsperaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'id_cliente' => ['required', 'integer'],
            'id_almacen' => ['required', 'integer'],
            'articulos' => ['required', 'array', 'min:1'],
            'articulos.*.id_articulo' => ['required', 'integer'],
            'articulos.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'totales' => ['required', 'array'],
        ]);
        return DB::transaction(function () use ($datos) {
            $tienda = TiendasModel::whereKey($this->tiendaId())->lockForUpdate()->firstOrFail();
            abort_unless(ClientesModel::where('id_cliente', $datos['id_cliente'])->where('id_tienda', $tienda->id_tienda)->exists(), 422);
            abort_unless(AlmacenesModel::where('id_almacen', $datos['id_almacen'])->where('id_tienda', $tienda->id_tienda)->exists(), 422);

            $venta = VentaEnEspera::create([
                'id_empresa' => $tienda->id_empresa,
                'id_tienda' => $tienda->id_tienda,
                'id_cliente' => $datos['id_cliente'],
                'id_almacen' => $datos['id_almacen'],
                'nombre' => trim($datos['nombre']),
                'articulos' => $datos['articulos'],
                'totales' => $datos['totales'],
                'estado' => 'PENDIENTE',
                'creado_por' => Auth::id(),
            ]);

            return response()->json(['ok' => true, 'venta' => $venta->load('cliente')], 201);
        });
    }

    public function show(VentaEnEspera $ventaEnEspera): JsonResponse
    {
        $this->autorizar($ventaEnEspera);

        return response()->json($ventaEnEspera->load('cliente'));
    }

    public function destroy(VentaEnEspera $ventaEnEspera): JsonResponse
    {
        $this->autorizar($ventaEnEspera);
        abort_if($ventaEnEspera->mesa_id !== null, 422, 'Anula la cuenta desde el panel de mesas.');
        $ventaEnEspera->update(['estado' => 'CANCELADA']);

        return response()->json(['ok' => true]);
    }

    private function tiendaId(): int
    {
        $id = (int) session('tienda_actual');
        abort_if($id <= 0, 409);
        return $id;
    }

    private function autorizar(VentaEnEspera $venta): void
    {
        abort_unless((int) $venta->id_tienda === $this->tiendaId() && $venta->estado === 'PENDIENTE', 404);
    }
}
