@php
    $monedaTicket = $factura->moneda_operacion ?: config('roccocode.currency', 'VES');
    $importeTicket = fn ($valor) => number_format((float) $valor, 2, ',', '.');
    $cantidadTicket = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 4, ',', '.'), '0'), ',');
    $esFacturaTicket = ($tipoComprobante ?? 'venta') === 'factura';
    $numeroTicket = $factura->codigo_factura ?: (string) ($factura->id_venta ?? $factura->id_factura);
    if (preg_match('/^VENT(\d{4})([A-Za-z]+)(\d+)$/', $numeroTicket, $partesTicket)) {
        $numeroTicket = $partesTicket[2].'-'.$partesTicket[1].'-'.str_pad($partesTicket[3], 6, '0', STR_PAD_LEFT);
    } elseif (preg_match('/^VENT(\d{4})(\d+)([A-Za-z]+)(\d+)$/', $numeroTicket, $partesTicket)) {
        $numeroTicket = $partesTicket[2].'-'.$partesTicket[3].'-'.$partesTicket[1].'-'.str_pad($partesTicket[4], 6, '0', STR_PAD_LEFT);
    }
    $subtotalTicket = $factura->subtotal ?? $facturaArticulos->sum('total');
    $recibidoTicket = $facturaPagos->sum('cantidad');
@endphp
<article id="ticket-termico" class="rocco-thermal-ticket" aria-label="Ticket de venta {{ $numeroTicket }}">
    <header class="thermal-heading"><strong class="thermal-store">{{ $factura->nombre_tienda }}</strong>
        @if($factura->direccion_tienda)<p>{{ $factura->direccion_tienda }}</p>@endif
        @if($factura->telefono_tienda)<p>Tel. {{ $factura->telefono_tienda }}</p>@endif
        @if($factura->correo_tienda)<p>{{ $factura->correo_tienda }}</p>@endif
    </header>
    <section class="thermal-section thermal-heading"><h3>{{ $esFacturaTicket ? 'FACTURA DE VENTA' : 'COMPROBANTE DE VENTA' }}</h3><strong class="thermal-number">N.º {{ $numeroTicket }}</strong><p>{{ \Carbon\Carbon::parse($factura->fecha_creacion)->timezone('America/Caracas')->format('d/m/Y h:i A') }}</p></section>
    <section class="thermal-section"><p><strong>Cliente:</strong> {{ $factura->nombre_cliente }}</p>
        @if($factura->telefono)<p>Tel. {{ $factura->telefono }}</p>@endif
        @if($factura->correo)<p>{{ $factura->correo }}</p>@endif
    </section>
    <section class="thermal-section thermal-items"><div class="thermal-line thermal-label"><span>Detalle</span><span>Importe {{ $monedaTicket }}</span></div>
        @foreach($facturaArticulos as $item)
            <div class="thermal-item"><strong>{{ $item->nombre_articulo }}</strong><div class="thermal-line"><span>{{ $cantidadTicket($item->cantidad) }} × {{ $importeTicket($item->precio) }}</span><span>{{ $importeTicket($item->total) }}</span></div></div>
        @endforeach
    </section>
    <section class="thermal-section thermal-totals">
        <div class="thermal-line"><span>Subtotal</span><span data-ticket-subtotal>{{ $importeTicket($subtotalTicket) }}</span></div>
        @if((float) $factura->descuento > 0)<div class="thermal-line"><span>Descuento</span><span>−{{ $importeTicket($factura->descuento) }}</span></div>@endif
        <div class="thermal-line"><span>IVA</span><span>{{ $importeTicket($factura->impuesto) }}</span></div>
        @if((float) $factura->envio > 0)<div class="thermal-line"><span>Envío</span><span>{{ $importeTicket($factura->envio) }}</span></div>@endif
        @if((float) ($factura->igtf_monto ?? 0) > 0)<div class="thermal-line"><span>IGTF</span><span>{{ $importeTicket($factura->igtf_monto) }}</span></div>@endif
        <div class="thermal-line thermal-total"><strong>TOTAL {{ $monedaTicket }}</strong><strong data-ticket-total>{{ $importeTicket($factura->total) }}</strong></div>
        @if($monedaTicket === 'USD' && (float) ($factura->bcv_bs_por_usd ?? 0) > 0)
            <p class="thermal-equivalent">Equivalente Bs. {{ $importeTicket($factura->total * $factura->bcv_bs_por_usd) }}<br>BCV: {{ number_format($factura->bcv_bs_por_usd, 4, ',', '.') }} Bs./USD @if($factura->bcv_fecha_valor) · {{ \Carbon\Carbon::parse($factura->bcv_fecha_valor)->format('d/m/Y') }}@endif</p>
        @endif
    </section>
    <section class="thermal-section"><h3>FORMA DE PAGO</h3>
        @foreach($facturaPagos as $pago)<div class="thermal-line"><span>{{ $pago->nombre_metodo }}</span><span>{{ $importeTicket($pago->cantidad) }} {{ $monedaTicket }}</span></div>@endforeach
        @if((float) ($factura->cambio ?? 0) > 0)<div class="thermal-line"><span>Recibido</span><span>{{ $importeTicket($recibidoTicket) }}</span></div><div class="thermal-line"><span>Cambio</span><span>{{ $importeTicket($factura->cambio) }}</span></div>@endif
        @if((float) ($factura->por_pagar ?? 0) > 0)<div class="thermal-line"><strong>Saldo pendiente</strong><strong>{{ $importeTicket($factura->por_pagar) }} {{ $monedaTicket }}</strong></div>@endif
    </section>
    <footer class="thermal-section thermal-heading"><p>¡Gracias por tu compra!</p><small>{{ $esFacturaTicket ? 'Factura administrativa' : 'Comprobante interno de venta' }}</small></footer>
</article>
