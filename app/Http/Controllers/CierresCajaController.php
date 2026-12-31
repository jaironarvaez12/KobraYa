<?php

namespace App\Http\Controllers;

use App\Models\CajasModel;
use App\Models\Historial_CajasModel;
use App\Services\ControlCajas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CierresCajaController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate(['revision' => ['nullable', 'in:PENDIENTE,REVISADA,CUADRADA'], 'id_caja' => ['nullable', 'integer'],
            'desde' => ['nullable', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde']]);
        $consulta = Historial_CajasModel::with('caja')->whereHas('caja', fn ($q) => $q->where('id_tienda', session('tienda_actual')))->where('estatus', 'CERRADA');
        $pendientes = (clone $consulta)->where('revision_cierre', 'PENDIENTE')->count();
        if (!empty($filtros['revision'])) $consulta->where('revision_cierre', $filtros['revision']);
        if (!empty($filtros['id_caja'])) $consulta->where('id_caja', $filtros['id_caja']);
        if (!empty($filtros['desde'])) $consulta->where('cerrada_en', '>=', \Carbon\CarbonImmutable::parse($filtros['desde'], 'America/Caracas')->setTimezone(config('app.timezone')));
        if (!empty($filtros['hasta'])) $consulta->where('cerrada_en', '<', \Carbon\CarbonImmutable::parse($filtros['hasta'], 'America/Caracas')->addDay()->setTimezone(config('app.timezone')));
        $cierres = $consulta->latest('id_historial_caja')->paginate(20)->withQueryString();
        $cajas = CajasModel::where('id_tienda', session('tienda_actual'))->orderBy('nombre_caja')->get();
        return view('CierresCaja.index', compact('cierres', 'pendientes', 'cajas'));
    }

    public function show(Historial_CajasModel $historialCaja, ControlCajas $control)
    {
        $this->autorizar($historialCaja);
        $resumen = collect($historialCaja->resumen_cierre ?? []);
        $personas = DB::table('users')->whereIn('id', array_filter([$historialCaja->creado_por, $historialCaja->cerrada_por, $historialCaja->revisada_por]))->pluck('name', 'id');
        return view('CierresCaja.show', ['cierre' => $historialCaja, ...compact('resumen', 'personas')]);
    }

    public function revisar(Request $request, Historial_CajasModel $historialCaja)
    {
        $this->autorizar($historialCaja);
        $datos = $request->validate(['nota_revision' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($historialCaja, $request, $datos) {
            $cierre = Historial_CajasModel::lockForUpdate()->findOrFail($historialCaja->getKey());
            abort_unless($cierre->revision_cierre === 'PENDIENTE', 409, 'Este cierre no tiene una revisión pendiente.');
            $cierre->forceFill(['revision_cierre' => 'REVISADA', 'nota_revision' => $datos['nota_revision'], 'revisada_por' => $request->user()->id, 'revisada_en' => now()])->save();
        });
        return back()->withSuccess('Revisión registrada. Las diferencias originales se conservan.');
    }

    private function autorizar(Historial_CajasModel $cierre): void
    {
        abort_unless((int) $cierre->caja?->id_tienda === (int) session('tienda_actual') && $cierre->estatus === 'CERRADA', 404);
    }
}
