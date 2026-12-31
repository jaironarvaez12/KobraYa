<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Metodos_PagosModel;
use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\MetodosPagosCreateRequest;
use App\Http\Requests\MetodosPagosUpdateRequest;
use Illuminate\Validation\ValidationException;
class MetodosPagosController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tiendaId = session('tienda_actual');
     
        $metodos = Metodos_PagosModel::with(['cuentaBancaria' => fn ($q) => $q->where('id_tienda', $tiendaId)])->where('id_tienda', $tiendaId)->get();
       
        return view('MetodosPagos.MetodoPago',compact('metodos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('MetodosPagos.MetodoPagoCreate');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MetodosPagosCreateRequest $request)
    {
        [$datosConfigurados, $datosPago] = $this->prepararDatosPago($request);
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        $tiendaId = session('tienda_actual');
        $IdMetodo = ((int) Metodos_PagosModel::max('id_metodo')) + 1;
         try
        { 
             Metodos_PagosModel::create([
                    'id_metodo' =>    $IdMetodo,
                    'id_tienda' =>    $tiendaId,
                    'nombre_metodo' =>strtoupper($request['nombre_metodo']),
                    'datos_pago' => $datosPago,
                    'datos_configurados' => $datosConfigurados ?: null,
                    'cuenta_bancaria_id' => $request->input('cuenta_bancaria_id') ?: null,
                    'aplica_igtf' => $request->boolean('aplica_igtf'),
                    'requiere_comprobante' => $request->boolean('requiere_comprobante'),
                    'visible_web' => $request->boolean('visible_web'),
                    'activo' =>'SI',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear El Metodo de Pago '. $ex->getMessage())->withInput();
            }
        return redirect("metodos_pagos")->withSuccess('El Metodo de Pago Ha sido Creado Exitosamente');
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
    public function edit(string $IdMetodo)
    {
         
         $metodo = Metodos_PagosModel::where('id_tienda', session('tienda_actual'))->findOrFail($IdMetodo);
         return view('MetodosPagos.MetodoPagoEdit', compact('metodo'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MetodosPagosUpdateRequest $request, string $IdMetodo)
    {
        [$datosConfigurados, $datosPago] = $this->prepararDatosPago($request);

        try
         {

           $metodo = Metodos_PagosModel::where('id_tienda', session('tienda_actual'))->findOrFail($IdMetodo);
        
           
                 $metodo->fill([
                
                    'nombre_metodo'=> strtoupper($request['nombre_metodo']),
                    'datos_pago' => $datosPago,
                    'datos_configurados' => $datosConfigurados ?: null,
                    'cuenta_bancaria_id' => $request->has('cuenta_bancaria_id') ? ($request->input('cuenta_bancaria_id') ?: null) : $metodo->cuenta_bancaria_id,
                    'aplica_igtf' => $request->boolean('aplica_igtf'),
                    'requiere_comprobante' => $request->boolean('requiere_comprobante'),
                    'visible_web' => $request->boolean('visible_web'),
               
                ]);
               $metodo->save(); //actualizar empresa
            

        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar El Metodo de Pago '.$ex->getMessage())->withInput();
            }

        return redirect()->route('metodos_pagos.edit', $IdMetodo)->withSuccess('El Metodo de Pago Se Ha Actualizado Exitosamente');
    }

    /**
     * Conserva un texto listo para mostrar en la tienda web y, a la vez,
     * guarda los campos por separado para que el comercio pueda editarlos.
     */
    private function prepararDatosPago(Request $request): array
    {
        $permitidos = ['tipo', 'banco', 'titular', 'documento', 'telefono', 'cuenta', 'correo', 'instrucciones'];
        $datos = collect($request->input('datos_configurados', []))
            ->only($permitidos)
            ->map(fn ($valor) => is_string($valor) ? trim($valor) : $valor)
            ->filter(fn ($valor) => $valor !== null && $valor !== '')
            ->all();

        // Compatibilidad con formularios y registros anteriores al editor estructurado.
        if (empty($datos['instrucciones'])) {
            $instruccionesAnteriores = trim((string) $request->input('datos_pago', ''));
            if ($instruccionesAnteriores !== '') {
                $datos['instrucciones'] = $instruccionesAnteriores;
            }
        }

        $etiquetas = [
            'banco' => 'Banco',
            'titular' => 'Titular',
            'documento' => 'Cédula / RIF',
            'telefono' => 'Teléfono',
            'cuenta' => 'Cuenta / referencia',
            'correo' => 'Correo',
        ];
        $lineas = [];
        foreach ($etiquetas as $campo => $etiqueta) {
            if (! empty($datos[$campo])) {
                $lineas[] = $etiqueta.': '.$datos[$campo];
            }
        }
        if (! empty($datos['instrucciones'])) {
            $lineas[] = $datos['instrucciones'];
        }

        $datosPago = $lineas ? implode("\n", $lineas) : null;
        if (($datos['tipo'] ?? '') === 'EFECTIVO' && $request->filled('cuenta_bancaria_id')) {
            throw ValidationException::withMessages(['cuenta_bancaria_id' => 'El efectivo se controla en caja. Usa una cuenta bancaria para los pagos electrónicos.']);
        }
        if ($request->boolean('visible_web') && $datosPago === null) {
            throw ValidationException::withMessages([
                'datos_configurados.instrucciones' => 'Configura al menos un dato o una instrucción para el cliente.',
            ]);
        }

        return [$datos, $datosPago];
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
