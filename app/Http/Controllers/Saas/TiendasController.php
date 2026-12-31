<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\PlanSuscripcion;
use App\Models\Suscripcion;
use App\Models\TiendasModel;
use App\Models\User;
use App\Services\CrearEmpresaInicial;
use App\Services\GestionSuscripciones;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TiendasController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::in([Suscripcion::PRUEBA, Suscripcion::ACTIVA, Suscripcion::VENCIDA, Suscripcion::SUSPENDIDA, Suscripcion::CANCELADA])],
        ]);
        $tiendas = TiendasModel::with(['empresa', 'suscripcion.plan', 'usuarios' => fn ($q) => $q->role('administrador')])
            ->when($filtros['buscar'] ?? null, function ($q, $buscar) {
                $q->where(function ($sub) use ($buscar) {
                    $sub->where('nombre', 'like', "%{$buscar}%")
                        ->orWhereHas('empresa', fn ($e) => $e->where('razon_social', 'like', "%{$buscar}%")->orWhere('nif', 'like', "%{$buscar}%"));
                });
            })
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->whereHas('suscripcion', fn ($s) => $s->where('estado', $estado)))
            ->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('saas.tiendas.index', compact('tiendas'));
    }

    public function create(): View
    {
        return view('saas.tiendas.create');
    }

    public function store(Request $request, CrearEmpresaInicial $creador): RedirectResponse
    {
        $datos = $request->validate([
            'nombre_usuario' => ['required', 'string', 'max:255'],
            'email_usuario' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'nombre_empresa' => ['required', 'string', 'max:250'],
            'razon_social' => ['required', 'string', 'max:250'],
            'rif' => ['required', 'string', 'max:100'],
            'nombre_tienda' => ['required', 'string', 'max:250'],
            'direccion' => ['required', 'string', 'max:250'],
            'ciudad' => ['required', 'string', 'max:250'],
            'estado' => ['required', 'string', 'max:250'],
            'codigo_postal' => ['nullable', 'string', 'max:50'],
            'telefono' => ['required', 'string', 'max:250'],
            'correo' => ['nullable', 'email', 'max:250'],
            'dias_prueba' => ['required', 'integer', 'min:1', 'max:365'],
            'tipo_negocio' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\ConfiguracionOperativa::TIPOS_NEGOCIO))],
        ]);

        [$usuario, $tienda] = DB::transaction(function () use ($datos, $creador, $request) {
            $usuario = User::create([
                'name' => trim($datos['nombre_usuario']),
                'email' => strtoupper(trim($datos['email_usuario'])),
                'password' => Hash::make($datos['password']),
                'activo' => 'SI',
            ]);
            $datos['correo'] = $datos['correo'] ?: $datos['email_usuario'];
            $datos['actor_suscripcion'] = $request->user();
            $tienda = $creador->ejecutar($usuario, $datos);
            return [$usuario, $tienda];
        });

        return redirect()->route('plataforma.tiendas.show', $tienda)->withSuccess('Cliente, administrador, tienda y período de prueba creados.');
    }

    public function show(TiendasModel $tienda): View
    {
        $tienda->load(['empresa', 'suscripcion.plan', 'suscripcion.pagos.registradoPor', 'suscripcion.eventos.realizadoPor', 'usuarios.roles', 'dominios']);
        $planes = PlanSuscripcion::where('activo', true)->where('es_legacy', false)->orderBy('nombre')->get();
        return view('saas.tiendas.show', compact('tienda', 'planes'));
    }

    public function update(Request $request, TiendasModel $tienda): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:250'],
            'razon_social' => ['required', 'string', 'max:250'],
            'rif' => ['required', 'string', 'max:100'],
            'direccion' => ['required', 'string', 'max:250'],
            'telefono' => ['required', 'string', 'max:250'],
            'correo' => ['nullable', 'email', 'max:250'],
        ]);
        DB::transaction(function () use ($tienda, $datos) {
            $tienda->update([
                'nombre' => trim($datos['nombre']), 'direccion' => trim($datos['direccion']),
                'telefono' => trim($datos['telefono']), 'correo' => $datos['correo'] ?: null,
            ]);
            $tienda->empresa()->update([
                'razon_social' => trim($datos['razon_social']),
                'nif' => strtoupper(trim($datos['rif'])),
            ]);
        });
        return back()->withSuccess('Los datos administrativos fueron actualizados.');
    }

    public function extenderPrueba(Request $request, TiendasModel $tienda, GestionSuscripciones $gestion): RedirectResponse
    {
        $datos = $request->validate(['dias' => ['required', 'integer', 'min:1', 'max:365']]);
        $gestion->extenderPrueba($tienda->suscripcion()->firstOrFail(), (int) $datos['dias'], $request->user());
        return back()->withSuccess('El período de prueba fue extendido y auditado.');
    }

    public function iniciarPrueba(Request $request, TiendasModel $tienda, GestionSuscripciones $gestion): RedirectResponse
    {
        $datos = $request->validate(['dias' => ['required', 'integer', 'min:1', 'max:365']]);
        $gestion->crearPrueba($tienda, (int) $datos['dias'], $request->user());
        return back()->withSuccess('El período de prueba fue asignado y auditado.');
    }

    public function renovar(Request $request, TiendasModel $tienda, GestionSuscripciones $gestion): RedirectResponse
    {
        $datos = $request->validate([
            'plan_id' => ['required', Rule::exists('planes_suscripcion', 'id')->where(fn ($q) => $q->where('activo', true)->where('es_legacy', false))],
            'monto' => ['required', 'numeric', 'min:0'],
            'moneda' => ['required', 'string', 'max:10'],
            'periodo_dias' => ['nullable', 'integer', 'min:1', 'max:3660'],
            'pagado_en' => ['required', 'date'],
            'referencia' => ['nullable', 'string', 'max:150'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'clave_idempotencia' => ['required', 'uuid'],
        ]);
        $datos['pagado_en'] = CarbonImmutable::parse($datos['pagado_en'], config('saas.display_timezone'))->utc();
        $plan = PlanSuscripcion::findOrFail($datos['plan_id']);
        DB::transaction(function () use ($tienda, $gestion, $plan, $datos, $request) {
            $tienda = TiendasModel::lockForUpdate()->findOrFail($tienda->getKey());
            $suscripcion = $tienda->suscripcion()->firstOrCreate([], [
                'estado' => Suscripcion::VENCIDA,
                'inicia_en' => now('UTC'),
            ]);
            $gestion->renovar($suscripcion, $plan, $datos, $request->user());
        });
        return back()->withSuccess('Pago registrado y licencia reactivada correctamente.');
    }

    public function suspender(Request $request, TiendasModel $tienda, GestionSuscripciones $gestion): RedirectResponse
    {
        $gestion->suspender($tienda->suscripcion()->firstOrFail(), $request->user());
        return back()->withSuccess('La licencia fue suspendida sin eliminar datos.');
    }

    public function cancelar(Request $request, TiendasModel $tienda, GestionSuscripciones $gestion): RedirectResponse
    {
        $gestion->cancelar($tienda->suscripcion()->firstOrFail(), $request->user());
        return back()->withSuccess('La suscripción fue cancelada sin eliminar datos. Una renovación podrá reactivarla.');
    }

    public function reactivar(Request $request, TiendasModel $tienda, GestionSuscripciones $gestion): RedirectResponse
    {
        $gestion->reactivar($tienda->suscripcion()->firstOrFail(), $request->user());
        return back()->withSuccess('La licencia fue reactivada según su vigencia registrada.');
    }

    public function estadoPlataforma(Request $request, TiendasModel $tienda): RedirectResponse
    {
        $datos = $request->validate(['estado_plataforma' => ['required', Rule::in(['ACTIVA', 'INACTIVA'])]]);
        $tienda->update($datos);
        return back()->withSuccess('El estado de la tienda fue actualizado.');
    }
}
