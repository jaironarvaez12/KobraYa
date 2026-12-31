<?php

namespace App\Http\Controllers;

use App\Models\TiendaWebConfiguracion;
use App\Models\TiendasModel;
use App\Models\ZonaEntrega;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConfiguracionEntregaController extends Controller
{
    public function edit(Request $request): View
    {
        $tienda = $this->tienda($request);
        $configuracion = TiendaWebConfiguracion::firstOrCreate(
            ['id_tienda' => $tienda->id_tienda],
            ['activa' => true, 'moneda' => 'USD', 'metodos_entrega' => 'RETIRO,DELIVERY', 'reserva_minutos' => 120]
        );
        $zonasEntrega = ZonaEntrega::where('id_tienda', $tienda->id_tienda)
            ->orderBy('orden')->orderBy('precio')->orderBy('nombre')->get();

        return view('delivery.configuracion', compact('tienda', 'configuracion', 'zonasEntrega'));
    }

    public function update(Request $request): RedirectResponse
    {
        $tienda = $this->tienda($request);
        $datos = $request->validate([
            'metodos_entrega' => ['required', 'array', 'min:1'],
            'metodos_entrega.*' => [Rule::in(['RETIRO', 'DELIVERY'])],
        ], [
            'metodos_entrega.required' => 'Selecciona al menos una forma de entrega.',
        ]);

        TiendaWebConfiguracion::updateOrCreate(
            ['id_tienda' => $tienda->id_tienda],
            ['metodos_entrega' => implode(',', array_unique($datos['metodos_entrega']))]
        );

        return back()->withSuccess('Las formas de entrega fueron actualizadas.');
    }

    private function tienda(Request $request): TiendasModel
    {
        return TiendasModel::where('id_tienda', (int) $request->session()->get('tienda_actual'))
            ->where('id_empresa', (int) $request->session()->get('empresa_actual'))->firstOrFail();
    }
}
