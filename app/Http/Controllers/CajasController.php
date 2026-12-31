<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CajasModel;
use App\Models\Punto_VentaModel;

use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\FiscalCreateRequest;
use App\Http\Requests\FiscalUpdateRequest;
use App\Models\Historial_CajasModel;

class CajasController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tiendaId = session('tienda_actual');
       $cajas = CajasModel::where('id_tienda', $tiendaId)->get();
       
  
       
        return view('Cajas.Caja',compact('cajas'));  
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
       return view('Cajas.CajaCreate');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate(['nombre_caja' => ['required', 'string', 'max:100']]);
        // dd($request);
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
       $tiendaId = session('tienda_actual');
        $IdCaja= CajasModel::max('id_caja')+1;
         try
        { 
             CajasModel::create([
                    'id_caja' =>    $IdCaja,
                    'nombre_caja' =>strtoupper($request['nombre_caja']),
                    'id_tienda' =>$tiendaId,
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                
                  
                ]); 
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear La Caja '. $ex->getMessage())->withInput();
            }
        return redirect("cajas")->withSuccess('la Caja Ha sido Creada Exitosamente');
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
         $caja = CajasModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);
        return view('Cajas.CajaEdit', compact('caja'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
         try
         {

          $caja = CajasModel::where('id_tienda', session('tienda_actual'))->findOrFail($id);

            $caja->fill([
               'nombre_caja' =>strtoupper($request['nombre_caja']),
                
                
                
             ]);
            $caja->save(); //actualizar unidad
        }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar La Caja '.$ex->getMessage())->withInput();
            }

        return redirect()->route('cajas.edit', $id)->withSuccess('La Caja Se Ha Actualizado Exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }


public function abrir(Request $request)
{
    $request->validate([
        'id_caja'         => 'required|integer|exists:cajas,id_caja',
        'dinero_remanente' => 'nullable|numeric|min:0',
        'current_hist_id' => 'nullable|integer',
    ]);

    $caja = CajasModel::where('id_caja', $request->id_caja)
        ->where('id_tienda', session('tienda_actual'))
        ->first();
    if (! $caja) {
        return response()->json(['ok' => false, 'message' => 'La caja no pertenece a la tienda activa.'], 422);
    }

    $hoy = now('America/Caracas')->toDateString();

    // 1) Si el frontend dice que ya tiene uno guardado, validar que siga ABIERTA y sea de hoy
    if ($request->filled('current_hist_id')) {
        $actual = Historial_CajasModel::where('id_historial_caja', $request->current_hist_id)
            ->whereHas('caja', fn ($query) => $query->where('id_tienda', session('tienda_actual')))
            ->first();
        if ($actual && strtoupper($actual->estatus) === 'ABIERTA') {
            $fechaActual = Carbon::parse($actual->fecha_creacion, config('app.timezone'))->timezone('America/Caracas')->toDateString();
            if ($fechaActual === $hoy && (string)$actual->id_caja === (string)$request->id_caja) {
                // OK: continuar con el guardado
                return response()->json([
                    'ok'                 => true,
                    'continuar'          => true,
                    'id_caja'            => (string) $request->id_caja,
                    'id_historial_caja'  => (int) $actual->id_historial_caja,
                    'fecha_creacion'     => $fechaActual,
                ], 200);
            }
        }
        // Si llega aquí, lo guardado NO sirve (cerrado, otro día o otra caja) → el backend seguirá con la lógica normal
    }

    // 2) Buscar si hay una ABIERTA para esa caja
    $abierta = Historial_CajasModel::where('id_caja', $request->id_caja)
        ->whereHas('caja', fn ($query) => $query->where('id_tienda', session('tienda_actual')))
        ->where('estatus', 'ABIERTA')
        ->orderByDesc('fecha_creacion')
        ->first();

    if ($abierta) {
        $fechaAbierta = Carbon::parse($abierta->fecha_creacion, config('app.timezone'))->timezone('America/Caracas')->toDateString();
      
        if ($fechaAbierta === $hoy) {
            // Continuar con la ABIERTA de hoy
            return response()->json([
                'ok'                 => true,
                'continuar'          => true,
                'id_caja'            => (string) $request->id_caja,
                'id_historial_caja'  => (int) $abierta->id_historial_caja,
                'fecha_creacion'     => $fechaAbierta,
            ], 200);
        }

        // Hay ABIERTA de otro día → exigir cierre primero
        return response()->json([
            'ok'                 => false,
            'needs_close'        => true,
            'message'            => "La caja tiene un historial ABIERTA del {$fechaAbierta}. Ciérralo antes de abrir una nueva sesión.",
            'id_caja'            => (string) $request->id_caja,
            'id_historial_caja'  => (int) $abierta->id_historial_caja,
            'fecha_creacion'     => $fechaAbierta,
        ], 409);
    }

    // 3) No hay ABIERTA → Crear una nueva (los CERRADOS, incluso de hoy, NO bloquean)
    return DB::transaction(function () use ($request) {
        CajasModel::where('id_tienda', session('tienda_actual'))->lockForUpdate()->findOrFail($request->id_caja);
        if (Historial_CajasModel::where('id_caja', $request->id_caja)->where('estatus', 'ABIERTA')->exists()) {
            return response()->json(['ok' => false, 'message' => 'La caja ya fue abierta. Actualiza para continuar con esa sesión.'], 409);
        }
        // Si tu PK es autoincrement, elimina estas dos líneas y no asignes el ID manual
        $nuevoId = (int) (Historial_CajasModel::max('id_historial_caja') ?? 0) + 1;

        $moneda = app(\App\Services\PreciosCatalogo::class)->principal((int) session('tienda_actual'));
        $ultimoCierre = Historial_CajasModel::where('id_caja', $request->id_caja)->where('estatus', 'CERRADA')->orderByDesc('id_historial_caja')->first();
        $fondos = collect($ultimoCierre?->resumen_cierre ?? [])->mapWithKeys(fn ($fila) => [$fila['moneda'] => round((float) $fila['efectivo_remanente'], 2)])
            ->filter(fn ($monto, $codigo) => $monto > 0 && $codigo !== 'SIN_MONEDA')->all();
        $fondos[$moneda] = $request->filled('dinero_remanente') ? round((float) $request->input('dinero_remanente'), 2) : ($fondos[$moneda] ?? 0);

        $historial = Historial_CajasModel::create([
            'id_historial_caja' => $nuevoId,  // quítalo si autoincrement
            'id_caja'           => $request->id_caja,
            'dinero_remanente'  => $fondos[$moneda],
            'fondos_apertura'   => $fondos,
            'estatus'           => 'ABIERTA',
            'moneda_apertura'   => $moneda,
            'creado_por'        => Auth::id(),
            'fecha_creacion'    => now(),
        ]);

        return response()->json([
            'ok'                 => true,
            'created'            => true,
            'id_caja'            => (string) $request->id_caja,
            'id_historial_caja'  => (int) $historial->id_historial_caja,
            'fecha_creacion'     => Carbon::parse($historial->fecha_creacion)->toDateString(),
        ], 201);
    });
}


public function cerrar(Request $request)
{
    $datos = $request->validate([
        'id_historial_caja' => ['required', 'integer'],
        'efectivo_recuento' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
        'efectivo_remanente' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
        'recuentos' => ['nullable', 'array', 'max:20'],
        'recuentos.*.moneda' => ['required', 'string', 'max:12'],
        'recuentos.*.efectivo_recuento' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        'recuentos.*.efectivo_remanente' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
        'observaciones_cierre' => ['nullable', 'string', 'max:1000'],
    ]);
    $historial = Historial_CajasModel::whereHas('caja', fn ($q) => $q->where('id_tienda', session('tienda_actual')))
        ->findOrFail($datos['id_historial_caja']);
    abort_unless((int) $historial->creado_por === (int) $request->user()->id
        || $request->user()->puedeUsarModulo('cajas.operar', 'editar'), 403);
    $historial = app(\App\Services\ControlCajas::class)->cerrar((int) $historial->getKey(), (int) session('tienda_actual'), (int) $request->user()->id, $datos);
    return response()->json(['ok' => true, 'id_historial_caja' => $historial->getKey(),
        'requiere_revision' => $historial->revision_cierre === 'PENDIENTE']);
}

     public function totales($historial)
    {
        abort_unless(
            Historial_CajasModel::where('id_historial_caja', $historial)
                ->whereHas('caja', fn ($query) => $query->where('id_tienda', session('tienda_actual')))
                ->when(! Auth::user()->puedeUsarModulo('cajas.operar'), fn ($query) => $query->where('estatus', 'ABIERTA'))
                ->exists(),
            404
        );
        $registro = Historial_CajasModel::with('caja')->findOrFail($historial);
        $grupos = $registro->estatus === 'CERRADA' && $registro->resumen_cierre
            ? collect($registro->resumen_cierre) : app(\App\Services\ControlCajas::class)->totales($registro);
        $principal = $grupos->first();
        return response()->json([
            'pendientes_cierre' => $registro->estatus === 'ABIERTA'
                ? app(\App\Services\ControlCajas::class)->pendientesCierre((int) session('tienda_actual'))
                : ['total' => 0, 'mesas' => 0, 'cuentas' => 0, 'detalle' => []],
            'monedas' => $grupos, 'total_ventas' => $principal['total_ventas'] ?? 0,
            'total_pagos' => ($principal['total_efectivo'] ?? 0) + ($principal['total_banco'] ?? 0) + ($principal['total_otros'] ?? 0),
            'mapa' => ['efectivo' => $principal['total_efectivo'] ?? 0, 'banco' => $principal['total_banco'] ?? 0, 'otros' => $principal['total_otros'] ?? 0],
            'metodos' => [],
        ]);
    }
}
