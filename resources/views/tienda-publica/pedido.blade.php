<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Pedido {{ $pedido->codigo }} | {{ $tienda->nombre }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/storefront.css') }}?v={{ filemtime(public_path('assets/css/storefront.css')) }}">
    <style>.whatsapp-preview{margin-top:18px;border:1px solid var(--line);border-radius:14px;text-align:left;background:#f8fafc}.whatsapp-preview summary{padding:14px 16px;cursor:pointer;font-weight:750}.whatsapp-preview pre{margin:0;padding:0 16px 16px;white-space:pre-wrap;font:500 13px/1.55 Inter,sans-serif;color:#334155}.receipt-preview{margin:18px 0;padding:16px;border:1px solid var(--line);border-radius:16px;background:#f8fafc;text-align:left}.receipt-preview header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}.receipt-preview header span{font-size:13px;font-weight:800}.receipt-preview header a{color:var(--store-accent);font-size:12px;font-weight:750}.receipt-preview img{display:block;width:100%;max-height:360px;border-radius:10px;background:#e8edf5;object-fit:contain}.status-actions a[aria-disabled=true]{pointer-events:none;opacity:.7}</style>
</head>
<body class="order-status-page" style="--store-accent: {{ $tienda->color_acento ?: '#3882F6' }}">
<main class="order-status">
    <div class="status-mark">✓</div>
    <span class="eyebrow">PEDIDO RECIBIDO</span>
    <h1>¡Gracias, {{ $pedido->cliente_nombre }}!</h1>
    <p>Tu pedido fue registrado en <strong>{{ $tienda->nombre }}</strong>. La tienda revisará los datos y se comunicará contigo para confirmar el pago y la entrega.</p>
    <div class="status-code"><small>NÚMERO DE PEDIDO</small><strong>{{ $pedido->codigo }}</strong><span class="status-badge {{ strtolower($pedido->estado) }}">{{ str_replace('_', ' ', $pedido->estado) }}</span></div>
    <section class="status-card">
        @foreach($pedido->detalles as $detalle)
            <div><span>{{ rtrim(rtrim(number_format($detalle->cantidad, 2, '.', ''), '0'), '.') }} × {{ $detalle->nombre }}@if($detalle->variante_color || $detalle->variante_talla)<small style="display:block;color:#64748b">{{ $detalle->variante_color ? 'Color: '.$detalle->variante_color : '' }}{{ $detalle->variante_color && $detalle->variante_talla ? ' · ' : '' }}{{ $detalle->variante_talla ? 'Talla: '.$detalle->variante_talla : '' }}</small>@endif</span><strong>{{ $pedido->moneda }} {{ number_format($detalle->subtotal, 2, ',', '.') }}</strong></div>
        @endforeach
        <div><span>Método de pago</span><strong>{{ $pedido->metodo_pago_nombre ?: 'Por confirmar' }}</strong></div>
        <div><span>Entrega</span><strong>{{ $pedido->tipo_entrega === 'DELIVERY' ? 'Delivery / envío' : 'Retiro en tienda' }}</strong></div>
        @if($pedido->zona_entrega_nombre)<div><span>Zona</span><strong>{{ $pedido->zona_entrega_nombre }}</strong></div>@endif
        @if($pedido->ubicacion_google_maps)<div><span>Ubicación de entrega</span><strong><a href="{{ $pedido->ubicacion_google_maps }}" target="_blank" rel="noopener">Ver en Google Maps ↗</a></strong></div>@endif
        <div><span>Subtotal</span><strong>{{ $pedido->moneda }} {{ number_format($pedido->subtotal, 2, ',', '.') }}</strong></div>
        @if((float)$pedido->costo_delivery > 0)<div><span>Delivery</span><strong>{{ $pedido->moneda }} {{ number_format($pedido->costo_delivery, 2, ',', '.') }}</strong></div>@endif
        @if((float)$pedido->igtf_monto > 0)<div><span>IGTF ({{ $pedido->igtf_porcentaje }}%)</span><strong>{{ $pedido->moneda }} {{ number_format($pedido->igtf_monto,2,',','.') }}</strong></div>@endif
        <footer><span>Total</span><strong>{{ $pedido->moneda }} {{ number_format($pedido->total, 2, ',', '.') }}</strong></footer>
    </section>
    @if($pedido->metodo_pago_datos)
        <div class="reservation-note" style="white-space:pre-line"><strong>Datos de pago · {{ $pedido->metodo_pago_nombre }}</strong><br>{{ $pedido->metodo_pago_datos }}</div>
    @endif
    @if($comprobanteUrl)
        <section class="receipt-preview">
            <header><span>Comprobante de pago enviado</span><a href="{{ $comprobanteUrl }}" target="_blank" rel="noopener">Abrir comprobante ↗</a></header>
            <a href="{{ $comprobanteUrl }}" target="_blank" rel="noopener"><img src="{{ $comprobanteUrl }}" alt="Comprobante de pago del pedido {{ $pedido->codigo }}"></a>
        </section>
    @endif
    @if($whatsappUrl)
        <details class="whatsapp-preview"><summary>Ver el mensaje que se enviará</summary><pre>{{ $mensajeWhatsapp }}</pre></details>
    @else
        <div class="store-alert error"><strong>Pedido registrado, pero falta el WhatsApp de la tienda.</strong><span>Conserva el número del pedido y contacta al establecimiento.</span></div>
    @endif
    <div class="status-actions">
        <a class="button secondary" href="{{ $catalogoUrl }}">Volver al catálogo</a>
        @if($whatsappUrl)<a class="button primary" target="_blank" rel="noopener" href="{{ $whatsappUrl }}" data-whatsapp-send data-return-url="{{ $catalogoUrl }}">Enviar pedido por WhatsApp</a>@endif
    </div>
</main>
@if($whatsappUrl)
<script>
(() => {
    const enlace = document.querySelector('[data-whatsapp-send]');
    if (!enlace) return;
    const clave = @json('pedido-whatsapp:'.$pedido->token_publico);
    let abierto = false;
    try { abierto = sessionStorage.getItem(clave) === '1'; } catch (_) {}

    if (abierto) {
        enlace.textContent = 'WhatsApp ya fue abierto';
        enlace.href = enlace.dataset.returnUrl;
        enlace.target = '_self';
        enlace.removeAttribute('rel');
        return;
    }

    enlace.addEventListener('click', () => {
        try { sessionStorage.setItem(clave, '1'); } catch (_) {}
        enlace.textContent = 'Abriendo WhatsApp…';
        enlace.setAttribute('aria-disabled', 'true');
        window.setTimeout(() => window.location.replace(enlace.dataset.returnUrl), 700);
    }, { once: true });
})();
</script>
@endif
</body>
</html>
