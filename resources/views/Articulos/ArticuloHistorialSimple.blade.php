@extends('layouts.master')

@section('titulo', 'Historial del producto')

@section('contenido')
<div class="dashboard-main-body">
    <div class="rocco-page-heading">
        <div>
            <span class="rocco-page-heading__eyebrow">Inventario</span>
            <h1>Historial de movimientos</h1>
            <p>{{ $articuloProducto->nombre_articulo }} · Producto #{{ $articuloProducto->id_articulo }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($articulos->isNotEmpty())
                <a href="{{ route('imprimirmovimientos', $articuloProducto->id_articulo) }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><iconify-icon icon="solar:printer-outline"></iconify-icon> Imprimir</a>
            @endif
            <a href="{{ route('articulos.edit', $articuloProducto->id_articulo) }}" class="btn rocco-btn-secondary d-inline-flex align-items-center gap-2"><iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Volver al producto</a>
        </div>
    </div>

    <section class="card basic-data-table">
        <div class="card-header"><div><h6 class="mb-1">Movimientos registrados</h6><small class="text-secondary-light">Entradas y salidas de todos los almacenes.</small></div></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="dataTable" data-page-length="10">
                    <thead><tr><th>Fecha</th><th>Origen</th><th>Entrada</th><th>Salida</th><th>Referencia</th></tr></thead>
                    <tbody>
                    @forelse($articulos as $movimiento)
                        @php
                            $origen = match($movimiento->tipo) {
                                'ART' => 'Carga de stock', 'VENT' => 'Venta', 'COMP' => 'Compra', 'FACT' => 'Factura',
                                'PEDIDO_WEB' => 'Pedido web confirmado', 'ANULACION_PEDIDO_WEB' => 'Anulación de pedido web',
                                default => str_replace('_', ' ', ucfirst(strtolower($movimiento->tipo ?? 'Movimiento'))),
                            };
                        @endphp
                        <tr>
                            <td data-order="{{ strtotime($movimiento->fecha) }}">{{ \Carbon\Carbon::parse($movimiento->fecha)->timezone('America/Caracas')->format('d/m/Y h:i A') }}</td>
                            <td><span class="fw-semibold text-primary-light">{{ $origen }}</span></td>
                            <td>@if((float) $movimiento->entrada > 0)<span class="badge bg-success-focus text-success-700">+{{ rtrim(rtrim(number_format($movimiento->entrada, 4, '.', ''), '0'), '.') }}</span>@else — @endif</td>
                            <td>@if((float) $movimiento->salida > 0)<span class="badge bg-danger-focus text-danger-700">−{{ rtrim(rtrim(number_format($movimiento->salida, 4, '.', ''), '0'), '.') }}</span>@else — @endif</td>
                            <td>{{ $movimiento->origen ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="rocco-empty-state"><iconify-icon icon="solar:history-outline"></iconify-icon><strong>Este producto todavía no tiene movimientos</strong><span>El historial aparecerá cuando se registre una entrada, salida o venta confirmada.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection

@section('scripts')
@if($articulos->isNotEmpty())
<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>
<script>document.addEventListener('DOMContentLoaded',()=>new DataTable('#dataTable',{order:[[0,'desc']],pageLength:10}));</script>
@endif
@endsection
