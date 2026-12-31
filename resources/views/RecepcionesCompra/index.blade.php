@extends('layouts.master')

@section('titulo', 'Recepciones de compra')

@section('contenido')
@include('mensajes.MsjExitoso')

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div><h6 class="fw-semibold mb-1">Recepciones de compra</h6><span class="text-secondary-light text-sm">Solo una recepción confirmada aumenta el inventario.</span></div>
        <a href="{{ route('ordenes-compra.index') }}" class="btn btn-primary btn-sm">Ver órdenes</a>
    </div>
    <div class="card"><div class="card-body table-responsive">
        <table class="table bordered-table mb-0" id="dataTable">
            <thead><tr><th>Código</th><th>Orden</th><th>Proveedor</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
            <tbody>
                @forelse ($recepciones as $recepcion)
                    <tr>
                        <td>{{ $recepcion->codigo }}</td>
                        <td>{{ $recepcion->orden?->codigo }}</td>
                        <td>{{ $recepcion->orden?->proveedor?->nombre_proveedor }}</td>
                        <td><span class="badge {{ $recepcion->estado === 'CONFIRMADA' ? 'bg-success-focus text-success-main' : 'bg-warning-focus text-warning-main' }}">{{ $recepcion->estado }}</span></td>
                        <td>{{ $recepcion->fecha_recepcion?->format('d/m/Y H:i') ?? 'Sin confirmar' }}</td>
                        <td><a href="{{ route('recepciones-compra.show', $recepcion) }}">Ver</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary-light py-24">Aún no existen recepciones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
