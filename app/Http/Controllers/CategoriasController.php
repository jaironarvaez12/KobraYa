<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CategoriasModel;
use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\CategoriasCreateRequest;
use App\Http\Requests\CategoriasUpdateRequest;
class CategoriasController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {   
        $tiendaId = session('tienda_actual');
     
        $categorias = CategoriasModel::where('id_tienda', $tiendaId)->get();
       
        return view('Categorias.Categoria',compact('categorias'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('Categorias.CategoriaCreate');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CategoriasCreateRequest $request)
    {
        
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
         $tiendaId = session('tienda_actual');
        $IdCategoria= CategoriasModel::max('id_categoria')+1;
         try
        { 
             CategoriasModel::create([
                    'id_categoria' =>  $IdCategoria,
                    'id_tienda' =>     $tiendaId,
                    'nombre_categoria' =>strtoupper($request['nombre_categoria']),
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear La Categoria '. $ex->getMessage())->withInput();
            }
        return redirect("categorias")->withSuccess('La Categoria Ha sido Creada Exitosamente');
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
        $categoria = CategoriasModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
        return view('Categorias.CategoriaEdit', compact('categoria'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CategoriasUpdateRequest $request, string $id)
    {
       try
         {

         $categoria = CategoriasModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);

           $categoria->fill([
                'nombre_categoria' => strtoupper($request['nombre_categoria']),
                
             ]);
            $categoria->save(); //actualizar unidad
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar La Categoria '.$ex->getMessage())->withInput();
            }

        return redirect()->route('categorias.edit', $id)->withSuccess('La Categoria Se Ha Actualizado Exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
