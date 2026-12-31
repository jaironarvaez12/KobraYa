<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfiguracionOperativaRequest;
use App\Models\ConfiguracionOperativa;
use App\Models\TiendasModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ConfiguracionOperativaController extends Controller
{
    public function edit(): View
    {
        $tienda = $this->tiendaActual();
        $configuracion = ConfiguracionOperativa::query()->firstOrCreate(
            ['id_empresa' => $tienda->id_empresa],
            [
                'modo_compras' => 'DIRECTA',
                'modo_ventas' => 'POS',
                'recepcion_automatica_compra_directa' => true,
                'despacho_automatico_pos' => true,
            ]
        );

        return view('ConfiguracionOperativa.edit', compact('configuracion', 'tienda'));
    }

    public function update(ConfiguracionOperativaRequest $request): RedirectResponse
    {
        $tienda = $this->tiendaActual();
        $datos = $request->validated();

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $tienda, $datos) {
            // Opening tables and changing the company mode share the same branch locks.
            $sucursales = TiendasModel::where('id_empresa', $tienda->id_empresa)
                ->orderBy('id_tienda')->lockForUpdate()->get();
            if ($datos['modo_ventas'] !== 'RESTAURANTE' && \App\Models\RestauranteMesa::whereIn('id_tienda', $sucursales->modelKeys())
                ->whereNotNull('cuenta_abierta_id')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['modo_ventas' => 'Cierra las cuentas de las mesas antes de cambiar de modalidad.']);
            }

            ConfiguracionOperativa::query()->updateOrCreate(
                ['id_empresa' => $tienda->id_empresa],
                [
                    'modo_compras' => $datos['modo_compras'],
                    'igtf_activo' => $request->has('igtf_activo') ? $request->boolean('igtf_activo') : ConfiguracionOperativa::paraEmpresa($tienda->id_empresa)->igtf_activo,
                    'igtf_porcentaje' => $datos['igtf_porcentaje'] ?? ConfiguracionOperativa::paraEmpresa($tienda->id_empresa)->igtf_porcentaje ?? 3,
                    'modo_ventas' => $datos['modo_ventas'],
                    'usar_aprobaciones' => $request->boolean('usar_aprobaciones'),
                    'recepcion_automatica_compra_directa' => $request->boolean('recepcion_automatica_compra_directa'),
                    'despacho_automatico_pos' => $request->boolean('despacho_automatico_pos'),
                ]
            );
        });
        return back()->withSuccess('La configuración operativa se actualizó correctamente.');
    }

    private function tiendaActual(): TiendasModel
    {
        $idTienda = (int) session('tienda_actual');
        abort_if($idTienda <= 0, 409, 'Debe seleccionar una tienda antes de continuar.');

        return TiendasModel::query()->findOrFail($idTienda);
    }
}
