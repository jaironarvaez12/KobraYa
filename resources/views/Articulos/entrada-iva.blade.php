<div class="rocco-price-tax-entry rocco-price-tax-entry--compact mb-3" data-precio-iva data-moneda="{{ $monedaCatalogo }}">
    <label class="form-label" for="precio_iva">Precios de venta</label>
    <select class="form-select" name="precio_iva" id="precio_iva" aria-describedby="precio-iva-ayuda">
        <option value="EXCLUIDO" @selected(old('precio_iva', 'EXCLUIDO') === 'EXCLUIDO')>Sin IVA</option>
        <option value="INCLUIDO" @selected(old('precio_iva') === 'INCLUIDO')>IVA incluido</option>
    </select>
    <small id="precio-iva-ayuda" data-precio-iva-ayuda>El IVA se suma al precio.</small>
</div>
