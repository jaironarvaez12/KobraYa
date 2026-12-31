@extends('layouts.master')

@section('titulo', 'Editar Articulo')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
<div class="dashboard-main-body">
 <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <!-- Título a la izquierda -->
    <h6 class="fw-semibold mb-0">Añadir Artículos</h6>

    <!-- Contenedor a la derecha (breadcrumbs + botón) -->
    <div class="d-flex align-items-center gap-3">
        <ul class="d-flex align-items-center gap-2 mb-0">
            <li class="fw-medium">
                <a href="{!! route('articulos.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Artículos
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Añadir Artículos</li>
        </ul>

        <a href="{{ route('historialarticulos', $articulo->id_articulo) }}" 
           class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
           
            Historial
        </a>
        <form method="POST" action="{{ route('importararticulo', $articulo->id_articulo) }}" class="m-0">
            @csrf
            <button type="submit"
                class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                Importar a Web
            </button>
        </form>
    </div>
</div>

     <form method="POST" action=" {{ route('articulos.update', $articulo->id_articulo) }}" enctype="multipart/form-data" >
            @csrf 
            @method('put')
        <div class="row">
            <!-- Columna izquierda -->
            <div class="col-md-4">
                
                <div class="card h-100 p-0 radius-12">
                    
                    <div class="card-body">
                          <h6 class="text-md text-primary-light mb-16">Imagen Articulo</h6>
                           <!-- Upload Image Start -->
                            <div class="mb-24 mt-16">
                                <div class="avatar-upload">
                                   <div class="avatar-edit position-absolute bottom-0 end-0 me-24 mt-16 z-1 cursor-pointer">
                                        <input type='file' id="imagen" name="imagen" accept=".png, .jpg, .jpeg" hidden >
                                        <label for="imagen" class="w-32-px h-32-px d-flex justify-content-center align-items-center bg-primary-50 text-primary-600 border border-primary-600 bg-hover-primary-100 text-lg rounded-circle">
                                            <iconify-icon icon="solar:camera-outline" class="icon"></iconify-icon>
                                        </label>
                                    </div>
                                    @php
                                        $imgRel = $articulo->imagen_articulo ?? null;
                                        $baseUrl = ($imgRel && file_exists(public_path($imgRel)))
                                            ? asset($imgRel)
                                            : asset('images/placeholder.jpg');

                                        // ✅ Versión súper simple para evitar caché:
                                        $imgUrl = $baseUrl . '?v=' . time();
                                    @endphp

                                    <div class="hover-scale-img border radius-16 overflow-hidden p-8" style="width:160px;">
                                        <a href="{{ $imgUrl }}" class="popup-img w-100 h-100 d-flex radius-12 overflow-hidden">
                                            <img id="avatar-img"
                                                src="{{ $imgUrl }}"
                                                alt="Imagen"
                                                class="hover-scale-img__img w-100 h-100 object-fit-cover radius-12"
                                                style="object-fit: cover; height:160px;">
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <!-- Upload Image End -->
                        <div class="mb-3">
                            <label for="nombre_articulo" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Nombre del Articulo <span class="text-danger-600">*</span>
                            </label>
                            <input type="text" class="form-control radius-8" id="nombre_articulo" name="nombre_articulo" placeholder="Ingrese el nombre del artículo" value=" {{ old('nombre_articulo', $articulo->nombre_articulo ?? '') }}" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="abreviatura_articulo" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Descripcion del artículo <span class="text-danger-600">*</span>
                            </label>
                            
                             <textarea class="form-control" id="descripcion_articulo" rows="4" name="descripcion_articulo" cols="50" placeholder="Ingrese la descripcion del articulo"  readonly>{{ old('descripcion_articulo', $articulo->descripcion_articulo ?? '') }}</textarea>
                        </div>
                       
                        <div class="mb-3">
                            <label for="nombre_articulo" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Referencia 
                            </label>
                            <input type="text" class="form-control radius-8" id="referencia" name="referencia" placeholder="Ingrese el modelo" value=" {{ old('nombre_articulo', $articulo->referencia ?? '') }}" >
                        </div>
                        <div class="mb-3">
                            <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Categorias<span class="text-danger-600">*</span> </label>
                            <select class="form-control radius-8 form-select" id="id_categoria" name="id_categoria" disabled>
                                <option>Seleccione una categoria</option>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id_categoria }}"
                                        @if ($categoria->id_categoria == old('id_categoria',$articulo->id_categoria)) 
                                            selected = "selected" @endif>{{$categoria->id_categoria}} - {{$categoria->nombre_categoria}}</option>
                                @endforeach
                            
                            </select>
                        </div>
                        {{-- <div class="mb-3">
                            <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Unidades<span class="text-danger-600">*</span> </label>
                            <select class="form-control radius-8 form-select" id="id_unidad" name="id_unidad" disabled>
                                <option>Seleccione una unidad</option>
                                @foreach ($unidades as $unidad)
                                    <option value="{{ $unidad->id_unidad }}"
                                         @if ($unidad->id_unidad == old('id_unidad',$articulo->id_unidad)) 
                                            selected = "selected" @endif>{{$unidad->id_unidad}} - {{$unidad->nombre_unidad}}</option>
                                @endforeach
                            
                            </select>
                        </div> --}}
                         <div class="mb-3">
                            <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Tipo de Iva<span class="text-danger-600">*</span> </label>
                            <select class="form-control radius-8 form-select" id="id_iva" name="id_iva">
                                   @foreach ($ivas as $iva)
                                    <option value="{{  $iva->id_impuesto }}"
                                         @if ($iva->id_impuesto == old('id_iva',$articulo->tipo_iva)) 
                                            selected = "selected" @endif>{{$iva->id_impuesto}} - {{$iva->nombre_impuesto}}</option>
                                @endforeach
                            
                            </select>
                        </div>

                       
                    </div>
                </div>
            </div>

            <!-- Columna derecha -->
            <div class="col-md-8">
                <div class="card h-100 p-0 radius-12">
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="campo4" class="form-label fw-semibold text-primary-light text-sm mb-8">
                               Codigo de Barra
                            </label>
                            <input type="text" class="form-control radius-8" id="codigo_barra" name="codigo_barra" placeholder="Ingrese el Codigo de barra" value=" {{ old('nombre_articulo', $articulo->codigo_barra ?? '') }}">
                        </div>
                         <div class="row">
                            <div class="col-md-3">
                                <label for="campo4" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Color
                                </label>
                                <input type="text" class="form-control radius-8" id="color" name="color" placeholder="Ingrese el color" value=" {{ old('nombre_articulo', $articulo->color ?? '') }}" >
                            </div>
                            <div class="col-md-3">
                                <label for="campo4" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Tamaño
                                </label>
                                <input type="text" class="form-control radius-8" id="tamaño" name="tamaño" placeholder="Ingrese el tamaño" value=" {{ old('nombre_articulo', $articulo->tamaño ?? '') }}" >
                            </div>
                                
                            
                            
                            <div class="col-md-2">
                                <label for="material" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                    Material
                                </label>
                                <div class="form-switch switch-primary d-flex align-items-center gap-3">
                                    
                                    <input class="form-check-input" type="checkbox" role="switch" id="material" name="material" value="SI"{{ old('material', $articulo->material ?? '') == 'SI' ? 'checked' : '' }}>

                                </div>
                            </div>

                            <div class="col-md-2">
                                <label for="importar_web" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                    Importar a Web
                                </label>
                                <div class="form-switch switch-primary d-flex align-items-center gap-3">

                                    <input class="form-check-input" type="checkbox" role="switch" id="web" name="web" value="SI"{{ old('web', $articulo->web ?? '') == 'SI' ? 'checked' : '' }} >

                                </div>
                            </div>
                        

                            <div class="col-md-2">
                                <label for="activo" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                    Activo
                                </label>
                                <div class="form-switch switch-primary d-flex align-items-center gap-3">
                                    
                                    <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo"value="SI"{{ old('activo', $articulo->activo ?? '') == 'SI' ? 'checked' : '' }} readonly>
                                </div>
                            </div>
                        </div>
                        <br>
                          <h6 class="text-md text-primary-light mb-16">Tarifas</h6>
                          <hr>
                          <div class="row">
                            <div class="col-md-3">
                                <label for="campo4" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                    Publico
                                </label>
                                <input type="number" class="form-control radius-8" id="tarifa_publico" name="tarifa_publico" placeholder="Ingrese la tarifa" value="{{ old('tarifa_publico',$articulo->tarifa_publico ?? '') }}" >
                            </div>
                            <div class="col-md-3">
                                <label for="number" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Distribuidor
                                </label>
                                <input type="number" class="form-control radius-8" id="tarifa_distribuidor" name="tarifa_distribuidor" placeholder="Ingrese la tarifa" value="{{ old('tarifa_distribuidor', $articulo->tarifa_distribuidor ?? '') }}" >
                            </div>
                            <div class="col-md-3">
                                <label for="number" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Cliente
                                </label>
                                <input type="number" class="form-control radius-8" id="tarifa_cliente" name="tarifa_cliente" placeholder="Ingrese la tarifa" value="{{ old('tarifa_cliente', $articulo->tarifa_cliente ?? '') }}" >
                            </div>
                          </div>
                        <br>
                          <h6 class="text-md text-primary-light mb-16">Precios</h6>
                          <hr>

                        <div class="mb-3">
                            <label for="campo4" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Precio de venta
                            </label>
                            <input type="text" class="form-control radius-8" id="precio" name="precio" placeholder="Ingrese el precio" value=" {{ old('precio', $articulo->precio ?? '') }}">
                        </div>

                        <div class="mb-3">
                            <label for="campo5" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Precio de Compra
                            </label>
                            <input type="text" class="form-control radius-8" id="precio_compra" name="precio_compra" placeholder="Ingrese el precio de Compra" value=" {{ old('precio_compra', $articulo->precio_compra ?? '') }}">
                        </div>
                        <hr>
                        <br>
                         <h6 class="text-md text-primary-light mb-16">Inventario</h6>
                      
                       <div class="row">
                            <div class="col-md-4">
                                <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Almacenes</label>
                                <select class="form-control radius-8 form-select" id="id_almacen" name="id_almacen">
                                    <option value="0">Seleccione un Almacen</option>
                                        @foreach ($almacenes as $almacen)
                                            <option value="{{ $almacen->id_almacen }}"
                                                @if ($almacen->id_almacen  == old('id_almacen')) 
                                                    selected = "selected" @endif>{{$almacen->id_almacen}} - {{$almacen->nombre_almacen}}</option>
                                        @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="stock" class="form-label fw-semibold text-primary-light text-sm mb-8">
                                    Stock
                                </label>
                                <input type="number" class="form-control radius-8" id="stock" name="stock" placeholder="Stock">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="button" 
                                        class="btn btn-primary d-flex align-items-center gap-2 px-10 py-6 radius-8" onClick="CargarTablaAlmacen()">
                                    <iconify-icon icon="ic:baseline-plus" class="icon text-lg"></iconify-icon>
                                    
                                </button>
                            </div>
                        </div>
                        <br>
                        <div class="table-responsive scroll-sm">
                            <table class="table bordered-table sm-table mb-0" id="tabla_almacenes">
                                <thead>
                                    <th>Almacen</th>
                                    <th>Stock</th>
                                    {{-- <th>Accion</th> --}}
                                </thead>
                                <tbody>
                                   
                                    @if($almacenes != null)
                                        @foreach($stock_almacen as $almacen)
                                       
                                            <tr>
                                                
                                                <td id='id_almacen'style="display:none;">{{$almacen->id_almacen}}</td>
                                                <td id='nombre_almacen'>{{$almacen->nombre_almacen}}</td>
                                                <td id='stock' >{{$almacen->stock_actual}}</td>
                                                <td id='stock_actual' style="display:none;"></td>
                                            
                                                {{-- <th>
                                                <button type="button" class="remove-item-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"> 
                                                    <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                                    </button>
                                                </th> --}}
                                            </tr>
                                        @endforeach
                                    @endif
                                  
                                </tbody>
                            </table>
                         </div>


                    </div>
                </div>
            </div>
        </div>


           <input type="hidden" name="datos_articulos" id="datos_articulos">
        <!-- Botones -->
        <div class="d-flex align-items-center justify-content-center gap-3 mt-3">

            
            <button type="button"
                    onclick="window.location.href='{{ route('articulos.index') }}'"
                    class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-56 py-11 radius-8">
                Cancelar
            </button>
            <button type="submit" class="btn btn-primary border border-primary-600 text-md px-56 py-12 radius-8" OnClick="CapturarDatosTabla()">
                Guardar
            </button>
        </div>
    </form>
</div>


@endsection


@section('scripts')
<script type="text/javascript" src="{{ asset('assets\js\ArticulosEdit.js') }}"></script>
<script src="{{ asset('assets/js/lib/file-upload.js') }}"></script>
<script>
  document.getElementById('imagen')?.addEventListener('change', function (e) {
    const file = e.target.files && e.target.files[0];
    if (!file) return;

    const url = URL.createObjectURL(file);
    const imgTag = document.getElementById('avatar-img');
    const link = document.querySelector('.popup-img');

    if (imgTag) {
      imgTag.src = url;
    }
    if (link) {
      link.href = url;
    }

    const img = new Image();
    img.onload = () => URL.revokeObjectURL(url);
    img.src = url;
  });
</script>
<script src="{{ asset('assets/js/lib/magnifc-popup.min.js') }}"></script>

<script>
    $('.popup-img').magnificPopup({
        type: 'image',
        gallery: { enabled: true }
    });
</script>
@endsection


    
  
