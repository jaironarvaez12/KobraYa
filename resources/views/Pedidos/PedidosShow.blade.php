@extends('layouts.master')
@section('titulo', 'Detalle de venta')

@section('contenido')
<link rel="stylesheet" href="{{ asset('assets/css/venta-detalle.css') }}?v={{ filemtime(public_path('assets/css/venta-detalle.css')) }}">
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@php
    $moneda = $pedido->moneda_operacion ?: config('roccocode.currency', 'VES');
    $importe = fn ($valor) => number_format((float) $valor, 2, ',', '.');
    $cantidad = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 4, ',', '.'), '0'), ',');
    $estadosVenta = ['CERRADO'=>'Cerrada', 'EN PROCESO'=>'En proceso', 'FACTURADO'=>'Facturada', 'FACTURADO Y EN PROCESO'=>'Facturada en proceso', 'EN PROCESO Y FACTURADO'=>'Facturada en proceso', 'ANULADO'=>'Anulada'];
    $estadosPago = ['PAGADO'=>'Pagada', 'PARCIAL'=>'Pago parcial', 'NO PAGADO'=>'Pendiente de pago'];
    $facturada = in_array($pedido->estatus, ['FACTURADO', 'FACTURADO Y EN PROCESO', 'EN PROCESO Y FACTURADO'], true);
    $saldo = (float) ($pedido->por_pagar ?? max(0, $pedido->total - $pedido->total_pagado));
    $tasa = (float) ($pedido->bcv_bs_por_usd ?? 0);
    $equivalente = $tasa > 0 ? match ($moneda) {
        'USD' => 'Bs. '.$importe($pedido->total * $tasa),
        'VES' => 'USD '.$importe($pedido->total / $tasa),
        default => null,
    } : null;
