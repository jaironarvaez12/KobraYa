@extends('layouts.master')

@section('titulo', 'Impuestos')

@section('contenido')
<div class="dashboard-main-body rocco-operation">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    <x-operacion-encabezado area="Configuración" titulo="Impuestos aplicables" descripcion="Consulta los impuestos disponibles para los productos de la sucursal activa.">
        @if(auth()->user()->hasRole('administrador'))
            <a class="btn btn-primary" href="{{ route('impuestos.create') }}">Nuevo impuesto</a>
        @endif
    </x-operacion-encabezado>
    <div class="card rocco-operation-list">
        <div class="card-body table-responsive">
            <table class="table bordered-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">Impuesto</th>
                        <th scope="col">Porcentaje</th>
                        @if(auth()->user()->hasRole('administrador'))<th scope="col">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($impuestos as $impuesto)
                        <tr>
                            <td>{{ $impuesto->nombre_impuesto }}</td>
                            <td>{{ $impuesto->porcentaje + 0 }} %</td>
                            @if(auth()->user()->hasRole('administrador'))
                                <td><a class="rocco-operation-link" href="{{ route('impuestos.edit', $impuesto) }}">Editar</a></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->hasRole('administrador') ? 3 : 2 }}" class="text-center text-secondary-light">Esta sucursal aún no tiene impuestos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
