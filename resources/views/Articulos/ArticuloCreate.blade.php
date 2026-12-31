@extends('layouts.master')

@section('titulo', 'Nuevo producto')

@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body">
    <div class="rocco-page-heading">
        <div>
            <span class="rocco-page-heading__eyebrow">Inventario</span>
            <h1>Nuevo producto</h1>
            <p>Completa los datos necesarios para comenzar a venderlo.</p>
        </div>
        <a href="{{ route('articulos.index') }}" class="btn rocco-btn-secondary d-inline-flex align-items-center gap-2">
            <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Volver
        </a>
    </div>

    <form method="POST" action="{{ route('articulos.store') }}" enctype="multipart/form-data" class="rocco-simple-form">
        @csrf
        <input type="hidden" name="moneda_precio" value="{{ $monedaCatalogo }}">
        <div class="rocco-simple-form__body">
            <section class="rocco-simple-form__section">
                <div class="rocco-simple-form__heading">
                    <span class="rocco-simple-form__step">1</span>
                    <div>
                        <h2>Información principal</h2>
                        <p>Nombre, categoría y datos que permiten identificar el producto.</p>
                    </div>
                </div>

                <div class="row g-3">
                    @include('Articulos.tipo')
                    <div class="col-lg-8">
                        <label for="nombre_articulo" class="form-label">Nombre del producto <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nombre_articulo" name="nombre_articulo" value="{{ old('nombre_articulo') }}" placeholder="Ej. Camiseta clásica" required autofocus>
                    </div>
                    <div class="col-lg-8">
                        <label for="descripcion_articulo" class="form-label">Descripción <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="descripcion_articulo" name="descripcion_articulo" rows="3" placeholder="Descripción breve para reconocer el producto" required>{{ old('descripcion_articulo') }}</textarea>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label">Imagen</label>
                        <div class="rocco-product-media">
                            <div class="rocco-product-media__preview">
                                <iconify-icon id="imagen-placeholder" icon="solar:gallery-add-outline"></iconify-icon>
                                <img id="avatar-img" class="d-none" alt="Vista previa del producto">
                            </div>
                            <div class="rocco-product-media__copy">
                                <strong>Foto del producto</strong>
                                <small>Opcional · JPG, PNG o WEBP</small>
                                <input type="file" id="imagen" name="imagen" accept=".png,.jpg,.jpeg,.webp" hidden>
                                <label for="imagen"><iconify-icon icon="solar:upload-outline"></iconify-icon> Elegir foto</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="codigo_barra" class="form-label">Código de barras</label>
                        <input type="text" class="form-control" id="codigo_barra" name="codigo_barra" value="{{ old('codigo_barra') }}" placeholder="Escanea o escribe el código">
                    </div>
                    <div class="col-md-6">
                        <label for="referencia" class="form-label">Referencia o modelo</label>
                        <input type="text" class="form-control" id="referencia" name="referencia" value="{{ old('referencia') }}" placeholder="Ej. CAM-001">
                    </div>
                    @include('Articulos.clasificacion')
                </div>
            </section>

            <section class="rocco-simple-form__section">
                <div class="rocco-simple-form__heading">
                    <span class="rocco-simple-form__step">2</span>
                    <div>
                        <h2>Precios en {{ $monedaCatalogo }}</h2>
                        <p>Define cuánto cuesta y a cuánto lo vendes.</p>
                    </div>
                </div>
                @include('Articulos.entrada-iva')
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="precio_compra" class="form-label">Costo sin IVA <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">{{ $monedaCatalogo }}</span>
                            <input type="number" min="0" step="0.000001" class="form-control" id="precio_compra" name="precio_compra" value="{{ old('precio_compra') }}" placeholder="0,00" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="precio" class="form-label">Precio al detal <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">{{ $monedaCatalogo }}</span>
                            <input type="number" min="0.000001" step="0.000001" class="form-control" id="precio" name="precio" value="{{ old('precio') }}" placeholder="0,00" required>
                        </div>
                        @include('Articulos.ganancia-actual', ['campoPrecio' => 'precio'])
                    </div>
                    <div class="col-md-4">
                        <label for="precio_mayor" class="form-label">Precio al mayor</label>
                        <div class="input-group">
                            <span class="input-group-text">{{ $monedaCatalogo }}</span>
                            <input type="number" min="0" step="0.000001" class="form-control" id="precio_mayor" name="precio_mayor" value="{{ old('precio_mayor') }}" placeholder="Opcional">
                        </div>
                        @include('Articulos.ganancia-actual', ['campoPrecio' => 'precio_mayor'])
                    </div>
                </div>
                @include('Articulos.precios-iva')
                <details class="rocco-advanced mt-3"><summary>Conversión y calculadora de ganancia</summary><div class="rocco-advanced__body">
                    @include('Articulos.equivalentes-bcv')
                    @include('Articulos.ganancia')
                </div></details>
            </section>

            @include('Articulos.componentes')
            <section class="rocco-simple-form__section" data-stock-section>
                <div class="rocco-simple-form__heading">
                    <span class="rocco-simple-form__step">3</span>
                    <div>
                        <h2>Existencia inicial</h2>
                        <p>Selecciona dónde estará disponible y cuántas unidades tienes.</p>
                    </div>
                </div>
                <div class="rocco-stock-entry">
                    <div>
                        <label for="id_almacen" class="form-label">Almacén</label>
                        <select class="form-select" id="id_almacen" name="id_almacen">
                            <option value="0">Selecciona un almacén</option>
                            @foreach ($almacenes as $almacen)
                                <option value="{{ $almacen->id_almacen }}">{{ $almacen->nombre_almacen }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="stock" class="form-label">Cantidad</label>
                        <input type="number" min="1" step="1" class="form-control" id="stock" name="stock" placeholder="0">
                    </div>
                    <button type="button" class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2" onclick="CargarTablaAlmacen()">
                        <iconify-icon icon="solar:add-circle-outline"></iconify-icon> Añadir
                    </button>
                </div>

                <div class="table-responsive rocco-stock-table mt-3">
                    <table class="table align-middle" id="tabla_almacenes">
                        <thead><tr><th>Almacén</th><th>Stock</th><th class="text-end">Acción</th></tr></thead>
                        <tbody>
                            @php($almacenesAnteriores = json_decode(old('datos_articulos', '[]')) ?: [])
                            @foreach($almacenesAnteriores as $almacenAnterior)
                                <tr>
                                    <td id="id_almacen" style="display:none">{{ $almacenAnterior->id_almacen }}</td>
                                    <td id="nombre_almacen">{{ $almacenAnterior->nombre_almacen }}</td>
                                    <td id="stock">{{ $almacenAnterior->stock }}</td>
                                    <td class="text-end"><button type="button" class="borrar btn btn-outline-danger btn-sm"><iconify-icon icon="solar:trash-bin-trash-outline"></iconify-icon></button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rocco-simple-form__section">
                <details class="rocco-advanced">
                    <summary><span><iconify-icon icon="solar:tuning-2-outline"></iconify-icon> Opciones avanzadas</span></summary>
                    <div class="rocco-advanced__body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="color" class="form-label">Color</label>
                                <input type="text" class="form-control" id="color" name="color" value="{{ old('color') }}" placeholder="Ej. Azul marino">
                            </div>
                            <div class="col-md-6">
                                <label for="tamaño" class="form-label">Tamaño</label>
                                <input type="text" class="form-control" id="tamaño" name="tamaño" value="{{ old('tamaño') }}" placeholder="Ej. M, 500 ml, 30 cm">
                            </div>
                            <div class="col-md-12">
                                <label class="rocco-switch-card" for="activo">
                                    <span><strong>Producto activo</strong><small>Al activarlo estará disponible en inventario y en la tienda en línea.</small></span>
                                    <span class="form-switch m-0"><input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" @checked(old('activo', true))></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </details>
            </section>
        </div>

        <input type="hidden" name="datos_articulos" id="datos_articulos" value="{{ old('datos_articulos') }}">
        <div class="rocco-simple-form__footer">
            <button type="button" onclick="window.location.href='{{ route('articulos.index') }}'" class="btn rocco-btn-secondary">Cancelar</button>
            <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2" onclick="CapturarDatosTabla()">
                <iconify-icon icon="solar:diskette-outline"></iconify-icon> Guardar producto
            </button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/producto-formulario.js') }}?v={{ filemtime(public_path('assets/js/producto-formulario.js')) }}"></script>
<script type="text/javascript" src="{{ asset('assets/js/Articulos.js') }}?v={{ filemtime(public_path('assets/js/Articulos.js')) }}"></script>
<script>
document.getElementById('imagen')?.addEventListener('change', function (event) {
    const file = event.target.files?.[0];
    if (!file) return;

    const previewUrl = URL.createObjectURL(file);
    const preview = document.getElementById('avatar-img');
    document.getElementById('imagen-placeholder')?.classList.add('d-none');
    preview?.classList.remove('d-none');
    if (preview) preview.src = previewUrl;
    preview?.addEventListener('load', () => URL.revokeObjectURL(previewUrl), { once: true });
});
</script>
@endsection
