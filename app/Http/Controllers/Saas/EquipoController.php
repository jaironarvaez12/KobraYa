<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EquipoController extends Controller
{
    public function index(): View
    {
        $administradores = User::query()
            ->where('es_superadministrador', true)
            ->orderBy('name')
            ->get();

        return view('saas.equipo.index', compact('administradores'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $usuario = User::create([
            'name' => trim($datos['name']),
            'email' => strtoupper(trim($datos['email'])),
            'password' => Hash::make($datos['password']),
            'activo' => 'SI',
        ]);
        $usuario->forceFill(['es_superadministrador' => true])->save();

        return back()->withSuccess('Administrador de plataforma creado correctamente.');
    }

    public function estado(Request $request, User $usuario): RedirectResponse
    {
        abort_unless($usuario->esSuperadministrador(), 404);
        $datos = $request->validate(['activo' => ['required', Rule::in(['SI', 'NO'])]]);

        if ($usuario->is($request->user()) && $datos['activo'] === 'NO') {
            throw ValidationException::withMessages(['activo' => 'No puedes desactivar tu propia cuenta.']);
        }
        if ($datos['activo'] === 'NO' && User::where('es_superadministrador', true)->where('activo', 'SI')->count() <= 1) {
            throw ValidationException::withMessages(['activo' => 'Debe permanecer al menos un superadministrador activo.']);
        }

        $usuario->update(['activo' => $datos['activo']]);

        return back()->withSuccess($datos['activo'] === 'SI'
            ? 'Administrador de plataforma reactivado.'
            : 'Administrador de plataforma suspendido.');
    }
}
