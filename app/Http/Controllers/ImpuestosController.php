<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ImpuestosModel;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\ImpuestosCreateRequest;
use App\Http\Requests\ImpuestosUpdateRequest;
class ImpuestosController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $impuestos = ImpuestosModel::where('id_tienda', session('tienda_actual'))->get();
  
       
        return view('Impuestos.Impuesto',compact('impuestos'));  //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('Impuestos.ImpuestoCreate');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ImpuestosCreateRequest $request)
    {
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
      
        $IdImpuesto= ImpuestosModel::max('id_impuesto')+1;
         try
        { 
             ImpuestosModel::create([
                    'id_tienda' => session('tienda_actual'),
                    'id_impuesto' =>    $IdImpuesto,
                    'nombre_impuesto' =>strtoupper($request['nombre_impuesto']),
                    'porcentaje' =>$request['porcentaje'],
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear El Impuesto '. $ex->getMessage())->withInput();
            }
        return redirect("impuestos")->withSuccess('El Impuesto Ha sido Creado Exitosamente');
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
       $impuesto = ImpuestosModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
        return view('Impuestos.ImpuestoEdit', compact('impuesto'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ImpuestosUpdateRequest $request, string $id)
    {
         try
         {

          $impuesto = ImpuestosModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);

            $impuesto->fill([
                'nombre_impuesto' => strtoupper($request['nombre_impuesto']),
                'porcentaje' =>$request['porcentaje'],
                
             ]);
            $impuesto->save(); //actualizar unidad
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar El Impuesto '.$ex->getMessage())->withInput();
            }

        return redirect()->route('impuestos.edit', $id)->withSuccess('El Impuesto Se Ha Actualizado Exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
