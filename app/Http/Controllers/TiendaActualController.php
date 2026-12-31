<?php

namespace App\Http\Controllers;

use App\Models\TiendasModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TiendaActualController
{
    public function seleccionar(Request $request): View
    {
        $empresas = TiendasModel::asignadasA($request->user())
            ->with('empresa')->orderBy('nombre')->get()->groupBy('id_empresa');

        return view('Tiendas.Seleccionar', compact('empresas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['tienda_id' => ['required', 'integer']]);
        $tienda = TiendasModel::asignadasA($request->user())->find($datos['tienda_id']);
        abort_unless($tienda, 403);

        $request->session()->put([
            'tienda_actual' => (string) $tienda->getKey(),
            'empresa_actual' => $tienda->id_empresa,
        ]);

        $destino = $request->input('destino') === 'almacenes' && $request->user()->hasRole('administrador')
            ? 'almacenes.index' : 'inicio';

        return redirect()->route($destino)->with('success', 'Sucursal activa: '.$tienda->nombre.'.');
    }
}
