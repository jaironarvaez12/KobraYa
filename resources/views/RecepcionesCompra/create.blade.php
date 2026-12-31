@extends('layouts.master')

@section('titulo', 'Registrar recepción')

@section('contenido')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div><h6 class="fw-semibold mb-1">Registrar recepción</h6><span class="text-secondary-light">Orden {{ $ordenCompra->codigo }} · {{ $ordenCompra->proveedor?->nombre_proveedor }}</span></div>
        <a href="{{ route('ordenes-compra.show', $ordenCompra) }}" class="btn btn-outline-secondary btn-sm">Volver</a>
    </div>

    <form method="POST" action="{{ route('recepciones-compra.store', $ordenCompra) }}">
        @csrf
        <div class="card mb-24">
            <div class="card-header"><h6 class="mb-0">Mercancía recibida en {{ $ordenCompra->almacen?->nombre_almacen }}</h6></div>
            <div class="card-body table-responsive">
                <table class="table bordered-table mb-0">
                    <thead><tr><th>Artículo</th><th>Ordenado</th><th>Recibido antes</th><th>Pendiente</th><th width="180">Recibido ahora</th></tr></thead>
                    <tbody>
                        @foreach ($ordenCompra->detalles as $indice => $detalle)
                            @php($pendiente = (float) $detalle->cantidad - (float) $detalle->cantidad_recibida)
                            <tr>
                                <td>{{ $detalle->descripcion }}<input type="hidden" name="detalles[{{ $indice }}][id_orden_compra_detalle]" value="{{ $detalle->id_orden_compra_detalle }}"></td>
                                <td>{{ number_format((float) $detalle->cantidad, 4, ',', '.') }}</td>
                                <td>{{ number_format((float) $detalle->cantidad_recibida, 4, ',', '.') }}</td>
                                <td>{{ number_format($pendiente, 4, ',', '.') }}</td>
                                <td><input type="number" name="detalles[{{ $indice }}][cantidad]" class="form-control" min="0" max="{{ $pendiente }}" step="0.0001" value="0" @disabled($pendiente <= 0)></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card"><div class="card-body">
            <label class="form-label">Observaciones</label>
            <textarea name="observaciones" class="form-control" rows="3">{{ old('observaciones') }}</textarea>
            <div class="d-flex justify-content-end mt-24"><button class="btn btn-primary">Guardar borrador de recepción</button></div>
        </div></div>
    </form>
</div>
@endsection
