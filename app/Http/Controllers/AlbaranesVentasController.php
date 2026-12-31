<?php

namespace App\Http\Controllers;

use App\Models\Albaranes_Ventas_DetallesModel;
use App\Models\Albaranes_VentasModel;
use App\Models\Inve_MovimientosModel;
use App\Models\Punto_Venta_Detalles_PagosModel;
use App\Models\Punto_Venta_DetallesModel;
use App\Models\Punto_VentaModel;
use App\Models\Stock_AlmacenesModel;
use Illuminate\Http\Request;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
class AlbaranesVentasController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
      $tiendaId = session('tienda_actual');
     
       $albaranes=Albaranes_VentasModel::Albaranes($tiendaId);
     
        return view('AlbaranesVentas.Albaran',compact('albaranes'));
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
    public function store(Request $request)
    {
        //dd($Albaran[0]->id_pedido);
        $IdVenta=  $request['id_venta'];
        $IdAlmacen = $request['id_almacen'];

        
        
        $Albaran = Punto_Venta_DetallesModel::GenerarAlbaran($IdVenta, $IdAlmacen);
      
         $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        $tiendaId = session('tienda_actual');
         $anioActual = Carbon::now()->year;
        $IdAlbaran= Albaranes_VentasModel::max('id_albaran_venta')+1;
        try
        {
            DB::transaction(function () use($request,$Albaran,$FechaActual,$tiendaId,$IdAlbaran,$anioActual )
            {



                 // Traer el último registro (puedes filtrar también por tienda/almacén si tu numeración es por tienda)
                $ultimoAlbaran = Albaranes_VentasModel::where('id_tienda', $tiendaId)
                                ->orderByDesc('id_albaran_venta')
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
                 $estatuspedido = Punto_VentaModel::where('id_venta', $Albaran[0]->id_venta)->value('estatus');
                    if($estatuspedido!='EN PROCESO Y FACTURADO')
                    {
                        $estatus='DESPACHADO ';
                    }
                    else
                        {
                        $estatus='DESPACHADO Y FACTURADO';
                    }
                Albaranes_VentasModel::create([
                    'id_albaran_venta' =>    $IdAlbaran,
                    'id_venta' =>    $Albaran[0]->id_venta,
                    'id_tienda' =>    $tiendaId,
                  
                    'id_almacen' =>$Albaran[0]->id_almacen,
                    'estatus' =>'DESPACHADO',
                    
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'fecha' =>$FechaActual,
                    'codigo_albaran'=>  $codigoAlbaran ,
                    'codigo'=>  $secuencia

                ]);

                foreach($Albaran as $albaran)
                {
                    $IdAlbaranDetalle= Albaranes_Ventas_DetallesModel::max('id_albaran_detalles')+1;
                    Albaranes_Ventas_DetallesModel::create([
                   
                        'id_albaran_detalles' =>  $IdAlbaranDetalle,
                        'id_albaran_venta' =>    $IdAlbaran,
                        'id_articulo' =>  $albaran->id_articulo,
                        'cantidad' =>  $albaran->cantidad,
                        'total' =>  $albaran->total,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                }
                
                 
            }); 
        }
        catch(Exception $ex)

        {
            return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear El Albaran. '.$ex->getMessage())->withInput();
        }
        return  redirect('albaranesventas')->withSuccess('El Albaran Se Ha Creado Exitosamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $IdAlbaran)
    {
        $albaran=  Albaranes_VentasModel::Albaran($IdAlbaran);
        
        $articulos= Albaranes_Ventas_DetallesModel::Articulos($IdAlbaran);
        
      
       

        return view('AlbaranesVentas.AlbaranShow',compact('albaran','articulos'));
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
          
            Albaranes_VentasModel::where('id_albaran_venta', '=', $IdAlbaran )
            ->update(['estatus'=>$estatus]); 
        }
        
        catch (Exception $ex)
        {
            return back()->withError('Ha Ocurrido Un Error Al Anular el Albaran '.$ex->getMessage()); 
        }
    
        
        return  redirect('albaranesventas')->withSuccess('El Albaran Se Ha Anulado Exitosamente');
    }


    public function GenerarAlbaran(Request $request)
    {
      
        $IdVenta=  $request->id_venta;
        $IdAlmacen = $request->id_almacen;
    
      
      
      

        $Albaran = Punto_Venta_DetallesModel::GenerarAlbaran($IdVenta, $IdAlmacen);
       
        
        $AlbaranCreado = Albaranes_VentasModel::select('id_albaran_venta')->where('id_venta', '=', $IdVenta)
            ->where('id_almacen', '=', $IdAlmacen)
            ->where('id_tienda', '=', $Albaran[0]->id_tienda)
            ->where('estatus', '!=', 'ANULADO')
            ->first();
      
        return view('AlbaranesVentas.AlbaranGenerar', compact('AlbaranCreado', 'Albaran'));
    }

    public function IngresarAlbaran(Request $request,$IdAlbaran)
    {
   
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
    
        try
        {   

            DB::transaction(function () use ($IdAlbaran,$FechaActual) 
            {
                
                $estatus = 'PROCESADO';  

               

                $estatusalbaran =  Albaranes_VentasModel::where('id_albaran_venta', $IdAlbaran)->value('estatus');
                    if($estatusalbaran!='DESPACHADO Y FACTURADO')
                    {
                        $estatus='PROCESADO';
                    }
                    else
                        {
                        $estatus='FACTURADO';
                    }
                Albaranes_VentasModel::where('id_albaran_venta', '=', $IdAlbaran )
                ->update(['estatus'=>$estatus]); 



            $articulos= Albaranes_Ventas_DetallesModel::Articulos($IdAlbaran);
           
            foreach($articulos as $articulo)
            {


                 $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                        Inve_MovimientosModel::create([
                            'id_movimiento' => $IdMovimiento, 
                            'id_articulo'   => $articulo->id_articulo,
                            'cantidad'      =>  $articulo->cantidad,     
                            'id_almacen'    => $articulo->id_almacen,
                            'origen'        => $IdAlbaran,
                            'tipo'          => 'VENT',
                            'entrada'       =>  0,
                            'salida'        => $articulo->cantidad,
                            'fecha'         => $FechaActual,
                            'estatus'       => 'PROCESADO',
                        ]);

                    $stock = Stock_AlmacenesModel::where([
                        ['id_articulo', '=', $articulo->id_articulo],
                        ['id_almacen', '=', $articulo->id_almacen],
                      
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
                            ->where('id_almacen', '=', $articulo->id_almacen)
                            ->update(['stock_actual' => ($stock - $cantidad)]);
                    }
                    
            }

            $pedido = Albaranes_VentasModel::where([
                 ['id_albaran_venta', '=', $IdAlbaran]
                
            ])->value('id_venta');
                    

                Punto_VentaModel::where('id_venta', '=', $pedido)
               
                    ->update([ 'estatus' => DB::raw("
                            CASE 
                                WHEN estatus = 'EN PROCESO Y FACTURADO' THEN 'FACTURADO'
                                ELSE 'CERRADO'
                            END
                        "),]);
               
            });

           
        }
       catch(\Exception $ex)
        {
            return back()->withError('Ha Ocurrido Un Error Al Procesar Los productos '.$ex->getMessage()); 
        }
        
       

        return back()->withSuccess('El Albaran Ha Sido Procesado');
    }


     public function Imprimir($IdAlbaran)
    {
         $albaran= Albaranes_VentasModel::Albaran($IdAlbaran);
        
        $articulos= Albaranes_Ventas_DetallesModel::Articulos($IdAlbaran);
         return view('AlbaranesVentas.AlbaranPDF', compact('albaran','articulos'));
    
        // $pdf = PDF::loadView('Albaranes.AlbaranPDF', compact('albaran','articulos'));
        // return $pdf->stream('FacturaAlbaran-'.$IdAlbaran.'.pdf');
    }
}
