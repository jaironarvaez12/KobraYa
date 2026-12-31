<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ClientesModel;
use App\Models\AlmacenesModel;
use App\Models\ArticulosModel;
use App\Models\UnidadesModel;
use App\Models\Punto_VentaModel;
use App\Models\Punto_Venta_DetallesModel;
use App\Models\Punto_Venta_Detalles_PagosModel;
use App\Models\Metodos_PagosModel;
use App\Models\Stock_AlmacenesModel;
use App\Models\PresupuestosModel;
use App\Models\Presupuestos_DetallesModel;
use App\Models\Historial_CajasModel;
use App\Models\DespachoVenta;
use App\Models\MovimientoInventario;
use App\Models\TiendasModel;
use App\Models\VentaEnEspera;
use Illuminate\Validation\ValidationException;

use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\CompPedidosUpdateRequest;
use App\Http\Requests\PuntoVentaCreateRequest;
use App\Models\CajasModel;
use App\Services\GestionCartera;
use App\Services\PreciosCatalogo;
use App\Services\ProteccionReservasInventario;

class PuntoVentaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
public function index()
{
    $tiendaId  = session('tienda_actual');
    $esRestaurante = \App\Models\ConfiguracionOperativa::paraEmpresa((int) session('empresa_actual'))->esRestaurante();
    if ($esRestaurante && !request()->filled('cuenta_mesa') && request('modo') !== 'mostrador' && !session()->has('factura_id')) {
        return redirect()->route('restaurante.index');
    }
    $cuentaMesa = null;
    if (request()->filled('cuenta_mesa')) {
        request()->validate(['cuenta_mesa' => ['required', 'integer']]);
        $cuentaMesa = VentaEnEspera::whereKey(request()->integer('cuenta_mesa'))->where('id_tienda', $tiendaId)
            ->whereNotNull('mesa_id')->where('estado', 'PENDIENTE')->with('mesa')->firstOrFail();
        app(\App\Services\GestionRestaurante::class)->habilitado((int) $tiendaId);
        abort_unless((int) $cuentaMesa->mesa?->cuenta_abierta_id === $cuentaMesa->id, 409);
    }
    $hoy       = Carbon::today()->toDateString();

    // Datos base de la tienda actual
    $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->get();
    $clientes  = ClientesModel::where('id_tienda', $tiendaId)->where('activo', 'SI')->get();
    $articulos = ArticulosModel::where('id_tienda', $tiendaId)->where('activo', 'SI')->get();
    $metodos   = Metodos_PagosModel::where('id_tienda', $tiendaId)->where('activo', 'SI')->get();
    $cajas     = CajasModel::where('id_tienda', $tiendaId)->get();
    $ventasEnEspera = VentaEnEspera::query()
        ->with(['cliente', 'usuario'])
        ->where('id_tienda', $tiendaId)
        ->where('estado', 'PENDIENTE')
        ->whereNull('mesa_id')
        ->latest()
        ->get();

    $consultaHistorial = Historial_CajasModel::join('cajas', 'cajas.id_caja', '=', 'historial_cajas.id_caja')
        ->where('cajas.id_tienda', $tiendaId)
        ->where('historial_cajas.estatus', 'ABIERTA')
        ->orderByDesc('historial_cajas.fecha_creacion')
        ->select('historial_cajas.*');
    $historialAbierto = (clone $consultaHistorial)->whereDate('historial_cajas.fecha_creacion', $hoy)->first();
    if (!$historialAbierto && app(\App\Services\ControlCajas::class)->pendientesCierre((int) $tiendaId)['total'] > 0) {
        // Resolver cuentas antiguas en el turno existente antes de exigir su cierre.
        $historialAbierto = $consultaHistorial->first();
    }
    if($historialAbierto!=null)
    {
        $ventas = Punto_VentaModel::VentasCaja( $historialAbierto->id_historial_caja);
    }
    else 
    {
      $ventas =null;  
    }
    // =============================
    // 🔹 Datos de la factura (si hay venta recién creada)
    // ==============================
    $factura          = null;
    $facturaArticulos = collect();
    $facturaPagos     = collect();

    if (session()->has('factura_id')) {
        $facturaId = session('factura_id');

        $datosTicket = app(\App\Services\ComprobantesVenta::class)->venta((int) $facturaId, (int) $tiendaId);
        $factura = $datosTicket['factura'];
        $facturaArticulos = $datosTicket['facturaArticulos'];
        $facturaPagos = $datosTicket['facturaPagos'];
            
    }

    return view('PuntoVenta.PuntoVentaprueba', compact(
        'clientes',
        'almacenes',
        'articulos',
        'metodos',
        'cajas',
        'historialAbierto',
        // 👇 añadimos estas tres variables para el modal de factura
        'factura',
        'facturaArticulos',
        'facturaPagos',
        'ventas',
        'ventasEnEspera', 'cuentaMesa', 'esRestaurante'
    ));
}

