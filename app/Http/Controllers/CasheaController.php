<?php

namespace App\Http\Controllers;

use App\Models\{CuentaBancaria, IntegracionCashea, OperacionCashea};
use App\Services\Cashea\PreparacionCashea;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CasheaController extends Controller
{
    public function index(Request $request)
    {
        $datos = $request->validate(['ambiente' => ['nullable', Rule::in(['PRUEBAS', 'PRODUCCION'])]]);
        $ambiente = $datos['ambiente'] ?? 'PRUEBAS';
        $integracion = IntegracionCashea::firstOrNew(['id_tienda' => (int) session('tienda_actual'), 'ambiente' => $ambiente], ['id_empresa' => (int) session('empresa_actual')]);
        $cuentas = CuentaBancaria::where('id_tienda', session('tienda_actual'))->where('id_empresa', session('empresa_actual'))->where('activa', true)->orderBy('nombre')->get();
        $operaciones = OperacionCashea::where('id_tienda', session('tienda_actual'))->where('simulada', true)->latest('id')->paginate(10)->withQueryString();
        $preparacion = $integracion->preparacion();
        return view('cashea.index', compact('integracion', 'cuentas', 'operaciones', 'ambiente', 'preparacion'));
    }

    public function update(Request $request, PreparacionCashea $gestion)
    {
        $datos = $request->validate([
            'ambiente' => ['required', Rule::in(['PRUEBAS', 'PRODUCCION'])],
            'afiliacion_confirmada' => ['required', 'boolean'],
            'comercio_id' => ['nullable', 'string', 'max:150'], 'sucursal_id' => ['nullable', 'string', 'max:150'],
            'punto_venta_id' => ['nullable', 'string', 'max:150'],
            'api_key' => ['nullable', 'string', 'max:4096', Rule::prohibitedIf($request->boolean('eliminar_credencial'))],
            'eliminar_credencial' => ['nullable', 'boolean'],
            'cuenta_liquidacion_id' => ['nullable', 'integer', Rule::exists('cuentas_bancarias', 'id')->where(fn($q) => $q->where('id_tienda', session('tienda_actual'))->where('id_empresa', session('empresa_actual'))->where('activa', true))],
        ]);
        $gestion->guardar((int) session('tienda_actual'), $datos, $request->user()->id);
        return redirect()->route('cashea.index', ['ambiente' => $datos['ambiente']])->withSuccess('Datos de Cashea guardados. La conexión real continúa pendiente de implementación y validación.');
    }

    public function simular(Request $request, PreparacionCashea $gestion)
    {
        $gestion->simular((int) session('tienda_actual'), $request->only(['clave_idempotencia', 'monto_total', 'monto_inicial']), $request->user()->id);
        return redirect()->route('cashea.index')->withSuccess('Simulación local creada. No se realizó ningún cobro.');
    }

    public function resolver(Request $request, int $operacionCashea, PreparacionCashea $gestion)
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(['APROBADA', 'RECHAZADA', 'CANCELADA'])], 'version' => ['required', 'integer', 'min:1']]);
        $gestion->resolverSimulacion($operacionCashea, (int) session('tienda_actual'), $datos['estado'], (int) $datos['version'], $request->user()->id);
        return redirect()->route('cashea.index')->withSuccess('Resultado simulado guardado. No se modificaron ventas ni saldos.');
    }
}
