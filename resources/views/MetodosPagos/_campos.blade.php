@php
    $configurados = old('datos_configurados', isset($metodo) ? ($metodo->datos_configurados ?? []) : []);
    if (!is_array($configurados)) {
        $configurados = [];
    }
    if (empty($configurados['instrucciones']) && isset($metodo) && empty($metodo->datos_configurados)) {
        $configurados['instrucciones'] = $metodo->datos_pago;
    }
@endphp

<div class="row g-3">
    <div class="col-12"><div class="rocco-web-toggle"><div><strong>Método sujeto a IGTF</strong><span>Se aplicará la alícuota de la empresa únicamente cuando la percepción esté habilitada.</span></div><div class="form-switch"><input type="hidden" name="aplica_igtf" value="0"><input aria-label="Método sujeto a IGTF" type="checkbox" class="form-check-input" name="aplica_igtf" value="1" @checked(old('aplica_igtf', $metodo->aplica_igtf ?? false))></div></div></div>
    <div class="col-12">
        <label for="cuenta_bancaria_id" class="form-label">Cuenta que recibe este pago</label>
        <select id="cuenta_bancaria_id" name="cuenta_bancaria_id" class="form-select">
            <option value="">Sin cuenta bancaria vinculada</option>
            @foreach (\App\Models\CuentaBancaria::where('id_tienda', session('tienda_actual'))->where('activa', true)->orderBy('nombre')->get() as $cuentaBanco)
                <option value="{{ $cuentaBanco->id }}" @selected(old('cuenta_bancaria_id', $metodo->cuenta_bancaria_id ?? '') == $cuentaBanco->id)>{{ $cuentaBanco->nombre }} · {{ $cuentaBanco->moneda }}</option>
            @endforeach
        </select>
        <small class="text-secondary-light">Los nuevos cobros confirmados actualizarán esa cuenta. Crea las cuentas en Finanzas → Cuentas bancarias. El efectivo se controla en caja.</small>
    </div>
    <div class="col-12">
        <label for="nombre_metodo" class="form-label">Nombre del método <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('nombre_metodo') is-invalid @enderror"
               id="nombre_metodo" name="nombre_metodo"
               value="{{ old('nombre_metodo', $metodo->nombre_metodo ?? '') }}"
               placeholder="Ej. Pago móvil, transferencia o efectivo" autofocus>
        @error('nombre_metodo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <div class="rounded-4 border bg-light p-3 p-md-4">
            <div class="d-flex align-items-start gap-3 mb-3">
                <span class="w-44-px h-44-px rounded-circle bg-primary-50 text-primary-600 d-grid place-items-center flex-shrink-0">
                    <i class="ri-bank-card-line text-xl"></i>
                </span>
                <div>
                    <h6 class="mb-1">Datos para realizar el pago</h6>
                    <p class="text-secondary-light text-sm mb-0">Completa únicamente los campos que correspondan. El cliente verá esta información al seleccionar el método.</p>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="tipo_pago" class="form-label">Tipo de pago</label>
                    <select id="tipo_pago" name="datos_configurados[tipo]" class="form-select @error('datos_configurados.tipo') is-invalid @enderror">
                        <option value="">Selecciona el tipo</option>
                        @foreach(['PAGO_MOVIL' => 'Pago móvil', 'TRANSFERENCIA' => 'Transferencia bancaria', 'ZELLE' => 'Zelle', 'TARJETA' => 'Tarjeta / punto bancario', 'EFECTIVO' => 'Efectivo', 'OTRO' => 'Otro'] as $valor => $texto)
                            <option value="{{ $valor }}" @selected(($configurados['tipo'] ?? '') === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                    @error('datos_configurados.tipo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="banco" class="form-label">Banco</label>
                    <input id="banco" name="datos_configurados[banco]" type="text" class="form-control" value="{{ $configurados['banco'] ?? '' }}" placeholder="Ej. Banco de Venezuela">
                </div>
                <div class="col-md-6">
                    <label for="titular" class="form-label">Titular</label>
                    <input id="titular" name="datos_configurados[titular]" type="text" class="form-control" value="{{ $configurados['titular'] ?? '' }}" placeholder="Nombre y apellido o razón social">
                </div>
                <div class="col-md-6">
                    <label for="documento_pago" class="form-label">Cédula o RIF</label>
                    <input id="documento_pago" name="datos_configurados[documento]" type="text" class="form-control" value="{{ $configurados['documento'] ?? '' }}" placeholder="Ej. V-12345678">
                </div>
                <div class="col-md-6">
                    <label for="telefono_pago" class="form-label">Teléfono</label>
                    <input id="telefono_pago" name="datos_configurados[telefono]" type="text" class="form-control" value="{{ $configurados['telefono'] ?? '' }}" placeholder="Ej. 0414-0000000">
                </div>
                <div class="col-md-6">
                    <label for="cuenta_pago" class="form-label">Cuenta o referencia</label>
                    <input id="cuenta_pago" name="datos_configurados[cuenta]" type="text" class="form-control" value="{{ $configurados['cuenta'] ?? '' }}" placeholder="Número de cuenta u otro identificador">
                </div>
                <div class="col-md-6">
                    <label for="correo_pago" class="form-label">Correo</label>
                    <input id="correo_pago" name="datos_configurados[correo]" type="email" class="form-control @error('datos_configurados.correo') is-invalid @enderror" value="{{ $configurados['correo'] ?? '' }}" placeholder="pagos@empresa.com">
                    @error('datos_configurados.correo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="instrucciones_pago" class="form-label">Instrucciones adicionales</label>
                    <textarea id="instrucciones_pago" name="datos_configurados[instrucciones]" rows="3" maxlength="1000" class="form-control @error('datos_configurados.instrucciones') is-invalid @enderror" placeholder="Ej. Coloca el número de pedido como referencia y carga el comprobante.">{{ $configurados['instrucciones'] ?? '' }}</textarea>
                    <div class="form-text">No incluyas contraseñas, códigos de seguridad ni otros datos secretos.</div>
                    @error('datos_configurados.instrucciones')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="rocco-web-toggle h-100">
            <div><strong>Disponible en tienda web</strong><span>Permite elegirlo al realizar pedidos en línea.</span></div>
            <div class="form-switch"><input type="hidden" name="visible_web" value="0"><input class="form-check-input" type="checkbox" name="visible_web" value="1" @checked(old('visible_web', $metodo->visible_web ?? true))></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="rocco-web-toggle h-100">
            <div><strong>Solicitar comprobante</strong><span>Hace obligatoria la captura antes de registrar el pedido.</span></div>
            <div class="form-switch"><input type="hidden" name="requiere_comprobante" value="0"><input class="form-check-input" type="checkbox" name="requiere_comprobante" value="1" @checked(old('requiere_comprobante', $metodo->requiere_comprobante ?? false))></div>
        </div>
    </div>
</div>
