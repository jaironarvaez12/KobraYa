<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuariosCreateRequest;
use App\Http\Requests\UsuariosUpdateRequest;
use App\Models\EmpresasModel;
use App\Models\TiendasModel;
use App\Models\User;
use App\Models\Usuarios_TiendasModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use App\Models\PerfilEmpresa;
use App\Services\PermisosModulos;

class UsuariosController extends Controller
{
    private const ROLES_DE_EMPRESA = ['administrador', 'gerente', 'vendedor', 'cajero'];

    public function index()
    {
        if (Auth::user()->esSuperadministrador() && request('alcance') !== 'empresa') {
            return app(\App\Http\Controllers\Saas\UsuariosController::class)->index(request());
        }
        $usuarios = User::query()
            ->where(fn (Builder $query) => $query->whereKey(Auth::id())
                ->orWhereIn('users.id', $this->usuariosGestionables()->select('users.id')))
            ->get(['id', 'name', 'email', 'activo']);

        return view('Usuarios.Usuarios', compact('usuarios'));
    }

    public function create()
    {
        $empresa = EmpresasModel::findOrFail(session('empresa_actual'));
        $roles = $this->rolesDeEmpresa()->get(['id', 'name']);
        $sucursales = $this->sucursalesGestionables()->orderBy('nombre')->get(['id_tienda', 'nombre']);
        $asignaciones = collect([session('tienda_actual') => 'SI']);

        return view('Usuarios.Formulario', compact('empresa', 'roles', 'sucursales', 'asignaciones'));
    }

    public function roles()
    {
        $roles = $this->rolesDeEmpresa()->with('permissions')->get()->sortBy(
            fn (Role $rol) => array_search($rol->name, self::ROLES_DE_EMPRESA, true)
        );

        $matrices = $roles->mapWithKeys(fn (Role $rol) => [$rol->id => PermisosModulos::porRol($rol, (int) session('empresa_actual'))]);

        return view('Usuarios.Roles', compact('roles', 'matrices'));
    }

    public function guardarRol(Request $request, string $id)
    {
        $rol = $this->rolesDeEmpresa()->findOrFail($id);
        abort_if($rol->name === 'administrador', 403, 'El administrador conserva el control de su empresa.');
        $request->validate(['matriz_presente' => ['required', 'accepted']]);
        $permisos = PermisosModulos::validar($request);
        PerfilEmpresa::updateOrCreate(
            ['id_empresa' => session('empresa_actual'), 'role_id' => $rol->id],
            ['permisos' => $permisos, 'actualizado_por' => Auth::id()]
        );

        return redirect()->to(route('usuarios.roles').'#perfil-'.$rol->id)->withSuccess('Permisos del perfil actualizados para esta empresa.');
    }

    public function store(UsuariosCreateRequest $request)
    {
        $tiendas = $this->validarTiendasEmpresa($request);
        $rol = $this->rolesDeEmpresa()->findOrFail($request->input('roles'));
        $permisos = $this->validarPermisos($request, $rol);

        DB::transaction(function () use ($request, $tiendas, $rol, $permisos) {
            $usuario = new User([
                'name' => mb_strtoupper($request->input('name')),
                'email' => strtoupper($request->input('email')),
                'password' => $request->input('contraseña'),
                'id_empresa' => session('empresa_actual'),
                'activo' => 'SI',
            ]);

            $usuario->permisos_operativos = $permisos;
            $usuario->save();
            $usuario->assignRole($rol);
            $this->sincronizarTiendas($usuario, $tiendas);
        }, 3);

        return redirect()->route('usuarios.index')->withSuccess('Usuario creado correctamente.');
    }

    public function show(string $id)
    {
        $this->usuarioEditable($id);

        return redirect()->route('usuarios.edit', $id);
    }

