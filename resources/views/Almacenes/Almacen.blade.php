@extends('layouts.master')

@section('titulo', 'Almacenes')

@section('contenido')
<div class="dashboard-main-body rocco-operation">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    <x-operacion-encabezado :area="$tienda->empresa->nombre.' / '.$tienda->nombre" titulo="Almacenes" descripcion="Estos almacenes pertenecen a la sucursal activa. Aquí se guardan y controlan las existencias.">
        <a class="btn btn-outline-primary" href="{{ route('empresas.index') }}#empresa-{{ $tienda->id_empresa }}">Volver a Organización</a>
        <a class="btn btn-primary" href="{{ route('almacenes.create') }}">Nuevo almacén</a>
    </x-operacion-encabezado>
    <div class="card rocco-operation-list">
        <div class="card-body table-responsive">
            <table class="table bordered-table mb-0">
                <thead><tr><th scope="col">Almacén</th><th scope="col">Dirección</th><th scope="col">Teléfono</th><th scope="col">Acciones</th></tr></thead>
                <tbody>
                    @forelse($almacenes as $almacen)
                        <tr>
                            <td>{{ $almacen->nombre_almacen }}</td>
                            <td>{{ $almacen->direccion }}</td>
                            <td>{{ $almacen->telefono ?: '—' }}</td>
                            <td><a class="rocco-operation-link" href="{{ route('almacenes.edit', $almacen) }}">Editar almacén</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary-light">Aún no hay almacenes para esta sucursal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
