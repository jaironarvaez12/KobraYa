<?php

namespace App\Http\Controllers;
use App\Models\UnidadesModel;

use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Http\Requests\UnidadesCreateRequest;
use App\Http\Requests\UnidadesUpdateRequest;
class UnidadesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        
        $tiendaId = session('tienda_actual');
     
        $unidades = UnidadesModel::where('id_tienda', $tiendaId)->get();
       
        return view('Unidades.Unidad',compact('unidades'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('Unidades.UnidadCreate');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UnidadesCreateRequest $request)
    {
      //dd($request);



        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        $tiendaId = session('tienda_actual');
        $IdUnidad= UnidadesModel::max('id_unidad')+1;
         try
        { 
             UnidadesModel::create([
                    'id_unidad' =>    $IdUnidad,
                    'id_tienda' =>    $tiendaId,
                    'nombre_unidad' =>strtoupper($request['nombre_unidad']),
                    'abreviatura_unidad' =>strtoupper( $request['abreviatura_unidad']),
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear La Unidad '. $ex->getMessage())->withInput();
            }
        return redirect("unidades")->withSuccess('La Unidad Ha sido Creada Exitosamente');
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
       $unidad = UnidadesModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
        return view('Unidades.UnidadEdit', compact('unidad'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UnidadesUpdateRequest $request, string $id)
    {
       try
         {

         $unidad = UnidadesModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);

            $unidad->fill([
                'abreviatura_unidad' => strtoupper($request['abreviatura_unidad']),
                
             ]);
            $unidad->save(); //actualizar unidad
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar La Unidad '.$ex->getMessage())->withInput();
            }

        return redirect()->route('unidades.edit', $id)->withSuccess('La Unidad Se Ha Actualizado Exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
