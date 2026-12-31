<?php

namespace App\Http\Controllers;

use App\Models\FacturasModel;
use App\Models\CompPedidosModel;
use App\Models\CompPedidos_DetallesModel;
use App\Models\Facturas_DetallesModel;
use App\Models\Punto_Venta_DetallesModel;
use App\Models\Punto_Venta_Detalles_PagosModel;
use App\Models\Punto_VentaModel;
use App\Models\ClientesModel;
use App\Models\Metodos_PagosModel;
use App\Models\AlmacenesModel;
use App\Models\Inve_MovimientosModel;
use App\Models\Stock_AlmacenesModel;
use App\Models\Facturas_Detalles_PagosModel;
use App\Models\ProveedoresModel;
use App\Models\AlbaranesModel;
use App\Models\Albaranes_VentasModel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
class FacturasController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
         $tiendaId = session('tienda_actual');
     
        $clientes = ClientesModel::where('activo', '=','SI')->get();
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->get();
        return view('Facturas.FacturaVentasCreate',compact('almacenes','metodos','clientes'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $articulos= json_decode($request['datos_articulos']); 
        //dd($articulos);
        if($articulos  == NULL) //Valida que el arreglo de las herramientas no este vacio
        {
            return back()->withErrors(['datos_articulos'=> 'Para realizar un pedido debe seleccionar uno o varios articulos'])->withInput();
        }
        $totales= json_decode($request['datos_totales']); 
        $pagos= json_decode($request['datos_pagos']); 
     
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        //dd($FechaActual);
        $IdAlmacen=$request->id_almacen;
        $IdCliente=$request->id_cliente;
        $tiendaId = session('tienda_actual');
        $cobros = collect($pagos ?: [])->map(fn ($p) => (object) ['id_metodo' => $p->id_metodo ?? 0, 'cantidad' => $p->monto ?? 0]);
        $igtf = app(\App\Services\ImpuestoIgtf::class)->pagos((int) $tiendaId, $cobros, (float) $totales[0]->total);
        $pagos = $igtf['pagos']->map(function ($p) { $p->monto = $p->cantidad; return $p; });
        $totales[0]->total = round((float) $totales[0]->total + $igtf['monto'], 2);
        $anioActual = Carbon::now()->year;
        
        $IdVenta= Punto_VentaModel::max('id_venta')+1;
        try
        { 
            DB::transaction(function () use ($request, $FechaActual,$IdAlmacen,$IdVenta, $articulos,$tiendaId,$totales,$pagos,$igtf,$anioActual,$IdCliente )
            {
                // Traer el último registro (puedes filtrar también por tienda/almacén si tu numeración es por tienda)
                $ultimaVenta = FacturasModel::where('id_tienda', $tiendaId)
                                ->orderByDesc('id_factura')
                                ->first();
                                 
                $secuencia = 0;

                if ($ultimaVenta) {
                    // Año del último (toma fecha_creacion; si no, created_at)
                   $anioUltimo = Carbon::parse($ultimaVenta->fecha_creacion)->year;  
               

                    if ($anioUltimo == $anioActual) {
               
                        $secuencia = $ultimaVenta->id_factura + 1;

                    } else {
                        $secuencia = 1; // nuevo año -> reinicia
                      
                    }
                }
              //DD($secuencia);
             

                $IdFactura= FacturasModel::max('id_factura')+1;
                  // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                    $codigoVenta = 'VENT' . $anioActual .$tiendaId. $request->id_serie. $secuencia;
                

                FacturasModel::create([
                    'id_factura' =>    $IdFactura,
                    'id_tienda' =>    $tiendaId,
                    'codigo_factura' => $codigoVenta,
                    'origen' => 00,
                    'id_cliente' => $IdCliente,
                    'id_almacen' => $IdAlmacen,
                    'tipo' => 'VENT',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'igtf_base' => $igtf['base'], 'igtf_porcentaje' => $igtf['porcentaje'], 'igtf_monto' => $igtf['monto'],
                    'impuesto' => $totales[0]->impuesto,
                    'envio' => $totales[0]->envio,
                    'descuento' => $totales[0]->descuento,
                    'total' =>  $totales[0]->total
                
                    
                ]);  
                
                  
                foreach($articulos as $articulo)
                {
                    
                    $IdPedidoDetalle= Facturas_DetallesModel::max('id_factura_detalle')+1;
                    Facturas_DetallesModel::create([
                   
                        'id_factura_detalle' =>  $IdPedidoDetalle,
                        'id_factura' =>    $IdFactura,
                        'id_pedido' =>   00,
                        'id_articulo' =>  $articulo->id_articulo,
                        'precio' =>  $articulo->precio,
                        'cantidad' =>  $articulo->cantidad,
                        'total' =>  $articulo->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                    if (\App\Models\ArticulosModel::where('id_tienda', session('tienda_actual'))->whereKey($articulo->id_articulo)->value('tipo_articulo') === 'SERVICIO') {
                        continue;
                    }
                    $tipoArticulo = \App\Models\ArticulosModel::where('id_tienda', $tiendaId)->findOrFail($articulo->id_articulo)->tipo_articulo;
                    if ($tipoArticulo === 'SERVICIO') continue;
                    if ($tipoArticulo === 'COMPUESTO') {
                        app(\App\Services\ProductosCompuestos::class)->descontar((int) $tiendaId, (int) $IdAlmacen, (int) $articulo->id_articulo, (float) $articulo->cantidad, 'FACTURA', (int) $IdFactura, (int) $IdPedidoDetalle, (int) Auth::id());
                        continue;
                    }
                    $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                        Inve_MovimientosModel::create([
                            'id_movimiento' => $IdMovimiento, 
                            'id_articulo'   => $articulo->id_articulo,
                            'cantidad'      =>  $articulo->cantidad,     
                            'id_almacen'    => $IdAlmacen,
                            'origen'        => $IdFactura,
                            'tipo'          => 'FACT',
                            'entrada'       =>  0,
                            'salida'        => $articulo->cantidad,
                            'fecha'         => $FechaActual,
                            'estatus'       => 'PROCESADO',
                        ]);


                    $stock = Stock_AlmacenesModel::where([
                        ['id_articulo', '=', $articulo->id_articulo],
                        ['id_almacen', '=', $IdAlmacen],
                      
                    ])->value('stock_actual');

                    if ($articulo->cantidad > $stock || $stock == 0 ||$articulo->cantidad <0)
                    {
                        // Si el stock es menor, muestra una excepción para que se detenga 
                        throw new \Exception('NO SE PUEDE CREAR LA VENTA . EL STOCK DEL ARTICULO: ' .$articulo->id_articulo . ' ES MENOR AL DESPACHAR.');
                    }
                    else
                    {
                        $cantidad= $articulo->cantidad;

                        Stock_AlmacenesModel::where('id_articulo', '=', $articulo->id_articulo)
                            ->where('id_almacen', '=', $IdAlmacen)
                            ->update(['stock_actual' => ($stock - $cantidad)]);
                    }
                }
                 foreach($pagos as $metodo)
                {
                    $IdFactura_Detalle_Pago= Facturas_Detalles_PagosModel::max('id_factura_detalles_pagos')+1;

                    Facturas_Detalles_PagosModel::create([
                        'id_factura_detalles_pagos' =>  $IdFactura_Detalle_Pago,
                        'id_factura' =>  $IdFactura,
                        'id_metodo' =>  $metodo->id_metodo,
                        'cantidad' =>  $metodo->monto,
                        'igtf_base' => $metodo->igtf_base, 'igtf_porcentaje' => $metodo->igtf_porcentaje, 'igtf_monto' => $metodo->igtf_monto,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                }

            
                
                
            });
            
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear La Factura '. $ex->getMessage())->withInput();
            }
        return redirect("facturasventas")->withSuccess('La Factura Ha sido Realizada Exitosamente');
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

     public function FacturasVentas()
    {
        $tiendaId = session('tienda_actual');
       $facturas = FacturasModel::FacturasVentas($tiendaId);
    
       
  
       
        return view('Facturas.Factura',compact('facturas'));  
    
    }
     public function FacturasCompras()
    {
        $tiendaId = session('tienda_actual');
       $facturas = FacturasModel::FacturasCompras($tiendaId);
       
        
       
        return view('Facturas.FacturaCompras',compact('facturas'));  
    
    }
    public function createLote(Request $request)
    {
        $pedidoIds = $request->input('pedidos', []);
    
        if (empty($pedidoIds)) {
            return redirect()
                ->route('comppedidos.index')
                ->with('MsjError', 'Debe seleccionar al menos un pedido.');
        }

        // Traer solo TOTALES de los pedidos válidos para facturar
        $totales = CompPedidosModel::whereIn('id_pedido', $pedidoIds)
            ->whereNotIn('estado_recepcion', ['ANULADO', 'FACTURADO'])
            ->selectRaw('
                SUM(total)     AS total,
                SUM(envio)     AS envio,
                SUM(impuesto)  AS impuesto,
                SUM(descuento) AS descuento
            ')
            ->first();

        $articulos=CompPedidos_DetallesModel::ArticulosFacturas($pedidoIds);
    //dd($articulos);
            // Si no hay nada que sumar
        if (!$totales || is_null($totales->total)) {
            return redirect()
                ->route('comppedidos.index')
                ->with('MsjError', 'Los pedidos seleccionados no son válidos para facturación.');
        }

        // Pasas SOLO los totales a la vista
        return view('Facturas.FacturaComprasCrear', compact('totales','articulos','pedidoIds'));
    }

    public function CrearFacturaCompraLote(Request $request)
    {

        $tiendaId = session('tienda_actual');
        $pedidoIds= json_decode($request['datos_pedidos']); 
        $datos_pedidos_cadena = implode('-', $pedidoIds);

        $FacturaCreada = FacturasModel::select('id_factura')
            ->where('tipo', 'COMP')
            ->where('id_tienda', $tiendaId)
            ->where('origen',$datos_pedidos_cadena)
            ->first();
        
         $articulos= json_decode($request['datos_articulos']); 

        $IdFactura= FacturasModel::max('id_factura')+1;
      
        $IdSerie = CompPedidosModel::where('id_pedido', $articulos[0]->id_pedido)->value('id_serie'); // ✅ devuelve solo el valor de id_serie
     
        $IdProveedor = CompPedidosModel::where('id_pedido', $articulos[0]->id_pedido)->value('id_proveedor'); // ✅ devuelve solo el valor de id_serie
        $IdAlmacen = CompPedidosModel::where('id_pedido', $articulos[0]->id_pedido)->value('id_almacen'); // ✅ devuelve solo el valor de id_serie
        if($FacturaCreada==null)
        {
            try
            {
              DB::transaction(function () use ($IdSerie,$datos_pedidos_cadena,$request,$articulos,$pedidoIds,$IdFactura,$IdAlmacen,$IdProveedor) 
            {

                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                $anioActual = Carbon::now()->year;
                $tiendaId = session('tienda_actual');
            
                $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
           
                
                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                $codigoCompra = 'COMP' . $anioActual .$tiendaId. $IdSerie.'P'. $datos_pedidos_cadena;
                

                FacturasModel::create([
                    'id_factura' =>    $IdFactura,
                    'id_tienda' =>    $tiendaId,
                    'codigo_factura' => $codigoCompra,
                    'origen' => $datos_pedidos_cadena,
                    'id_cliente' => $IdProveedor,
                    'id_almacen' => $IdAlmacen,
                    'tipo' => 'COMP',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'impuesto' => $request['impuesto'],
                    'envio' => $request['envio'],
                    'descuento' => $request['descuento'],
                    'total' => $request['total']
                
                    
                ]);  
                //dd($articulos);
                foreach($articulos as $articulo)
                {
                    $IdPedidoDetalle= Facturas_DetallesModel::max('id_factura_detalle')+1;
                    Facturas_DetallesModel::create([
                   
                        'id_factura_detalle' =>  $IdPedidoDetalle,
                        'id_factura' =>    $IdFactura,
                        'id_pedido' =>   $articulo->id_pedido,
                        'id_articulo' =>  $articulo->id_articulo,
                        'precio' =>  $articulo->precio,
                        'cantidad' =>  $articulo->cantidad,
                        'total' =>  $articulo->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);

                    
                }
                
                CompPedidosModel::whereIn('id_pedido', $pedidoIds)
               ->update([
                    'estado_recepcion' => DB::raw("
                        CASE 
                            WHEN estado_recepcion = 'PROCESADO' THEN 'FACTURADO'
                            WHEN estado_recepcion = 'RECIBIDO'  THEN 'RECIBIDO Y FACTURADO'
                            WHEN estado_recepcion = 'ORDENADO'  THEN 'ORDENADO Y FACTURADO'
                            ELSE estado_recepcion
                        END
                    "),
                ]);

                $pagos=  CompPedidosModel::Metodos($pedidoIds);
                foreach($pagos as $pago)
                {
                     $IdFactura_Detalle_Pago= Facturas_Detalles_PagosModel::max('id_factura_detalles_pagos')+1;

                    Facturas_Detalles_PagosModel::create([
                        'id_factura_detalles_pagos' =>  $IdFactura_Detalle_Pago,
                        'id_factura' =>  $IdFactura,
                        'id_metodo' =>  $pago->id_metodo,
                        'cantidad' =>  $pago->cantidad_pago,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                }
                });
            }
            
            catch (Exception $ex)
            {
                return back()->withError('Ha Ocurrido Un Error Al Crear La Factura '.$ex->getMessage()); 
            }
        }
        IF($FacturaCreada)
        {
            $pedidofactura=FacturasModel::Compras($FacturaCreada->id_factura);
            return view('CompPedidos.CompPedidoFacturaGenerada', compact('pedidofactura','FacturaCreada'));
        }
        else
         {
             $pedidofactura=FacturasModel::Compras($IdFactura);
             $articulos=Facturas_DetallesModel::Articulos($IdFactura);
             //$pagos= Facturas_Detalles_PagosModel::PagosFacturasVentas($IdFactura);
             return view('CompPedidos.CompPedidoNuevoPDF', compact('pedidofactura','articulos'));
         }
          

    


    }

 public function createLoteVentas(Request $request)
    {
        $pedidoIds = $request->input('pedidos', []); // arreglo pedidos[]
    
        if (empty($pedidoIds)) {
            return redirect()
                ->route('pedidos.index')
                ->withError('Selecciona al menos una venta.');
        }

        $ventas = $this->ventasParaFacturar($pedidoIds);
        $totales = $this->totalesVentasSeleccionadas($ventas);
        $articulos = Punto_Venta_DetallesModel::ArticulosFacturas($pedidoIds);

        return view('Facturas.FacturaVentasCrear', compact('totales','articulos','pedidoIds'));
    }

    private function ventasParaFacturar(mixed $ids, bool $bloquear = false): Collection
    {
        $datos = validator(['ventas' => $ids], [
            'ventas' => ['required', 'array', 'min:1'],
            'ventas.*' => ['required', 'integer', 'min:1', 'distinct'],
        ])->validate();

        $ventas = Punto_VentaModel::where('id_tienda', session('tienda_actual'))
            ->whereIn('id_venta', $datos['ventas'])
            ->orderBy('id_venta')
            ->when($bloquear, fn ($consulta) => $consulta->lockForUpdate())
            ->get();

        abort_unless($ventas->count() === count($datos['ventas']), 404);
        abort_unless($ventas->pluck('id_cliente')->unique()->count() === 1, 422, 'Selecciona ventas del mismo cliente.');
        abort_if($ventas->whereIn('estatus', ['ANULADO', 'FACTURADO', 'FACTURADO Y EN PROCESO', 'EN PROCESO Y FACTURADO'])->isNotEmpty(), 422, 'La selección contiene ventas que ya fueron facturadas o anuladas.');

        return $ventas;
    }

    private function totalesVentasSeleccionadas(Collection $ventas): object
    {
        return (object) [
            'igtf_porcentaje' => $ventas->where('igtf_base', '>', 0)->pluck('igtf_porcentaje')->unique()->count() === 1 ? $ventas->where('igtf_base', '>', 0)->first()->igtf_porcentaje : 0,
            'igtf_base' => $ventas->sum('igtf_base'), 'igtf_monto' => $ventas->sum('igtf_monto'),
            'total' => $ventas->sum('total'),
            'envio' => $ventas->sum('envio'),
            'impuesto' => $ventas->sum('impuesto'),
            'descuento' => $ventas->sum('descuento'),
        ];
    }




    public function CrearFacturaVentasLote(Request $request)
    {
         $tiendaId = session('tienda_actual');
         $datosPedidos = $request->input('datos_pedidos');
         $pedidoIds = is_string($datosPedidos) ? json_decode($datosPedidos, true) : null;
         abort_unless(is_array($pedidoIds) && array_is_list($pedidoIds) && $pedidoIds !== [], 422, 'Selecciona al menos una venta.');
         $pedidoIds = validator(['ventas' => $pedidoIds], ['ventas.*' => ['required', 'integer', 'min:1', 'distinct']])->validate()['ventas'];
        $datos_pedidos_cadena = implode('-', $pedidoIds);

        $FacturaCreada = FacturasModel::select('id_factura')
            ->where('tipo', 'VENT')
            ->where('id_tienda', $tiendaId)
            ->where('origen',$datos_pedidos_cadena)
            ->first();
        
           
             $IdFactura= FacturasModel::max('id_factura')+1;
        if($FacturaCreada==null)
        {
        //dd($request);
            try
            {
               $IdFactura = DB::transaction(function () use ($datos_pedidos_cadena, $pedidoIds, $tiendaId)
            {
                $ventas = $this->ventasParaFacturar($pedidoIds, bloquear: true);
                $totales = $this->totalesVentasSeleccionadas($ventas);
                $articulos = Punto_Venta_DetallesModel::ArticulosFacturas($pedidoIds);
                $primeraVenta = $ventas->firstWhere('id_venta', $pedidoIds[0]);
                $IdFactura = FacturasModel::max('id_factura') + 1;
                $IdSerie = $primeraVenta->id_serie;
                $IdCliente = $primeraVenta->id_cliente;
                $IdAlmacen = $primeraVenta->id_almacen;

                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                $anioActual = Carbon::now()->year;
         
            
                $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
      
             
               
                
                    // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                    $codigoCompra = 'VENT' . $anioActual .$tiendaId. $IdSerie.'P'. $datos_pedidos_cadena;
                

                FacturasModel::create([
                    'id_factura' =>    $IdFactura,
                    'id_tienda' =>    $tiendaId,
                    'codigo_factura' => $codigoCompra,
                    'origen' => $datos_pedidos_cadena,
                    'id_cliente' => $IdCliente,
                    'id_almacen' => $IdAlmacen,
                    'tipo' => 'VENT',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'igtf_base' => $totales->igtf_base, 'igtf_monto' => $totales->igtf_monto, 'igtf_porcentaje' => $totales->igtf_porcentaje,
                    'impuesto' => $totales->impuesto,
                    'envio' => $totales->envio,
                    'descuento' => $totales->descuento,
                    'total' => $totales->total
                
                    
                ]);  
                //dd($articulos);
                  foreach($articulos as $articulo)
                {
                    $IdPedidoDetalle= Facturas_DetallesModel::max('id_factura_detalle')+1;
                    Facturas_DetallesModel::create([
                   
                        'id_factura_detalle' =>  $IdPedidoDetalle,
                        'id_factura' =>    $IdFactura,
                        'id_pedido' =>   $articulo->id_venta,
                        'id_articulo' =>  $articulo->id_articulo,
                        'precio' =>  $articulo->precio,
                        'cantidad' =>  $articulo->cantidad,
                        'total' =>  $articulo->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);

                    
                }
                
                Punto_VentaModel::where('id_tienda', $tiendaId)->whereIn('id_venta', $pedidoIds)
                ->update([
                    'estatus' => DB::raw("
                        CASE 
                            WHEN estatus = 'CERRADO' THEN 'FACTURADO'
                            ELSE 'EN PROCESO Y FACTURADO'
                        END
                    "),
                ]);

                $pagos= Punto_Venta_Detalles_PagosModel::PagosFacturasVentas($pedidoIds);
                 foreach($pagos as $metodo)
                {
                    $IdFactura_Detalle_Pago= Facturas_Detalles_PagosModel::max('id_factura_detalles_pagos')+1;

                    Facturas_Detalles_PagosModel::create([
                        'id_factura_detalles_pagos' =>  $IdFactura_Detalle_Pago,
                        'id_factura' =>  $IdFactura,
                        'id_metodo' =>  $metodo->id_metodo,
                        'cantidad' =>  $metodo->cantidad,
                        'igtf_base' => $metodo->igtf_base, 'igtf_porcentaje' => $metodo->igtf_porcentaje, 'igtf_monto' => $metodo->igtf_monto,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                }
                return $IdFactura;
            });
            }
            catch (HttpExceptionInterface | ValidationException $ex)
            {
                throw $ex;
            }
            catch (Exception $ex)
            {
                return back()->withError('Ha Ocurrido Un Error Al Crear La Factura '.$ex->getMessage()); 
            }
        
        }


        IF($FacturaCreada)
        {
            $pedidofactura=FacturasModel::Ventas($FacturaCreada->id_factura);
            return view('Pedidos.PedidosFacturaGenerada', compact('pedidofactura','FacturaCreada',));
        }
        else
         {
            return view('PuntoVenta.Ticket', app(\App\Services\ComprobantesVenta::class)
                ->factura((int) $IdFactura, (int) session('tienda_actual')));
         }
            
             

    

    }








     public function CrearFacturaCompra()
    {
         $tiendaId = session('tienda_actual');
     


          $proveedores = ProveedoresModel::where('activo', '=','SI')->get();
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->get();
        return view('Facturas.FacturaComprasCreate',compact('almacenes','metodos','proveedores'));
    }
     public function GuardarFacturaCompra(Request $request)
    {
        $articulos= json_decode($request['datos_articulos']); 
       // dd($request);
        //dd($articulos);
        if($articulos  == NULL) //Valida que el arreglo de las herramientas no este vacio
        {
            return back()->withErrors(['datos_articulos'=> 'Para realizar un pedido debe seleccionar uno o varios articulos'])->withInput();
        }
        $totales= json_decode($request['datos_totales']); 

     
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        //dd($FechaActual);
        $IdAlmacen=$request->id_almacen;
        $IdCliente=$request->id_cliente;
        $tiendaId = session('tienda_actual');
        $anioActual = Carbon::now()->year;
        
        $IdVenta= Punto_VentaModel::max('id_venta')+1;
        try
        { 
            DB::transaction(function () use ($request, $FechaActual,$IdAlmacen,$IdVenta, $articulos,$tiendaId,$totales,$anioActual,$IdCliente )
            {
                // Traer el último registro (puedes filtrar también por tienda/almacén si tu numeración es por tienda)
                $ultimaVenta = FacturasModel::where('id_tienda', $tiendaId)
                                ->orderByDesc('id_factura')
                                ->first();
                                 
                $secuencia = 0;

                if ($ultimaVenta) {
                    // Año del último (toma fecha_creacion; si no, created_at)
                   $anioUltimo = Carbon::parse($ultimaVenta->fecha_creacion)->year;  
               

                    if ($anioUltimo == $anioActual) {
               
                        $secuencia = $ultimaVenta->id_factura + 1;

                    } else {
                        $secuencia = 1; // nuevo año -> reinicia
                      
                    }
                }
              //DD($secuencia);
             

                $IdFactura= FacturasModel::max('id_factura')+1;
                  // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                    $codigoVenta = 'COMP' . $anioActual .$tiendaId. $request->id_serie. $secuencia;
                

                FacturasModel::create([
                    'id_factura' =>    $IdFactura,
                    'id_tienda' =>    $tiendaId,
                    'codigo_factura' => $codigoVenta,
                    'origen' => 00,
                    'id_cliente' => $IdCliente,
                    'id_almacen' => $IdAlmacen,
                    'tipo' => 'COMP',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'impuesto' => $totales[0]->impuesto,
                    'envio' => $totales[0]->envio,
                    'descuento' => $totales[0]->descuento,
                    'total' =>  $totales[0]->total
                
                    
                ]);  
                
                  
                foreach($articulos as $articulo)
                {
                    
                    $IdPedidoDetalle= Facturas_DetallesModel::max('id_factura_detalle')+1;
                    Facturas_DetallesModel::create([
                   
                        'id_factura_detalle' =>  $IdPedidoDetalle,
                        'id_factura' =>    $IdFactura,
                        'id_pedido' =>   00,
                        'id_articulo' =>  $articulo->id_articulo,
                        'precio' =>  $articulo->precio_compra,
                        'cantidad' =>  $articulo->cantidad,
                        'total' =>  $articulo->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                    if (\App\Models\ArticulosModel::where('id_tienda', session('tienda_actual'))->whereKey($articulo->id_articulo)->value('tipo_articulo') === 'SERVICIO') {
                        continue;
                    }
                    $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                        Inve_MovimientosModel::create([
                            'id_movimiento' => $IdMovimiento, 
                            'id_articulo'   => $articulo->id_articulo,
                            'cantidad'      =>  $articulo->cantidad,     
                            'id_almacen'    => $IdAlmacen,
                            'origen'        => $IdFactura,
                            'tipo'          => 'FACT',
                            'entrada'       =>  $articulo->cantidad,
                            'salida'         =>  0,
                            'fecha'         => $FechaActual,
                            'estatus'       => 'PROCESADO',
                        ]);


                    $stock = Stock_AlmacenesModel::where([
                        ['id_articulo', '=', $articulo->id_articulo],
                        ['id_almacen', '=', $IdAlmacen],
                      
                    ])->value('stock_actual');

                    if(is_null($stock))
                    {
                        Stock_AlmacenesModel::create([
                           'id_almacen'=>  $IdAlmacen,
                           'id_articulo'=> $articulo->id_articulo,
                           'stock_actual'=> $articulo->cantidad,
                           'creado_por' => Auth::user()->id,
                           'fecha_creacion' =>  $FechaActual,
                        
                        ]);
                    }
                    else
                    {
                        Stock_AlmacenesModel::where('id_articulo', '=', $articulo->id_articulo)
                        ->where('id_almacen', '=', $IdAlmacen)
                        ->update(['stock_actual' => ($stock + $articulo->cantidad)]);
                    }
                }
              
                  $IdFactura_Detalle_Pago= Facturas_Detalles_PagosModel::max('id_factura_detalles_pagos')+1;

                    Facturas_Detalles_PagosModel::create([
                        'id_factura_detalles_pagos' =>  $IdFactura_Detalle_Pago,
                        'id_factura' =>  $IdFactura,
                        'id_metodo' =>  $request['id_metodo'],
                        'cantidad' => $request['cantidad_pago'] ,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);

            
                
                
            });
            
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear La Factura '. $ex->getMessage())->withInput();
            }
        return redirect("facturascompras")->withSuccess('La Factura Ha sido Realizada Exitosamente');
    }
    public function createLoteAlbaran(Request $request)
    {
       
       $idalabaranes = $request->input('pedidos', []); // arreglo pedidos[]
        $pedidos = AlbaranesModel::whereIn('id_albaran', $idalabaranes)
            ->pluck('id_pedido')   // solo columna id_pedido
            ->toArray();           // lo convierte en arreglo puro

     //dd($pedidos);
        $tiendaId = session('tienda_actual');
        $pedidosSinFactura = [];

        foreach ($pedidos as $IdPedido) {

            $FacturaCreada = FacturasModel::select('id_factura')
                ->whereRaw("CONCAT('-', origen, '-') LIKE ?", ['%-' . $IdPedido . '-%'])
                ->where('tipo', 'COMP')
                ->where('id_tienda', $tiendaId)
                ->first();

            // Si NO encontró factura para ese pedido, lo agregamos al array
            if (!$FacturaCreada) {
                $pedidosSinFactura[] = $IdPedido;
            }
        }
         $albaranes = AlbaranesModel::whereIn('id_pedido', $pedidosSinFactura )
            ->pluck('id_albaran')   // solo columna id_pedido
            ->toArray();     

 

    
        if (empty($pedidosSinFactura)) {
            return redirect()
                ->route('albaranes.index')
                ->withError('Debe seleccionar al menos un pedido valido que no tenga Factura generada.');
        }

        // Traer solo TOTALES de los pedidos válidos para facturar
        $totales = CompPedidosModel::whereIn('id_pedido', $pedidosSinFactura)
          //  ->whereNotIn('estado_recepcion', ['ANULADO'])
            ->selectRaw('
                SUM(total)     AS total,
                SUM(envio)     AS envio,
                SUM(impuesto)  AS impuesto,
                SUM(descuento) AS descuento
            ')
            ->first();

        $articulos=CompPedidos_DetallesModel::ArticulosFacturasAlbaranes($pedidosSinFactura );
    //dd($articulos);
            // Si no hay nada que sumar
        if (!$totales || is_null($totales->total)) {
            return redirect()
                ->route('albaranes.index')
                ->withError('Los pedidos seleccionados no son válidos para facturación.');
        }

        // Pasas SOLO los totales a la vista
        return view('Albaranes.AlbaranCrearFacturas', compact('totales','articulos','pedidosSinFactura','albaranes'));
    }
    public function CrearFacturaAlbaranVentasLote(Request $request)
    {
        //dd($request);
        $tiendaId = session('tienda_actual');
        $pedidoIds= json_decode($request['datos_pedidos']); 
        $IdAlbaranes= json_decode($request['datos_albaranes']); 
        $datos_pedidos_cadena = implode('-', $pedidoIds);

        $FacturaCreada = FacturasModel::select('id_factura')
            ->where('tipo', 'VENT')
            ->where('id_tienda', $tiendaId)
            ->where('origen',$datos_pedidos_cadena)
            ->first();
        
         $articulos= json_decode($request['datos_articulos']); 

        $IdFactura= FacturasModel::max('id_factura')+1;
      
        $IdSerie = Punto_VentaModel::where('id_venta', $articulos[0]->id_pedido)->value('id_serie'); // ✅ devuelve solo el valor de id_serie
     
        $IdCliente = Punto_VentaModel::where('id_venta', $articulos[0]->id_pedido)->value('id_cliente'); // ✅ devuelve solo el valor de id_serie
        $IdAlmacen = Punto_VentaModel::where('id_venta', $articulos[0]->id_pedido)->value('id_almacen'); 
        //dd($IdAlmacen);// ✅ devuelve solo el valor de id_serie
        if($FacturaCreada==null)
        {
            try
            {
                DB::transaction(function () use ($IdSerie,$datos_pedidos_cadena,$request,$articulos,$pedidoIds,$IdFactura,$IdAlmacen,$IdCliente,$IdAlbaranes) 
                {

                    // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                    $anioActual = Carbon::now()->year;
                    $tiendaId = session('tienda_actual');
                
                    $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
            
                    
                    // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                    $codigoCompra = 'VENT' . $anioActual .$tiendaId. $IdSerie.'P'. $datos_pedidos_cadena;
                    

                    FacturasModel::create([
                        'id_factura' =>    $IdFactura,
                        'id_tienda' =>    $tiendaId,
                        'codigo_factura' => $codigoCompra,
                        'origen' => $datos_pedidos_cadena,
                        'id_cliente' => $IdCliente,
                        'id_almacen' => $IdAlmacen,
                        'tipo' => 'VENT',
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                        'impuesto' => $request['impuesto'],
                        'envio' => $request['envio'],
                        'descuento' => $request['descuento'],
                        'total' => $request['total']
                    
                        
                    ]);  
                    //dd($articulos);
                    foreach($articulos as $articulo)
                    {
                        $IdPedidoDetalle= Facturas_DetallesModel::max('id_factura_detalle')+1;
                        Facturas_DetallesModel::create([
                    
                            'id_factura_detalle' =>  $IdPedidoDetalle,
                            'id_factura' =>    $IdFactura,
                            'id_pedido' =>   $articulo->id_pedido,
                            'id_articulo' =>  $articulo->id_articulo,
                            'precio' =>  $articulo->precio,
                            'cantidad' =>  $articulo->cantidad,
                            'total' =>  $articulo->total,
                            'creado_por' => Auth::user()->id,
                            'fecha_creacion' => $FechaActual,
                        ]);
                        if (\App\Models\ArticulosModel::where('id_tienda', session('tienda_actual'))->whereKey($articulo->id_articulo)->value('tipo_articulo') === 'SERVICIO') {
                            continue;
                        }
                        $estatusAlbaran = Albaranes_VentasModel::where('id_albaran_venta', $articulo->id_albaran)->value('estatus');
                        if($estatusAlbaran!='PROCESADO')
                        {
                            $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                                Inve_MovimientosModel::create([
                                    'id_movimiento' => $IdMovimiento, 
                                    'id_articulo'   => $articulo->id_articulo,
                                    'cantidad'      =>  $articulo->cantidad,     
                                    'id_almacen'    => $IdAlmacen,
                                    'origen'        => $articulo->id_albaran,
                                    'tipo'          => 'VENT',
                                    'entrada'       =>  $articulo->cantidad,
                                    'salida'        => 0,
                                    'fecha'         => $FechaActual,
                                    'estatus'       => 'PROCESADO',
                                ]);


                            $stock = Stock_AlmacenesModel::where([
                                ['id_articulo', '=', $articulo->id_articulo],
                                ['id_almacen', '=', $IdAlmacen],
                            
                            ])->value('stock_actual');

                            if ($articulo->cantidad > $stock || $stock == 0 ||$articulo->cantidad <0)
                            {
                                // Si el stock es menor, muestra una excepción para que se detenga 
                                throw new \Exception('NO SE PUEDE VALIDAR  EL ALBARAN . EL STOCK DEL ARTICULO: ' .$articulo->id_articulo . ' ES MENOR AL DESPACHAR.');
                            }
                            else
                            {
                                $cantidad= $articulo->cantidad;

                                Stock_AlmacenesModel::where('id_articulo', '=', $articulo->id_articulo)
                                    ->where('id_almacen', '=', $IdAlmacen)
                                    ->update(['stock_actual' => ($stock - $cantidad)]);
                            }
                                }

                        
                    }
                    
                    Albaranes_VentasModel::whereIn('id_albaran_venta', $IdAlbaranes)
                    ->update([
                        'estatus' => DB::raw("
                            CASE 
                                WHEN estatus = 'PROCESADO' THEN 'FACTURADO'
                                ELSE 'DESPACHADO Y FACTURADO'
                            END
                        "),
                    ]);

                    Punto_VentaModel::whereIn('id_venta', $pedidoIds)
                    ->update([
                        'estatus' => 'FACTURADO'
                    ]);
                   

                       $pagos= Punto_Venta_Detalles_PagosModel::PagosFacturasVentas($pedidoIds);
                    foreach($pagos as $pago)
                    {
                        $IdFactura_Detalle_Pago= Facturas_Detalles_PagosModel::max('id_factura_detalles_pagos')+1;

                        Facturas_Detalles_PagosModel::create([
                            'id_factura_detalles_pagos' =>  $IdFactura_Detalle_Pago,
                            'id_factura' =>  $IdFactura,
                            'id_metodo' =>  $pago->id_metodo,
                            'cantidad' =>  $pago->cantidad,
                            'creado_por' => Auth::user()->id,
                            'fecha_creacion' => $FechaActual,
                        ]);
                    }
                });
            }
            
            catch (Exception $ex)
            {
                return back()->withError('Ha Ocurrido Un Error Al Crear La Factura '.$ex->getMessage()); 
            }
        }
        IF($FacturaCreada)
        {
            $pedidofactura=FacturasModel::Compras($FacturaCreada->id_factura);
            return view('CompPedidos.CompPedidoFacturaGenerada', compact('pedidofactura','FacturaCreada'));
        }
        else
         {
             $pedidofactura=FacturasModel::Compras($IdFactura);
             $articulos=Facturas_DetallesModel::Articulos($IdFactura);
             //$pagos= Facturas_Detalles_PagosModel::PagosFacturasVentas($IdFactura);
             return view('CompPedidos.CompPedidoNuevoPDF', compact('pedidofactura','articulos'));
         }
          

    


    }


    public function createLoteAlbaranVenta(Request $request)
    {
      // dd($request);
       $idalabaranes = $request->input('pedidos', []); // arreglo pedidos[]
        $ventas = Albaranes_VentasModel::whereIn('id_albaran_venta', $idalabaranes)
            ->pluck('id_venta')   // solo columna id_pedido
            ->toArray();           // lo convierte en arreglo puro

     //dd($pedidos);
        $tiendaId = session('tienda_actual');
        $ventasSinFactura = [];

        foreach ($ventas as $IdVenta) {

            $FacturaCreada = FacturasModel::select('id_factura')
                ->whereRaw("CONCAT('-', origen, '-') LIKE ?", ['%-' . $IdVenta . '-%'])
                ->where('tipo', 'VENT')
                ->where('id_tienda', $tiendaId)
                ->first();

            // Si NO encontró factura para ese pedido, lo agregamos al array
            if (!$FacturaCreada) {
                $ventasSinFactura[] = $IdVenta;
            }
        }
         $albaranes = Albaranes_VentasModel::whereIn('id_venta', $ventasSinFactura )
            ->pluck('id_albaran_venta')   // solo columna id_pedido
            ->toArray();     
      //  DD( $ventas);
 

    
        if (empty($ventasSinFactura)) {
            return redirect()
                ->route('albaranesventas.index')
                ->withError('Debe seleccionar al menos un pedido valido que no tenga Factura generada.');
        }

        // Traer solo TOTALES de los pedidos válidos para facturar
        $totales = Punto_VentaModel::whereIn('id_venta', $ventasSinFactura)
          //  ->whereNotIn('estado_recepcion', ['ANULADO'])
            ->selectRaw('
                SUM(total)     AS total,
                SUM(envio)     AS envio,
                SUM(impuesto)  AS impuesto,
                SUM(descuento) AS descuento
            ')
            ->first();

        $articulos=Punto_Venta_DetallesModel::ArticulosFacturasAlbaranes($ventasSinFactura );
    //dd($articulos);
            // Si no hay nada que sumar
        if (!$totales || is_null($totales->total)) {
            return redirect()
                ->route('albaranesventas.index')
                ->withError('Los pedidos seleccionados no son válidos para facturación.');
        }

        // Pasas SOLO los totales a la vista
        return view('AlbaranesVentas.AlbaranCrearFacturas', compact('totales','articulos','ventasSinFactura','albaranes'));
    }



    public function CrearFacturaAlbaranLote(Request $request)
    {
        //dd($request);
        $tiendaId = session('tienda_actual');
        $pedidoIds= json_decode($request['datos_pedidos']); 
        $IdAlbaranes= json_decode($request['datos_albaranes']); 
        $datos_pedidos_cadena = implode('-', $pedidoIds);

        $FacturaCreada = FacturasModel::select('id_factura')
            ->where('tipo', 'COMP')
            ->where('id_tienda', $tiendaId)
            ->where('origen',$datos_pedidos_cadena)
            ->first();
        
         $articulos= json_decode($request['datos_articulos']); 

        $IdFactura= FacturasModel::max('id_factura')+1;
      
        $IdSerie = CompPedidosModel::where('id_pedido', $articulos[0]->id_pedido)->value('id_serie'); // ✅ devuelve solo el valor de id_serie
     
        $IdProveedor = CompPedidosModel::where('id_pedido', $articulos[0]->id_pedido)->value('id_proveedor'); // ✅ devuelve solo el valor de id_serie
        $IdAlmacen = CompPedidosModel::where('id_pedido', $articulos[0]->id_pedido)->value('id_almacen'); // ✅ devuelve solo el valor de id_serie
        if($FacturaCreada==null)
        {
            try
            {
                DB::transaction(function () use ($IdSerie,$datos_pedidos_cadena,$request,$articulos,$pedidoIds,$IdFactura,$IdAlmacen,$IdProveedor,$IdAlbaranes) 
                {

                    // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                    $anioActual = Carbon::now()->year;
                    $tiendaId = session('tienda_actual');
                
                    $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
            
                    
                    // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                    $codigoCompra = 'COMP' . $anioActual .$tiendaId. $IdSerie.'P'. $datos_pedidos_cadena;
                    

                    FacturasModel::create([
                        'id_factura' =>    $IdFactura,
                        'id_tienda' =>    $tiendaId,
                        'codigo_factura' => $codigoCompra,
                        'origen' => $datos_pedidos_cadena,
                        'id_cliente' => $IdProveedor,
                        'id_almacen' => $IdAlmacen,
                        'tipo' => 'COMP',
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                        'impuesto' => $request['impuesto'],
                        'envio' => $request['envio'],
                        'descuento' => $request['descuento'],
                        'total' => $request['total']
                    
                        
                    ]);  
                    //dd($articulos);
                    foreach($articulos as $articulo)
                    {
                        $IdPedidoDetalle= Facturas_DetallesModel::max('id_factura_detalle')+1;
                        Facturas_DetallesModel::create([
                    
                            'id_factura_detalle' =>  $IdPedidoDetalle,
                            'id_factura' =>    $IdFactura,
                            'id_pedido' =>   $articulo->id_pedido,
                            'id_articulo' =>  $articulo->id_articulo,
                            'precio' =>  $articulo->precio,
                            'cantidad' =>  $articulo->cantidad,
                            'total' =>  $articulo->total,
                            'creado_por' => Auth::user()->id,
                            'fecha_creacion' => $FechaActual,
                        ]);
                        if (\App\Models\ArticulosModel::where('id_tienda', session('tienda_actual'))->whereKey($articulo->id_articulo)->value('tipo_articulo') === 'SERVICIO') {
                            continue;
                        }
                        $estatusAlbaran = AlbaranesModel::where('id_albaran', $articulo->id_albaran)->value('estatus');
                        if($estatusAlbaran!='PROCESADO')
                        {
                            $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                                Inve_MovimientosModel::create([
                                    'id_movimiento' => $IdMovimiento, 
                                    'id_articulo'   => $articulo->id_articulo,
                                    'cantidad'      =>  $articulo->cantidad,     
                                    'id_almacen'    => $IdAlmacen,
                                    'origen'        => $articulo->id_albaran,
                                    'tipo'          => 'COMP',
                                    'entrada'       =>  0,
                                    'salida'        => $articulo->cantidad,
                                    'fecha'         => $FechaActual,
                                    'estatus'       => 'PROCESADO',
                                ]);


                            $stock = Stock_AlmacenesModel::where([
                                ['id_articulo', '=', $articulo->id_articulo],
                                ['id_almacen', '=', $IdAlmacen],
                            
                            ])->value('stock_actual');

                            if(is_null($stock))
                            {
                                Stock_AlmacenesModel::create([
                                'id_almacen'=> $IdAlmacen,
                                'id_articulo'=> $articulo->id_articulo,
                                'stock_actual'=> $articulo->cantidad,
                                'creado_por' => Auth::user()->id,
                                'fecha_creacion' =>  $FechaActual,
                                
                                ]);
                            }
                            else
                            {
                                Stock_AlmacenesModel::where('id_articulo', '=', $articulo->id_articulo)
                                ->where('id_almacen', '=', $IdAlmacen)
                                ->update(['stock_actual' => ($stock + $articulo->cantidad)]);
                            }
                        }

                        
                    }
                    
                    AlbaranesModel::whereIn('id_albaran', $IdAlbaranes)
                    ->update([
                        'estatus' => DB::raw("
                            CASE 
                                WHEN estatus = 'PROCESADO' THEN 'FACTURADO'
                                ELSE 'RECIBIDO Y FACTURADO'
                            END
                        "),
                    ]);

                    CompPedidosModel::whereIn('id_pedido', $pedidoIds)
                    ->update([
                        'estado_recepcion' => 'FACTURADO'
                    ]);

                    $pagos=  CompPedidosModel::Metodos($pedidoIds);
                    foreach($pagos as $pago)
                    {
                        $IdFactura_Detalle_Pago= Facturas_Detalles_PagosModel::max('id_factura_detalles_pagos')+1;

                        Facturas_Detalles_PagosModel::create([
                            'id_factura_detalles_pagos' =>  $IdFactura_Detalle_Pago,
                            'id_factura' =>  $IdFactura,
                            'id_metodo' =>  $pago->id_metodo,
                            'cantidad' =>  $pago->cantidad_pago,
                            'creado_por' => Auth::user()->id,
                            'fecha_creacion' => $FechaActual,
                        ]);
                    }
                });
            }
            
            catch (Exception $ex)
            {
                return back()->withError('Ha Ocurrido Un Error Al Crear La Factura '.$ex->getMessage()); 
            }
        }
        IF($FacturaCreada)
        {
            $pedidofactura=FacturasModel::Compras($FacturaCreada->id_factura);
            return view('CompPedidos.CompPedidoFacturaGenerada', compact('pedidofactura','FacturaCreada'));
        }
        else
         {
             $pedidofactura=FacturasModel::Compras($IdFactura);
             $articulos=Facturas_DetallesModel::Articulos($IdFactura);
             //$pagos= Facturas_Detalles_PagosModel::PagosFacturasVentas($IdFactura);
             return view('CompPedidos.CompPedidoNuevoPDF', compact('pedidofactura','articulos'));
         }
          

    


    }
}
