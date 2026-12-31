<?php

namespace App\Http\Controllers;

use App\Models\FiscalModel;
use Illuminate\Http\Request;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\FiscalCreateRequest;
use App\Http\Requests\FiscalUpdateRequest;
class FiscalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $documentos = FiscalModel::where('id_tienda', session('tienda_actual'))->get();
  
       
        return view('Fiscal.Fiscal',compact('documentos'));  //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        
        return view('Fiscal.FiscalCreate');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(FiscalCreateRequest $request)
    {
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
      
        $IdFiscal= FiscalModel::max('id_fiscal')+1;
         try
        { 
             FiscalModel::create([
                    'id_tienda' => session('tienda_actual'),
                    'id_fiscal' =>    $IdFiscal,
                    'nombre' =>strtoupper($request['nombre_documento']),
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear El Documento Fiscal '. $ex->getMessage())->withInput();
            }
        return redirect("fiscal")->withSuccess('El Documento Fiscal Ha sido Creada Exitosamente');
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
        $documento = FiscalModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
        return view('Fiscal.FiscalEdit', compact('documento'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(FiscalUpdateRequest $request, string $id)
    {
       try
         {

          $documento = FiscalModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);

            $documento->fill([
                'nombre' => strtoupper($request['nombre_documento']),
                
             ]);
            $documento->save(); //actualizar unidad
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar El Documento Fiscal '.$ex->getMessage())->withInput();
            }

        return redirect()->route('fiscal.edit', $id)->withSuccess('El Documento Fiscal Se Ha Actualizado Exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
