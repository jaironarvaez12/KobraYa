<?php

namespace App\Http\Controllers;

use App\Models\TarifasModel;
use Illuminate\Http\Request;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\FiscalCreateRequest;
use App\Http\Requests\FiscalUpdateRequest;
class TarifasController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tarifas = TarifasModel::where('id_tienda', session('tienda_actual'))->get();
       
  
       
        return view('Tarifas.Tarifa',compact('tarifas'));  //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
         return view('Tarifas.TarifaCreate');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
       // dd($request);
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
      
        $IdTarifa= TarifasModel::max('id_tarifa')+1;
         try
        { 
             TarifasModel::create([
                    'id_tienda' => session('tienda_actual'),
                    'id_tarifa' =>    $IdTarifa,
                    'nombre_tarifa' =>strtoupper($request['nombre_tarifa']),
                    'margen' =>$request['margen'],
                    'redondeo' =>$request['redondeo'],
                    'ajustar' =>strtoupper($request['ajustar']),
                    'menos' =>$request['menos'],
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear La Tarifa '. $ex->getMessage())->withInput();
            }
        return redirect("tarifas")->withSuccess('La Tarifa Ha sido Creada Exitosamente');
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
        $tarifa = TarifasModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
        return view('Tarifas.TarifaEdit', compact('tarifa'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
       try
         {

          $tarifa = TarifasModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);

            $tarifa->fill([
               'nombre_tarifa' =>strtoupper($request['nombre_tarifa']),
                    'margen' =>$request['margen'],
                    'redondeo' =>$request['redondeo'],
                    'ajustar' =>strtoupper($request['ajustar']),
                    'menos' =>$request['menos'],
                
                
             ]);
            $tarifa->save(); //actualizar unidad
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar La Tarifa '.$ex->getMessage())->withInput();
            }

        return redirect()->route('tarifas.edit', $id)->withSuccess('La Tarifa Se Ha Actualizado Exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
