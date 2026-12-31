<div class="modal fade rocco-ticket-modal" id="facturaModal" tabindex="-1" aria-labelledby="ticketModalTitulo" aria-hidden="true" data-thermal-ticket data-stylesheet="{{ asset('assets/css/ticket-termico.css') }}?v={{ filemtime(public_path('assets/css/ticket-termico.css')) }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><div><h2 class="modal-title" id="ticketModalTitulo">Comprobante de venta</h2><p>Ticket para impresora térmica</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="rocco-ticket-toolbar"><label for="ticketAncho">Ancho del papel</label><select id="ticketAncho" data-ticket-width class="form-select"><option value="80">80 mm</option><option value="58">58 mm</option></select></div>
        <div class="modal-body rocco-ticket-preview">
            @if($factura)
                @include('PuntoVenta._ticket-termico')
            @else
                <p>No hay un comprobante seleccionado.</p>
            @endif
        </div>
        <div class="rocco-ticket-help">La numeración identifica esta venta. Es un comprobante interno, sin número de control fiscal.</div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button><button type="button" class="btn btn-primary" data-print-ticket @disabled(!$factura)>Imprimir ticket</button></div>
    </div></div>
</div>
<script src="{{ asset('assets/js/ticket-termico.js') }}?v={{ filemtime(public_path('assets/js/ticket-termico.js')) }}" defer></script>
