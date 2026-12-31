@extends($desdeErp ? 'layouts.master' : 'layouts.saas')
@section('titulo', 'Todos los usuarios')
@section('cabecera', 'Usuarios de la plataforma')
@section('body-class', 'platform-users-page')
@section('contenido')
<link rel="stylesheet" href="{{ asset('assets/css/plataforma-usuarios.css') }}?v={{ filemtime(public_path('assets/css/plataforma-usuarios.css')) }}">
@php($rutaListado = $desdeErp ? 'usuarios.index' : 'plataforma.usuarios.index')
<div class="platform-users {{ $desdeErp ? 'dashboard-main-body' : '' }}">
    <header class="platform-users-heading"><div><span class="platform-users-eyebrow">ADMINISTRACIÓN GENERAL</span><h1>Todos los usuarios</h1><p>Consulta las cuentas de todas las empresas, sus roles y el acceso a cada sucursal.</p></div><a class="btn btn-outline-primary" href="{{ route('plataforma.tiendas.index') }}">Gestionar empresas</a></header>
    <div class="platform-users-scope"><span class="platform-user-tag is-platform">Superadministrador</span><p>Tu cuenta tiene alcance general. Los administradores de cada empresa gestionan únicamente su equipo.</p>@if(!empty($tiendasUsuario) && count($tiendasUsuario))<a href="{{ route('usuarios.index', ['alcance' => 'empresa']) }}">Ver equipo de la empresa activa ↗</a>@endif</div>
    @if($desdeErp)<div class="mb-20"><a class="btn btn-primary" href="{{ route('usuarios.create') }}">Nuevo usuario en la empresa activa</a></div>@endif
    <form class="platform-users-filters" method="GET" action="{{ route($rutaListado) }}">
        <div><label for="usuarios-buscar">Nombre o correo</label><input class="form-control" id="usuarios-buscar" name="buscar" maxlength="150" value="{{ request('buscar') }}" placeholder="Buscar usuario"></div>
        <div><label for="usuarios-empresa">Empresa</label><select class="form-select" id="usuarios-empresa" name="empresa"><option value="">Todas las empresas</option>@foreach($empresas as $empresa)<option value="{{ $empresa->id_empresa }}" @selected((string) request('empresa') === (string) $empresa->id_empresa)>{{ $empresa->nombre }}</option>@endforeach</select></div>
        <div><label for="usuarios-activo">Estado de cuenta</label><select class="form-select" id="usuarios-activo" name="activo"><option value="">Todos los estados</option><option value="SI" @selected(request('activo') === 'SI')>Activa</option><option value="NO" @selected(request('activo') === 'NO')>Suspendida</option></select></div>
        <div class="platform-users-filter-actions"><button class="btn rocco-primary-btn" type="submit">Buscar</button><a href="{{ route($rutaListado) }}" class="btn btn-outline-secondary">Limpiar</a></div>
    </form>
    <section class="platform-users-panel" aria-label="Listado general de usuarios">
        <header><strong>{{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'usuario encontrado' : 'usuarios encontrados' }}</strong><span>El estado de la cuenta y el acceso a cada sucursal se muestran por separado.</span></header>
        <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Usuario</th><th>Empresa</th><th>Rol</th><th>Estado de cuenta</th><th>Sucursales y acceso</th></tr></thead><tbody>
            @forelse($usuarios as $usuario)<tr>
                <td><strong>{{ $usuario->name }}</strong>@if($usuario->id === auth()->id())<span class="platform-user-self">Tu cuenta</span>@endif<small>{{ $usuario->email }}</small><small class="platform-user-id">ID {{ $usuario->id }}</small></td>
                <td>{{ $usuario->empresa?->nombre ?? ($usuario->esSuperadministrador() ? 'Plataforma' : 'Sin empresa asignada') }}</td>
                <td>@if($usuario->esSuperadministrador())<a class="platform-user-tag is-platform" href="{{ route('plataforma.equipo.index') }}">Superadministrador ↗</a>@else<span class="platform-user-roles">{{ $usuario->roles->map(fn ($rol) => ucfirst($rol->name))->join(', ') ?: 'Sin rol asignado' }}</span>@endif</td>
                <td><span class="platform-user-tag {{ $usuario->activo === 'SI' ? 'is-active' : 'is-suspended' }}">{{ $usuario->activo === 'SI' ? 'Activa' : 'Suspendida' }}</span></td>
                <td><div class="platform-user-stores">@forelse($usuario->tiendas as $sucursal)<a href="{{ route('plataforma.tiendas.show', $sucursal) }}#usuarios-asociados" class="platform-user-store"><span><strong>{{ $sucursal->nombre }}</strong><small>{{ $sucursal->empresa?->nombre }}</small></span><span class="platform-user-access {{ $sucursal->pivot->activo === 'SI' ? 'is-active' : 'is-suspended' }}">{{ $sucursal->pivot->activo === 'SI' ? 'Acceso activo' : 'Acceso suspendido' }} ↗</span></a><form method="POST" action="{{ route('cambiar.tienda') }}">@csrf<input type="hidden" name="tienda_id" value="{{ $sucursal->id_tienda }}"><input type="hidden" name="destino" value="usuarios"><button class="btn btn-sm btn-outline-primary">Gestionar equipo de {{ $sucursal->nombre }}</button></form>@empty<span class="platform-user-empty">{{ $usuario->esSuperadministrador() ? 'Gestión desde el panel general' : 'Sin sucursales asignadas' }}</span>@endforelse</div></td>
            </tr>@empty<tr><td colspan="5" class="text-center py-5 text-secondary">No hay usuarios que coincidan con los filtros.</td></tr>@endforelse
        </tbody></table></div>
        <footer>{{ $usuarios->links() }}</footer>
    </section>
</div>
@endsection
