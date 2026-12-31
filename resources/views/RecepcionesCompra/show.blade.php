@extends('layouts.master')

@section('titulo', $recepcionCompra->codigo)

@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body rocco-operation">
    <x-operacion-encabezado area="Compras" :titulo="'Recepción '.$recepcionCompra->codigo" :descripcion="$recepcionCompra->estado === 'BORRADOR' ? 'Revisa las cantidades antes de dar entrada a los productos.' : 'Consulta los productos registrados en esta recepción.'">
            <a href="{{ route('ordenes-compra.show', $recepcionCompra->orden) }}#entrada-inventario" class="btn btn-outline-primary">Volver a la compra</a>
            @if ($recepcionCompra->estado === 'BORRADOR')
                <form method="POST" action="{{ route('recepciones-compra.confirmar', $recepcionCompra) }}" onsubmit="return confirm('¿Confirmar la recepción? Esta acción aumentará el inventario.');">
                    @csrf
                    <button class="btn btn-primary">Confirmar entrada</button>
                </form>
            @endif
    </x-operacion-encabezado>

    <div class="alert alert-info">La recepción solo modifica existencias cuando se confirma. Una recepción confirmada no puede procesarse dos veces.</div>

    <div class="card rocco-operation-list"><div class="card-body table-responsive">
        <table class="table bordered-table mb-0">
            <thead><tr><th>Artículo</th><th>Cantidad recibida</th></tr></thead>
            <tbody>
                @foreach ($recepcionCompra->detalles as $detalle)
                    <tr><td>{{ $detalle->articulo?->nombre_articulo }}</td><td>{{ number_format((float) $detalle->cantidad, 4, ',', '.') }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div></div>
</div>
@endsection
