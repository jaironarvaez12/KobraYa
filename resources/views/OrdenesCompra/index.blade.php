@extends('layouts.master')

@section('titulo', 'Compras')

@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body rocco-operation">
    <x-operacion-encabezado area="Operación" titulo="Compras" descripcion="Consulta tus compras, registra la mercancía recibida y abre las facturas disponibles.">
        @if($haySolicitudes)
            <a href="{{ route('solicitudes-compra.index') }}" class="btn btn-outline-secondary">Historial de solicitudes</a>
        @endif
        <a href="{{ route('facturascomprascrear') }}" class="btn btn-outline-primary">Registrar factura sin orden</a>
        <a href="{{ route('compras.nueva') }}" class="btn btn-primary"><i class="ri-add-line" aria-hidden="true"></i> Nueva compra</a>
    </x-operacion-encabezado>

    @php
        $estadosRecepcion = [
            'EMITIDA' => 'Por recibir', 'PARCIALMENTE_RECIBIDA' => 'Recepción parcial',
            'RECIBIDA' => 'Recibida', 'CANCELADA' => 'Cancelada', 'ANULADA' => 'Anulada',
        ];
        $hayCompras = $ordenes->isNotEmpty() || $comprasAnteriores->isNotEmpty() || $facturasSinCompra !== [];
    @endphp

    <div class="card basic-data-table rocco-operation-list">
        <div class="card-body">
            <div class="table-responsive scroll-sm">
                <table class="table bordered-table mb-0" id="dataTable">
                    <thead>
                        <tr>
                            <th scope="col">Referencia</th>
                            <th>Proveedor</th>
                            <th>Almacén</th>
                            <th>Tipo</th>
                            <th>Recepción</th>
                            <th>Total</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ordenes as $orden)
                            @php($borrador = $orden->recepciones->first())
                            <tr>
                                <td class="fw-medium">{{ $orden->codigo }}</td>
                                <td>{{ $orden->proveedor?->nombre_proveedor }}</td>
                                <td>{{ $orden->almacen?->nombre_almacen }}</td>
                                <td>{{ $orden->tipo_compra === 'DIRECTA' ? 'Compra directa' : 'Orden' }}</td>
                                <td><span class="rocco-operation-tag {{ $orden->estado === 'RECIBIDA' ? 'rocco-operation-tag--ok' : 'rocco-operation-tag--muted' }}">{{ $estadosRecepcion[$orden->estado] ?? ucfirst(strtolower(str_replace('_', ' ', $orden->estado))) }}</span></td>
                                <td>{{ number_format((float) $orden->total, 2, ',', '.') }} {{ $orden->moneda }}</td>
                                <td data-order="{{ $orden->fecha_emision?->timestamp ?? 0 }}">{{ $orden->fecha_emision?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="{{ route('ordenes-compra.show', $orden) }}" class="rocco-operation-link">Ver compra</a>
                                        @if($borrador && in_array($orden->estado, ['EMITIDA', 'PARCIALMENTE_RECIBIDA'], true))
                                            <a href="{{ route('recepciones-compra.show', $borrador) }}" class="rocco-operation-link">Revisar recepción</a>
                                        @elseif(in_array($orden->estado, ['EMITIDA', 'PARCIALMENTE_RECIBIDA'], true))
                                            <a href="{{ route('recepciones-compra.create', $orden) }}" class="rocco-operation-link">Recibir productos</a>
                                        @elseif($orden->estado === 'RECIBIDA')
                                            <a href="{{ route('ordenes-compra.show', $orden) }}#entrada-inventario" class="rocco-operation-link">Ver entrada</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @foreach ($comprasAnteriores as $compra)
                            @php($factura = $facturasPorCompra[$compra->id_pedido] ?? null)
                            <tr>
                                <td class="fw-medium">#{{ $compra->id_pedido }}</td>
                                <td>{{ $compra->nombre_proveedor }}</td>
                                <td>{{ $compra->nombre_almacen }}</td>
                                <td>Compra registrada</td>
                                <td>{{ ucfirst(strtolower($compra->estado_recepcion ?? 'Sin registro')) }}</td>
                                <td>{{ number_format((float) $compra->total, 2, ',', '.') }} {{ $compra->moneda_operacion }}</td>
                                <td data-order="{{ strtotime($compra->fecha ?? '') ?: 0 }}">{{ $compra->fecha ?? '—' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="rocco-operation-link" href="{{ route('comppedidos.show', $compra->id_pedido) }}">Ver compra</a>
                                        @if($factura)
                                            <a class="rocco-operation-link" href="{{ route('verfacturacompra', $factura->id_factura) }}">Ver factura</a>
                                        @elseif(!in_array(strtoupper($compra->estado_recepcion ?? ''), ['ANULADO', 'FACTURADO', 'RECIBIDO Y FACTURADO'], true))
                                            <a class="rocco-operation-link" href="{{ route('crearfacturacompra', $compra->id_pedido) }}">Generar factura</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @foreach ($facturasSinCompra as $factura)
                            <tr>
                                <td class="fw-medium">{{ $factura->codigo_factura }}</td>
                                <td>{{ $factura->nombre_proveedor ?? '—' }}</td>
                                <td>{{ $factura->nombre_almacen ?? '—' }}</td>
                                <td>Factura registrada</td>
                                <td>—</td>
                                <td>{{ number_format((float) $factura->total, 2, ',', '.') }} {{ $factura->moneda_operacion }}</td>
                                <td data-order="{{ strtotime($factura->fecha_creacion ?? '') ?: 0 }}">{{ $factura->fecha_creacion ?? '—' }}</td>
                                <td><a class="rocco-operation-link" href="{{ route('verfacturacompra', $factura->id_factura) }}">Ver factura</a></td>
                            </tr>
                        @endforeach
                        @unless($hayCompras)
                            <tr><td colspan="8" class="text-center text-secondary-light py-24">Aún no hay compras. Usa Nuevo para registrar la primera.</td></tr>
                        @endunless
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@if ($hayCompras)
<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>
<script>new DataTable('#dataTable', { order: [[6, 'desc']], columnDefs: [{ targets: -1, orderable: false, searchable: false }] });</script>
@endif
@endsection
