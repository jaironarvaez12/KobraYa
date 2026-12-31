@php
    $config = $integracion?->configuracion ?? config('facturacion_fiscal.defaults');
@endphp
<div class="row g-3">
    @if(!$integracion)
        <div class="col-12">
            <label class="form-label" for="proveedor_fiscal_id">Tipo de proveedor <span class="text-danger">*</span></label>
            <select class="form-select" id="proveedor_fiscal_id" name="proveedor_fiscal_id" required>
                <option value="">Selecciona un conector</option>
                @foreach($proveedores as $proveedor)
                    <option value="{{ $proveedor->id }}" @selected(old('proveedor_fiscal_id') == $proveedor->id)>{{ $proveedor->nombre }}</option>
                @endforeach
            </select>
            <div class="form-text">Cuando una imprenta entregue su documentación se puede añadir un driver específico sin cambiar el ERP.</div>
        </div>
    @endif
    <div class="col-md-7">
        <label class="form-label" for="nombre">Nombre de la conexión <span class="text-danger">*</span></label>
        <input class="form-control" id="nombre" name="nombre" value="{{ old('nombre', $integracion?->nombre) }}" placeholder="Ej. Imprenta principal" required>
    </div>
    <div class="col-md-5">
        <label class="form-label" for="ambiente">Ambiente <span class="text-danger">*</span></label>
        <select class="form-select" id="ambiente" name="ambiente" required>
            <option value="PRUEBAS" @selected(old('ambiente', $integracion?->ambiente ?? 'PRUEBAS') === 'PRUEBAS')>Pruebas / sandbox</option>
            <option value="PRODUCCION" @selected(old('ambiente', $integracion?->ambiente) === 'PRODUCCION')>Producción</option>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label" for="url_base">URL base de la API <span class="text-danger">*</span></label>
        <input class="form-control" type="url" id="url_base" name="url_base" value="{{ old('url_base', $integracion?->url_base) }}" placeholder="https://api.proveedor.com/v1" required>
        <div class="form-text">En producción se exige HTTPS y se bloquean endpoints de redes privadas.</div>
    </div>
    <div class="col-md-5">
        <label class="form-label" for="tipo_autenticacion">Autenticación</label>
        <select class="form-select" id="tipo_autenticacion" name="tipo_autenticacion">
            @foreach(['API_KEY' => 'API key', 'BEARER' => 'Token Bearer', 'BASIC' => 'Usuario y contraseña', 'NINGUNA' => 'Sin autenticación'] as $valor => $etiqueta)
                <option value="{{ $valor }}" @selected(old('tipo_autenticacion', $integracion?->tipo_autenticacion ?? 'API_KEY') === $valor)>{{ $etiqueta }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-7">
        <label class="form-label" for="api_key">API key o token</label>
        <input class="form-control" type="password" id="api_key" name="api_key" autocomplete="new-password" placeholder="{{ $integracion && !empty($integracion->credenciales) ? 'Dejar vacío para conservar' : 'Credencial entregada por el proveedor' }}">
        <div class="form-text">Se cifra antes de guardarse y nunca vuelve a mostrarse.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="usuario">Usuario API</label>
        <input class="form-control" id="usuario" name="usuario" autocomplete="off" placeholder="Solo para autenticación Basic">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="password">Contraseña API</label>
        <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" placeholder="{{ $integracion ? 'Dejar vacío para conservar' : '' }}">
    </div>
</div>

<details class="mt-4 rocco-fiscal-advanced">
    <summary class="fw-semibold">Configuración técnica avanzada</summary>
    <div class="row g-3 mt-1">
        <div class="col-md-6"><label class="form-label">Ruta de verificación</label><input class="form-control" name="health_path" value="{{ old('health_path', $config['health_path'] ?? '/health') }}"></div>
        <div class="col-md-6"><label class="form-label">Ruta de emisión</label><input class="form-control" name="issue_path" value="{{ old('issue_path', $config['issue_path'] ?? '/facturas') }}"></div>
        <div class="col-md-4"><label class="form-label">Tiempo máximo (seg.)</label><input class="form-control" type="number" min="3" max="60" name="timeout" value="{{ old('timeout', $config['timeout'] ?? 20) }}"></div>
        <div class="col-md-4"><label class="form-label">Cabecera API key</label><input class="form-control" name="api_key_header" value="{{ old('api_key_header', $config['api_key_header'] ?? 'X-API-Key') }}"></div>
        <div class="col-md-4"><label class="form-label">Ruta del número fiscal</label><input class="form-control" name="response_number_path" value="{{ old('response_number_path', $config['response_number_path'] ?? 'numero_fiscal') }}"></div>
        <div class="col-md-6"><label class="form-label">Ruta del número de control</label><input class="form-control" name="response_control_path" value="{{ old('response_control_path', $config['response_control_path'] ?? 'numero_control') }}"></div>
        <div class="col-md-6"><label class="form-label">Ruta del hash</label><input class="form-control" name="response_hash_path" value="{{ old('response_hash_path', $config['response_hash_path'] ?? 'hash') }}"></div>
    </div>
</details>

