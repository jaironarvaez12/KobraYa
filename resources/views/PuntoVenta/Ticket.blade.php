<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ($tipoComprobante ?? 'venta') === 'factura' ? 'Factura de venta' : 'Comprobante de venta' }} · {{ $factura->nombre_tienda }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/ticket-termico.css') }}?v={{ filemtime(public_path('assets/css/ticket-termico.css')) }}">
</head><body class="rocco-ticket-page">
    <main data-thermal-ticket data-stylesheet="{{ asset('assets/css/ticket-termico.css') }}?v={{ filemtime(public_path('assets/css/ticket-termico.css')) }}">
        <header class="rocco-ticket-page__topbar"><div><span class="rocco-ticket-page__eyebrow">{{ $factura->nombre_tienda }}</span><h1>{{ ($tipoComprobante ?? 'venta') === 'factura' ? 'Factura de venta' : 'Comprobante de venta' }}</h1><p>Vista para impresión térmica</p></div>
            <div class="rocco-ticket-page__controls"><label for="ticketAncho">Papel</label><select id="ticketAncho" data-ticket-width><option value="80">80 mm</option><option value="58">58 mm</option></select><button type="button" class="btn" data-print-ticket>Imprimir ticket</button></div>
        </header>
        <div class="rocco-ticket-page__paper">@include('PuntoVenta._ticket-termico')</div>
        <p class="rocco-ticket-page__help">Documento administrativo sin número de control fiscal. Puedes cerrar esta pestaña al terminar.</p>
    </main>
    <script src="{{ asset('assets/js/ticket-termico.js') }}?v={{ filemtime(public_path('assets/js/ticket-termico.js')) }}" defer></script>
</body></html>