@endphp
<div class="dashboard-main-body rocco-operation sale-detail">
    <x-operacion-encabezado area="Ventas" :titulo="'Venta #'.$pedido->id_venta" :descripcion="\Carbon\Carbon::parse($pedido->fecha_creacion)->timezone('America/Caracas')->format('d/m/Y · h:i A')">
        <a class="btn btn-outline-secondary" href="{{ route('pedidos.index') }}">← Volver a ventas</a>
        @if($facturada)
            <a class="btn btn-primary" href="{{ route('verfacturaventalistado', $pedido->id_venta) }}" target="_blank" rel="noopener">Ver factura ↗</a>
        @elseif($pedido->estatus !== 'ANULADO')
            <a class="btn btn-primary" href="{{ route('crearfactura', $pedido->id_venta) }}" target="_blank" rel="noopener">Generar factura ↗</a>
        @endif
        <a class="btn btn-outline-primary" href="{{ route('facturapedidoventa', $pedido->id_venta) }}" target="_blank" rel="noopener">Imprimir ticket ↗</a>
    </x-operacion-encabezado>

    <div class="sale-detail-grid">
        <div class="sale-detail-main">
            <section class="sale-detail-panel sale-detail-customer" aria-labelledby="cliente-venta-titulo">
                <div class="sale-detail-avatar" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg></div>
                <div class="sale-detail-customer__body"><h2 id="cliente-venta-titulo">Cliente</h2><strong>{{ $pedido->nombre_cliente }}</strong>
                    @if(filled($pedido->telefono) || filled($pedido->correo))<div class="sale-detail-contact">@if(filled($pedido->telefono))<span>{{ $pedido->telefono }}</span>@endif @if(filled($pedido->correo))<span>{{ $pedido->correo }}</span>@endif</div>@endif
                    @if(filled($pedido->direccion))<p class="sale-detail-address">{{ $pedido->direccion }}</p>@endif
                </div>
                <span class="sale-detail-badge {{ $pedido->estatus === 'ANULADO' ? 'is-cancelled' : 'is-sale' }}">{{ $estadosVenta[$pedido->estatus] ?? ucfirst(strtolower($pedido->estatus)) }}</span>
            </section>

            <section class="sale-detail-panel" aria-labelledby="productos-venta-titulo">
                <header class="sale-detail-panel__header"><h2 id="productos-venta-titulo">Productos de la venta</h2><span>{{ $cantidad($articulos->sum('cantidad')) }} unidades · {{ $moneda }}</span></header>
                <div class="sale-detail-table-wrap"><table class="sale-detail-table">
                    <thead><tr><th scope="col">Producto</th><th scope="col" class="sale-detail-number">Precio unit.</th><th scope="col" class="sale-detail-number">Cant.</th><th scope="col" class="sale-detail-number">Importe</th></tr></thead>
                    <tbody>@forelse($articulos as $articulo)<tr><td><strong>{{ $articulo->nombre_articulo }}</strong>@if(($articulo->tipo_articulo ?? '') === 'SERVICIO')<small>Servicio</small>@endif</td><td class="sale-detail-number">{{ $importe($articulo->precio) }}</td><td class="sale-detail-number">{{ $cantidad($articulo->cantidad) }}</td><td class="sale-detail-number">{{ $importe($articulo->total) }}</td></tr>
                    @empty<tr><td colspan="4" class="sale-detail-empty">Esta venta no tiene artículos registrados.</td></tr>@endforelse</tbody>
                </table></div>
            </section>

            <section class="sale-detail-panel" aria-labelledby="pagos-venta-titulo">
                <header class="sale-detail-panel__header"><h2 id="pagos-venta-titulo">Pagos recibidos</h2><span>{{ $pagos->count() }} {{ $pagos->count() === 1 ? 'pago' : 'pagos' }}</span></header>
                <div class="sale-detail-payments">@forelse($pagos as $pago)
                    <div class="sale-detail-payment"><span class="sale-detail-payment__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h4"/></svg></span><div><strong>{{ $pago->nombre_metodo }}</strong><small>{{ \Carbon\Carbon::parse($pago->fecha_creacion)->timezone('America/Caracas')->format('d/m/Y · h:i A') }}</small></div><strong class="sale-detail-payment__amount">{{ $importe($pago->cantidad) }} <span>{{ $moneda }}</span></strong></div>
                @empty<p class="sale-detail-empty">Aún no hay pagos registrados para esta venta.</p>@endforelse</div>
            </section>

            <details id="salida-inventario" class="sale-detail-panel sale-detail-inventory">
                <summary><span><strong>Salida de inventario</strong><small>{{ $despachos->count() ? $despachos->count().' '.($despachos->count() === 1 ? 'movimiento vinculado' : 'movimientos vinculados') : 'Sin movimientos vinculados' }}</small></span><span class="sale-detail-disclosure" aria-hidden="true"></span></summary>
                <div class="sale-detail-inventory__body">@forelse($despachos as $despacho)
                    <section class="sale-detail-dispatch"><header><div><strong>{{ $despacho->codigo }}</strong><small>{{ $despacho->fecha_despacho?->timezone('America/Caracas')->format('d/m/Y · h:i A') }}</small></div><span class="sale-detail-badge {{ $despacho->estado === 'PROCESADO' ? 'is-paid' : 'is-muted' }}">{{ ucfirst(strtolower($despacho->estado)) }}</span></header>
                        <div class="sale-detail-table-wrap"><table class="sale-detail-table"><thead><tr><th scope="col">Producto</th><th scope="col" class="sale-detail-number">Cantidad</th></tr></thead><tbody>@foreach($despacho->detalles as $detalle)<tr><td>{{ $detalle->articulo?->nombre_articulo ?? 'Producto #'.$detalle->id_articulo }}</td><td class="sale-detail-number">{{ $cantidad($detalle->cantidad) }}</td></tr>@endforeach</tbody></table></div>
                    </section>
                @empty<p class="sale-detail-empty">Esta venta no tiene una salida de inventario vinculada.</p>@endforelse</div>
            </details>
        </div>

        <aside class="sale-detail-panel sale-detail-summary" aria-labelledby="resumen-venta-titulo">
            <header><h2 id="resumen-venta-titulo">Resumen</h2><span class="sale-detail-badge {{ $pedido->estado_pago === 'PAGADO' ? 'is-paid' : 'is-pending' }}">{{ $estadosPago[$pedido->estado_pago] ?? ucfirst(strtolower($pedido->estado_pago)) }}</span></header>
            <div class="sale-detail-grand-total"><span>Total de la venta</span><strong>{{ $importe($pedido->total) }} <small>{{ $moneda }}</small></strong>@if($equivalente)<small>{{ $equivalente }} a la tasa registrada</small>@endif</div>
            <dl class="sale-detail-breakdown">
                <div><dt>Subtotal</dt><dd>{{ $importe($articulos->sum('total')) }}</dd></div>
                @if((float) $pedido->descuento > 0)<div><dt>Descuento</dt><dd>−{{ $importe($pedido->descuento) }}</dd></div>@endif
                <div><dt>IVA</dt><dd>{{ $importe($pedido->impuesto) }}</dd></div>
                @if((float) $pedido->envio > 0)<div><dt>Envío</dt><dd>{{ $importe($pedido->envio) }}</dd></div>@endif
                @if((float) ($pedido->igtf_monto ?? 0) > 0)<div><dt>IGTF</dt><dd>{{ $importe($pedido->igtf_monto) }}</dd></div>@endif
                @if($saldo > 0)<div class="sale-detail-balance"><dt>Pagado</dt><dd>{{ $importe($pedido->total_pagado) }}</dd></div><div><dt>Por pagar</dt><dd class="sale-detail-due">{{ $importe($saldo) }}</dd></div>@endif
                @if((float) $pedido->cambio > 0)<div class="sale-detail-balance"><dt>Cambio entregado</dt><dd>{{ $importe($pedido->cambio) }}</dd></div>@endif
            </dl>
            <dl class="sale-detail-record"><div><dt>Almacén</dt><dd>{{ $pedido->nombre_almacen }}</dd></div><div><dt>Registrada por</dt><dd>{{ $pedido->name }}</dd></div></dl>
            @if($tasa > 0)<details class="sale-detail-fx"><summary>Tasa BCV de esta venta <span aria-hidden="true">＋</span></summary><p>1 USD = Bs. {{ number_format($tasa, 8, ',', '.') }}@if($pedido->bcv_fecha_valor)<br>Fecha valor: {{ \Carbon\Carbon::parse($pedido->bcv_fecha_valor)->format('d/m/Y') }}@endif</p></details>
            @else<p class="sale-detail-no-rate">Sin tasa BCV guardada para esta venta.</p>@endif
        </aside>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/venta-detalle.js') }}?v={{ filemtime(public_path('assets/js/venta-detalle.js')) }}" defer></script>
@endsection
