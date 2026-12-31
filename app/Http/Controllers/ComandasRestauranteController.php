<?php

namespace App\Http\Controllers;

use App\Models\{ComandaRestaurante, TiendasModel, VentaEnEspera};
use App\Services\ComandasRestaurante;
use Illuminate\Http\Request;

class ComandasRestauranteController extends Controller
{
    public function index(Request $request)
    {
        $datos = $request->validate(['ver' => ['nullable', 'in:activas,todas']]);
        $consulta = ComandaRestaurante::where('id_tienda', (int) session('tienda_actual'))->with('creador');
        if (($datos['ver'] ?? 'activas') === 'activas') $consulta->whereIn('estado', ['PENDIENTE', 'PREPARANDO', 'LISTA']);
        $comandas = $consulta->orderByRaw("CASE WHEN tipo = 'CANCELACION' AND estado = 'PENDIENTE' THEN 0 ELSE 1 END")
            ->orderBy('id')->paginate(24)->withQueryString();
        return view('Restaurante.cocina', compact('comandas'));
    }
    public function store(Request $request, VentaEnEspera $ventaEnEspera, ComandasRestaurante $gestion)
    {
        abort_unless((int) $ventaEnEspera->id_tienda === (int) session('tienda_actual') && $ventaEnEspera->mesa_id, 404);
        $datos = $request->validate(['version' => ['required', 'integer', 'min:1'], 'clave_envio' => ['required', 'uuid']]);
        $resultado = $gestion->enviar($ventaEnEspera, (int) $datos['version'], $datos['clave_envio'], (int) $request->user()->id);
        $comanda = $resultado['comanda'];
        return response()->json([
            'creada' => $resultado['creada'], 'version' => $resultado['version'], 'codigo' => $comanda?->codigo(),
            'imprimir_url' => $comanda ? route('restaurante.comandas.show', $comanda) : null,
            'message' => $comanda ? 'Comanda disponible en cocina.' : 'Todo el consumo ya fue enviado a cocina. No hay cambios pendientes.',
        ]);
    }
    public function show(ComandaRestaurante $comanda)
    {
        $this->autorizar($comanda);
        $comanda->load('creador');
        $tienda = TiendasModel::findOrFail($comanda->id_tienda);
        return view('Restaurante.comanda', compact('comanda', 'tienda'));
    }
    public function update(Request $request, ComandaRestaurante $comanda, ComandasRestaurante $gestion)
    {
        $this->autorizar($comanda);
        $datos = $request->validate(['estado' => ['required', 'in:PREPARANDO,LISTA,ENTREGADA'], 'version' => ['required', 'integer', 'min:1']]);
        $gestion->cambiarEstado($comanda, $datos['estado'], (int) $datos['version'], (int) $request->user()->id);
        return redirect()->route('restaurante.cocina')->withSuccess('Comanda actualizada.');
    }
    private function autorizar(ComandaRestaurante $comanda): void
    {
        abort_unless((int) $comanda->id_tienda === (int) session('tienda_actual'), 404);
    }
}
