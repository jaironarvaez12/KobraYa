<div class="col-lg-4">
    <label for="tipo_articulo" class="form-label">Tipo de artículo</label>
    <select class="form-select" id="tipo_articulo" name="tipo_articulo">
        <option value="PRODUCTO" @selected(old('tipo_articulo', $articulo->tipo_articulo ?? 'PRODUCTO') === 'PRODUCTO')>Producto</option>
        <option value="SERVICIO" @selected(old('tipo_articulo', $articulo->tipo_articulo ?? 'PRODUCTO') === 'SERVICIO')>Servicio</option>
        <option value="COMPUESTO" @selected(old('tipo_articulo', $articulo->tipo_articulo ?? 'PRODUCTO') === 'COMPUESTO')>Producto compuesto / kit</option>
    </select>
    <small class="text-secondary-light">Los servicios se venden sin descontar existencias.</small>
</div>
