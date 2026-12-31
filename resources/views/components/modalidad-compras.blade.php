@props(['seleccion' => null])

<fieldset class="mb-0">
    <legend class="h6 mb-2">Modalidad de compras</legend>
    <p class="text-secondary-light mb-3">Se aplica a las nuevas compras de la empresa. Puedes cambiarla en Configuración → Flujo operativo.</p>
    <div class="row g-3">
        @foreach (\App\Models\ConfiguracionOperativa::MODOS_COMPRA as $valor => [$titulo, $descripcion])
            <div class="col-md-6">
                <label class="card border h-100 p-3 cursor-pointer">
                    <span class="d-flex gap-2 align-items-start">
                        <input class="form-check-input mt-1 flex-shrink-0" type="radio" name="modo_compras" value="{{ $valor }}"
                            @checked(old('modo_compras', $seleccion) === $valor) required>
                        <span><strong class="d-block">{{ $titulo }}</strong><small class="text-secondary-light">{{ $descripcion }}</small></span>
                    </span>
                </label>
            </div>
        @endforeach
    </div>
</fieldset>
