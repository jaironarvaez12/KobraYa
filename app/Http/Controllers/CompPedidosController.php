<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\CompPedidosUpdateRequest;
use App\Http\Requests\CompPedidosCreateRequest;
use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\UnidadesModel;
use App\Models\Metodos_PagosModel;
use App\Models\FacturasModel;
use App\Models\AlmacenesModel;
use App\Models\ArticulosModel;
use App\Models\ProveedoresModel;
use App\Models\CompPedidosModel;
use App\Models\CompPedidos_DetallesModel;
use App\Models\Inve_MovimientosModel;
use App\Models\Facturas_DetallesModel;
use App\Models\Facturas_Detalles_PagosModel;

class CompPedidosController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
       $tiendaId = session('tienda_actual');
     
       $pedidos=CompPedidosModel::Pedidos($tiendaId);
     
        return view('CompPedidos.CompPedido',compact('pedidos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $tiendaId = session('tienda_actual');
     
        $proveedores = ProveedoresModel::where('activo', '=','SI')->get();
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->get();
        return view('CompPedidos.CompPedidoCreate',compact('almacenes','metodos','proveedores'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CompPedidosCreateRequest $request)
    {
       
         //dd($request['cantidad_pago']);
        $articulos= json_decode($request['datos_articulos']); 
        //DD($articulos); 
        if($articulos  == NULL) //Valida que el arreglo de las herramientas no este vacio
        {
            return back()->withErrors(['articulos'=> 'Para realizar un pedido debe seleccionar uno o varios articulos'])->withInput();
        }
        $totales= json_decode($request['datos_totales']); 
        //dd($totales);
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        $IdAlmacen=$request->id_almacen;
        $IdMetodo=$request->id_metodo;
        $IdProveedor=$request->id_proveedor;
        $tiendaId = session('tienda_actual');
        $anioActual = Carbon::now()->year;
        $IdPedido= CompPedidosModel::max('id_pedido')+1;
        try
        { 
             DB::transaction(function () use ($request, $FechaActual, $IdPedido,$IdAlmacen,$IdProveedor,$IdMetodo,$articulos,$tiendaId,$totales,$anioActual)
            {

                if($request['cantidad_pago'] ==$totales[0]->total) 
                    {
                        $estado_pago='PAGADO';
                        $cantidad_pago=$request['cantidad_pago'];
                        $estado_recepcion='ORDENADO';     
                    }
                    elseif($request['cantidad_pago'] ==0 ||$request['cantidad_pago'] ==null)
                         {
                            $estado_pago='NO PAGADO';
                            $cantidad_pago=0;
                            $estado_recepcion='PENDIENTE';     
                         }
                    elseif($request['cantidad_pago'] < $totales[0]->total  && $request['cantidad_pago'] >0)                     
                           {
                            $estado_pago='PARCIAL';
                            $cantidad_pago=$request['cantidad_pago'];
                            $estado_recepcion='ORDENADO';     
                         }
                

                // Traer el último registro (puedes filtrar también por tienda/almacén si tu numeración es por tienda)
                $ultimaCompra = CompPedidosModel::where('id_tienda', $tiendaId)
                                ->orderByDesc('id_pedido')
                                ->first();
                $secuencia = 0;
                
                if ($ultimaCompra) {
                    // Año del último (toma fecha_creacion; si no, created_at)
                     $anioUltimo = Carbon::parse($ultimaCompra->fecha_creacion)->year; 


                    if ($anioUltimo == $anioActual) {
               
                        $secuencia = $ultimaCompra->codigo + 1;
                    } else {
                        $secuencia = 1; // nuevo año -> reinicia
                    }
                }
                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                 $codigoCompra = 'COMP' . $anioActual . $request->id_serie. $secuencia;

                 CompPedidosModel::create([
                    'id_pedido' =>    $IdPedido,
                    'id_tienda' =>    $tiendaId,
                    'id_proveedor' =>$IdProveedor,
                    'id_almacen' =>$IdAlmacen,
                    'estado_recepcion' =>$estado_recepcion,
                    'estado_pago' => $estado_pago,
                    'id_metodo' => $IdMetodo,
                    'cantidad_pago' => $cantidad_pago,
                    'impuesto' => $totales[0]->impuesto,
                    'descuento' => $totales[0]->descuento,
                    'envio' => $totales[0]->envio,
                    'total' => $totales[0]->total,
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'fecha' => $request['fecha_nacimiento'],
                    'id_serie' => $request->id_serie,
                    'codigo_compra'=>  $codigoCompra,
                    'codigo'=>  $secuencia
                  
                ]);
                
                foreach($articulos as $articulo)
                {
                    $IdPedidoDetalle= CompPedidos_DetallesModel::max('id_pedido_detalles')+1;
                    CompPedidos_DetallesModel::create([
                   
                        'id_pedido_detalles' =>  $IdPedidoDetalle,
                        'id_pedido' =>   $IdPedido,
                        'id_articulo' =>  $articulo->id_articulo,
                        'precio' =>  $articulo->precio_compra,
                        'cantidad' =>  $articulo->cantidad,
                        'total' =>  $articulo->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);

                    
                }


                
            });
            
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear La Compra '. $ex->getMessage())->withInput();
            }
        return redirect("comppedidos")->withSuccess('La Compra Ha sido Realizada Exitosamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $IdPedido)
    {
         $pedido= CompPedidosModel::Pedido($IdPedido);
        
        $articulos= CompPedidos_DetallesModel::Articulos($IdPedido);
        
      
       

        return view('CompPedidos.CompPedidoShow',compact('pedido','articulos'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $IdPedido)
    {
       
        $tiendaId = session('tienda_actual');
     
        $proveedores = ProveedoresModel::where('id_tienda', $tiendaId)->where('activo', 'SI')->get();
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->get();
          $pedido= CompPedidosModel::Pedido($IdPedido);
          
        
        $articulos= CompPedidos_DetallesModel::Articulos($IdPedido);
        return view('CompPedidos.CompPedidoEdit',compact('almacenes','metodos','proveedores','pedido','articulos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CompPedidosUpdateRequest $request, string $id)
    {
        $pagar=$request['pagar'];
        $pedido = CompPedidosModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
        $cantidad_pago=$pagar+$pedido->cantidad_pago; 
        
        if($cantidad_pago== $pedido->total && $cantidad_pago>$pedido->cantidad_pago)
        { 
             $estado_pago='PAGADO'; 
             
             $estado_recepcion='ORDENADO';     
        }
        elseif($cantidad_pago== $pedido->total  && $pedido->estado_recepcion=='PROCESADO')
        { 
             $estado_pago='PARCIAL';   
             $estado_recepcion=$pedido->estado_recepcion;     
        }
        elseif($cantidad_pago< $pedido->total && $cantidad_pago>0)
        { 
             $estado_pago='PARCIAL'; 
 
             $estado_recepcion='ORDENADO';     
        }

       
        try
         {
      
             $pedido->fill([
                
                'cantidad_pago' => $cantidad_pago,
                'estado_pago' => $estado_pago,
                'estado_recepcion'=> $estado_recepcion,
                
               
              
             ]);
             $pedido->save(); //actualizar empresa
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar El Pedido '.$ex->getMessage())->withInput();
            }

        return redirect()->route('comppedidos.edit', $id)->withSuccess('El Pedido Se Ha Actualizado Exitosamente');//
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $IdPedido)
    {
       try
        {   
            $estatus='ANULADO';
            CompPedidosModel::where('id_pedido', $IdPedido)
            ->update([
                'estado_recepcion' => $estatus,
                'estado_pago'      => $estatus,
            ]);
        
        }
        
        catch (Exception $ex)
        {
            return back()->withError('Ha Ocurrido Un Error Al Anular el Pedido '.$ex->getMessage()); 
        }
    
        
        return  redirect('comppedidos')->withSuccess('El Pedido Se Ha Anulado Exitosamente');
    }

public function BuscarArticulos(Request $request, $articulo,$idAlmacen, \App\Services\PreciosCatalogo $precios)
{
    $tiendaId = session('tienda_actual');
    $articulos = ArticulosModel::BuscarArticulos($articulo, $tiendaId,$idAlmacen);
    $precios->aplicar($articulos, $precios->paraOperacion((int) $tiendaId));
    //dd($articulos);
    return ['articulos' => $articulos];
}
public function BuscarArticulosCompras(Request $request, $articulo, \App\Services\PreciosCatalogo $precios)
{
    $tiendaId = session('tienda_actual');
    $articulos = ArticulosModel::BuscarArticulosCompras($articulo, $tiendaId);
    $precios->aplicar($articulos, $precios->paraOperacion((int) $tiendaId));
 
    return ['articulos' => $articulos];
}


   public function Imprimir($IdPedido)
    {
        
        $pedido= CompPedidosModel::Pedido($IdPedido);
        $articulos= CompPedidos_DetallesModel::Articulos($IdPedido);
   
         return view('CompPedidos.CompPedidoPDF', compact('pedido','articulos'));
    
        // $pdf = PDF::loadView('Albaranes.AlbaranPDF', compact('albaran','articulos'));
        // return $pdf->stream('FacturaAlbaran-'.$IdAlbaran.'.pdf');
    }


    public function CrearFactura($IdPedido)
    {
        $pedido= CompPedidosModel::Pedido($IdPedido);
        $FacturaCreada = FacturasModel::select('id_factura')
            ->whereRaw("CONCAT('-', origen, '-') LIKE ?", ['%-' . $IdPedido . '-%'])
            ->where('tipo', 'COMP')
            ->where('id_tienda', $pedido->id_tienda)
            ->first();

        $articulos= CompPedidos_DetallesModel::Articulos($IdPedido);
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        $IdFactura= FacturasModel::max('id_factura')+1;

        if($FacturaCreada==null)
        {
            try
            {
                DB::transaction(function () use ($pedido, $FechaActual,$IdPedido,$IdFactura,$articulos )
                {
                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                $anioActual = Carbon::now()->year;
                $tiendaId = session('tienda_actual');
            
                $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
              
             
               
                
                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                $codigoCompra = 'COMP' . $anioActual .$tiendaId. $pedido->id_serie. $pedido->codigo;
                

                FacturasModel::create([
                    'id_factura' =>    $IdFactura,
                    'id_tienda' =>    $tiendaId,
                    'codigo_factura' => $codigoCompra,
                    'id_cliente' => $pedido->id_proveedor,
                    'id_almacen' => $pedido->id_almacen,
                    'origen' => $IdPedido,
                    'tipo' => 'COMP',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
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
                        'id_pedido' =>   $IdPedido,
                        'id_articulo' =>  $articulo->id_articulo,
                        'precio' =>  $articulo->precio,
                        'cantidad' =>  $articulo->cantidad,
                        'total' =>  $articulo->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);

                    
                }
                
       
               
               CompPedidosModel::where('id_pedido', $IdPedido)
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


             
                    $IdFactura_Detalle_Pago= Facturas_Detalles_PagosModel::max('id_factura_detalles_pagos')+1;

                    Facturas_Detalles_PagosModel::create([
                        'id_factura_detalles_pagos' =>  $IdFactura_Detalle_Pago,
                        'id_factura' =>  $IdFactura,
                        'id_metodo' =>  $pedido->id_metodo,
                        'cantidad' =>  $pedido->cantidad_pago,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                
                });
            }
            
            catch (Exception $ex)
            {
                return back()->withError('Ha Ocurrido Un Error Al Crear La Factura '.$ex->getMessage()); 
            }
        }
       
         
      
        
          
        
        $pagos= Facturas_Detalles_PagosModel::Pagos($IdPedido);
      
        IF($FacturaCreada)
        {
             $pedidofactura=FacturasModel::Compras( $FacturaCreada->id_factura);
            return view('CompPedidos.CompPedidoFacturaGenerada', compact('pedidofactura','FacturaCreada'));
        }
        else
         {
             $pedidofactura=FacturasModel::Compras( $IdFactura);
            return view('CompPedidos.CompPedidoNuevoPDF', compact('pedidofactura','articulos','FacturaCreada'));
         }

    

    }

     public function VerFactura($Id_factura)
    {
      
      
        $pedidofactura=FacturasModel::Compras($Id_factura);
        abort_unless($pedidofactura && $pedidofactura->tipo === 'COMP', 404);
        
         $articulos=Facturas_DetallesModel::Articulos( $Id_factura);
        
    
            return view('CompPedidos.CompPedidoNuevoPDF', compact('pedidofactura','articulos'));
     

    

    }
     public function VerFacturaListado($Id_Pedido)
    {
       $tiendaId = session('tienda_actual');
        $FacturaCreada = FacturasModel::whereRaw("CONCAT('-', origen, '-') LIKE ?", ['%-' . $Id_Pedido . '-%'])
            ->where('tipo', 'COMP')
            ->where('id_tienda', $tiendaId)
            ->value('id_factura');

        $pedidofactura=FacturasModel::Compras($FacturaCreada);
       
        
        $articulos=Facturas_DetallesModel::Articulos( $FacturaCreada);
        
    
            return view('CompPedidos.CompPedidoNuevoPDF', compact('pedidofactura','articulos'));
     

    

    }

}
