<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Punto_VentaModel;
use App\Models\Punto_Venta_DetallesModel;
use App\Models\Punto_Venta_Detalles_PagosModel;
use App\Models\Stock_AlmacenesModel;
use App\Models\Metodos_PagosModel;
use App\Models\AlmacenesModel;
use App\Models\ClientesModel;
use App\Models\Inve_MovimientosModel;
use App\Models\Facturas_DetallesModel;
use App\Models\Facturas_Detalles_PagosModel;
use App\Http\Requests\PedidosCreateRequest;
use App\Models\FacturasModel;
use App\Models\DespachoVenta;
use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
class PedidosController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
         $tiendaId = session('tienda_actual');
     
        $pedidos = Punto_VentaModel::Pedidos($tiendaId);
      
       
        return view('Pedidos.Pedidos',compact('pedidos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $tiendaId = session('tienda_actual');
     
        $clientes = ClientesModel::where('id_tienda', $tiendaId)->where('activo', 'SI')->get();
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->get();
        return view('Pedidos.PedidosCreate',compact('almacenes','metodos','clientes'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PedidosCreateRequest $request)
    {
        //DD($request);


        $articulos= json_decode($request['datos_articulos']); 
       // DD($articulos);
        if($articulos  == NULL) //Valida que el arreglo de las herramientas no este vacio
        {
            return back()->withErrors(['datos_articulos'=> 'Para realizar un pedido debe seleccionar uno o varios articulos'])->withInput();
        }
        $totales= json_decode($request['datos_totales']); 
        $pagos= json_decode($request['datos_pagos']); 
     
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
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
            DB::transaction(function () use ($request, $FechaActual,$IdAlmacen,$IdVenta,$IdCliente,$articulos,$tiendaId,$totales,$pagos,$igtf,$anioActual )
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
                 $codigoVenta = 'VENT' . $anioActual . $request->id_serie. $secuencia;


                 Punto_VentaModel::create([
                    'id_venta' =>    $IdVenta,
                    'id_tienda' =>    $tiendaId,
                    'id_cliente' => $IdCliente,
                    'id_almacen' => $IdAlmacen,
                    'subtotal' => $totales[0]->total,
                    'descuento' => $totales[0]->descuento,
                    'igtf_base' => $igtf['base'], 'igtf_porcentaje' => $igtf['porcentaje'], 'igtf_monto' => $igtf['monto'],
                    'impuesto' => $totales[0]->impuesto,
                    'envio' => $totales[0]->envio,
                    'total' => $totales[0]->total,
                    'estado_pago' => 'PAGADO',
                    'total_pagado' => $totales[0]->total,
                    'por_pagar' => 0,
                    'estatus' => 'EN PROCESO',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'id_serie' => $request->id_serie,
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
                        'precio' =>  $articulo->precio_compra,
                        'cantidad' =>  $articulo->cantidad,
                        'total' =>  $articulo->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);

                    // $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                    //     Inve_MovimientosModel::create([
                    //         'id_movimiento' => $IdMovimiento, 
                    //         'id_articulo'   => $articulo->id_articulo,
                    //         'cantidad'      =>  $articulo->cantidad,     
                    //         'id_almacen'    => $IdAlmacen,
                    //         'origen'        => $IdVenta,
                    //         'tipo'          => 'VENT',
                    //         'entrada'       =>  0,
                    //         'salida'        => $articulo->cantidad,
                    //         'fecha'         => $FechaActual,
                    //         'estatus'       => 'EN PROCESO',
                    //     ]);


                    // $stock = Stock_AlmacenesModel::where([
                    //     ['id_articulo', '=', $articulo->id_articulo],
                    //     ['id_almacen', '=', $IdAlmacen],
                      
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
                    //         ->where('id_almacen', '=', $IdAlmacen)
                    //         ->update(['stock_actual' => ($stock - $cantidad)]);
                    // }
                }

                foreach($pagos as $metodo)
                {
                    $IdVenta_Detalle_Pago= Punto_Venta_Detalles_PagosModel::max('id_venta_detalles_pagos')+1;

                    Punto_Venta_Detalles_PagosModel::create([
                        'id_venta_detalles_pagos' =>  $IdVenta_Detalle_Pago,
                        'id_venta' =>  $IdVenta,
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
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear La Venta '. $ex->getMessage())->withInput();
            }
        return redirect("pedidos")->withSuccess('La Venta Ha sido Realizada Exitosamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $IdVenta)
    {
        $pedido= Punto_VentaModel::Pedido($IdVenta);
        abort_unless($pedido, 404);
        
        $articulos= Punto_Venta_DetallesModel::Articulos($IdVenta);
        
        $pagos= Punto_Venta_Detalles_PagosModel::Pagos($IdVenta);
       

        $despachos = DespachoVenta::query()->with('detalles.articulo')
            ->where('id_tienda', $pedido->id_tienda)
            ->where('id_venta', $IdVenta)
            ->latest('fecha_despacho')->get();

        return view('Pedidos.PedidosShow', compact('pedido', 'articulos', 'pagos', 'despachos'));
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
    public function destroy(string $IdVenta)
    {
        $pedido= Punto_VentaModel::Pedido($IdVenta);
        $articulos= Punto_Venta_DetallesModel::Articulos($IdVenta);
       try
        {    DB::transaction(function () use ($IdVenta,$articulos,$pedido)
            {
                $venta = Punto_VentaModel::where('id_tienda', session('tienda_actual'))->lockForUpdate()->findOrFail($IdVenta);
                if ($venta->estatus === 'ANULADO') {
                    throw \Illuminate\Validation\ValidationException::withMessages(['venta' => 'Esta venta ya fue anulada.']);
                }
                $cuenta = \App\Models\CuentaCobrar::where('id_tienda', $venta->id_tienda)->where('origen_tipo', 'VENTA')->where('origen_id', $IdVenta)->lockForUpdate()->first();
                if ($cuenta && \App\Models\MovimientoCartera::where('cuenta_cobrar_id', $cuenta->id)->where('tipo', 'ABONO')
                    ->whereNotIn('id', \App\Models\MovimientoCartera::whereNotNull('movimiento_reversado_id')->select('movimiento_reversado_id'))->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['venta' => 'Reversa los abonos de esta venta desde Cuentas por cobrar antes de anularla.']);
                }
                $cuenta?->update(['saldo' => 0, 'estado' => 'ANULADA']);
                foreach (\App\Models\Punto_Venta_Detalles_PagosModel::where('id_venta', $IdVenta)->get() as $pago) {
                    app(\App\Services\GestionBancos::class)->reversarOrigen((int) $venta->id_tienda, 'VENTA_PAGO', (int) $pago->getKey(), (int) Auth::id());
                }
                $estatus='ANULADO';
            
                Punto_VentaModel::where('id_venta', '=', $IdVenta )
                ->update(['estatus'=>$estatus]); 

                foreach($articulos as $articulo)
                {
                    if (($articulo->tipo_articulo ?? null) === 'COMPUESTO') {
                        app(\App\Services\ProductosCompuestos::class)->restaurar((int) $venta->id_tienda, 'POS', (int) $IdVenta, (int) $articulo->id_venta_detalles, (int) Auth::id());
                        continue;
                    }
                    if (($articulo->tipo_articulo ?? null) === 'SERVICIO') {
                        continue;
                    }
                    $stock = Stock_AlmacenesModel::where([
                        ['id_articulo', '=', $articulo->id_articulo],
                        ['id_almacen', '=', $pedido->id_almacen],
                      
                    ])->value('stock_actual');

                    
                    
                    $cantidad= $articulo->cantidad;

                    Stock_AlmacenesModel::where('id_articulo', '=', $articulo->id_articulo)
                        ->where('id_almacen', '=', $pedido->id_almacen)
                        ->update(['stock_actual' => ($stock + $cantidad)]);
                    
                }

              });
        }
        
        catch (Exception $ex)
        {
            return back()->withError('Ha Ocurrido Un Error Al Anular La Venta '.$ex->getMessage()); 
        }
    
        
        return  redirect('pedidos')->withSuccess('La venta Se Ha Anulado Exitosamente');
    }




    public function Imprimir($IdVenta)
    {
        return view('PuntoVenta.Ticket', app(\App\Services\ComprobantesVenta::class)
            ->venta((int) $IdVenta, (int) session('tienda_actual')));
    }
    public function CrearFactura($IdVenta)
    {
        $pedido= Punto_VentaModel::Pedido($IdVenta);
        
      
        $FacturaCreada = FacturasModel::select('id_factura')
            ->whereRaw("CONCAT('-', origen, '-') LIKE ?", ['%-' . $IdVenta . '-%'])
            ->where('tipo', 'VENT')
            ->where('id_tienda', $pedido->id_tienda)
            ->first();
        
        $articulos= Punto_Venta_DetallesModel::Articulos($IdVenta);
        $IdFactura= FacturasModel::max('id_factura')+1;
          
         
        if($FacturaCreada==null)
        
     
        {
             $pagos= Punto_Venta_Detalles_PagosModel::Pagos($IdVenta);
            try
            {
            DB::transaction(function () use ($IdVenta,$IdFactura,$articulos,$pagos) 
            {
                
                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                $anioActual = Carbon::now()->year;
                $pedido= Punto_VentaModel::Pedido($IdVenta);
                $tiendaId = session('tienda_actual');
            
                $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
      
                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                $codigoVenta = 'VENT' . $anioActual .$tiendaId. $pedido->id_serie. $pedido->codigo;
                

                FacturasModel::create([
                    'id_factura' =>    $IdFactura,
                    'id_tienda' =>    $tiendaId,
                    'codigo_factura' => $codigoVenta,
                    'id_cliente' => $pedido->id_cliente,
                    'id_almacen' => $pedido->id_almacen,
                    'origen' => $IdVenta,
                    'tipo' => 'VENT',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'igtf_base' => $pedido->igtf_base, 'igtf_porcentaje' => $pedido->igtf_porcentaje, 'igtf_monto' => $pedido->igtf_monto,
                    'impuesto' => $pedido->impuesto,
                    'envio' => $pedido->envio,
                    'descuento' => $pedido->descuento,
                    'total' => $pedido->total
                
                    
                ]);  
                foreach($articulos as $articulo)
                {
                    $IdPedidoDetalle= Facturas_DetallesModel::max('id_factura_detalle')+1;
                    Facturas_DetallesModel::create([
                   
                        'id_factura_detalle' =>  $IdPedidoDetalle,
                        'id_factura' =>    $IdFactura,
                        'id_pedido' =>   $IdVenta,
                        'id_articulo' =>  $articulo->id_articulo,
                        'precio' =>  $articulo->precio,
                        'cantidad' =>  $articulo->cantidad,
                        'total' =>  $articulo->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);

                    
                }

                  Punto_VentaModel::where('id_venta','=', $IdVenta)
                ->update([
                   'estatus' => DB::raw("
                        CASE 
                            WHEN estatus = 'CERRADO' THEN 'FACTURADO'
                            ELSE 'EN PROCESO Y FACTURADO'
                        END
                    "),
                ]);


               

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

                });
            }
            
            catch (Exception $ex)
            {
                return back()->withError('Ha Ocurrido Un Error Al Crear La Factura '.$ex->getMessage()); 
            }
        }
       
         
        

        
        $pagos= Facturas_Detalles_PagosModel::Pagos($IdFactura);
        
      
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

    public function VerFactura($Id_factura)
    {
        return view('PuntoVenta.Ticket', app(\App\Services\ComprobantesVenta::class)
            ->factura((int) $Id_factura, (int) session('tienda_actual')));
    }
     public function VerFacturaListado($IdVenta)
    {
        return view('PuntoVenta.Ticket', app(\App\Services\ComprobantesVenta::class)
            ->facturaDeVenta((int) $IdVenta, (int) session('tienda_actual')));
    }
}
