<?php

namespace App\Http\Controllers;

use App\Models\CuentaCobrar;
use App\Models\CuentaPagar;
use App\Models\MovimientoCartera;
use App\Models\Moneda;
use App\Services\GestionCartera;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarteraController extends Controller
{
    public function __construct(private readonly GestionCartera $cartera) {}

    public function cobrar(Request $request): View
    {
        return $this->index($request, 'COBRAR');
    }

    public function pagar(Request $request): View
    {
        return $this->index($request, 'PAGAR');
    }

    public function guardarCobrar(Request $request): RedirectResponse
    {
        [$empresaId, $tiendaId] = $this->contexto($request);
        $datos = $this->validarCuenta($request, 'id_cliente', 'clientes', $tiendaId);
        $cuenta = $this->cartera->crearCuentaCobrar(array_merge($datos, [
            'id_empresa' => $empresaId,
            'id_tienda' => $tiendaId,
            'creado_por' => $request->user()->id,
        ]));

        return redirect()->route('cartera.cobrar.show', $cuenta)->with('success', 'Cuenta por cobrar registrada correctamente.');
    }

    public function guardarPagar(Request $request): RedirectResponse
    {
        [$empresaId, $tiendaId] = $this->contexto($request);
        $datos = $this->validarCuenta($request, 'id_proveedor', 'proveedores', $tiendaId);
        $cuenta = $this->cartera->crearCuentaPagar(array_merge($datos, [
            'id_empresa' => $empresaId,
            'id_tienda' => $tiendaId,
            'creado_por' => $request->user()->id,
        ]));

        return redirect()->route('cartera.pagar.show', $cuenta)->with('success', 'Cuenta por pagar registrada correctamente.');
    }

    public function verCobrar(Request $request, CuentaCobrar $cuenta): View
    {
        return $this->show($request, $cuenta, 'COBRAR');
    }

    public function verPagar(Request $request, CuentaPagar $cuenta): View
    {
        return $this->show($request, $cuenta, 'PAGAR');
    }

    public function abonarCobrar(Request $request, CuentaCobrar $cuenta): RedirectResponse
    {
        return $this->abonar($request, $cuenta, 'cartera.cobrar.show');
    }

    public function abonarPagar(Request $request, CuentaPagar $cuenta): RedirectResponse
    {
        return $this->abonar($request, $cuenta, 'cartera.pagar.show');
    }

    public function reversar(Request $request, MovimientoCartera $movimiento): RedirectResponse
    {
        [, $tiendaId] = $this->contexto($request);
        abort_unless((int) $movimiento->id_tienda === $tiendaId, 404);

        $this->cartera->reversar($movimiento, $request->user()->id);
        $ruta = $movimiento->cuenta_cobrar_id ? 'cartera.cobrar.show' : 'cartera.pagar.show';
        $id = $movimiento->cuenta_cobrar_id ?: $movimiento->cuenta_pagar_id;

        return redirect()->route($ruta, $id)->with('success', 'El abono fue reversado y el saldo quedó actualizado.');
    }

    public function sincronizar(Request $request): RedirectResponse
    {
        [$empresaId, $tiendaId] = $this->contexto($request);
        $resultado = $this->cartera->sincronizar($empresaId, $tiendaId, $request->user()->id);

        return back()->with('success', "Sincronización terminada: {$resultado['cobrar']} cuentas por cobrar y {$resultado['pagar']} cuentas por pagar incorporadas.");
    }

    private function index(Request $request, string $tipo): View
    {
        [, $tiendaId] = $this->contexto($request);
        $modelo = $tipo === 'COBRAR' ? CuentaCobrar::class : CuentaPagar::class;
        $relacion = $tipo === 'COBRAR' ? 'cliente' : 'proveedor';
        $campoNombre = $tipo === 'COBRAR' ? 'nombre_cliente' : 'nombre_proveedor';
        $tablaTercero = $tipo === 'COBRAR' ? 'clientes' : 'proveedores';
        $llaveTercero = $tipo === 'COBRAR' ? 'id_cliente' : 'id_proveedor';

        $query = $modelo::query()->where('id_tienda', $tiendaId)->with($relacion);
        $this->aplicarFiltros($query, $request, $relacion, $campoNombre);
        $cuentas = $query->orderByRaw('CASE WHEN saldo > 0 AND fecha_vencimiento < ? THEN 0 WHEN saldo > 0 THEN 1 ELSE 2 END', [now('America/Caracas')->toDateString()])
            ->orderBy('fecha_vencimiento')->paginate(15)->withQueryString();

        $resumen = $modelo::query()->where('id_tienda', $tiendaId)
            ->selectRaw('moneda, SUM(saldo) saldo, SUM(CASE WHEN saldo > 0 AND fecha_vencimiento < ? THEN saldo ELSE 0 END) vencido, COUNT(CASE WHEN saldo > 0 THEN 1 END) documentos', [now('America/Caracas')->toDateString()])
            ->groupBy('moneda')->get();
        $terceros = DB::table($tablaTercero)->where('id_tienda', $tiendaId)->where('activo', 'SI')
            ->orderBy($campoNombre)->get([$llaveTercero, $campoNombre]);
        $monedas = Moneda::query()->where('id_tienda', $tiendaId)->where('activo', 'SI')->orderByDesc('es_principal')->get();

        return view('Cartera.index', compact('tipo', 'cuentas', 'resumen', 'terceros', 'monedas', 'llaveTercero', 'campoNombre'));
    }

    private function show(Request $request, CuentaCobrar|CuentaPagar $cuenta, string $tipo): View
    {
        [, $tiendaId] = $this->contexto($request);
        abort_unless((int) $cuenta->id_tienda === $tiendaId, 404);
        $cuenta->load([$tipo === 'COBRAR' ? 'cliente' : 'proveedor', 'movimientos.creador', 'movimientos.metodoPago']);
        $metodos = DB::table('metodos_pagos')->where('id_tienda', $tiendaId)->where('activo', 'SI')->orderBy('nombre_metodo')->get();
        $claveIdempotencia = (string) Str::uuid();
        $sesionesCaja = \App\Models\Historial_CajasModel::with('caja')->whereHas('caja', fn ($q) => $q->where('id_tienda', $tiendaId))->where('estatus', 'ABIERTA')->get();

        return view('Cartera.show', compact('tipo', 'cuenta', 'metodos', 'claveIdempotencia', 'sesionesCaja'));
    }

    private function abonar(Request $request, CuentaCobrar|CuentaPagar $cuenta, string $ruta): RedirectResponse
    {
        [, $tiendaId] = $this->contexto($request);
        abort_unless((int) $cuenta->id_tienda === $tiendaId, 404);
        $datos = $request->validate([
            'monto' => ['required', 'numeric', 'min:0.01'],
            'fecha' => ['required', 'date'],
            'id_metodo' => ['nullable', 'integer', Rule::exists('metodos_pagos', 'id_metodo')->where(fn ($q) => $q->where('id_tienda', $tiendaId))],
            'referencia' => ['nullable', 'string', 'max:120'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'clave_idempotencia' => ['required', 'uuid'],
            'id_historial_caja' => ['nullable', 'integer'],
        ]);
        $datos['creado_por'] = $request->user()->id;
        $datos['fecha'] = \Carbon\CarbonImmutable::parse($datos['fecha'], 'America/Caracas')->setTimezone(config('app.timezone'));
        $this->cartera->registrarAbono($cuenta, $datos);

        return redirect()->route($ruta, $cuenta)->with('success', 'Abono aplicado correctamente.');
    }

    private function validarCuenta(Request $request, string $campoTercero, string $tablaTercero, int $tiendaId): array
    {
        return $request->validate([
            $campoTercero => ['required', 'integer', Rule::exists($tablaTercero, $campoTercero)->where(fn ($q) => $q->where('id_tienda', $tiendaId))],
            'numero_documento' => ['required', 'string', 'max:80'],
            'fecha_emision' => ['required', 'date'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:fecha_emision'],
            'moneda' => ['required', 'string', 'size:3', Rule::exists('monedas', 'abreviatura_moneda')->where(fn ($q) => $q->where('id_tienda', $tiendaId)->where('activo', 'SI'))],
            'tasa_cambio' => ['required', 'numeric', 'min:0.00000001'],
            'monto_original' => ['required', 'numeric', 'min:0.01'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function aplicarFiltros(Builder $query, Request $request, string $relacion, string $campoNombre): void
    {
        $hoy = now('America/Caracas')->toDateString();
        $query->when($request->filled('estado'), function ($q) use ($request, $hoy) {
            match ((string) $request->string('estado')) {
                'PAGADA' => $q->where('saldo', '<=', 0),
                'VENCIDA' => $q->where('saldo', '>', 0)->where('fecha_vencimiento', '<', $hoy),
                'PENDIENTE' => $q->where('saldo', '>', 0)->where('fecha_vencimiento', '>=', $hoy),
                default => $q->where('estado', $request->string('estado')),
            };
        })
            ->when($request->filled('moneda'), fn ($q) => $q->where('moneda', strtoupper($request->string('moneda'))))
            ->when($request->filled('buscar'), function ($q) use ($request, $relacion, $campoNombre) {
                $texto = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $request->string('buscar')).'%';
                $q->where(function ($sub) use ($texto, $relacion, $campoNombre) {
                    $sub->where('numero_documento', 'like', $texto)
                        ->orWhereHas($relacion, fn ($tercero) => $tercero->where($campoNombre, 'like', $texto));
                });
            });
    }

    private function contexto(Request $request): array
    {
        $empresaId = (int) $request->session()->get('empresa_actual');
        $tiendaId = (int) $request->session()->get('tienda_actual');
        abort_if($empresaId <= 0 || $tiendaId <= 0, 403, 'Selecciona una tienda antes de gestionar cartera.');

        return [$empresaId, $tiendaId];
    }
}
