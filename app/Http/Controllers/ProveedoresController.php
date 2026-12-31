<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProveedoresModel;
use App\Models\Metodos_PagosModel;
use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\ProveedoresCreateRequest;
use App\Http\Requests\ProveedoresUpdateRequest;
class ProveedoresController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
         $tiendaId = session('tienda_actual');
     
        $proveedores = ProveedoresModel::where('id_tienda', $tiendaId)->get();
      

  
       
        return view('Proveedores.Proveedor',compact('proveedores'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        
           $tiendaId = session('tienda_actual');
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        return view('Proveedores.Formulario', compact('metodos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProveedoresCreateRequest $request)
    {
      
        $tiendaId = session('tienda_actual');
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
     
        $IdProveedor= ProveedoresModel::max('id_proveedor')+1;
         try
        { 
             ProveedoresModel::create([
                    'id_proveedor' =>  $IdProveedor,
                    'id_tienda' =>  $tiendaId,
                    'dni' => $request['dni'],
                    'nombre_proveedor' => $request['nombre_proveedor'],
                    'correo' => $request['correo'],
                    'direccion' => $request['direccion'],
                    'telefono'=> $request['telefono'],
                    'pais'=> $request['pais'],
                    'ciudad'=> $request['ciudad'],
                    'activo'=> 'SI',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,


                    'id_documento' => $request->id_documento,
                    'tipo' =>  $request->tipo,
                    'id_serie' => $request->input('id_serie', 'A'),
                    'id_metodo' =>  $request->id_metodo,
                    'regimen' => $request->input('regimen', 'Régimen general'),
                    'retencion' => $request->retencion,
                    'telefono2' =>  $request['telefono2'], 
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear El Proveedor '. $ex->getMessage())->withInput();
            }
        return redirect()->route('proveedores.index')->withSuccess('El proveedor se guardó correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $tiendaId = session('tienda_actual');
        $proveedor = ProveedoresModel::where('id_tienda', $tiendaId)->findOrFail($id);
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->get();
        return view('Proveedores.Formulario', compact('proveedor', 'metodos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProveedoresUpdateRequest $request, string $id)
    {
      try
         {
         $proveedor = ProveedoresModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
           

            $proveedor->fill($request->only([
                'correo', 'telefono', 'direccion', 'pais', 'ciudad', 'id_serie',
                'id_metodo', 'regimen', 'retencion', 'telefono2',
            ]));
            $proveedor->save(); //actualizar empresa
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar El Proveedor '.$ex->getMessage())->withInput();
            }

        return redirect()->route('proveedores.edit', $id)->withSuccess('El Proveedor Se Ha Actualizado Exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $IdProveedor)
    {
    
        try
        {   
  
            ProveedoresModel::where('id_proveedor', $IdProveedor)->where('id_tienda', session('tienda_actual'))
            ->update([
                'activo' =>'NO',
            ]);
        
        }

        
        catch (Exception $ex)
        {
            return back()->withError('Ha Ocurrido Un Error Al Anular El Presupuesto '.$ex->getMessage()); 
        }
    
        
        return  redirect('proveedores')->withSuccess('El Proveedor Se Ha Anulado Exitosamente');
    }



     public function Activar(string $IdProveedor)
    {
        try
        {
            $proveedor= ProveedoresModel::where('id_tienda', session('tienda_actual'))->findOrFail($IdProveedor);
            $proveedor->fill([
               'activo'=> 'SI'
                
            ]);
            $proveedor->save(); 
        }
        catch (Exception $ex)
        {
            return redirect("proveedores")->withError('Error Al Activar El Proveedor '.$ex->getMessage());
        }
        return redirect("proveedores")->withSuccess('El Proveedor Ha Sido Activado Exitosamente');
    }
}
