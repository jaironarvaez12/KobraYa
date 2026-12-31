<?php

namespace App\Http\Controllers;

use App\Models\{AlmacenesModel, ClientesModel, ConfiguracionOperativa, RestauranteMesa, TiendasModel, VentaEnEspera};
use App\Services\GestionRestaurante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RestauranteController extends Controller
{
    public function index()
    {
        $tienda = $this->tienda();
        $habilitado = ConfiguracionOperativa::paraEmpresa((int) $tienda->id_empresa)->modo_ventas === 'RESTAURANTE';
        $mesas = RestauranteMesa::where('id_tienda', $tienda->id_tienda)->with('cuenta.cliente')->orderBy('zona')->orderBy('nombre')->get();
        $clientes = ClientesModel::where('id_tienda', $tienda->id_tienda)->where('activo', 'SI')->orderBy('nombre_cliente')->get();
        $almacenes = AlmacenesModel::where('id_tienda', $tienda->id_tienda)->get();
        $historial = VentaEnEspera::where('id_tienda', $tienda->id_tienda)->whereNotNull('mesa_id')
            ->whereIn('estado', ['COMPLETADA', 'CANCELADA'])->latest('cerrada_at')->limit(12)->get();
        return view('Restaurante.index', compact('tienda', 'habilitado', 'mesas', 'clientes', 'almacenes', 'historial'));
    }

    public function store(Request $request)
    {
        $tienda = $this->tienda();
        $datos = $request->validate($this->reglasMesa((int) $tienda->id_tienda));
        RestauranteMesa::create([...$datos, 'id_tienda' => $tienda->id_tienda, 'activa' => true]);
        return back()->withSuccess('Mesa creada.');
    }

    public function activar()
    {
        $tienda = $this->tienda();
        DB::transaction(function () use ($tienda) {
            TiendasModel::where('id_empresa', $tienda->id_empresa)->orderBy('id_tienda')->lockForUpdate()->get();
            ConfiguracionOperativa::updateOrCreate(['id_empresa' => $tienda->id_empresa], ['modo_ventas' => 'RESTAURANTE']);
        });
        return redirect()->route('restaurante.index')->withSuccess('Mesas activadas. Pulsa «Abrir mesa» para comenzar un pedido. También puedes seguir vendiendo por mostrador.');
    }

    public function update(Request $request, RestauranteMesa $mesa)
    {
        $this->autorizarMesa($mesa);
        $datos = $request->validate([...$this->reglasMesa((int) $mesa->id_tienda, $mesa->id), 'activa' => ['required', 'boolean']]);
        DB::transaction(function () use ($mesa, $datos) {
            TiendasModel::whereKey($mesa->id_tienda)->lockForUpdate()->firstOrFail();
            $mesa = RestauranteMesa::whereKey($mesa->id)->lockForUpdate()->firstOrFail();
            if ($mesa->cuenta_abierta_id) throw ValidationException::withMessages(['mesa' => 'Cierra la cuenta antes de modificar esta mesa.']);
            $mesa->update($datos);
        });
        return back()->withSuccess('Datos de la mesa actualizados: nombre, zona, capacidad y disponibilidad.');
    }

    public function abrir(Request $request, RestauranteMesa $mesa, GestionRestaurante $gestion)
    {
        $this->autorizarMesa($mesa);
        $datos = $request->validate([
            'cliente_modo' => ['sometimes', Rule::in(['OCASIONAL', 'REGISTRADO', 'NUEVO'])],
            'cliente_nombre' => ['nullable', 'required_if:cliente_modo,NUEVO', 'string', 'max:120'],
            'id_cliente' => ['nullable', 'required_if:cliente_modo,REGISTRADO', 'integer', 'min:1'],
            'id_almacen' => ['required', 'integer'], 'comensales' => ['required', 'integer', 'min:1', 'max:999'],
            'nota_mesa' => ['nullable', 'string', 'max:1000'],
        ]);
        $cuenta = $gestion->abrir($mesa, $datos, (int) $request->user()->id);
        return redirect()->route('punto.index', ['cuenta_mesa' => $cuenta->id]);
    }

    public function guardar(Request $request, VentaEnEspera $ventaEnEspera, GestionRestaurante $gestion)
    {
        $this->autorizarCuenta($ventaEnEspera);
        $datos = $request->validate([
            ...$this->reglasCuenta(), 'version' => ['required', 'integer', 'min:1'],
            'articulos' => ['present', 'array', 'max:200'],
            'articulos.*.id_articulo' => ['required', 'integer'],
            'articulos.*.linea_id' => ['nullable', 'uuid', 'distinct'],
            'articulos.*.nota' => ['nullable', 'string', 'max:240'],
            'articulos.*.cantidad' => ['required', 'numeric', 'min:0.0001', 'max:99999'],
            'totales' => ['required', 'array'],
            'totales.impuesto_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'totales.descuento_tipo' => ['required', Rule::in(['fijo', 'porcentaje'])],
            'totales.descuento' => ['required', 'numeric', 'min:0'],
            'totales.envio' => ['required', 'numeric', 'min:0'],
        ]);
        $cuenta = $gestion->guardar($ventaEnEspera, $datos);
        return response()->json(['ok' => true, 'version' => $cuenta->version]);
    }

    public function cancelar(Request $request, VentaEnEspera $ventaEnEspera, GestionRestaurante $gestion)
    {
        $this->autorizarCuenta($ventaEnEspera);
        $datos = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $gestion->cancelar($ventaEnEspera, (int) $datos['version'], (int) $request->user()->id);
        return redirect()->route('restaurante.index')->withSuccess('Cuenta anulada y mesa liberada.');
    }

    private function reglasMesa(int $tienda, ?int $id = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:60', Rule::unique('restaurante_mesas')->where('id_tienda', $tienda)->ignore($id)],
            'zona' => ['required', 'string', 'max:60'], 'capacidad' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }
    private function reglasCuenta(): array
    {
        return ['id_cliente' => ['nullable', 'integer', 'min:0'], 'id_almacen' => ['required', 'integer'],
            'comensales' => ['required', 'integer', 'min:1', 'max:999'], 'nota_mesa' => ['nullable', 'string', 'max:1000']];
    }
    private function tienda(): TiendasModel
    {
        return TiendasModel::findOrFail((int) session('tienda_actual'));
    }
    private function autorizarMesa(RestauranteMesa $mesa): void
    {
        abort_unless((int) $mesa->id_tienda === (int) session('tienda_actual'), 404);
    }
    private function autorizarCuenta(VentaEnEspera $cuenta): void
    {
        abort_unless($cuenta->mesa_id && (int) $cuenta->id_tienda === (int) session('tienda_actual'), 404);
    }
}
