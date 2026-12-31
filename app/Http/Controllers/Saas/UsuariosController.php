<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\TiendasModel;
use App\Models\User;
use App\Models\Usuarios_TiendasModel;
use App\Models\EmpresasModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UsuariosController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->esSuperadministrador(), 403);
        $desdeErp = ! $request->routeIs('plataforma.*');
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:150'],
            'empresa' => ['nullable', 'integer', 'exists:empresas,id_empresa'],
            'activo' => ['nullable', Rule::in(['SI', 'NO'])],
        ]);
        $consulta = User::query()->select(['id', 'name', 'email', 'id_empresa', 'activo', 'es_superadministrador'])
            ->with(['empresa:id_empresa,nombre', 'roles:id,name', 'tiendas' => fn ($q) => $q
                ->select('tiendas.id_tienda', 'tiendas.id_empresa', 'tiendas.nombre')->with('empresa:id_empresa,nombre')]);
        if (!empty($filtros['empresa'])) {
            $consulta->where(fn (Builder $q) => $q->where('id_empresa', $filtros['empresa'])
                ->orWhereHas('tiendas', fn (Builder $tiendas) => $tiendas->where('tiendas.id_empresa', $filtros['empresa'])));
        }
        if (!empty($filtros['activo'])) $consulta->where('activo', $filtros['activo']);
        $buscar = trim($filtros['buscar'] ?? '');
        if ($buscar !== '') {
            $consulta->where(fn (Builder $q) => $q->where('name', 'like', '%'.$buscar.'%')
                ->orWhere('email', 'like', '%'.$buscar.'%'));
        }
        $usuarios = $consulta->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();
        $empresas = EmpresasModel::orderBy('nombre')->get(['id_empresa', 'nombre']);
        return view('saas.usuarios.index', compact('usuarios', 'empresas', 'desdeErp'));
    }

    public function store(Request $request, TiendasModel $tienda): RedirectResponse
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'rol' => ['required', Rule::in(['administrador', 'gerente'])],
        ]);

        DB::transaction(function () use ($datos, $tienda) {
            $usuario = User::create([
                'name' => trim($datos['name']),
                'email' => strtoupper(trim($datos['email'])),
                'password' => Hash::make($datos['password']),
                'id_empresa' => $tienda->id_empresa,
                'activo' => 'SI',
            ]);

            Role::firstOrCreate(['name' => $datos['rol'], 'guard_name' => 'web']);
            $usuario->assignRole($datos['rol']);

            Usuarios_TiendasModel::create([
                'id_usuario_tienda' => ((int) Usuarios_TiendasModel::query()->lockForUpdate()->max('id_usuario_tienda')) + 1,
                'id_tienda' => $tienda->id_tienda,
                'id_usuario' => $usuario->id,
                'activo' => 'SI',
            ]);
        });

        return back()->withSuccess('Administrador asociado a la tienda correctamente.');
    }

    public function estado(Request $request, TiendasModel $tienda, User $usuario): RedirectResponse
    {
        abort_if($usuario->esSuperadministrador(), 403);
        $datos = $request->validate(['activo' => ['required', Rule::in(['SI', 'NO'])]]);

        $asignacion = Usuarios_TiendasModel::query()
            ->where('id_tienda', $tienda->id_tienda)
            ->where('id_usuario', $usuario->id)
            ->firstOrFail();

        $asignacion->update(['activo' => $datos['activo']]);

        return back()->withSuccess($datos['activo'] === 'SI'
            ? 'El acceso del usuario a esta tienda fue reactivado.'
            : 'El acceso del usuario a esta tienda fue suspendido.');
    }
}
