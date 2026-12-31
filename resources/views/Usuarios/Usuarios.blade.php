@extends('layouts.master')

@section('titulo', 'Usuarios')

@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
@include('Usuarios.UsuariosDestroy')
@include('Usuarios.UsuariosActivar')

<div class="dashboard-main-body">
    <x-operacion-encabezado area="Administración" titulo="Usuarios" descripcion="Gestiona las cuentas y el acceso de tu equipo.">
        <a href="{{ route('usuarios.roles') }}" class="btn btn-outline-secondary">
            <i class="ri-shield-user-line me-1" aria-hidden="true"></i>Roles y permisos
        </a>
        <a href="{{ route('usuarios.create') }}" class="btn btn-primary">
            <i class="ri-add-line me-1" aria-hidden="true"></i>Nuevo usuario
        </a>
    </x-operacion-encabezado>
    @if(auth()->user()->esSuperadministrador())
        <div class="alert rocco-info-banner mb-24">Estás viendo el equipo de la empresa activa. <a href="{{ route('plataforma.usuarios.index') }}">Ver todos los usuarios de la plataforma →</a></div>
    @else
        <p class="text-secondary-light text-sm mb-20">Tu administración se aplica a la empresa activa y sus usuarios autorizados.</p>
    @endif

    <div class="card basic-data-table">
        <div class="card-body">
            <div class="table-responsive scroll-sm">
                <table class="table bordered-table mb-0" id="dataTable" data-page-length='10'>
                    <thead>
                        <tr>
                            <th scope="col">Id</th>
                            <th scope="col">Nombre</th>
                            <th scope="col">Email</th>
                            <th scope="col" class="text-center">Estatus</th>
                            <th scope="col" class="text-center">Accion</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($usuarios!=null)
                            @foreach ($usuarios as $usuario)
                                <tr data-url="{{ route('usuarios.edit', $usuario->id) }}">
                                    <td>{{ $usuario->id }}</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <span class="text-md mb-0 fw-normal text-secondary-light">{{ $usuario->name }}</span>
                                                @if ($usuario->id === auth()->id())
                                                    <span class="badge bg-light text-dark ms-2">Tu cuenta</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $usuario->email }}</span></td>
                                    <td>
                                        @if($usuario->activo=='SI')
                                            <span class="bg-success-focus text-success-600 border border-success-main px-24 py-4 radius-4 fw-medium text-sm">Activo</span>
                                        @else
                                            <span class="bg-danger-focus text-danger-600 border border-danger-main px-24 py-4 radius-4 fw-medium text-sm">Suspendido</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center gap-10 justify-content-center">
                                            <a href="{{ route('usuarios.edit', $usuario->id) }}"
                                                class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px
                                                        d-flex justify-content-center align-items-center rounded-circle">
                                                <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                            </a>
                                            @if($usuario->id !== auth()->id() && $usuario->activo === 'SI')
                                                <a href="#!" aria-label="Suspender usuario" title="Suspender usuario"
                                                    class="remove-item-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                    data-bs-toggle="modal" data-bs-target="#modal-eliminar"
                                                    data-id="{{ $usuario->id}}"
                                                    data-nombre="{{ $usuario->name}}">
                                                    <iconify-icon icon="lucide:user-x" class="menu-icon"></iconify-icon>
                                                </a>
                                            @endif
                                            @if($usuario->id !== auth()->id() && $usuario->activo === 'NO')
                                                <a href="#!" aria-label="Reactivar usuario" title="Reactivar usuario"
                                                    class="remove-item-btn bg-info-focus bg-hover-info-200 text-info-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                    data-bs-toggle="modal" data-bs-target="#modal-activar"
                                                    data-id="{{ $usuario->id }}"
                                                    data-nombre="{{ $usuario->name }}">
                                                    <iconify-icon icon="material-symbols:check-circle-outline" class="menu-icon"></iconify-icon>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        new DataTable('#dataTable', {
            columnDefs: [{ targets: -1, orderable: false, searchable: false }],
            order: [[0,'asc']]
        });
    });
</script>

<script>
    $('#modal-eliminar').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget) // Button que llama al modal
        var id = button.data('id')          // Extrae data-id
        var nombre = button.data('nombre')  // Extrae data-nombre

        action = $('#formdelete').attr('data-action').slice(0, -1); // quita el '0'
        action += id; // agrega el id real

        $('#formdelete').attr('action', action); // setea la ruta final

        var modal = $(this)
        modal.find('.modal-body h5').text('¿Suspender el acceso de ' + nombre + '?')
    })
</script>

<script>
    $('#modal-activar').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget) // Button que llama al modal
        var id = button.data('id')          // Extrae data-id
        var nombre = button.data('nombre')  // Extrae data-nombre

        action = $('#formactivar').attr('data-action').slice(0, -1); // quita el '0'
        action += id; // agrega el id real

        $('#formactivar').attr('action', action); // setea la ruta final

        var modal = $(this)
        modal.find('.modal-body h5').text('¿Reactivar el acceso de ' + nombre + '?')
    })
</script>

<script>
    // Hacer que las filas sean clickeables para editar, pero evitar conflicto con los botones de acción
    $('#dataTable tbody').on('click', 'tr', function(event) {
        // Si el clic no fue en un enlace (botón), redirigir a la URL de edición
        if ($(event.target).closest('a').length === 0) {
            window.location.href = $(this).data('url');
        }
    });
</script>
@endsection
