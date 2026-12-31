<details class="rocco-advanced mt-3" data-ganancia>
    <summary><span><iconify-icon icon="solar:calculator-linear" aria-hidden="true"></iconify-icon> Calcular precio por ganancia</span></summary>
    <div class="rocco-advanced__body">
        <p class="text-secondary-light text-sm">Aplica un porcentaje sobre el costo, antes de impuestos. Si el costo es 100 y aplicas 30 %, el precio queda en 130.</p>
        <div class="row g-3">
            @foreach(['precio' => 'Detal', 'precio_mayor' => 'Mayor'] as $campoPrecio => $nivel)
                <div class="col-md-6">
                    <label class="form-label" for="ganancia_{{ $campoPrecio }}">Ganancia sobre el costo al {{ strtolower($nivel) }}</label>
                    <div class="input-group">
                        <input type="number" min="0" step="0.01" inputmode="decimal" class="form-control" id="ganancia_{{ $campoPrecio }}" placeholder="Ej. 30">
                        <span class="input-group-text">%</span>
                        <button class="btn btn-outline-primary" type="button" data-aplicar-ganancia="{{ $campoPrecio }}">Aplicar</button>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="text-danger text-sm mb-0 mt-2" data-error-ganancia role="status"></p>
    </div>
</details>
