@extends('layouts.master')

@section('titulo', 'Configuración operativa')

@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body">
    <div class="mb-24">
        <h6 class="fw-semibold mb-1">Configuración operativa</h6>
        <span class="text-secondary-light">Defina la complejidad que necesita {{ $tienda->nombre }}. Puede cambiarla cuando la empresa crezca.</span>
    </div>

    @php($tipoActual = old('tipo_negocio', $configuracion->tipoNegocio()))
    <form method="POST" action="{{ route('configuracion-operativa.update') }}" data-configuracion-negocio>
        @csrf
        @method('PUT')

        <div class="card mb-24"><div class="card-body"><x-tipo-negocio :seleccion="$tipoActual" /></div></div>

        <div class="card mb-24">
            <div class="card-body">
                <x-modalidad-compras :seleccion="$configuracion->modo_compras" />
                <div class="form-check form-switch mt-20">
                    <input type="hidden" name="recepcion_automatica_compra_directa" value="0">
                    <input class="form-check-input" type="checkbox" name="recepcion_automatica_compra_directa" value="1" id="recepcionAutomatica" @checked(old('recepcion_automatica_compra_directa', $configuracion->recepcion_automatica_compra_directa))>
                    <label class="form-check-label" for="recepcionAutomatica">Confirmar automáticamente la recepción en una compra directa</label>
                </div>
            </div>
        </div>

        <div class="card mb-24">
            <div class="card-header"><h6 class="mb-0">¿Cómo realiza sus ventas?</h6></div>
            <div class="card-body">
                <p data-ventas-restaurante @if($tipoActual !== 'RESTAURANTE') hidden @endif>Restaurante y mesas: atiende cuentas por mesa, envía comandas a cocina o realiza ventas por mostrador.</p>
                <input type="hidden" name="modo_ventas" value="RESTAURANTE" data-modo-restaurante @disabled($tipoActual !== 'RESTAURANTE')>
                <fieldset data-ventas-comercio @disabled($tipoActual === 'RESTAURANTE') @if($tipoActual === 'RESTAURANTE') hidden @endif>
                <div class="row gy-3">
                    @foreach ([
                        'POS' => ['Punto de venta', 'Venta, salida de inventario y cobro en una sola operación.'],
                        'PEDIDO' => ['Con pedido', 'Pedido → preparación → despacho → factura → cobro.'],
                        'COMPLETA' => ['Flujo completo', 'Cotización → pedido → preparación → despacho → factura → cobro.'],
                    ] as $valor => [$titulo, $descripcion])
                        <div class="col-lg-4">
                            <label class="card border h-100 p-20 cursor-pointer">
                                <span class="d-flex gap-2 align-items-start">
                                    <input class="form-check-input mt-1" type="radio" name="modo_ventas" value="{{ $valor }}" @checked(old('modo_ventas', $configuracion->esRestaurante() ? 'POS' : $configuracion->modo_ventas) === $valor)>
                                    <span><strong class="d-block">{{ $titulo }}</strong><small class="text-secondary-light">{{ $descripcion }}</small></span>
                                </span>
                            </label>
                        </div>
                    @endforeach
                </div>
                </fieldset>
                <div class="form-check form-switch mt-20">
                    <input type="hidden" name="despacho_automatico_pos" value="0">
                    <input class="form-check-input" type="checkbox" name="despacho_automatico_pos" value="1" id="despachoAutomatico" @checked(old('despacho_automatico_pos', $configuracion->despacho_automatico_pos))>
                    <label class="form-check-label" for="despachoAutomatico">Descontar automáticamente el inventario al confirmar una venta POS</label>
                </div>
            </div>
        </div>

        <div class="card mb-24"><div class="card-header"><h6 class="mb-0">IGTF</h6></div><div class="card-body">
            <p>Activa la percepción únicamente si corresponde a la condición fiscal de tu empresa. Selecciona los métodos sujetos al impuesto en Configuración → Métodos de pago.</p>
            <div class="row g-3"><div class="col-md-8"><div class="form-check form-switch">
                <input type="hidden" name="igtf_activo" value="0"><input id="igtf_activo" type="checkbox" class="form-check-input" name="igtf_activo" value="1" @checked(old('igtf_activo', $configuracion->igtf_activo))>
                <label for="igtf_activo">Percibir IGTF en los cobros sujetos</label></div></div>
                <div class="col-md-4"><label for="igtf_porcentaje" class="form-label">Alícuota (%)</label><input id="igtf_porcentaje" type="number" name="igtf_porcentaje" min="0" max="20" step="0.001" value="{{ old('igtf_porcentaje', $configuracion->igtf_porcentaje ?? 3) }}" class="form-control"></div></div>
            <small class="text-secondary-light">El importe se calcula en el servidor sobre la parte cobrada con métodos sujetos y se conserva por operación. No modifica ventas anteriores.</small>
        </div></div>
        <div class="card"><div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="form-check form-switch">
                <input type="hidden" name="usar_aprobaciones" value="0">
                <input class="form-check-input" type="checkbox" name="usar_aprobaciones" value="1" id="usarAprobaciones" @checked(old('usar_aprobaciones', $configuracion->usar_aprobaciones))>
                <label class="form-check-label" for="usarAprobaciones">Activar aprobaciones empresariales</label>
            </div>
            <button class="btn btn-primary">Guardar configuración</button>
        </div></div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.querySelector('[data-configuracion-negocio]');
    const actualizar = () => {
        const restaurante = formulario.querySelector('[name="tipo_negocio"]:checked')?.value === 'RESTAURANTE';
        const ventas = formulario.querySelector('[data-ventas-comercio]');
        ventas.hidden = restaurante; ventas.disabled = restaurante;
        formulario.querySelector('[data-modo-restaurante]').disabled = !restaurante;
        formulario.querySelector('[data-ventas-restaurante]').hidden = !restaurante;
        if (!restaurante && !ventas.querySelector('[name="modo_ventas"]:checked')) ventas.querySelector('[value="POS"]').checked = true;
    };
    formulario.querySelectorAll('[name="tipo_negocio"]').forEach(radio => radio.addEventListener('change', actualizar));
    actualizar();
});
</script>
@endsection
