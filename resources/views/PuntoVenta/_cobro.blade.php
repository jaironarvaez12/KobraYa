@php($configIgtf = \App\Models\ConfiguracionOperativa::paraEmpresa((int) session('empresa_actual')))
<div class="modal fade rocco-payment-modal" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><div><h2 id="exampleModalLabel">{{ $cuentaMesa ? 'Cobrar '.$cuentaMesa->nombre : 'Cobrar venta' }}</h2><p>Indica cuánto recibes con cada método de pago.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
    <form action="{{ route('punto.store') }}" method="POST" class="rocco-payment-form">@csrf
    <div class="modal-body">
        <div class="rocco-payment-layout"><div>
            <div class="rocco-payment-tools"><span>Métodos de pago · {{ config('roccocode.currency', 'VES') }}</span><button type="button" class="btn btn-light btn-sm" id="actualizarMetodosPago" data-url="{{ route('punto.metodos-cobro') }}">Actualizar</button></div>
            <div id="pagos_vacios" class="rocco-payment-empty" @if($metodos->isNotEmpty()) hidden @endif><strong>No hay métodos de pago activos en esta sucursal.</strong><p>Configura efectivo, transferencia u otra forma de cobro. Después pulsa «Actualizar» para seguir con esta venta.</p>@if(Auth::user()->administraEmpresa((int) session('empresa_actual')))<a class="btn btn-outline-primary btn-sm" href="{{ route('metodos_pagos.index') }}" target="_blank" rel="noopener">Configurar métodos de pago ↗</a>@else<p>Solicita al administrador que configure los métodos de cobro.</p>@endif</div>
            <div class="table-responsive" id="pagos_disponibles" @if($metodos->isEmpty()) hidden @endif><table class="table align-middle" id="tabla_pagos" data-igtf="{{ $configIgtf->igtf_activo ? $configIgtf->igtf_porcentaje : 0 }}"><thead><tr><th>Método</th><th class="text-end">Monto {{ config('roccocode.currency', 'VES') }}</th><th></th></tr></thead><tbody>@include('PuntoVenta._metodos-cobro')</tbody></table></div>
            <p class="rocco-payment-hint" id="pagos_ayuda" @if($metodos->isEmpty()) hidden @endif>Pulsa «Completar» para aplicar el saldo restante a un método. Puedes combinar varios.</p>
            <div class="text-danger text-sm" id="pagos_error" role="alert" hidden></div>
        </div>
        <aside class="rocco-payment-summary" id="tabla_totales_modal"><span>Total a cobrar</span><strong>{{ config('roccocode.currency_symbol', 'Bs.') }} <span id="total_general_modal">0.00</span></strong><div data-resumen-igtf hidden><span>IGTF incluido</span><span id="igtf_modal">0.00</span></div><div><span>Recibido</span><span id="pagado_modal">0.00</span></div><div class="rocco-payment-due"><span>Falta por pagar</span><span id="por_pagar_modal">0.00</span></div><div><span>Cambio</span><span id="cambio_modal">0.00</span></div></aside></div>
        <x-equivalente-operacion origen="#total_general_modal" />
        <details class="rocco-payment-options"><summary>Otras opciones <span>Crédito y nota</span></summary>
            <div class="rocco-payment-credit"><div><label for="venta_credito">Dejar un saldo pendiente</label><small>El saldo se registrará en cuentas por cobrar del cliente.</small><small id="credito_cliente_aviso" hidden>Selecciona un cliente registrado para vender a crédito.</small></div><input class="form-check-input" type="checkbox" id="venta_credito" name="venta_credito" value="1" role="switch"></div>
            <div id="credito_opciones" class="d-none"><label for="dias_credito" class="form-label">Plazo de pago (días)</label><input type="number" min="0" max="3650" name="dias_credito" id="dias_credito" value="30" class="form-control"><small>0 significa vencimiento inmediato.</small></div>
            <label for="desc" class="form-label mt-12">Nota (opcional)</label><textarea class="form-control" id="desc" rows="2" name="nota" maxlength="2000"></textarea>
        </details>
        <input type="hidden" name="datos_pagos" id="datos_pagos">
        @foreach(['datos_venta','datos_totales','datos_cliente','datos_almacen','datos_pagados','id_caja','id_historial_caja','venta_espera_id'] as $campo)<input type="hidden" name="{{ $campo }}" id="{{ $campo }}">@endforeach
        <input type="hidden" name="mesa_version" id="mesa_version" value="{{ $cuentaMesa?->version }}">
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Volver al pedido</button><button type="submit" id="confirmarCobro" class="btn btn-primary" disabled>Confirmar cobro</button></div>
    </form>
</div></div></div>
