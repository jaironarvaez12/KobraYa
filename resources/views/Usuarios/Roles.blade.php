@extends('layouts.master')

@section('titulo', 'Roles y permisos')

@section('contenido')
<div class="dashboard-main-body rocco-user-page">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')
    <x-operacion-encabezado area="Equipo" titulo="Roles y permisos"
        descripcion="Define lo que puede hacer cada perfil dentro de tu empresa.">
        <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">
            <i class="ri-arrow-left-line me-1" aria-hidden="true"></i>Lista de usuarios
        </a>
    </x-operacion-encabezado>

    <div class="rocco-profile-list">
        @foreach ($roles as $rol)
            @php($administrador = $rol->name === 'administrador')
            <details class="rocco-profile" id="perfil-{{ $rol->id }}" @if($rol->name === 'gerente') open @endif>
                <summary>
                    <span class="rocco-profile__icon"><i class="{{ $administrador ? 'ri-shield-star-line' : 'ri-team-line' }}" aria-hidden="true"></i></span>
                    <span class="rocco-profile__title">
                        <strong>{{ ucfirst($rol->name) }}</strong>
                        <small>{{ $administrador ? 'Control de usuarios y configuración de la empresa' : 'Permisos compartidos por los usuarios de este perfil' }}</small>
                    </span>
                    <span class="rocco-profile__toggle"><i class="ri-arrow-down-s-line" aria-hidden="true"></i></span>
                </summary>
                <div class="rocco-profile__body">
                    @if ($administrador)
                        <p class="rocco-profile__notice">El administrador tiene acceso completo a los módulos y a la gestión de usuarios de su empresa.</p>
                    @else
                        <form method="POST" action="{{ route('usuarios.roles.update', $rol->id) }}">
                            @csrf
                            @method('PUT')
                            @php($matriz = (string) old('perfil_id') === (string) $rol->id ? (array) old('permisos_detallados', []) : $matrices[$rol->id])
                            <input type="hidden" name="perfil_id" value="{{ $rol->id }}">
                            @include('Usuarios.MatrizPermisos')
                            <footer class="rocco-profile__footer">
                                <p>Se aplica a los usuarios que usan los permisos de este rol.</p>
                                <button type="submit" class="btn btn-primary">Guardar {{ ucfirst($rol->name) }}</button>
                            </footer>
                        </form>
                    @endif
                </div>
            </details>
        @endforeach
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/permisos-modulos.js') }}?v={{ filemtime(public_path('assets/js/permisos-modulos.js')) }}"></script>
@endsection
