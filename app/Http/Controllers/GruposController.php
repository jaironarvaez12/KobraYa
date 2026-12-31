<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GruposModel;

use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\FiscalCreateRequest;
use App\Http\Requests\FiscalUpdateRequest;

class GruposController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
       $grupos = GruposModel::where('id_tienda', session('tienda_actual'))->get();
       
  
       
        return view('Grupos.Grupo',compact('grupos'));  
    
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
         return view('Grupos.GrupoCreate');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // dd($request);
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
      
        $IdGrupo= GruposModel::max('id_grupo_cliente')+1;
         try
        { 
             GruposModel::create([
                    'id_tienda' => session('tienda_actual'),
                    'id_grupo_cliente' =>    $IdGrupo,
                    'nombre_grupo' =>strtoupper($request['nombre_grupo']),
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear El Grupo '. $ex->getMessage())->withInput();
            }
        return redirect("grupos")->withSuccess('El Grupo Ha sido Creado Exitosamente');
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
        $grupo = GruposModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
        return view('Grupos.GrupoEdit', compact('grupo'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
         try
         {

           $grupo = GruposModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);

            $grupo->fill([
               'nombre_grupo' =>strtoupper($request['nombre_grupo']),
                
                
                
             ]);
            $grupo->save(); //actualizar unidad
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar El Grupo '.$ex->getMessage())->withInput();
            }

        return redirect()->route('grupos.edit', $id)->withSuccess('El Grupo Se Ha Actualizado Exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
