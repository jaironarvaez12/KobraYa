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
use App\Models\CompPedidosModel;
use App\Models\PresupuestosModel;
use App\Models\Presupuestos_DetallesModel;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Http\Requests\PresupuestosCreateRequest;
class PresupuestosController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tiendaId = session('tienda_actual');
       
        $presupuestos=PresupuestosModel::Presupuestos($tiendaId);
        $metodos= Metodos_PagosModel::where('id_tienda',$tiendaId)->get();
         
        return view('Presupuestos.Presupuesto',compact('presupuestos','metodos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $tiendaId = session('tienda_actual');
        // Solo almacenes de la tienda actual
        $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->get();
        $clientes = ClientesModel::where('id_tienda', $tiendaId)->where('activo', 'SI')->get();
        $articulos = ArticulosModel::where('id_tienda', $tiendaId)->where('activo', 'SI')->get();
        $metodos= Metodos_PagosModel::where('id_tienda',$tiendaId)->get();
        return view('Presupuestos.PresupuestoCreate',compact('clientes','almacenes','articulos','metodos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PresupuestosCreateRequest $request)
    {
        //dd($request['cantidad_pago']);
        $articulos= json_decode($request['datos_articulos']); 
        if($articulos  == NULL) //Valida que el arreglo de las herramientas no este vacio
        {
            return back()->withErrors(['datos_articulos'=> 'Para realizar un presupuesto debe seleccionar uno o varios articulos'])->withInput();
        }
        $totales= json_decode($request['datos_totales']); 
        //dd($totales);
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        $IdAlmacen=$request->id_almacen;
        $IdMetodo=$request->id_metodo;
        $IdCliente=$request->id_cliente;
        $tiendaId = session('tienda_actual');
         $anioActual = Carbon::now()->year;

        $IdPresupuesto= PresupuestosModel::max('id_presupuesto')+1;
        try
        { 
             DB::transaction(function () use ($request, $FechaActual, $IdPresupuesto,$IdAlmacen,$IdCliente,$IdMetodo,$articulos,$tiendaId,$totales,$anioActual)
            {


                 // Traer el último registro (puedes filtrar también por tienda/almacén si tu numeración es por tienda)
                $ultimoPresupuesto = PresupuestosModel::where('id_tienda', $tiendaId)
                                ->orderByDesc('id_presupuesto')
                                ->first();
                $secuencia = 0;

                if ($ultimoPresupuesto) {
                    // Año del último (toma fecha_creacion; si no, created_at)
                    $anioUltimo = Carbon::parse($ultimoPresupuesto->fecha_creacion)->year;  


                    if ($anioUltimo == $anioActual) {
               
                        $secuencia = $ultimoPresupuesto->codigo + 1;
                    } else {
                        $secuencia = 1; // nuevo año -> reinicia
                    }
                }
                // Formato del código: VENT + año + serie + secuencia con padding (ajusta el 5 si quieres otro largo)
                 $codigoPresupuesto = 'PRES' . $anioActual . $request->id_serie. $secuencia;
   
                 PresupuestosModel::create([
                    'id_presupuesto' =>    $IdPresupuesto,
                    'id_tienda' =>    $tiendaId,
                    'id_cliente' =>$IdCliente,
                    'id_almacen' =>$IdAlmacen,
                    'id_metodo' => $IdMetodo,
                    'impuesto' => $totales[0]->impuesto,
                    'descuento' => $totales[0]->descuento,
                    'envio' => $totales[0]->envio,
                    'total' => $totales[0]->total,
                    'estatus' => 'GENERADO',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'fecha' => $request['fecha_nacimiento'],
                    'id_serie' => $request->id_serie,
                    'codigo_presupuesto'=>  $codigoPresupuesto,
                    'codigo'=>  $secuencia
                
                  
                ]);
                
                foreach($articulos as $articulo)
                {
                    $IdPresupuestoDetalle= Presupuestos_DetallesModel::max('id_presupuesto_detalles')+1;
                    Presupuestos_DetallesModel::create([
                   
                        'id_presupuesto_detalles' => $IdPresupuestoDetalle,
                        'id_presupuesto' =>   $IdPresupuesto,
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
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear El Presupusto '. $ex->getMessage())->withInput();
            }
        return redirect("presupuestos")->withSuccess('El Presupuesto Ha sido Realizado Exitosamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $IdPresupuesto)
    {
         $presupuesto= PresupuestosModel::Presupuesto($IdPresupuesto);
        
        $articulos= Presupuestos_DetallesModel::Articulos($IdPresupuesto);
        
      
       

        return view('Presupuestos.PresupuestoShow',compact('presupuesto','articulos'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $IdPresupuesto)
    {
         $tiendaId = session('tienda_actual');
     
        $clientes = ClientesModel::where('id_tienda', $tiendaId)->where('activo', 'SI')->get();
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->get();
        $presupuesto= PresupuestosModel::Presupuesto($IdPresupuesto);
          
        
        $articulos= Presupuestos_DetallesModel::Articulos($IdPresupuesto);
        return view('Presupuestos.PresupuestoEdit',compact('almacenes','metodos','clientes','presupuesto','articulos'));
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
    public function destroy(string  $IdPresupuesto)
    {
        try
        {   
            $estatus='ANULADO';
            PresupuestosModel::where('id_presupuesto', $IdPresupuesto)->where('id_tienda', session('tienda_actual'))
            ->update([
                'estatus' => $estatus,
            ]);
        
        }
        
        catch (Exception $ex)
        {
            return back()->withError('Ha Ocurrido Un Error Al Anular el Presupuesto '.$ex->getMessage()); 
        }
    
        
        return  redirect('presupuestos')->withSuccess('El Presupuesto Se Ha Anulado Exitosamente');
    }


    public function Imprimir($IdPresupuesto)
    {
        $presupuesto= PresupuestosModel::Presupuesto($IdPresupuesto);
        
        $articulos= Presupuestos_DetallesModel::Articulos($IdPresupuesto);
 
        return view('Presupuestos.PresupuestoPDF', compact('presupuesto','articulos'));
    
    
    }
}
