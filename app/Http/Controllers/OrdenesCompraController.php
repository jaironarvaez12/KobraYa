<?php

namespace App\Http\Controllers;

use App\Actions\Inventario\ConfirmarRecepcionCompra;
use App\Http\Requests\OrdenCompraCreateRequest;
use App\Models\AlmacenesModel;
use App\Models\ArticulosModel;
use App\Models\ConfiguracionOperativa;
use App\Models\CompPedidosModel;
use App\Models\Moneda;
use App\Models\OrdenCompra;
use App\Models\ProveedoresModel;
use App\Models\RecepcionCompra;
use App\Models\SolicitudCompra;
use App\Models\TiendasModel;
use App\Services\GeneradorCodigoDocumento;
use App\Services\PreciosCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrdenesCompraController extends Controller
{
    public function index(): View
    {
        $idTienda = $this->idTiendaActual();
        $ordenes = OrdenCompra::query()
            ->with(['proveedor', 'almacen', 'recepciones' => fn ($query) => $query->where('estado', 'BORRADOR')->latest('id_recepcion_compra')])
            ->where('id_tienda', $idTienda)
            ->latest('id_orden_compra')
            ->get();

        $comprasAnteriores = CompPedidosModel::Pedidos($idTienda);
        $idsCompras = $comprasAnteriores->keyBy('id_pedido');
        $facturas = DB::table('facturas as f')
            ->leftJoin('proveedores as p', fn ($join) => $join->on('p.id_proveedor', '=', 'f.id_cliente')->on('p.id_tienda', '=', 'f.id_tienda'))
            ->leftJoin('almacenes as a', fn ($join) => $join->on('a.id_almacen', '=', 'f.id_almacen')->on('a.id_tienda', '=', 'f.id_tienda'))
            ->where('f.id_tienda', $idTienda)->where('f.tipo', 'COMP')
            ->select('f.id_factura', 'f.codigo_factura', 'f.origen', 'f.fecha_creacion', 'f.total', 'f.moneda_operacion', 'p.nombre_proveedor', 'a.nombre_almacen')
            ->latest('f.id_factura')->get();

        $facturasPorCompra = [];
        $facturasSinCompra = [];
        foreach ($facturas as $factura) {
            $origenes = array_filter(explode('-', (string) $factura->origen), fn ($id) => $idsCompras->has($id));
            if ($origenes === []) {
                $facturasSinCompra[] = $factura;
            }
            foreach ($origenes as $id) {
                $facturasPorCompra[$id] ??= $factura;
            }
        }

        $haySolicitudes = SolicitudCompra::where('id_tienda', $idTienda)->exists();

        return view('OrdenesCompra.index', compact('ordenes', 'comprasAnteriores', 'facturasPorCompra', 'facturasSinCompra', 'haySolicitudes'));
    }

    public function nueva(): RedirectResponse
    {
        $tienda = TiendasModel::findOrFail($this->idTiendaActual());
        $modo = ConfiguracionOperativa::paraEmpresa($tienda->id_empresa)->modo_compras;

        return redirect()->route($modo === 'DIRECTA' ? 'ordenes-compra.create' : 'solicitudes-compra.create');
    }

    public function create(PreciosCatalogo $precios): View|RedirectResponse
    {
        $idTienda = $this->idTiendaActual();
        $tienda = TiendasModel::findOrFail($idTienda);
        $configuracion = ConfiguracionOperativa::paraEmpresa($tienda->id_empresa);
        if ($configuracion->modo_compras !== 'DIRECTA') {
            return redirect()->route('solicitudes-compra.create');
        }

        $proveedores = ProveedoresModel::query()
            ->where('id_tienda', $idTienda)
            ->orderBy('nombre_proveedor')
            ->get();
        $almacenes = AlmacenesModel::query()
            ->where('id_tienda', $idTienda)
            ->orderBy('nombre_almacen')
            ->get();
        $articulos = ArticulosModel::query()
            ->where('id_tienda', $idTienda)
            ->orderBy('nombre_articulo')
            ->get();
        $monedas = Moneda::where('id_tienda', $idTienda)->where('activo', 'SI')
            ->orderByDesc('es_principal')->orderBy('abreviatura_moneda')->get();
        $monedaCatalogo = $precios->base($idTienda);
        $factoresCatalogo = $monedas->mapWithKeys(fn (Moneda $moneda) => [
            $moneda->abreviatura_moneda => $precios->factor($monedaCatalogo, $moneda->abreviatura_moneda),
        ]);
        $recepcionAutomatica = $configuracion->recepcion_automatica_compra_directa;

        return view('OrdenesCompra.create', compact(
            'proveedores',
            'almacenes',
            'articulos',
            'recepcionAutomatica',
            'monedas',
            'factoresCatalogo'
        ));
    }

    public function store(
        OrdenCompraCreateRequest $request,
        GeneradorCodigoDocumento $generadorCodigo,
        ConfirmarRecepcionCompra $confirmarRecepcion
    ): RedirectResponse {
        $datos = $request->validated();
        $idTienda = $this->idTiendaActual();
        $tienda = TiendasModel::query()->findOrFail($idTienda);
        abort_unless(
            Moneda::where('id_tienda', $idTienda)->where('activo', 'SI')
                ->where('abreviatura_moneda', strtoupper($datos['moneda']))->exists(),
            422,
            'La moneda seleccionada no está activa para esta tienda.'
        );

        $orden = DB::transaction(function () use (
            $datos,
            $idTienda,
            $tienda,
            $generadorCodigo,
            $confirmarRecepcion
        ) {
            $configuracion = ConfiguracionOperativa::paraEmpresa($tienda->id_empresa);
            if ($configuracion->modo_compras !== 'DIRECTA') {
                throw ValidationException::withMessages([
                    'tipo_compra' => 'La modalidad de la empresa es distinta. Abre Nueva compra para iniciar con la modalidad vigente.',
                ]);
            }

            $subtotal = 0.0;
            $impuesto = 0.0;
            $detallesCalculados = [];

            $articulos = ArticulosModel::query()
                ->where('id_tienda', $idTienda)
                ->whereIn('id_articulo', collect($datos['detalles'])->pluck('id_articulo'))
                ->get()
                ->keyBy('id_articulo');

            foreach ($datos['detalles'] as $detalle) {
                $articulo = $articulos->get((int) $detalle['id_articulo']);
                abort_unless($articulo, 422, 'Uno de los artículos no pertenece a la tienda actual.');

                $cantidad = round((float) $detalle['cantidad'], 4);
                $precio = round((float) $detalle['precio_unitario'], 4);
                $porcentaje = round((float) ($detalle['porcentaje_impuesto'] ?? 0), 4);
                $subtotalLinea = round($cantidad * $precio, 2);
                $impuestoLinea = round($subtotalLinea * ($porcentaje / 100), 2);
                $totalLinea = round($subtotalLinea + $impuestoLinea, 2);

                $subtotal += $subtotalLinea;
                $impuesto += $impuestoLinea;
                $detallesCalculados[] = [
                    'id_articulo' => $articulo->id_articulo,
                    'descripcion' => $articulo->nombre_articulo,
                    'cantidad' => $cantidad,
                    'cantidad_recibida' => 0,
                    'precio_unitario' => $precio,
                    'porcentaje_impuesto' => $porcentaje,
                    'subtotal' => $subtotalLinea,
                    'impuesto' => $impuestoLinea,
                    'total' => $totalLinea,
                ];
            }

            $descuento = round((float) ($datos['descuento'] ?? 0), 2);
            $envio = round((float) ($datos['envio'] ?? 0), 2);
            $total = round($subtotal - $descuento + $impuesto + $envio, 2);

            abort_if($total < 0, 422, 'El descuento no puede superar el importe de la orden.');

            $orden = OrdenCompra::query()->create([
                'id_empresa' => $tienda->id_empresa,
                'id_tienda' => $idTienda,
                'id_almacen' => $datos['id_almacen'],
                'id_proveedor' => $datos['id_proveedor'],
                'codigo' => $generadorCodigo->siguiente(
                    $tienda->id_empresa,
                    $idTienda,
                    'ORDEN_COMPRA',
                    'OC'
                ),
                'tipo_compra' => 'DIRECTA',
                'estado' => 'EMITIDA',
                'moneda' => strtoupper($datos['moneda']),
                'subtotal' => round($subtotal, 2),
                'descuento' => $descuento,
                'impuesto' => round($impuesto, 2),
                'envio' => $envio,
                'total' => $total,
                'observaciones' => $datos['observaciones'] ?? null,
                'fecha_emision' => now(),
                'creado_por' => Auth::id(),
            ]);

            $orden->detalles()->createMany($detallesCalculados);

            if ($configuracion->recepcion_automatica_compra_directa) {
                $recepcion = RecepcionCompra::query()->create([
                    'id_orden_compra' => $orden->id_orden_compra,
                    'id_empresa' => $orden->id_empresa,
                    'id_tienda' => $orden->id_tienda,
                    'id_almacen' => $orden->id_almacen,
                    'id_proveedor' => $orden->id_proveedor,
                    'codigo' => $generadorCodigo->siguiente(
                        $orden->id_empresa,
                        $orden->id_tienda,
                        'RECEPCION_COMPRA',
                        'REC'
                    ),
                    'estado' => 'BORRADOR',
                    'observaciones' => 'Recepción automática de compra directa.',
                    'creado_por' => Auth::id(),
                ]);

                $recepcion->detalles()->createMany(
                    $orden->detalles->map(fn ($detalle) => [
                        'id_orden_compra_detalle' => $detalle->id_orden_compra_detalle,
                        'id_articulo' => $detalle->id_articulo,
                        'cantidad' => $detalle->cantidad,
                    ])->all()
                );

                $confirmarRecepcion->ejecutar($recepcion, (int) Auth::id());
            }

            return $orden;
        });

        return redirect()
            ->route('ordenes-compra.show', $orden)
            ->withSuccess('La compra directa se registró correctamente.');
    }

    public function show(OrdenCompra $ordenCompra): View
    {
        $this->autorizarOrden($ordenCompra);
        $ordenCompra->load(['detalles.articulo', 'proveedor', 'almacen', 'recepciones']);

        return view('OrdenesCompra.show', compact('ordenCompra'));
    }

    private function idTiendaActual(): int
    {
        $idTienda = (int) session('tienda_actual');
        abort_if($idTienda <= 0, 409, 'Debe seleccionar una tienda antes de continuar.');

        return $idTienda;
    }

    private function autorizarOrden(OrdenCompra $ordenCompra): void
    {
        abort_unless($ordenCompra->id_tienda === $this->idTiendaActual(), 404);
    }
}