    public function edit(string $id)
    {
        $usuario = $this->usuarioEditable($id);
        $esPropia = $usuario->is(Auth::user());
        $empresa = EmpresasModel::findOrFail(session('empresa_actual'));
        $sucursales = $esPropia ? collect() : $this->sucursalesGestionables()->orderBy('nombre')->get(['id_tienda', 'nombre']);
        $asignaciones = $esPropia ? collect() : $usuario->tiendas()->pluck('usuarios_tiendas.activo', 'tiendas.id_tienda');
        $roles = $esPropia ? collect() : $this->rolesDeEmpresa()->get(['id', 'name']);

        return view('Usuarios.Formulario', compact('usuario', 'esPropia', 'empresa', 'sucursales', 'asignaciones', 'roles'));
    }

    public function update(UsuariosUpdateRequest $request, string $id)
    {
        $usuario = $this->usuarioEditable($id);
        $esPropia = $usuario->is($request->user());
        $email = strtoupper($request->input('email'));
        validator(['email' => $email], ['email' => Rule::unique('users')->ignore($usuario)])->validate();

        $tiendas = $esPropia ? null : $this->validarTiendasEmpresa($request);
        $rol = $esPropia ? null : $this->rolesDeEmpresa()->findOrFail($request->input('roles'));
        $permisos = $rol ? $this->validarPermisos($request, $rol) : null;

        DB::transaction(function () use ($request, $usuario, $email, $esPropia, $rol, $tiendas, $permisos) {
            $usuario = $esPropia
                ? User::lockForUpdate()->findOrFail($usuario->getKey())
                : $this->usuariosGestionables()->lockForUpdate()->findOrFail($usuario->getKey());

            $usuario->fill([
                'name' => mb_strtoupper($request->input('name')),
                'email' => $email,
            ]);

            if ($request->filled('password')) {
                $usuario->password = $request->input('password');
            }

            if ($rol && ($request->has('modo_permisos') || $rol->name === 'administrador')) {
                $usuario->permisos_operativos = $permisos;
            }

            $usuario->save();

            if ($rol) {
                $usuario->syncRoles([$rol]);

                if ($tiendas !== null) {
                    $this->sincronizarTiendas($usuario, $tiendas);
                }
            }
        }, 3);

        return redirect()->route('usuarios.edit', $id)->withSuccess('Usuario actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        return $this->cambiarEstado($id, 'NO', 'Usuario suspendido.');
    }

    public function Activar(string $id)
    {
        return $this->cambiarEstado($id, 'SI', 'Usuario reactivado.');
    }

    public function EliminarTienda(string $id)
    {
        $asignacion = Usuarios_TiendasModel::whereIn('id_tienda', $this->sucursalesGestionables()->select('tiendas.id_tienda'))
            ->where('activo', 'SI')
            ->findOrFail($id);
        $this->protegerCuentaPropia((string) $asignacion->id_usuario);

        DB::transaction(function () use ($asignacion) {
            $usuario = $this->usuariosGestionables()->lockForUpdate()->findOrFail($asignacion->id_usuario);
            $usuario->tiendas()
                ->wherePivot('id_usuario_tienda', $asignacion->getKey())
                ->wherePivot('activo', 'SI')
                ->detach();
        }, 3);

        return response()->noContent();
    }

    public function BuscarUsuarios(string $usuario)
    {
        return ['usuarios' => Usuarios_TiendasModel::BuscarUsuario($usuario, session('tienda_actual'))];
    }

    private function cambiarEstado(string $id, string $estado, string $mensaje)
    {
        $this->protegerCuentaPropia($id);

        DB::transaction(function () use ($id, $estado) {
            $usuario = $this->usuariosGestionables()->lockForUpdate()->findOrFail($id);
            $usuario->activo = $estado;
            $usuario->save();
        }, 3);

        return redirect()->route('usuarios.index')->withSuccess($mensaje);
    }

    private function protegerCuentaPropia(string $id): void
    {
        abort_if((int) $id === (int) Auth::id(), 403, 'No puedes cambiar el acceso de tu propia cuenta.');
    }

    private function usuarioEditable(string $id): User
    {
        return (int) $id === (int) Auth::id()
            ? Auth::user()
            : $this->usuariosGestionables()->findOrFail($id);
    }

    private function sucursalesGestionables(): Builder
    {
        return TiendasModel::asignadasA(Auth::user())->where('id_empresa', session('empresa_actual'));
    }

    private function usuariosGestionables(): Builder
    {
        return User::where('users.id_empresa', session('empresa_actual'))
            ->where('es_superadministrador', false)
            ->whereKeyNot(Auth::id())
            ->whereDoesntHave('tiendas', fn (Builder $query) => $query
                ->whereNotIn('tiendas.id_tienda', $this->sucursalesGestionables()->select('tiendas.id_tienda')));
    }

    private function rolesDeEmpresa(): Builder
    {
        return Role::where('guard_name', 'web')->whereIn('name', self::ROLES_DE_EMPRESA);
    }

    private function validarPermisos(Request $request, Role $rol): ?array
    {
        $datos = $request->validate([
            'modo_permisos' => ['sometimes', 'required', Rule::in(['rol', 'personalizado'])],
            'permisos_operativos' => ['sometimes', 'array', 'list'],
            'permisos_operativos.*' => ['string', 'distinct', Rule::in(array_keys(User::MODULOS_OPERATIVOS))],
        ], [
            'permisos_operativos.*.in' => 'Selecciona únicamente módulos de la lista.',
        ]);

        if (($datos['modo_permisos'] ?? 'rol') === 'rol') {
            return null;
        }

        if ($rol->name === 'administrador') {
            throw ValidationException::withMessages(['modo_permisos' => 'Elige un rol operativo para limitar el acceso por módulo.']);
        }

        if ($request->boolean('matriz_presente')) {
            return PermisosModulos::validar($request);
        }

        return $datos['permisos_operativos'] ?? [];
    }

    private function validarTiendasEmpresa(Request $request): ?array
    {
        if ($request->boolean('asignar_sucursales')) {
            $datos = $request->validate([
                'sucursales' => ['sometimes', 'array', 'list'],
                'sucursales.*' => ['required', 'integer', 'distinct', 'min:1'],
            ]);
            $ids = $datos['sucursales'] ?? [];
        } elseif ($request->filled('datos_tiendas')) {
            $datos = validator(['tiendas' => json_decode($request->input('datos_tiendas'), true)], [
                'tiendas' => ['present', 'array', 'list'],
                'tiendas.*.id_tienda' => ['required', 'integer', 'distinct', 'min:1'],
            ])->validate();
            $ids = array_column($datos['tiendas'], 'id_tienda');
        } else {
            return null;
        }

        $ids = array_map('intval', $ids);

        if ($this->sucursalesGestionables()->whereIn('tiendas.id_tienda', $ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['datos_tiendas' => 'Selecciona sucursales de la empresa activa que tengas asignadas.']);
        }

        return $ids;
    }

    private function sincronizarTiendas(User $usuario, ?array $tiendas): void
    {
        if ($tiendas === null) {
            return;
        }

        $asignaciones = Usuarios_TiendasModel::where('id_usuario', $usuario->getKey());
        $existentes = (clone $asignaciones)->pluck('id_tienda')->all();

        // Las asignaciones suspendidas por la plataforma se conservan.
        $asignaciones->where('activo', 'SI')->whereNotIn('id_tienda', $tiendas)->delete();

        foreach (array_diff($tiendas, $existentes) as $tiendaId) {
            Usuarios_TiendasModel::create([
                'id_usuario_tienda' => (int) Usuarios_TiendasModel::query()->lockForUpdate()->max('id_usuario_tienda') + 1,
                'id_tienda' => $tiendaId,
                'id_usuario' => $usuario->getKey(),
                'activo' => 'SI',
            ]);
        }
    }
}
