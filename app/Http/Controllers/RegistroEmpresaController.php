<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionOperativa;
use App\Models\User;
use App\Notifications\EmpresaRegistrada;
use App\Services\CrearEmpresaInicial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegistroEmpresaController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('inicio');
        }

        return view('registro-empresa.create');
    }

    public function store(Request $request, CrearEmpresaInicial $creador): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('inicio');
        }

        $correo = $request->input('email_usuario');
        if (is_string($correo)) {
            $request->merge(['email_usuario' => strtoupper(trim($correo))]);
        }

        $datos = $request->validate([
            'nombre_usuario' => ['required', 'string', 'max:255'],
            'email_usuario' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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

        $correo = trim($correo);
        DB::transaction(function () use ($datos, $creador, $correo) {
            $usuario = User::create([
                'name' => trim($datos['nombre_usuario']),
                'email' => $datos['email_usuario'],
                'password' => Hash::make($datos['password']),
                'activo' => 'SI',
            ]);
            $datos['correo'] = ($datos['correo'] ?? null) ?: $correo;
            $creador->ejecutar($usuario, $datos);
        });

        $respuesta = redirect()->route('login')
            ->with('success', 'Tu cuenta está lista. Inicia sesión con el correo y la contraseña que registraste.')
            ->withInput(['email' => $correo]);

        try {
            Notification::route('mail', $correo)->notify((new EmpresaRegistrada)->locale('es'));
        } catch (TransportExceptionInterface $error) {
            report($error);
            $respuesta->with('registro_correo_error', 'No pudimos enviar el correo de confirmación. Puedes iniciar sesión con tu cuenta.');
        }

        return $respuesta;
    }
}
