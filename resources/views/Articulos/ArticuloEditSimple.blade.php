@extends('layouts.master')

@section('titulo', 'Editar producto')

@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body">
    <div class="rocco-page-heading">
        <div>
            <span class="rocco-page-heading__eyebrow">Inventario</span>
            <h1>Editar producto</h1>
            <p>Actualiza la información comercial, los precios y la existencia.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('historialarticulos', $articulo->id_articulo) }}" class="btn rocco-btn-secondary d-inline-flex align-items-center gap-2"><iconify-icon icon="solar:history-outline"></iconify-icon> Historial</a>
            <a href="{{ route('articulos.index') }}" class="btn rocco-btn-secondary d-inline-flex align-items-center gap-2"><iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Volver</a>
        </div>
    </div>

    <form method="POST" action="{{ route('articulos.update', $articulo->id_articulo) }}" enctype="multipart/form-data" class="rocco-simple-form">
        @csrf
        @method('put')
        <input type="hidden" name="moneda_precio" value="{{ $monedaCatalogo }}">
        <div class="rocco-simple-form__body">
            <section class="rocco-simple-form__section">
                <div class="rocco-simple-form__heading">
                    <span class="rocco-simple-form__step">1</span>
                    <div><h2>Información principal</h2><p>Datos básicos para identificar y encontrar el producto.</p></div>
                </div>
                <div class="row g-3">
                    @include('Articulos.tipo')
                    <div class="col-lg-8">
                        <label for="nombre_articulo" class="form-label">Nombre del producto <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nombre_articulo" name="nombre_articulo" value="{{ old('nombre_articulo', $articulo->nombre_articulo) }}" required autofocus>
                    </div>
                    <div class="col-lg-8">
                        <label for="descripcion_articulo" class="form-label">Descripción <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="descripcion_articulo" name="descripcion_articulo" rows="3" required>{{ old('descripcion_articulo', $articulo->descripcion_articulo) }}</textarea>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label">Imagen</label>
                        <div class="rocco-product-media">
                            <div class="rocco-product-media__preview">
                                @if($articulo->imagen_articulo && file_exists(public_path($articulo->imagen_articulo)))
                                    <img id="avatar-img" src="{{ asset($articulo->imagen_articulo) }}?v={{ filemtime(public_path($articulo->imagen_articulo)) }}" alt="{{ $articulo->nombre_articulo }}">
                                    <iconify-icon id="imagen-placeholder" class="d-none" icon="solar:gallery-add-outline"></iconify-icon>
                                @else
                                    <iconify-icon id="imagen-placeholder" icon="solar:gallery-add-outline"></iconify-icon>
                                    <img id="avatar-img" class="d-none" alt="Vista previa">
                                @endif
                            </div>
                            <div class="rocco-product-media__copy">
                                <strong>Cambiar foto</strong><small>Opcional · JPG, PNG o WEBP</small>
                                <input type="file" id="imagen" name="imagen" accept=".png,.jpg,.jpeg,.webp" hidden>
                                <label for="imagen"><iconify-icon icon="solar:upload-outline"></iconify-icon> Elegir foto</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6"><label for="codigo_barra" class="form-label">Código de barras</label><input type="text" class="form-control" id="codigo_barra" name="codigo_barra" value="{{ old('codigo_barra', $articulo->codigo_barra) }}"></div>
                    <div class="col-md-6"><label for="referencia" class="form-label">Referencia o modelo</label><input type="text" class="form-control" id="referencia" name="referencia" value="{{ old('referencia', $articulo->referencia) }}"></div>
                    @include('Articulos.clasificacion')
                </div>
            </section>

            <section class="rocco-simple-form__section">
                <div class="rocco-simple-form__heading"><span class="rocco-simple-form__step">2</span><div><h2>Precios en {{ $monedaCatalogo }}</h2><p>Dos precios de venta claros: al detal y al mayor.</p></div></div>
                @include('Articulos.entrada-iva')
                <div class="row g-3">
                    <div class="col-md-4"><label for="precio_compra" class="form-label">Costo sin IVA</label><div class="input-group"><span class="input-group-text">{{ $monedaCatalogo }}</span><input type="number" min="0" step="0.000001" class="form-control" id="precio_compra" name="precio_compra" value="{{ old('precio_compra', $articulo->precio_compra) }}" required></div></div>
                    <div class="col-md-4"><label for="precio" class="form-label">Precio al detal <span class="text-danger">*</span></label><div class="input-group"><span class="input-group-text">{{ $monedaCatalogo }}</span><input type="number" min="0.000001" step="0.000001" class="form-control" id="precio" name="precio" value="{{ old('precio', $articulo->precio) }}" required></div>@include('Articulos.ganancia-actual', ['campoPrecio' => 'precio'])</div>
                    <div class="col-md-4"><label for="precio_mayor" class="form-label">Precio al mayor</label><div class="input-group"><span class="input-group-text">{{ $monedaCatalogo }}</span><input type="number" min="0" step="0.000001" class="form-control" id="precio_mayor" name="precio_mayor" value="{{ old('precio_mayor', $articulo->tarifa_distribuidor) }}" placeholder="Opcional"></div>@include('Articulos.ganancia-actual', ['campoPrecio' => 'precio_mayor'])</div>
                </div>
                @include('Articulos.precios-iva')
                <details class="rocco-advanced mt-3"><summary>Conversión y calculadora de ganancia</summary><div class="rocco-advanced__body">
                    @include('Articulos.equivalentes-bcv')
                    @include('Articulos.ganancia')
                </div></details>
            </section>

            @include('Articulos.componentes')
            <section class="rocco-simple-form__section" data-stock-section>
                <div class="rocco-simple-form__heading"><span class="rocco-simple-form__step">3</span><div><h2>Inventario</h2><p>Consulta o ajusta la cantidad de cada almacén.</p></div></div>
                <div class="rocco-stock-entry">
                    <div><label for="id_almacen" class="form-label">Almacén</label><select class="form-select" id="id_almacen" name="id_almacen"><option value="0">Selecciona un almacén</option>@foreach($almacenes as $almacen)<option value="{{ $almacen->id_almacen }}">{{ $almacen->nombre_almacen }}</option>@endforeach</select></div>
                    <div><label for="stock" class="form-label">Cantidad</label><input type="number" min="0" step="1" class="form-control" id="stock" name="stock" placeholder="0"></div>
                    <button type="button" class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2" onclick="CargarTablaAlmacen()"><iconify-icon icon="solar:add-circle-outline"></iconify-icon> Añadir</button>
                </div>
                <div class="table-responsive rocco-stock-table mt-3"><table class="table align-middle" id="tabla_almacenes"><thead><tr><th>Almacén</th><th>Stock</th></tr></thead><tbody>
                    @foreach($stock_almacen as $existencia)
                        <tr><td id="id_almacen" style="display:none">{{ $existencia->id_almacen }}</td><td id="nombre_almacen">{{ $existencia->nombre_almacen }}</td><td id="stock">{{ $existencia->stock_actual }}</td><td id="stock_actual" style="display:none">{{ $existencia->stock_actual }}</td></tr>
                    @endforeach
                </tbody></table></div>
            </section>

            <section class="rocco-simple-form__section">
                <details class="rocco-advanced"><summary><span><iconify-icon icon="solar:tuning-2-outline"></iconify-icon> Opciones adicionales</span></summary><div class="rocco-advanced__body"><div class="row g-3">
                    <div class="col-md-6"><label for="color" class="form-label">Color</label><input type="text" class="form-control" id="color" name="color" value="{{ old('color', $articulo->color) }}" placeholder="Ej. Negro, azul, rosado"></div>
                    <div class="col-md-6"><label for="tamaño" class="form-label">Tamaño</label><input type="text" class="form-control" id="tamaño" name="tamaño" value="{{ old('tamaño', $articulo->tamaño) }}" placeholder="Ej. S, M, L"></div>
                    <div class="col-12"><label class="rocco-switch-card" for="activo"><span><strong>Producto activo</strong><small>Al activarlo estará disponible en inventario y en la tienda en línea.</small></span><span class="form-switch m-0"><input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" @checked(old('activo', $articulo->activo === 'SI'))></span></label></div>
                </div></div></details>
            </section>
        </div>

        <input type="hidden" name="datos_articulos" id="datos_articulos">
        <div class="rocco-simple-form__footer"><a href="{{ route('articulos.index') }}" class="btn rocco-btn-secondary">Cancelar</a><button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2" onclick="CapturarDatosTabla()"><iconify-icon icon="solar:diskette-outline"></iconify-icon> Guardar cambios</button></div>
    </form>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/producto-formulario.js') }}?v={{ filemtime(public_path('assets/js/producto-formulario.js')) }}"></script>
<script src="{{ asset('assets/js/ArticulosEdit.js') }}?v={{ filemtime(public_path('assets/js/ArticulosEdit.js')) }}"></script>
<script>
document.getElementById('imagen')?.addEventListener('change', function (event) {
    const file = event.target.files?.[0]; if (!file) return;
    const url = URL.createObjectURL(file), preview = document.getElementById('avatar-img');
    document.getElementById('imagen-placeholder')?.classList.add('d-none');
    preview?.classList.remove('d-none'); if (preview) preview.src = url;
    preview?.addEventListener('load', () => URL.revokeObjectURL(url), { once: true });
});
</script>
@endsection
