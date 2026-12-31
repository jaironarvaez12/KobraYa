@extends('layouts.master')

@section('titulo', $ordenCompra->codigo)

@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')

@php
    $borrador = $ordenCompra->recepciones->where('estado', 'BORRADOR')->sortByDesc('id_recepcion_compra')->first();
@endphp
<div class="dashboard-main-body rocco-operation">
    <x-tasa-operacion :documento="$ordenCompra" :imprimir="false" />
    <x-operacion-encabezado area="Compras" :titulo="'Compra '.$ordenCompra->codigo" descripcion="Consulta los productos pedidos y lo que ya entró al almacén.">
        <a href="{{ route('ordenes-compra.index') }}" class="btn btn-outline-primary">Volver a Compras</a>
        @if(in_array($ordenCompra->estado, ['EMITIDA', 'PARCIALMENTE_RECIBIDA'], true))
            @if($borrador)
                <a href="{{ route('recepciones-compra.show', $borrador) }}" class="btn btn-primary">Revisar recepción</a>
            @else
                <a href="{{ route('recepciones-compra.create', $ordenCompra) }}" class="btn btn-primary">Recibir productos</a>
            @endif
        @endif
    </x-operacion-encabezado>

    <div class="row gy-4 mb-24">
        <div class="col-md-4"><div class="card h-100"><div class="card-body"><span class="text-secondary-light">Proveedor</span><h6>{{ $ordenCompra->proveedor?->nombre_proveedor }}</h6></div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body"><span class="text-secondary-light">Almacén</span><h6>{{ $ordenCompra->almacen?->nombre_almacen }}</h6></div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body"><span class="text-secondary-light">Total</span><h6>{{ number_format((float) $ordenCompra->total, 2, ',', '.') }} {{ $ordenCompra->moneda }}</h6></div></div></div>
    </div>

    <div class="card rocco-operation-list mb-24">
        <div class="card-header"><h2 class="h5 mb-0">Productos de la compra</h2></div>
        <div class="card-body table-responsive">
            <table class="table bordered-table mb-0">
                <thead><tr><th>Artículo</th><th>Cantidad</th><th>Recibido</th><th>Pendiente</th><th>Precio</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach ($ordenCompra->detalles as $detalle)
                        <tr>
                            <td>{{ $detalle->descripcion }}</td>
                            <td>{{ number_format((float) $detalle->cantidad, 4, ',', '.') }}</td>
                            <td>{{ number_format((float) $detalle->cantidad_recibida, 4, ',', '.') }}</td>
                            <td>{{ number_format((float) $detalle->cantidad - (float) $detalle->cantidad_recibida, 4, ',', '.') }}</td>
                            <td>{{ number_format((float) $detalle->precio_unitario, 4, ',', '.') }}</td>
                            <td>{{ number_format((float) $detalle->total, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <section id="entrada-inventario" class="card rocco-operation-list" aria-labelledby="entrada-inventario-titulo">
        <div class="card-header">
            <h2 id="entrada-inventario-titulo" class="h5 mb-1">Entrada de inventario</h2>
            <p class="text-secondary-light text-sm mb-0">Cada recepción confirmada registra lo que entró al almacén.</p>
        </div>
        <div class="card-body table-responsive">
            <table class="table bordered-table mb-0">
                <thead><tr><th>Código</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
                <tbody>
                    @forelse ($ordenCompra->recepciones as $recepcion)
                        <tr>
                            <td>{{ $recepcion->codigo }}</td>
                            <td><span class="rocco-operation-tag {{ $recepcion->estado === 'CONFIRMADA' ? 'rocco-operation-tag--ok' : 'rocco-operation-tag--muted' }}">{{ $recepcion->estado === 'BORRADOR' ? 'Por confirmar' : ucfirst(strtolower($recepcion->estado)) }}</span></td>
                            <td>{{ $recepcion->fecha_recepcion?->format('d/m/Y H:i') ?? 'Sin confirmar' }}</td>
                            <td><a class="rocco-operation-link" href="{{ route('recepciones-compra.show', $recepcion) }}">Ver recepción</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary-light">Esta orden todavía no tiene recepciones.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
