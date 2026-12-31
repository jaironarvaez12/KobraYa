@extends('layouts.master')

@section('titulo', 'Movimientos de inventario')

@section('contenido')
<div class="dashboard-main-body">
    <div class="mb-24">
        <h6 class="fw-semibold mb-1">Movimientos de inventario</h6>
        <span class="text-secondary-light text-sm">Trazabilidad de entradas y salidas confirmadas. Los movimientos no se editan ni se eliminan.</span>
    </div>

    <div class="card"><div class="card-body table-responsive">
        <table class="table bordered-table mb-0" id="dataTable">
            <thead>
                <tr><th>Fecha</th><th>Tipo</th><th>Artículo</th><th>Almacén</th><th>Movimiento</th><th>Antes</th><th>Después</th><th>Origen</th><th>Usuario</th></tr>
            </thead>
            <tbody>
                @forelse ($movimientos as $movimiento)
                    <tr>
                        <td>{{ $movimiento->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td>{{ str_replace('_', ' ', $movimiento->tipo) }}</td>
                        <td>{{ $movimiento->articulo?->nombre_articulo }}</td>
                        <td>{{ $movimiento->almacen?->nombre_almacen }}</td>
                        <td class="fw-semibold {{ $movimiento->direccion === 'ENTRADA' ? 'text-success-main' : 'text-danger-main' }}">
                            {{ $movimiento->direccion === 'ENTRADA' ? '+' : '-' }}{{ number_format((float) $movimiento->cantidad, 4, ',', '.') }}
                        </td>
                        <td>{{ number_format((float) $movimiento->stock_anterior, 4, ',', '.') }}</td>
                        <td>{{ number_format((float) $movimiento->stock_nuevo, 4, ',', '.') }}</td>
                        <td>{{ class_basename($movimiento->origen_tipo) }} #{{ $movimiento->origen_id }}</td>
                        <td>{{ $movimiento->usuario?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-secondary-light py-24">Todavía no existen movimientos en el nuevo libro de inventario.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection

@section('scripts')
@if ($movimientos->isNotEmpty())
<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>
<script>new DataTable('#dataTable', { order: [[0, 'desc']] });</script>
@endif
@endsection
