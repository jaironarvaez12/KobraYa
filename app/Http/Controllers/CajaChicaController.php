<?php

namespace App\Http\Controllers;

use App\Models\CajaChica;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CajaChicaController extends Controller
{
    public function index(Request $request): View
    {
        [$empresaId, $tiendaId] = $this->contexto($request);

        $cajas = CajaChica::query()
            ->where('id_empresa', $empresaId)
            ->where('id_tienda', $tiendaId)
            ->withCount('movimientos')
            ->latest()
            ->get();

        return view('CajaChica.index', compact('cajas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'saldo_inicial' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'limite_egreso' => ['nullable', 'numeric', 'min:0.01', 'max:9999999999999999.99'],
        ], [
            'nombre.required' => 'Indica un nombre para la caja chica.',
            'saldo_inicial.min' => 'El saldo inicial no puede ser negativo.',
        ]);

        [$empresaId, $tiendaId] = $this->contexto($request);

        $caja = DB::transaction(function () use ($datos, $empresaId, $tiendaId) {
            $saldoInicial = round((float) ($datos['saldo_inicial'] ?? 0), 2);
            $caja = CajaChica::query()->create([
                'id_empresa' => $empresaId,
                'id_tienda' => $tiendaId,
                'nombre' => trim($datos['nombre']),
                'moneda' => config('roccocode.currency', 'VES'),
                'saldo_actual' => $saldoInicial,
                'limite_egreso' => $datos['limite_egreso'] ?? null,
                'activa' => true,
                'creado_por' => Auth::id(),
            ]);

            if ($saldoInicial > 0) {
                $caja->movimientos()->create([
                    'tipo' => 'APERTURA',
                    'fecha' => now(),
                    'concepto' => 'Saldo inicial de apertura',
                    'monto' => $saldoInicial,
                    'saldo_anterior' => 0,
                    'saldo_nuevo' => $saldoInicial,
                    'creado_por' => Auth::id(),
                ]);
            }

            return $caja;
        });

        return redirect()->route('caja-chica.show', $caja)
            ->with('success', 'La caja chica fue creada correctamente.');
    }

    public function show(Request $request, CajaChica $cajaChica): View
    {
        $this->autorizarContexto($request, $cajaChica);
        $cajaChica->load(['movimientos.creador']);

        return view('CajaChica.show', compact('cajaChica'));
    }

    public function registrarMovimiento(Request $request, CajaChica $cajaChica): RedirectResponse
    {
        $this->autorizarContexto($request, $cajaChica);

        $datos = $request->validate([
            'tipo' => ['required', Rule::in(['INGRESO', 'EGRESO', 'REPOSICION'])],
            'concepto' => ['required', 'string', 'max:250'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:9999999999999999.99'],
            'fecha' => ['required', 'date'],
        ], [
            'tipo.in' => 'Selecciona un tipo de movimiento válido.',
            'concepto.required' => 'Describe el motivo del movimiento.',
            'monto.min' => 'El monto debe ser mayor que cero.',
        ]);

        DB::transaction(function () use ($cajaChica, $datos) {
            $caja = CajaChica::query()->lockForUpdate()->findOrFail($cajaChica->id);
            $monto = round((float) $datos['monto'], 2);
            $saldoAnterior = round((float) $caja->saldo_actual, 2);
            $esEgreso = $datos['tipo'] === 'EGRESO';

            if ($esEgreso && $caja->limite_egreso !== null && $monto > (float) $caja->limite_egreso) {
                throw ValidationException::withMessages([
                    'monto' => 'El egreso supera el límite autorizado para esta caja chica.',
                ]);
            }

            if ($esEgreso && $monto > $saldoAnterior) {
                throw ValidationException::withMessages([
                    'monto' => 'La caja chica no tiene saldo suficiente para registrar este egreso.',
                ]);
            }

            $saldoNuevo = $esEgreso ? $saldoAnterior - $monto : $saldoAnterior + $monto;

            $caja->movimientos()->create([
                'tipo' => $datos['tipo'],
                'fecha' => $datos['fecha'],
                'concepto' => trim($datos['concepto']),
                'referencia' => filled($datos['referencia'] ?? null) ? trim($datos['referencia']) : null,
                'monto' => $monto,
                'saldo_anterior' => $saldoAnterior,
                'saldo_nuevo' => $saldoNuevo,
                'creado_por' => Auth::id(),
            ]);

            $caja->update(['saldo_actual' => $saldoNuevo]);
        });

        return redirect()->route('caja-chica.show', $cajaChica)
            ->with('success', 'Movimiento registrado correctamente.');
    }

    private function contexto(Request $request): array
    {
        $empresaId = (int) $request->session()->get('empresa_actual');
        $tiendaId = (int) $request->session()->get('tienda_actual');

        abort_if($empresaId <= 0 || $tiendaId <= 0, 403, 'Selecciona una tienda antes de gestionar caja chica.');

        return [$empresaId, $tiendaId];
    }

    private function autorizarContexto(Request $request, CajaChica $cajaChica): void
    {
        [$empresaId, $tiendaId] = $this->contexto($request);

        abort_unless(
            (int) $cajaChica->id_empresa === $empresaId && (int) $cajaChica->id_tienda === $tiendaId,
            404
        );
    }
}
