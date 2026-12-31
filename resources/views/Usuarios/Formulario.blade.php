@extends('layouts.master')

@php
    $editando = isset($usuario);
    $esPropia = $esPropia ?? false;
    $titulo = $editando ? ($esPropia ? 'Mi cuenta' : 'Editar usuario') : 'Nuevo usuario';
    $campoClave = $editando ? 'password' : 'contraseña';
    $seleccionadas = session()->hasOldInput('asignar_sucursales')
        ? (array) old('sucursales', [])
        : $asignaciones->filter(fn ($estado) => $estado === 'SI')->keys()->all();
    $seleccionadas = array_map('strval', array_filter($seleccionadas, 'is_scalar'));
@endphp

@section('titulo', $titulo)

@section('contenido')
<div class="dashboard-main-body rocco-user-page">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    @include('mensajes.MsjAlerta')
    @include('mensajes.MsjValidacion')

    <x-operacion-encabezado area="Usuarios" :titulo="$titulo" :descripcion="$empresa->nombre">
        <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">
            <i class="ri-arrow-left-line me-1" aria-hidden="true"></i>Lista de usuarios
        </a>
    </x-operacion-encabezado>

    <form method="POST" action="{{ $editando ? route('usuarios.update', $usuario) : route('usuarios.store') }}">
        @csrf
        @if ($editando)
            @method('PUT')
        @else
            <input type="hidden" name="id_empresa" value="{{ $empresa->id_empresa }}">
        @endif

        <div class="rocco-user-layout {{ $esPropia ? 'rocco-user-layout--account' : '' }}">
            <section class="card rocco-form-card" aria-labelledby="datos-cuenta">
                <header class="rocco-form-card__header">
                    <i class="rocco-form-card__icon ri-user-line" aria-hidden="true"></i>
                    <div><h2 id="datos-cuenta">Datos de la cuenta</h2></div>
                </header>
                <div class="card-body rocco-user-fields">
                    <div>
                        <label for="name" class="form-label">Nombre completo</label>
                        <input id="name" name="name" class="form-control" value="{{ old('name', $usuario->name ?? '') }}"
                            autocomplete="name" required>
                    </div>
                    <div>
                        <label for="email" class="form-label">Correo electrónico</label>
                        <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $usuario->email ?? '') }}"
                            autocomplete="email" required>
                    </div>
                    <div>
                        <label for="clave-usuario" class="form-label">{{ $editando ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
                        <input id="clave-usuario" name="{{ $campoClave }}" type="password" class="form-control" autocomplete="new-password"
                            minlength="8" aria-describedby="requisito-clave" @required(!$editando)>
                        <small id="requisito-clave" class="text-secondary-light">Mínimo 8 caracteres.</small>
                    </div>
                </div>
            </section>

            @unless ($esPropia)
                <section class="card rocco-form-card" aria-labelledby="acceso-cuenta">
                    <header class="rocco-form-card__header">
                        <i class="rocco-form-card__icon ri-shield-user-line" aria-hidden="true"></i>
                        <div><h2 id="acceso-cuenta">Acceso a la empresa</h2></div>
                    </header>
                    <div class="card-body d-grid gap-3">
                        <div>
                            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
                                <label for="roles" class="form-label">Rol</label>
                                <a class="rocco-user-link" href="{{ route('usuarios.roles') }}">Ver permisos de los roles <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
                            </div>
                            <select id="roles" name="roles" class="form-select" required>
                                <option value="">Selecciona un rol</option>
                                @foreach ($roles as $rol)
                                    <option value="{{ $rol->id }}" data-administrador="{{ (int) ($rol->name === 'administrador') }}"
                                        @selected($rol->id == old('roles', $editando ? $usuario->roles->first()?->id : null))>
                                        {{ ucfirst($rol->name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <fieldset class="m-0">
                            <legend class="form-label float-none w-auto">Sucursales</legend>
                            <input type="hidden" name="asignar_sucursales" value="1">
                            <div class="rocco-user-choices">
                                @foreach ($sucursales as $sucursal)
                                    @php($suspendida = $asignaciones->get($sucursal->id_tienda) === 'NO')
                                    <label class="rocco-user-choice">
                                        <input type="checkbox" name="sucursales[]" value="{{ $sucursal->id_tienda }}" class="form-check-input m-0"
                                            @checked(!$suspendida && in_array((string) $sucursal->id_tienda, $seleccionadas, true)) @disabled($suspendida)>
                                        <span>{{ $sucursal->nombre }} @if ($suspendida)<small class="d-block text-secondary-light">Acceso suspendido</small>@endif</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        @include('Usuarios.PermisosOperativos')
                    </div>
                </section>
            @endunless
        </div>

        <div class="rocco-form-actions mt-3">
            <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">{{ $editando ? 'Guardar cambios' : 'Crear usuario' }}</button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/permisos-modulos.js') }}?v={{ filemtime(public_path('assets/js/permisos-modulos.js')) }}"></script>
@endsection
