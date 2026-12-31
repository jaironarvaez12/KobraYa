<?php

namespace App\Http\Controllers;

use App\Models\Albaranes_DetallesModel;
use App\Models\AlbaranesModel;
use App\Models\CompPedidosModel;
use App\Models\CompPedidos_DetallesModel;
use App\Models\Stock_AlmacenesModel;
use App\Models\Inve_MovimientosModel;
use Illuminate\Http\Request;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Requests\AlbaranesCreateRequest;
class AlbaranesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tiendaId = session('tienda_actual');
     
       $albaranes=AlbaranesModel::Albaranes($tiendaId);
     
        return view('Albaranes.Albaran',compact('albaranes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $tiendaId = session('tienda_actual');
     
        $pedidos=CompPedidosModel::Pedidos($tiendaId);
     
        return view('Albaranes.AlbaranCreate',compact('pedidos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //dd($Albaran[0]->id_pedido);
        $IdPedido=  $request['id_pedido'];
        $IdAlmacen = $request['id_almacen'];

        
        
        $Albaran = CompPedidos_DetallesModel::GenerarAlbaran($IdPedido, $IdAlmacen);
      
         $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        $tiendaId = session('tienda_actual');
         $anioActual = Carbon::now()->year;
        $IdAlbaran= AlbaranesModel::max('id_albaran')+1;
        try
        {
            DB::transaction(function () use($request,$Albaran,$FechaActual,$tiendaId,$IdAlbaran,$anioActual )
            {



                 // Traer el último registro (puedes filtrar también por tienda/almacén si tu numeración es por tienda)
                $ultimoAlbaran = AlbaranesModel::where('id_tienda', $tiendaId)
                                ->orderByDesc('id_albaran')
                                ->first();
                $secuencia = 0;

                if ($ultimoAlbaran) {
                    // Año del último (toma fecha_creacion; si no, created_at)
                    $anioUltimo = $ultimoAlbaran->fecha_creacion;


                    if ($anioUltimo == $anioActual) {
               
                        $secuencia = $ultimoAlbaran->codigo + 1;
                    } else {
                        $secuencia = 1; // nuevo año -> reinicia
                    }
                }
                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                $codigoAlbaran = 'ALBA' . $anioActual . $Albaran[0]->id_serie. $secuencia;

                $estatuspedido = CompPedidosModel::where('id_pedido', $Albaran[0]->id_pedido)->value('estado_recepcion');
                    if($estatuspedido!='ORDENADO Y FACTURADO')
                    {
                        $estatus='RECIBIDO';
                    }
                    else
                        {
                        $estatus='RECIBIDO Y FACTURADO';
                    }
                AlbaranesModel::create([
                    'id_albaran' =>    $IdAlbaran,
                    'id_pedido' =>    $Albaran[0]->id_pedido,
                    'id_tienda' =>    $tiendaId,
                  
                    'id_almacen' =>$Albaran[0]->id_almacen,
                    'estatus' =>$estatus,
                    
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'fecha' =>$FechaActual,
                    'codigo_albaran'=>  $codigoAlbaran ,
                    'codigo'=>  $secuencia

                ]);

                foreach($Albaran as $albaran)
                {
                    $IdAlbaranDetalle= Albaranes_DetallesModel::max('id_albaran_detalles')+1;
                    Albaranes_DetallesModel::create([
                   
                        'id_albaran_detalles' =>  $IdAlbaranDetalle,
                        'id_albaran' =>    $IdAlbaran,
                        'id_articulo' =>  $albaran->id_articulo,
                        'cantidad' =>  $albaran->cantidad,
                        'total' =>  $albaran->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                }

                CompPedidosModel::where('id_pedido', '=', $Albaran[0]->id_pedido)
               
                ->update(['estado_recepcion' => $estatus]);
            }); 
        }
        catch(Exception $ex)

        {
            return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear El Albaran. '.$ex->getMessage())->withInput();
        }
        return  redirect('albaranes')->withSuccess('El Albaran Se Ha Creado Exitosamente');

    }

    /**
     * Display the specified resource.
     */
    public function show(string $IdAlbaran)
    {
        $albaran= AlbaranesModel::Albaran($IdAlbaran);
        
        $articulos= Albaranes_DetallesModel::Articulos($IdAlbaran);
        
      
       

        return view('Albaranes.AlbaranShow',compact('albaran','articulos'));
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
    public function destroy(string $IdAlbaran)
    {
        try
        {   
            $estatus='ANULADO';
          
            AlbaranesModel::where('id_albaran', '=', $IdAlbaran )
            ->update(['estatus'=>$estatus]); 
        }
        
        catch (Exception $ex)
        {
            return back()->withError('Ha Ocurrido Un Error Al Anular el Albaran '.$ex->getMessage()); 
        }
    
        
        return  redirect('albaranes')->withSuccess('El Albaran Se Ha Anulado Exitosamente');
    }


    public function GenerarAlbaran(Request $request)
    {
      
        $IdPedido=  $request->id_pedido;
        $IdAlmacen = $request->id_almacen;
    
      
      
      

        $Albaran = CompPedidos_DetallesModel::GenerarAlbaran($IdPedido, $IdAlmacen);
       
        
        $AlbaranCreado = AlbaranesModel::select('id_albaran')->where('id_pedido', '=', $IdPedido)
            ->where('id_almacen', '=', $IdAlmacen)
            ->where('id_tienda', '=', $Albaran[0]->id_tienda)
            ->where('estatus', '!=', 'ANULADO')
            ->first();
      
        return view('Albaranes.AlbaranGenerar', compact('AlbaranCreado', 'Albaran'));
    }






    public function IngresarAlbaran(Request $request,$IdAlbaran)
    {
   
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
    
        try
        {   

            DB::transaction(function () use ($IdAlbaran,$FechaActual) 
            {
                
               
            $estatusalbaran = AlbaranesModel::where('id_albaran', $IdAlbaran)->value('estatus');
                    if($estatusalbaran!='RECIBIDO Y FACTURADO')
                    {
                        $estatus='PROCESADO';
                    }
                    else
                        {
                        $estatus='FACTURADO';
                    }
                AlbaranesModel::where('id_albaran', '=', $IdAlbaran )
                ->update(['estatus'=>$estatus]); 



            $articulos= Albaranes_DetallesModel::Articulos($IdAlbaran);
           
            foreach($articulos as $articulo)
            {


                 $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                        Inve_MovimientosModel::create([
                            'id_movimiento' => $IdMovimiento, 
                            'id_articulo'   => $articulo->id_articulo,
                            'cantidad'      =>  $articulo->cantidad,     
                            'id_almacen'    => $articulo->id_almacen,
                            'origen'        => $IdAlbaran,
                            'tipo'          => 'COMP',
                            'entrada'       =>  0,
                            'salida'        => $articulo->cantidad,
                            'fecha'         => $FechaActual,
                            'estatus'       => 'PROCESADO',
                        ]);

                    $stock = Stock_AlmacenesModel::where([
                        ['id_articulo', '=', $articulo->id_articulo],
                        ['id_almacen', '=', $articulo->id_almacen]
                      
                    ])->value('stock_actual');
                    
                   
                    if(is_null($stock))
                    {
                        Stock_AlmacenesModel::create([
                           'id_almacen'=> $articulo->id_almacen,
                           'id_articulo'=> $articulo->id_articulo,
                           'stock_actual'=> $articulo->cantidad,
                           'creado_por' => Auth::user()->id,
                           'fecha_creacion' =>  $FechaActual,
                        
                        ]);
                    }
                    else
                    {
                        Stock_AlmacenesModel::where('id_articulo', '=', $articulo->id_articulo)
                        ->where('id_almacen', '=', $articulo->id_almacen)
                        ->update(['stock_actual' => ($stock + $articulo->cantidad)]);
                    }




                    
            }

            $pedido = AlbaranesModel::where([
                 ['id_albaran', '=', $IdAlbaran]
                
            ])->value('id_pedido');
                    

              CompPedidosModel::where('id_pedido', '=', $pedido)
                ->update([
                    'estado_recepcion' => DB::raw("
                        CASE 
                            WHEN estado_recepcion = 'RECIBIDO Y FACTURADO' THEN 'FACTURADO'
                            ELSE 'PROCESADO'
                        END
                    "),
                ]);
               
        });

            
        }
        catch (Exception $ex)
        {
            return back()->withError('Ha Ocurrido Un Error Al Procesar Los productos '.$ex->getMessage()); 
        }
        
       

        return back()->withSuccess('El Albaran Ha Sido Procesado');
    }



      public function Imprimir($IdAlbaran)
    {
         $albaran= AlbaranesModel::Albaran($IdAlbaran);
        
        $articulos= Albaranes_DetallesModel::Articulos($IdAlbaran);
         return view('Albaranes.AlbaranPDF', compact('albaran','articulos'));
    
        // $pdf = PDF::loadView('Albaranes.AlbaranPDF', compact('albaran','articulos'));
        // return $pdf->stream('FacturaAlbaran-'.$IdAlbaran.'.pdf');
    }
}
