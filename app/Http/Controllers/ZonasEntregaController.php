<?php

namespace App\Http\Controllers;

use App\Models\ZonaEntrega;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZonasEntregaController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $tiendaId = $this->tiendaId($request);
        $datos = $request->validate($this->reglas($tiendaId));

        ZonaEntrega::create([
            'id_tienda' => $tiendaId,
            'nombre' => trim($datos['nombre']),
            'precio' => $datos['precio'],
            'activa' => $request->boolean('activa'),
            'orden' => $datos['orden'] ?? 0,
        ]);

        return back()->withSuccess('Zona de entrega agregada.');
    }

    public function update(Request $request, ZonaEntrega $zonaEntrega): RedirectResponse
    {
        $tiendaId = $this->tiendaId($request);
        abort_unless($zonaEntrega->id_tienda === $tiendaId, 404);
        $datos = $request->validate($this->reglas($tiendaId, $zonaEntrega->id));

        $zonaEntrega->update([
            'nombre' => trim($datos['nombre']),
            'precio' => $datos['precio'],
            'activa' => $request->boolean('activa'),
            'orden' => $datos['orden'] ?? 0,
        ]);

        return back()->withSuccess('Zona y tarifa actualizadas.');
    }

    public function destroy(Request $request, ZonaEntrega $zonaEntrega): RedirectResponse
    {
        abort_unless($zonaEntrega->id_tienda === $this->tiendaId($request), 404);
        $zonaEntrega->delete();

        return back()->withSuccess('Zona eliminada. Los pedidos históricos conservaron su tarifa y nombre.');
    }

    private function reglas(int $tiendaId, ?int $ignorar = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:160', Rule::unique('zonas_entrega', 'nombre')->where('id_tienda', $tiendaId)->ignore($ignorar)],
            'precio' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'activa' => ['nullable', 'boolean'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ];
    }

    private function tiendaId(Request $request): int
    {
        return (int) $request->session()->get('tienda_actual');
    }
}
