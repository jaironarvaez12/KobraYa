@extends('layouts.master')

@section('titulo', 'Pedidos web')

@section('contenido')
@php
    $estados = [
        'PENDIENTE' => 'Por confirmar', 'CONFIRMADO' => 'Confirmado', 'PREPARANDO' => 'En preparación',
        'LISTO' => 'Listo', 'DESPACHADO' => 'Despachado', 'EXPIRADO' => 'Vencido', 'CANCELADO' => 'Cancelado',
    ];
@endphp
<div class="dashboard-main-body rocco-operation">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')

    <x-operacion-encabezado area="Ventas en línea" titulo="Pedidos web" descripcion="Revisa los pedidos, confirma el pago y organiza la entrega.">
        @if (auth()->user()->hasRole('administrador'))
            <a href="{{ route('tienda-web.edit') }}" class="btn btn-outline-primary">Configurar tienda</a>
        @endif
    </x-operacion-encabezado>

    <div class="card rocco-operation-list">
        <nav class="rocco-operation-tabs" aria-label="Estado del pedido">
            @foreach (['' => 'Todos', ...$estados] as $valor => $nombre)
                <a href="{{ route('pedidos-web.index', array_filter(['estado' => $valor, 'buscar' => $buscar], fn ($valor) => $valor !== '')) }}"
                    @if ($estado === $valor) aria-current="true" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('pedidos-web.index') }}" class="rocco-operation-filters">
            @if ($estado !== '') <input type="hidden" name="estado" value="{{ $estado }}"> @endif
            <div class="rocco-operation-filters__search">
                <label class="form-label" for="pedido-buscar">Buscar pedido</label>
                <input type="search" id="pedido-buscar" class="form-control" name="buscar" value="{{ $buscar }}" maxlength="120" placeholder="Número, cliente o teléfono">
            </div>
            <div class="rocco-operation-filters__actions">
                <button class="btn btn-primary" type="submit">Buscar</button>
                @if ($buscar !== '')
                    <a class="btn btn-light" href="{{ route('pedidos-web.index', $estado === '' ? [] : ['estado' => $estado]) }}">Limpiar</a>
                @endif
            </div>
        </form>

        @if ($pedidos->isNotEmpty())
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Pedido</th><th scope="col">Cliente</th><th scope="col">Entrega y pago</th><th scope="col" class="text-end">Total</th><th scope="col">Estado</th><th scope="col" class="text-end">Acción</th></tr></thead>
                    <tbody>
                        @foreach ($pedidos as $pedido)
                            <tr>
                                <td>
                                    <strong>{{ $pedido->codigo }}</strong>
                                    <small class="d-block text-secondary-light text-nowrap">{{ $pedido->created_at->timezone('America/Caracas')->format('d/m/Y h:i A') }}</small>
                                    <small class="d-block text-secondary-light">{{ $pedido->detalles_count }} {{ $pedido->detalles_count === 1 ? 'línea' : 'líneas' }}</small>
                                </td>
                                <td>{{ $pedido->cliente_nombre }}<small class="d-block text-secondary-light">{{ $pedido->cliente_telefono }}</small></td>
                                <td>
                                    <strong>{{ $pedido->tipo_entrega === 'DELIVERY' ? 'Delivery' : 'Retiro' }}</strong>
                                    @if ($pedido->zona_entrega_nombre)<small class="d-block text-secondary-light">{{ $pedido->zona_entrega_nombre }}</small>@endif
                                    @if ($pedido->metodo_pago_nombre)<small class="d-block text-secondary-light">{{ $pedido->metodo_pago_nombre }}</small>@endif
                                    @if ($pedido->comprobante_path)<span class="rocco-operation-tag rocco-operation-tag--ok mt-1">Con comprobante</span>@endif
                                </td>
                                <td class="text-end">
                                    <strong class="text-nowrap">{{ $pedido->moneda }} {{ number_format($pedido->total, 2, ',', '.') }}</strong>
                                    @if ((float) $pedido->costo_delivery > 0)
                                        <small class="d-block text-secondary-light text-nowrap">{{ $pedido->moneda }} {{ number_format($pedido->costo_delivery, 2, ',', '.') }} de envío incluido</small>
                                    @endif
                                </td>
                                <td><span class="rocco-order-status is-{{ strtolower($pedido->estado) }}">{{ $estados[$pedido->estado] ?? ucfirst(strtolower($pedido->estado)) }}</span></td>
                                <td class="text-end"><a class="rocco-operation-link" href="{{ route('pedidos-web.show', $pedido) }}">Ver pedido</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="rocco-operation-list__footer">
                <span>{{ $pedidos->firstItem() }}–{{ $pedidos->lastItem() }} de {{ $pedidos->total() }} pedidos</span>
                @if ($pedidos->hasPages()){{ $pedidos->links('pagination::simple-bootstrap-5') }}@endif
            </div>
        @else
            <div class="rocco-operation-empty">
                <iconify-icon icon="solar:bag-check-outline" aria-hidden="true"></iconify-icon>
                <strong>{{ $estado || $buscar !== '' ? 'No hay pedidos con esos filtros' : 'Aún no hay pedidos web' }}</strong>
                <p>{{ $estado || $buscar !== '' ? 'Cambia el estado seleccionado o prueba otra búsqueda.' : 'Cuando llegue un pedido de tu tienda en línea, aparecerá aquí.' }}</p>
                @if ($estado || $buscar !== '')<a class="btn btn-outline-primary" href="{{ route('pedidos-web.index') }}">Ver todos los pedidos</a>@endif
            </div>
        @endif
    </div>
</div>
@endsection
