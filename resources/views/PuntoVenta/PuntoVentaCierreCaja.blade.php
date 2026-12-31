<div class="modal fade" id="modalCierreCaja" tabindex="-1" aria-labelledby="tituloCierreCaja" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" data-cierre-caja data-totales-url="{{ route('cajas.totales', ':id') }}" data-guardar-url="{{ route('cajas.cerrar') }}" data-regreso-url="{{ route('punto.index') }}">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><div><h2 class="modal-title fs-5" id="tituloCierreCaja">Cerrar caja</h2><p class="text-sm text-secondary-light mb-0">Cuenta el efectivo físico. El sistema calcula lo esperado por moneda.</p></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body"><div class="alert alert-danger d-none" data-cierre-error role="alert"></div>
            <section class="border rounded-3 p-3 mb-3" data-cierre-pendientes hidden aria-live="polite">
                <h3 class="fs-6">Antes de cerrar: <span data-pendientes-total></span> cuentas por resolver</h3>
                <p class="text-sm">Cobra o anula las mesas y cuentas abiertas de esta sucursal. También se incluyen las de días anteriores. Si el turno es antiguo, puedes terminar esos cobros en el turno abierto antes de cerrarlo.</p>
                <ul class="text-sm mb-3"></ul>
                @if($esRestaurante ?? false)<a class="btn btn-outline-primary btn-sm" href="{{ route('restaurante.index') }}" data-ver-mesas>Ver mesas</a>@endif
                <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#ventasEsperaModal" data-ver-cuentas>Ver cuentas en espera</button>
            </section>
            <div data-cierre-recuentos aria-live="polite"><p>Cargando totales…</p></div><label class="form-label mt-3" for="observaciones-cierre">Observaciones</label><textarea id="observaciones-cierre" class="form-control" rows="3" maxlength="1000" placeholder="Si hay diferencias, explica el motivo para que se revise el cierre."></textarea><p class="text-sm text-secondary-light mt-3 mb-0">Los cobros bancarios no forman parte del efectivo físico de la caja. Los faltantes y sobrantes generarán una alerta de revisión.</p></div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Volver</button><button class="btn btn-primary" type="button" data-guardar-cierre>Confirmar cierre</button></div>
    </div></div>
</div>
<script src="{{ asset('assets/js/cierre-caja.js') }}?v={{ filemtime(public_path('assets/js/cierre-caja.js')) }}" defer></script>
