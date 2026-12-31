@extends('layouts.master')

@section('titulo', 'Inicio')

<style>
.select2-container {
  width: 100% !important;
}

.select2-container .selection {
  width: 100% !important;
  display: block;
}

.select2-selection--single {
  width: 100% !important;
  height: 45px !important;      /* ✅ más alto */
  padding: 8px 12px !important; /* ✅ texto centrado verticalmente */
  line-height: 28px !important; /* ✅ ajusta alineación del texto */
}

.select2-selection__arrow {
  height: 45px !important; /* para que coincida con la altura */
}
</style>
@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Añadir Pedidos</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('pedidos.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Pedidos
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Añadir Pedidos</li>
  </ul>
</div>
        
        <div class="card h-100 p-0 radius-12">
    <div class="card-body">
     

       

        <form method="POST" action="{{ route('comppedidos.store') }}">
            @csrf
            <div class="row">
                <!-- Nombre -->
                <div class="col-md-3 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Fecha<span class="text-danger-600">*</span>
                    </label>
                     <input type="date" name="fecha_nacimiento" min="" id=""
                        class="form-control @error('fecha_nacimiento') is-invalid @enderror"
                        value="{{ old('fecha_nacimiento', $_GET['fecha_nacimiento'] ?? '') }}">
                </div>
                  <div class="col-md-3 mb-3">
                        <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Almacen<span class="text-danger-600">*</span> </label>
                      
                          <select class="form-control radius-10 form-select select2" id="id_almacen" name="id_almacen">
                            @foreach ($almacenes as $almacen)
                                <option value="{{ $almacen->id_almacen }}"
                                    @if ($almacen->id_almacen  == old('id_almacen')) 
                                        selected = "selected" @endif>{{$almacen->id_almacen}} - {{$almacen->nombre_almacen}}</option>
                            @endforeach
                          
                        </select>
                    </div>
                  <div class="col-md-3 mb-3">
                        <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Proveedor<span class="text-danger-600">*</span> </label>
                        <select class="form-control radius-8 form-select" id="id_proveedor" name="id_proveedor">
                       
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor->id_proveedor }}"
                                    @if ($proveedor->id_proveedor  == old('id_proveedor')) 
                                        selected = "selected" @endif>{{$proveedor->id_proveedor}} - {{$proveedor->nombre_proveedor}}</option>
                            @endforeach
                          
                        </select>
                    </div>
                       <div class="col-md-3 mb-3">
                      <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                          Serie 
                      </label>
                      
                      <select class="form-control radius-8 form-select" id="id_serie" name="id_serie">
                          <option value="A">General</option>
                          <option value="R">Rectificativas</option>
                          <option value="S">Simplificadas</option>
                      </select>
                    </div>
                </div>
             
                {{-- <div class="form-group row">
                     <div class="col-md-4 col-lg-4" id="id_articulo_interno">
                        <label for="articulos" class="block" id="scrollable-dropdown-menu">Articulos</label>
                        <select name="id_articulo"
                                id="id_articulo"
                                data-old="{{ old('id_articulo') }}"
                                class="form-control radius-8 form-select js-articulos">
                        <option value="0">Seleccione Artículo</option>
                        </select>
                    </div>
                    
                
                    
                    <div class="col-md-1 col-lg-1">
                        <label for="cantidad" class="block">Cantidad</label>
                        <input type="number"
                            class="form-control @error('cantidad') is-invalid @enderror"
                            name="cantidad" id="cantidad" value="{{ old('cantidad') }}" min="1">   
                    </div>
                
                
                    <div class="col-md-1 col-lg-1">
                        <label for="name-2" class="block">Agregar</label>
                        <br>
                        <button type="button" class="btn btn-primary btn-sm" title="Nuevo" onClick="CargarTabla()">
                           <iconify-icon icon="ic:baseline-plus" class="icon text-lg"></iconify-icon>
                    </div>
                </div> --}}
                <br>

                <div class="row">
                
                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0" id="tabla_articulos">
                      <thead>
                        <tr>
                          <th scope="col">Producto</th>
                          <th scope="col" class="text-end">Costo</th>
                          <th scope="col">Unidad</th>
                          <th scope="col" >Cantidad</th>
                          <th scope="col" class="text-end">Total Parcial</th>
                      
                          <th scope="col" class="text-center">Accion</th>
                        </tr>
                      </thead>
                      <tbody>
                         <td colspan="3">
                          <select name="id_articulo"
                                  id="id_articulo"
                                  data-old="{{ old('id_articulo') }}"
                                  class="form-control radius-8 form-select js-articulos">
                            <option value="0">Seleccione Artículo</option>
                          </select>
                        </td>
                        <td>
                           <input type="number"
                            class="form-control @error('cantidad') is-invalid @enderror"
                            name="cantidad" id="cantidad" value="{{ old('cantidad') }}" min="1">   
                        </td>
                        <td colspan="2">
                          <button type="button" class="btn btn-primary btn-sm" title="Nuevo" onClick="CargarTabla()">
                           <iconify-icon icon="ic:baseline-plus" class="icon text-lg"></iconify-icon>
                        </td>
                       
                       
                        
                      
                      </tbody>
                    </table>
                </div>

                <br>
                <div class="d-flex justify-content-end">
                    <div class="table-responsive scroll-sm">
                        <table class="table table-borderless w-auto mb-0" id="tabla_totales">
                        <thead>
                            <tr>
                            <th scope="col">Impuesto</th>
                            <th scope="col" id="impuesto1">{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                            <tr>
                            <th scope="col">Descuento</th>
                            <th scope="col" id="descuento1">{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                            <tr>
                            <th scope="col">Envío</th>
                            <th scope="col" id="envio1">{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                            <tr>
                            <th scope="col">Total</th>
                            <th scope="col" id="total1">{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                        </thead>
                        </table>
<x-equivalente-operacion origen="#total1" />
                    </div>
                </div>




                  
                <div class="col-md-4 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Impuesto sobre el pedido <span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="impuesto" name="impuesto" placeholder="" value="21" @cannot('editar.iva') readonly @endcannot>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Descuento: <span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="descuento" name="descuento" placeholder="">
                </div>

               

                <!-- Correo -->
                <div class="col-md-4 mb-3">
                    <label for="email" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Envío: <span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="envio" name="envio" placeholder="">
                </div>
               
            
            
                <!-- Teléfono -->
                <div class="col-md-4 mb-3" id="grupo_metodo">
                    <label for="telefono" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Tipo de pago
                    </label>
                
                    <select class="form-control radius-8 form-select" id="id_metodo" name="id_metodo">
                    
                        @foreach ($metodos as $metodo)
                            <option value="{{ $metodo->id_metodo }}"
                                @if ($metodo->id_metodo  == old('id_metodo')) 
                                    selected = "selected" @endif>{{$metodo->id_metodo}} - {{$metodo->nombre_metodo}}</option>
                        @endforeach
                      
                    </select>
                </div>
                <div class="col-md-4 mb-3" id="grupo_cantidad">
                   <label for="telefono" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Cantidad:
                    </label>
                    <input type="text" class="form-control radius-8" id="cantidad_pago" name="cantidad_pago" >
                </div>
               
            </div>
            <input type="hidden" name="datos_articulos" id="datos_articulos">
            <input type="hidden" name="datos_totales" id="datos_totales">
            <!-- Botones -->
            <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
                <button type="button"
                        onclick="window.location.href='{{ route('comppedidos.index') }}'"
                        class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-56 py-11 radius-8">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-primary border border-primary-600 text-md px-56 py-12 radius-8" onClick="CapturarDatosTabla()">
                    Guardar
                </button>
            </div>
        </form>
    </div>
</div>

    </div>
@endsection


@section('scripts')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">

<!-- jQuery (debes tener solo UNA versión en toda la página) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Select2 JS (DEBE ir después de jQuery) -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js"></script>
<script>
      var BuscarArticulos = "{{ url('buscararticulos') }}"; 
</script>
<script type="text/javascript" src="{{ asset('assets\js\CompPedido.js') }}"></script>


<script>
  $(document).ready(function () {
    $('#id_proveedor').select2({
        width: '100%',
        placeholder: 'Seleccione un proveedor',
        allowClear: true,
        minInputLength: 1,
        language: {
            inputTooShort: function () {
                return 'Escribe al menos 1 carácter…';
            },
            searching: function () {
                return 'Buscando…';
            },
            noResults: function () {
                return 'Sin resultados';
            }
        }
    });
});
const BuscarArticulosBase = "{{ url('buscararticuloscompra') }}"; // sin parámetro

$('.js-articulos').select2({
  placeholder: 'Buscar artículo…',
  minimumInputLength: 1,
  width: '100%',
  ajax: {
    delay: 250, // opcional: evita demasiadas peticiones
    transport: function (params, success, failure) {
      const term = params.data?.term ?? '';
      if (!term) return;

      const url = `${BuscarArticulosBase}/${encodeURIComponent(term)}`;

      $.ajax({
        url,
        type: 'GET',
        dataType: 'json',
        success,
        error: failure
      });
    },
    processResults: function (resp) {
      
      return {
        results: (resp.articulos || []).map(it => ({
          id: it.id,
          text: it.nombre,              // lo que muestra select2
          precio: it.precio,
          unidad: it.unidad,
          precio_compra: it.precio_compra,
          descripcion: it.descripcion_articulo,
          imagen: it.imagen_articulo,
          id_unidad: it.id_unidad,
          id_categoria: it.id_categoria,
          estatus: it.estatus,
          activo: it.activo
        }))
      };
    }
  },
  language: {
    inputTooShort: () => 'Escribe al menos 1 carácter…',
    searching:     () => 'Buscando…',
    noResults:     () => 'Sin resultados'
  }
});
</script>
@endsection


    
  

  
