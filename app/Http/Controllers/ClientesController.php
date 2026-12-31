<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ClientesModel;
use App\Models\Metodos_PagosModel;
use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\ClientesCreateRequest;
use App\Http\Requests\ClientesUpdateRequest;
use App\Models\GruposModel;
use App\Models\TarifasModel;
use App\Models\Usuarios_TiendasModel;

class ClientesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tiendaId = session('tienda_actual');
     
        $clientes = ClientesModel::where('id_tienda', $tiendaId)->get();
      
       
        return view('Clientes.Cliente',compact('clientes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
           $tiendaId = session('tienda_actual');
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        $grupos = GruposModel::where('id_tienda', $tiendaId)->get();
        $tarifas = TarifasModel::where('id_tienda', $tiendaId)->get();
        return view('Clientes.Formulario', compact('metodos', 'grupos', 'tarifas'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ClientesCreateRequest $request)
    {
        //dd($request);
        $tiendaId = session('tienda_actual');
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
     
        $IdCliente= ClientesModel::max('id_cliente')+1;
         try
        { 
             ClientesModel::create([
                    'id_cliente' =>  $IdCliente,
                    'id_tienda' =>  $tiendaId ,
                    'dni' =>  $request['dni'],
                    'nombre_cliente' => $request['nombre_cliente'],
                    'correo' => $request['correo'],
                    'direccion' => $request['direccion'],
                    'telefono'=> $request['telefono'],
                    'fecha_nacimiento'=> $request['fecha_nacimiento'],
                    'pais'=> $request['pais'],
                    'ciudad'=> $request['ciudad'],
                    'activo'=> 'SI',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,

                    'id_documento' => $request->id_documento,
                    'tipo' => $request->tipo,
                    'idioma' => $request['idioma'],
                    'id_agente' => $request->input('id_agente', '0'),
                    'id_tarifa' => $request->id_tarifa ,
                    'id_grupo' => $request->id_grupo,
                    'id_serie' => $request->input('id_serie', 'A'),
                    'id_metodo' => $request->id_metodo,
                    'dias' => $request['dias'],
                    'riesgo_actual' => $request->input('riesgo_actual', 0),
                    'riesgo_maximo' => $request['riesgo_maximo'],
                    'regimen' => $request->input('regimen', 'Régimen general'),
                    'excepcion' => $request->excepcion, 
                    'retencion' => $request->retencion, 
                    'telefono2' => $request['telefono2'],
                    'direccion2'=> $request['direccion2']
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear El Cliente '. $ex->getMessage())->withInput();
            }
        return redirect()->route('clientes.index')->withSuccess('El cliente se guardó correctamente.');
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
        $tiendaId = session('tienda_actual');
        $cliente = ClientesModel::where('id_tienda', $tiendaId)->findOrFail($id);
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        $grupos = GruposModel::where('id_tienda', $tiendaId)->get();
        $tarifas = TarifasModel::where('id_tienda', $tiendaId)->get();

        
        $agentes = Usuarios_TiendasModel::Usuarios($tiendaId)->unique('id')->sortBy('name');

        return view('Clientes.Formulario', compact('cliente', 'metodos', 'grupos', 'tarifas', 'agentes'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ClientesUpdateRequest $request, string $id)
    {
        
       try
         {
         $cliente = ClientesModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
           

            $cliente->fill($request->only([
                'correo', 'telefono', 'direccion', 'pais', 'ciudad', 'fecha_nacimiento',
                'id_documento', 'tipo', 'idioma', 'id_agente', 'id_tarifa', 'id_grupo',
                'id_serie', 'id_metodo', 'dias', 'riesgo_actual', 'riesgo_maximo',
                'regimen', 'excepcion', 'retencion', 'telefono2', 'direccion2',
            ]));
            $cliente->save(); //actualizar empresa
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar El Cliente '.$ex->getMessage())->withInput();
            }

        return redirect()->route('clientes.edit', $id)->withSuccess('El Cliente Se Ha Actualizado Exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $IdCliente)
    {
         try
        {   
  
            ClientesModel::where('id_cliente', $IdCliente)->where('id_tienda', session('tienda_actual'))
            ->update([
                'activo' =>'NO',
            ]);
        
        }

        
        catch (Exception $ex)
        {
            return back()->withError('Ha Ocurrido Un Error Al Anular El Cliente '.$ex->getMessage()); 
        }
    
        
        return  redirect('clientes')->withSuccess('El Clinte Se Ha Anulado Exitosamente');
    }



    public function Activar(string $IdCliente)
    {
        try
        {
            $cliente = ClientesModel::where('id_tienda', session('tienda_actual'))->findOrFail($IdCliente);
            $cliente->fill([
               'activo'=> 'SI'
                
            ]);
            $cliente->save(); 
        }
        catch (Exception $ex)
        {
            return redirect("clientes")->withError('Error Al Activar El Cliente '.$ex->getMessage());
        }
        return redirect("clientes")->withSuccess('El Cliente Ha Sido Activado Exitosamente');
    }



    public function Tarifas($id_cliente)
    {
        $tarifas = ClientesModel::Tarifas($id_cliente);

        if ($tarifas->isEmpty()) {
            // Sin tarifa asociada; devolvemos null (200) o 404 si prefieres:
            return response()->json(null); // o ->json(['message'=>'Tarifa no encontrada'], 404)
        }

        // Si el join devuelve una única tarifa por cliente, usamos la primera:
        $tarifa = $tarifas->first();

        return response()->json($tarifa);
    }





    public function HistorialClientes(Request $request,$id_clientes)
    {
    //DD($request);
        $tipo = $request->get('tipo')? $request->get('tipo') : 'TODOS';


        $total =  $request->get('total')? $request->get('total') : null;
        $fecha = $request->get('fecha')? $request->get('fecha') : null;

        $historial = ClientesModel::HistorialClientes($id_clientes,$tipo,$total,$fecha);
     

        if($request->has('pdf'))
        {
              $cliente= ClientesModel::where('id_tienda', session('tienda_actual'))->findOrFail($id_clientes);

            return view('Clientes.ClienteMovimientosPDF', compact('historial','cliente'));
        }
      
        return view('Clientes.ClienteHistorial', compact('historial','id_clientes'));
    }
    public function ImprimirMovimientos($id_cliente)
    {
        
        $cliente= ClientesModel::where('id_tienda', session('tienda_actual'))->findOrFail($id_cliente);
  
        // $historial = ClientesModel::HistorialClientes($id_cliente);
        return view('Clientes.ClienteMovimientosPDF', compact('historial','cliente'));
    
      
    }
}

