@props(['seleccion' => 'COMERCIO'])
<fieldset class="rocco-business-type">
    <legend>¿Qué tipo de negocio tienes?</legend>
    <p>El menú y las herramientas se adaptarán a tu empresa. Puedes cambiarlo después en Configuración → Flujo operativo.</p>
    <div class="rocco-business-options">
        @foreach(\App\Models\ConfiguracionOperativa::TIPOS_NEGOCIO as $valor => [$titulo, $descripcion])
            <label class="rocco-business-choice">
                <input class="form-check-input" type="radio" name="tipo_negocio" value="{{ $valor }}" required @checked(old('tipo_negocio', $seleccion) === $valor)>
                <span class="rocco-business-choice__body">
                    <span class="rocco-business-choice__icon" aria-hidden="true">
                        @if($valor === 'COMERCIO')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 10v10h16V10M3 10l2-6h14l2 6M3 10a3 3 0 0 0 5 2 3 3 0 0 0 4 0 3 3 0 0 0 4 0 3 3 0 0 0 5-2M9 20v-6h6v6"/></svg>
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M4 3v5a3 3 0 0 0 6 0V3M7 3v18M20 3c-4 0-5 5-5 9h5m0-9v18"/></svg>
                        @endif
                    </span>
                    <strong>{{ $titulo }}</strong>
                    <small>{{ $descripcion }}</small>
                    <span class="rocco-business-choice__features">{{ $valor === 'COMERCIO' ? 'Productos · Ventas · Inventario' : 'Mesas · Cocina · Venta de mostrador' }}</span>
                </span>
            </label>
        @endforeach
    </div>
    @error('tipo_negocio')<small class="text-danger d-block mt-2">{{ $message }}</small>@enderror
</fieldset>
