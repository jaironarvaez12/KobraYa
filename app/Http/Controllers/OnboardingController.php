<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionOperativa;
use App\Models\Usuarios_TiendasModel;
use App\Services\CrearEmpresaInicial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function create(): View|RedirectResponse
    {
        abort_if(Auth::user()->id_empresa !== null, 403, 'Esta cuenta ya pertenece a una empresa.');

        if (Usuarios_TiendasModel::where('id_usuario', Auth::id())->exists()) {
            return redirect()->route('inicio');
        }

        return view('onboarding.create');
    }

    public function store(Request $request, CrearEmpresaInicial $creador): RedirectResponse
    {
        abort_if(Auth::user()->id_empresa !== null, 403, 'Esta cuenta ya pertenece a una empresa.');

        if (Usuarios_TiendasModel::where('id_usuario', Auth::id())->exists()) {
            return redirect()->route('inicio');
        }

        $datos = $request->validate([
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
            'modo_compras' => ['required', Rule::in(array_keys(ConfiguracionOperativa::MODOS_COMPRA))],
            'tipo_negocio' => ['required', Rule::in(array_keys(ConfiguracionOperativa::TIPOS_NEGOCIO))],
        ]);

        $tienda = $creador->ejecutar(Auth::user(), $datos);
        $request->session()->put([
            'tienda_actual' => (string) $tienda->id_tienda,
            'empresa_actual' => $tienda->id_empresa,
        ]);

        return redirect()->route('inicio')->withSuccess('Empresa configurada. Ya puede comenzar a gestionar su negocio.');
    }
}