public function metodosCobro()
{
    $metodos = Metodos_PagosModel::where('id_tienda', session('tienda_actual'))->where('activo', 'SI')->get();
    $config = \App\Models\ConfiguracionOperativa::paraEmpresa((int) session('empresa_actual'));
    return response()->json(['html' => view('PuntoVenta._metodos-cobro', compact('metodos'))->render(),
        'igtf' => $config->igtf_activo ? (float) $config->igtf_porcentaje : 0]);
}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PuntoVentaCreateRequest $request, PreciosCatalogo $precios)
    {
        $request->validate([
            'datos_cliente' => ['required', 'integer'],
            'datos_almacen' => ['required', 'integer'],
            'id_caja' => ['required', 'integer'],
            'id_historial_caja' => ['required', 'integer'],
            'datos_venta' => ['required', 'json'],
            'datos_totales' => ['required', 'json'],
            'datos_pagados' => ['required', 'json'],
            'datos_pagos' => ['required', 'json'],
            'venta_espera_id' => ['nullable', 'integer'],
            'mesa_version' => ['nullable', 'integer', 'min:1'],
            'venta_credito' => ['nullable', 'boolean'],
            'dias_credito' => ['nullable', 'integer', 'min:0', 'max:3650'],
        ]);

        $totales = json_decode($request->string('datos_totales')->toString());
        $articulos = json_decode($request->string('datos_venta')->toString());
        $pagosOriginales = json_decode($request->string('datos_pagos')->toString());
        if (!is_array($pagosOriginales)) throw ValidationException::withMessages(['datos_pagos' => 'Los pagos no tienen un formato válido.']);
        $metodos = collect($pagosOriginales);

        if (! is_array($articulos) || empty($articulos)) {
            throw ValidationException::withMessages(['datos_venta' => 'Agregue al menos un producto a la venta.']);
        }
        if (! is_array($totales) || empty($totales)) {
            throw ValidationException::withMessages(['datos_totales' => 'No se pudieron validar los totales de la venta.']);
        }
        $tiendaId = (int) session('tienda_actual');
        $tienda = TiendasModel::findOrFail($tiendaId);
        $mesaSinCliente = $request->integer('datos_cliente') === 0 && $request->filled('venta_espera_id')
            && VentaEnEspera::whereKey($request->integer('venta_espera_id'))->where('id_tienda', $tiendaId)
                ->whereNotNull('mesa_id')->whereNull('id_cliente')->where('estado', 'PENDIENTE')->exists();
        abort_unless($mesaSinCliente || ClientesModel::where('id_cliente', $request->integer('datos_cliente'))->where('id_tienda', $tiendaId)->exists(), 422);
        if ($mesaSinCliente && $request->boolean('venta_credito')) {
            throw ValidationException::withMessages(['datos_cliente' => 'Selecciona un cliente registrado antes de vender a crédito.']);
        }
        abort_unless(AlmacenesModel::where('id_almacen', $request->integer('datos_almacen'))->where('id_tienda', $tiendaId)->exists(), 422);
        $articuloIds = collect($articulos)->pluck('id_articulo')->map(fn ($id) => (int) $id)->unique();
        abort_unless(ArticulosModel::where('id_tienda', $tiendaId)->whereIn('id_articulo', $articuloIds)->count() === $articuloIds->count(), 422);
        $catalogo = ArticulosModel::where('id_tienda', $tiendaId)->whereIn('id_articulo', $articuloIds)->get()->keyBy('id_articulo');
        $monedaOperacion = $precios->principal($tiendaId);
        $factor = $precios->paraOperacion($tiendaId, $monedaOperacion);
        $subtotalServidor = 0;
        foreach ($articulos as $articulo) {
            $cantidad = round((float) ($articulo->cantidad ?? 0), 4);
            if ($cantidad <= 0) {
                throw ValidationException::withMessages(['datos_venta' => 'Las cantidades deben ser mayores que cero.']);
            }
            $precioBase = (float) $catalogo->get((int) $articulo->id_articulo)->precio;
            $precio = round($precioBase * $factor, 2);
            if ($factor !== 1.0 && $precioBase > 0 && $precio === 0.0) {
                throw ValidationException::withMessages(['datos_venta' => 'Un producto queda por debajo del mínimo de 0,01 en esta moneda. Revisa su precio base antes de cobrar.']);
            }
            $articulo->precio = $precio;
            $articulo->total = round($precio * $cantidad, 2);
            $subtotalServidor += $articulo->total;
        }
        $subtotalServidor = round($subtotalServidor, 2);
        $descuento = round((float) ($totales[0]->descuento ?? 0), 2);
        $impuesto = round((float) ($totales[0]->impuesto ?? 0), 2);
        $envio = round((float) ($totales[0]->envio ?? 0), 2);
        if ($descuento < 0 || $descuento > $subtotalServidor || $impuesto < 0 || $envio < 0) {
            throw ValidationException::withMessages(['datos_totales' => 'Los totales de la venta no son válidos.']);
        }
        $totalVenta = round($subtotalServidor - $descuento + $impuesto + $envio, 2);
        if (abs($totalVenta - round((float) ($totales[0]->total ?? 0), 2)) > 0.02) {
            throw ValidationException::withMessages(['datos_totales' => 'Los totales cambiaron. Actualice el carrito e intente de nuevo.']);
        }
        $igtf = app(\App\Services\ImpuestoIgtf::class)->pagos($tiendaId, $metodos, $totalVenta);
        $metodos = $igtf['pagos'];
        $totalVenta = round($totalVenta + $igtf['monto'], 2);
        $totalPagado = round((float) $metodos->sum(fn ($pago) => (float) $pago->cantidad), 2);
        $efectivoPagado = $metodos->sum(function ($pago) use ($tiendaId) {
            $metodo = Metodos_PagosModel::where('id_tienda', $tiendaId)->find($pago->id_metodo);
            return app(\App\Services\GestionBancos::class)->tipo($metodo) === 'EFECTIVO' ? (float) $pago->cantidad : 0;
        });
        if (round(max(0, $totalPagado - $totalVenta), 2) > round($efectivoPagado, 2)) {
            throw ValidationException::withMessages(['datos_pagos' => 'El cambio debe salir del efectivo recibido. Ajusta el monto de los pagos bancarios al importe cobrado.']);
        }
        $ventaCredito = $request->boolean('venta_credito');
        if ($totalVenta <= 0 || (! $ventaCredito && $totalPagado < $totalVenta)) {
            throw ValidationException::withMessages(['datos_pagos' => 'Complete el pago o guarde la venta en espera para atender al siguiente cliente.']);
        }
        if ($totalPagado > $totalVenta && $ventaCredito) {
            throw ValidationException::withMessages(['datos_pagos' => 'Una venta a crédito no puede registrar un abono superior al total.']);
        }
        $metodoIds = $metodos->pluck('id_metodo')->map(fn ($id) => (int) $id)->unique();
        abort_unless($metodoIds->isEmpty() || Metodos_PagosModel::where('id_tienda', $tiendaId)->whereIn('id_metodo', $metodoIds)->count() === $metodoIds->count(), 422);
        if ($request->filled('venta_espera_id')) {
            abort_unless(VentaEnEspera::whereKey($request->integer('venta_espera_id'))->where('id_tienda', $tiendaId)->where('estado', 'PENDIENTE')->exists(), 422);
        }
        $fechaActual = now();
        $idVenta = DB::transaction(function () use ($request, $articulos, $metodos, $subtotalServidor, $descuento, $impuesto, $envio, $totalPagado, $totalVenta, $igtf, $ventaCredito, $tienda, $fechaActual, $precios, $monedaOperacion, $factor, $pagosOriginales) {
            DB::table('tiendas')->where('id_tienda', $tienda->id_tienda)->lockForUpdate()->first();
            $cuentaEspera = null;
            if ($request->filled('venta_espera_id')) {
                $cuentaEspera = VentaEnEspera::whereKey($request->integer('venta_espera_id'))
                    ->where('id_tienda', $tienda->id_tienda)->firstOrFail();
                if ($cuentaEspera->mesa_id) {
                    $cuentaEspera = app(\App\Services\GestionRestaurante::class)->prepararCobro(
                        $cuentaEspera, $articulos, $request->integer('mesa_version'),
                        $request->integer('datos_cliente'), $request->integer('datos_almacen')
                    );
                    if ($cuentaEspera->moneda_mesa !== $monedaOperacion
                        || abs((float) ($cuentaEspera->totales['total'] ?? 0) - ($totalVenta - $igtf['monto'])) > 0.02) {
                        throw ValidationException::withMessages(['mesa' => 'Guarda nuevamente la mesa para actualizar precios, moneda y totales antes de cobrar.']);
                    }
                } else {
                    $cuentaEspera = VentaEnEspera::whereKey($cuentaEspera->id)->lockForUpdate()->firstOrFail();
                    if ($cuentaEspera->estado !== 'PENDIENTE') throw ValidationException::withMessages(['venta_espera_id' => 'Esta venta ya fue procesada.']);
                }
            }
            if ($monedaOperacion !== $precios->principal($tienda->id_tienda)
                || $factor !== $precios->paraOperacion($tienda->id_tienda, $monedaOperacion)) {
                throw ValidationException::withMessages(['datos_totales' => 'La moneda o la tasa cambió. Actualiza el carrito antes de cobrar.']);
            }
            $verificacionIgtf = app(\App\Services\ImpuestoIgtf::class)->pagos((int) $tienda->id_tienda, $pagosOriginales, round($totalVenta - $igtf['monto'], 2));
            if ($verificacionIgtf['pagos']->toJson() !== $metodos->toJson()) throw ValidationException::withMessages(['datos_pagos' => 'La configuración de cobro cambió. Actualiza antes de cobrar.']);
            $historial = Historial_CajasModel::query()->lockForUpdate()
                ->where('id_historial_caja', $request->integer('id_historial_caja'))
                ->where('id_caja', $request->integer('id_caja'))
                ->whereHas('caja', fn ($query) => $query->where('id_tienda', $tienda->id_tienda))
                ->where('estatus', 'ABIERTA')
                ->first();
            if (! $historial) {
                throw ValidationException::withMessages(['id_caja' => 'Debe abrir una caja válida antes de cobrar.']);
            }

            $clienteVenta = $request->integer('datos_cliente');
            if ($clienteVenta === 0) {
                abort_unless($cuentaEspera?->mesa_id && $cuentaEspera->id_cliente === null, 422);
                $clienteVenta = app(\App\Services\GestionRestaurante::class)->clienteMostrador((int) $tienda->id_tienda, (int) Auth::id())->id_cliente;
            }
            $clienteVigente = ClientesModel::where('id_tienda', $tienda->id_tienda)->where('activo', 'SI')
                ->whereKey($clienteVenta)->lockForUpdate()->first();
            if (!$clienteVigente) {
                throw ValidationException::withMessages(['datos_cliente' => 'El cliente ya no está disponible en esta sucursal. Selecciónalo nuevamente antes de cobrar.']);
            }
            $ultimaVenta = Punto_VentaModel::where('id_tienda', $tienda->id_tienda)->orderByDesc('id_venta')->lockForUpdate()->first();
            $secuencia = $ultimaVenta && Carbon::parse($ultimaVenta->fecha_creacion)->year === (int) now()->year
                ? ((int) $ultimaVenta->codigo + 1) : 1;
            $idVenta = ((int) Punto_VentaModel::max('id_venta')) + 1;
            $codigoVenta = sprintf('VENT%dA%06d', now()->year, $secuencia);

            Punto_VentaModel::create([
                'id_venta' => $idVenta, 'id_tienda' => $tienda->id_tienda,
                'id_cliente' => $clienteVenta, 'id_almacen' => $request->integer('datos_almacen'),
                'cliente_ocasional' => $cuentaEspera?->mesa_id && $cuentaEspera->id_cliente === null ? $cuentaEspera->cliente_ocasional : null,
                'igtf_base' => $igtf['base'], 'igtf_porcentaje' => $igtf['porcentaje'], 'igtf_monto' => $igtf['monto'],
                'subtotal' => $subtotalServidor, 'descuento' => $descuento,
                'impuesto' => $impuesto, 'envio' => $envio,
                'total' => $totalVenta,
                'estado_pago' => $totalPagado >= $totalVenta ? 'PAGADO' : ($totalPagado > 0 ? 'PARCIAL' : 'NO PAGADO'),
                'total_pagado' => min($totalPagado, $totalVenta),
                'por_pagar' => max(0, $totalVenta - $totalPagado),
                'cambio' => $ventaCredito ? 0 : max(0, $totalPagado - $totalVenta), 'estatus' => 'CERRADO',
                'creado_por' => Auth::id(), 'fecha_creacion' => $fechaActual,
                'id_serie' => 'A', 'codigo' => $secuencia, 'codigo_venta' => $codigoVenta,
                'id_caja' => $historial->id_caja, 'id_historial_caja' => $historial->id_historial_caja,
            ]);

            $despacho = null;
            $datosDespacho = [
                'id_empresa' => $tienda->id_empresa, 'id_tienda' => $tienda->id_tienda,
                'id_venta' => $idVenta, 'id_almacen' => $request->integer('datos_almacen'),
                'codigo' => sprintf('DSP-%d-%06d', now()->year, $idVenta),
                'estado' => 'PROCESADO', 'fecha_despacho' => $fechaActual, 'creado_por' => Auth::id(),
            ];

            foreach ($articulos as $articulo) {
                $cantidad = round((float) $articulo->cantidad, 4);
                if ($cantidad <= 0) {
                    throw ValidationException::withMessages(['datos_venta' => 'Las cantidades deben ser mayores que cero.']);
                }
                $idDetalleVenta = ((int) Punto_Venta_DetallesModel::max('id_venta_detalles')) + 1;
                Punto_Venta_DetallesModel::create([
                    'id_venta_detalles' => $idDetalleVenta, 'id_venta' => $idVenta,
                    'id_articulo' => $articulo->id_articulo, 'precio' => $articulo->precio,
                    'cantidad' => $cantidad, 'total' => $articulo->total,
                    'creado_por' => Auth::id(), 'fecha_creacion' => $fechaActual,
                ]);

                if (ArticulosModel::where('id_tienda', $tienda->id_tienda)->whereKey($articulo->id_articulo)->value('tipo_articulo') === 'COMPUESTO') {
                    app(\App\Services\ProductosCompuestos::class)->descontar((int) $tienda->id_tienda, $request->integer('datos_almacen'), (int) $articulo->id_articulo, $cantidad, 'POS', $idVenta, $idDetalleVenta, (int) Auth::id());
                    $despacho ??= DespachoVenta::create($datosDespacho);
                    $despacho->detalles()->create(['id_articulo' => $articulo->id_articulo, 'cantidad' => $cantidad]);
                    continue;
                }
                if (ArticulosModel::where('id_tienda', $tienda->id_tienda)->whereKey($articulo->id_articulo)
                    ->value('tipo_articulo') === 'SERVICIO') {
                    continue;
                }
                $stock = DB::table('stock_almacenes')->where('id_articulo', $articulo->id_articulo)
                    ->where('id_almacen', $request->integer('datos_almacen'))->lockForUpdate()->first();
                $anterior = round((float) ($stock->stock_actual ?? 0), 4);
                if ($cantidad > $anterior && ! Auth::user()->can('vender_stock')) {
                    throw ValidationException::withMessages(['datos_venta' => 'No hay stock suficiente para uno de los productos.']);
                }
                $nuevo = $anterior - $cantidad;
                app(ProteccionReservasInventario::class)->validarSaldo(
                    $tienda->id_tienda, $request->integer('datos_almacen'), $articulo->id_articulo, $nuevo, 'datos_venta'
                );
                DB::table('stock_almacenes')->updateOrInsert(
                    ['id_almacen' => $request->integer('datos_almacen'), 'id_articulo' => $articulo->id_articulo],
                    ['stock_actual' => $nuevo, 'fecha_creacion' => $fechaActual, 'creado_por' => Auth::id(), 'created_at' => $fechaActual, 'updated_at' => $fechaActual]
                );
                $despacho ??= DespachoVenta::create($datosDespacho);
                $detalleDespacho = $despacho->detalles()->create(['id_articulo' => $articulo->id_articulo, 'cantidad' => $cantidad]);
                MovimientoInventario::create([
                    'id_empresa' => $tienda->id_empresa, 'id_tienda' => $tienda->id_tienda,
                    'id_almacen' => $request->integer('datos_almacen'), 'id_articulo' => $articulo->id_articulo,
                    'tipo' => 'DESPACHO_VENTA', 'direccion' => 'SALIDA', 'cantidad' => $cantidad,
                    'stock_anterior' => $anterior, 'stock_nuevo' => $nuevo,
                    'origen_tipo' => 'DESPACHO_VENTA', 'origen_id' => $despacho->id,
                    'origen_detalle_id' => $detalleDespacho->id,
                    'descripcion' => 'Despacho automático de la venta '.$codigoVenta,
                    'creado_por' => Auth::id(),
                ]);
            }

            foreach ($metodos as $metodo) {
                $idPago = ((int) Punto_Venta_Detalles_PagosModel::max('id_venta_detalles_pagos')) + 1;
                Punto_Venta_Detalles_PagosModel::create([
                    'id_venta_detalles_pagos' => $idPago, 'id_venta' => $idVenta,
                    'id_metodo' => $metodo->id_metodo, 'cantidad' => $metodo->cantidad,
                    'igtf_base' => $metodo->igtf_base, 'igtf_porcentaje' => $metodo->igtf_porcentaje, 'igtf_monto' => $metodo->igtf_monto,
                    'creado_por' => Auth::id(), 'fecha_creacion' => $fechaActual,
                ]);
            }

            if ($cuentaEspera) {
                if ($cuentaEspera->mesa_id) app(\App\Services\GestionRestaurante::class)->completar($cuentaEspera, $idVenta);
                else $cuentaEspera->update(['estado' => 'COMPLETADA']);
            }

            if ($ventaCredito && $totalPagado < $totalVenta) {
                $cliente = ClientesModel::where('id_tienda', $tienda->id_tienda)
                    ->findOrFail($clienteVenta);
                $diasCredito = $request->filled('dias_credito') ? $request->integer('dias_credito') : (int) ($cliente->dias ?? 0);
                app(GestionCartera::class)->sincronizar((int) $tienda->id_empresa, (int) $tienda->id_tienda, (int) Auth::id());
                \App\Models\CuentaCobrar::query()
                    ->where('id_tienda', $tienda->id_tienda)->where('origen_tipo', 'VENTA')->where('origen_id', $idVenta)
                    ->update(['fecha_vencimiento' => $fechaActual->copy()->addDays($diasCredito)->toDateString()]);
            }

            return $idVenta;
        }, 3);

        return redirect()->route('punto.index')->with('factura_id', $idVenta)
            ->withSuccess($ventaCredito && $totalPagado < $totalVenta
                ? 'Venta a crédito registrada, inventario despachado y saldo enviado a cuentas por cobrar.'
                : 'Venta cobrada y despacho de inventario registrado.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
    public function GenerarVenta(Request $request,string $IdPresupuesto)
    {
       

        $presupuesto= PresupuestosModel::Presupuesto($IdPresupuesto);
        $articulos= Presupuestos_DetallesModel::Articulos($IdPresupuesto);
       
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        $tiendaId = session('tienda_actual');
        $IdVenta= Punto_VentaModel::max('id_venta')+1;
        $anioActual = Carbon::now()->year;
        try
        { 
           
            DB::transaction(function () use ($FechaActual,$IdVenta,$tiendaId ,$articulos,$presupuesto,$IdPresupuesto,$anioActual)
            {

                               // Traer el último registro (puedes filtrar también por tienda/almacén si tu numeración es por tienda)
                $ultimaVenta = Punto_VentaModel::where('id_tienda', $tiendaId)
                                ->orderByDesc('id_venta')
                                ->first();
                $secuencia = 0;

                if ($ultimaVenta) {
                    // Año del último (toma fecha_creacion; si no, created_at)
                   $anioUltimo = Carbon::parse($ultimaVenta->fecha_creacion)->year;  


                    if ($anioUltimo == $anioActual) {
               
                        $secuencia = $ultimaVenta->codigo + 1;

                    } else {
                        $secuencia = 1; // nuevo año -> reinicia
                      
                    }
                }
              
                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                 $codigoVenta = 'VENT' . $anioActual . $presupuesto->id_serie. $secuencia;
               
                $estatus = 'PROCESADO';  
                PresupuestosModel::where('id_presupuesto', '=', $IdPresupuesto)
                ->update(['estatus'=>$estatus]); 
                    Punto_VentaModel::create([
                    'id_venta' =>    $IdVenta,
                    'id_tienda' =>    $tiendaId,
                    'id_cliente' => $presupuesto->id_cliente,
                    'id_almacen' => $presupuesto->id_almacen,
                    'subtotal' => $presupuesto->total,
                    'descuento' => $presupuesto->descuento,
                    'impuesto' => $presupuesto->impuesto,
                    'envio' => $presupuesto->envio,
                    'total' => $presupuesto->total,
                    'estado_pago' => 'PAGADO',
                    'total_pagado' => $presupuesto->total,
                    'por_pagar' => 0,
                    'estatus' => 'EN PROCESO',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'id_serie' => $presupuesto->id_serie,
                    'codigo_venta'=>  $codigoVenta,
                    'codigo'=>  $secuencia
            
                
                  
                ]);
                foreach($articulos as $articulo)
                {

                    $IdVenta_Detalle= Punto_Venta_DetallesModel::max('id_venta_detalles')+1;

                    Punto_Venta_DetallesModel::create([
                        'id_venta_detalles' =>  $IdVenta_Detalle,
                        'id_venta' =>  $IdVenta,
                        'id_articulo' =>  $articulo->id_articulo,
                        'precio' =>  $articulo->precio,
                        'cantidad' =>  $articulo->cantidad,
                        'total' =>  $articulo->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);

                    //  $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                    //     Inve_MovimientosModel::create([
                    //         'id_movimiento' => $IdMovimiento, 
                    //         'id_articulo'   => $articulo->id_articulo,
                    //         'cantidad'      =>  $articulo->cantidad,     
                    //         'id_almacen'    => $presupuesto->id_almacen,
                    //         'origen'        => $IdVenta,
                    //         'tipo'          => 'VENT',
                    //         'entrada'       =>  0,
                    //         'salida'        => $articulo->cantidad,
                    //         'fecha'         => $FechaActual,
                    //         'estatus'       => 'PROCESADO',
                    //     ]);



                    // $stock = Stock_AlmacenesModel::where([
                    //     ['id_articulo', '=', $articulo->id_articulo],
                    //     ['id_almacen', '=', $presupuesto->id_almacen],
                      
                    // ])->value('stock_actual');

                    // if ($articulo->cantidad > $stock || $stock == 0 ||$articulo->cantidad <0)
                    // {
                    //     // Si el stock es menor, muestra una excepción para que se detenga 
                    //     throw new \Exception('NO SE PUEDE CREAR LA VENTA . EL STOCK DEL ARTICULO: ' .$articulo->id_articulo . ' ES MENOR AL DESPACHAR.');
                    // }
                    // else
                    // {
                    //     $cantidad= $articulo->cantidad;

                    //     Stock_AlmacenesModel::where('id_articulo', '=', $articulo->id_articulo)
                    //         ->where('id_almacen', '=', $presupuesto->id_almacen)
                    //         ->update(['stock_actual' => ($stock - $cantidad)]);
                    // }

                }
            
                    $IdVenta_Detalle_Pago= Punto_Venta_Detalles_PagosModel::max('id_venta_detalles_pagos')+1;

                    Punto_Venta_Detalles_PagosModel::create([
                        'id_venta_detalles_pagos' =>  $IdVenta_Detalle_Pago,
                        'id_venta' =>  $IdVenta,
                        'id_metodo' =>  $presupuesto->id_metodo,
                        'cantidad' =>  $presupuesto->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                

            });
            return redirect("pedidos")->withSuccess('La Venta Ha sido Creada Exitosamente');
        }
        catch(\Exception $ex)
        {
            return redirect()->back()->withError('Ha Ocurrido Un Error Al Generar la venta'.$ex->getMessage())->withInput();
            }
      
    }
}
