@extends('layouts.master')

@section('titulo', 'Crear Factura')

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
  <h6 class="fw-semibold mb-0">Crear Factura</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('facturasventas') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Facturas
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Crear Factura</li>
  </ul>
</div>
        
        <div class="card h-100 p-0 radius-12">
    <div class="card-body">
     

       

        <form method="POST" action="{{ route('facturas.store') }}">
            @csrf
            <div class="row">
                <!-- Nombre -->
             
                  <div class="col-md-4 mb-3">
                        <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Almacen<span class="text-danger-600">*</span> </label>
                        <select class="form-control radius-8 form-select" id="id_almacen" name="id_almacen">
                      
                            @foreach ($almacenes as $almacen)
                                <option value="{{ $almacen->id_almacen }}"
                                    @if ($almacen->id_almacen  == old('id_almacen')) 
                                        selected = "selected" @endif>{{$almacen->id_almacen}} - {{$almacen->nombre_almacen}}</option>
                            @endforeach
                          
                        </select>
                    </div>
                  <div class="col-md-4 mb-3">
                        <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Clientes<span class="text-danger-600">*</span> </label>
                     <select class="form-control radius-10 form-select select2" id="id_cliente" name="id_cliente">
                            
                            @foreach ($clientes as $cliente)
                                <option value="{{ $cliente->id_cliente }}"
                                    @if ( $cliente->id_cliente  == old('id_cliente')) 
                                        selected = "selected" @endif>{{ $cliente->id_cliente}} - {{ $cliente->nombre_cliente}}</option>
                            @endforeach
                          
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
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
                {{-- <div class="form-group row" id="buscar_articulo">
                    <div class="col-md-3 col-lg-3">
                        <label for="articulo" class="block" id="">Buscar Articulo</label>
                        <input type="text" class="form-control" name="articulo" id="articulo" placeholder="Ingrese Codigo o Nombre">
                        
                    </div>
                    <div class="col-auto" >
                        <label for="name-2" class="block">&nbsp;</label>
                        <br>
                        <button type="button" class="btn btn-primary btn-sm" title="Buscar" onClick="CargarArticulos()">
                              <iconify-icon icon="ic:baseline-plus" class="icon text-lg"></iconify-icon>
                        </button>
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
                            <tr>
                            <th scope="col">Pagado</th>
                            <th scope="col" id="pagado1">{{ config('roccocode.currency_symbol') }}</th>

                            </tr>
                            <tr>
                            <th scope="col">Por Pagar</th>
                            <th scope="col" id="porpagar1">{{ config('roccocode.currency_symbol') }}</th>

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

                <div class="form-group row">
                    <div class="col-md-4 col-lg-4" id="id_articulo_interno">
                        <label for="articulos" class="block" id="scrollable-dropdown-menu">Metodos de pago</label>
                       <select class="form-control radius-8 form-select" id="id_metodo" name="id_metodo">
                    
                            @foreach ($metodos as $metodo)
                                <option value="{{ $metodo->id_metodo }}"
                                    @if ($metodo->id_metodo  == old('id_metodo')) 
                                        selected = "selected" @endif>{{$metodo->id_metodo}} - {{$metodo->nombre_metodo}}</option>
                            @endforeach
                      
                        </select>
                    </div>
                    
                
                    
                    <div class="col-md-1 col-lg-1">
                        <label for="cantidad" class="block">Monto</label>
                        <input type="number"
                            class="form-control @error('monto') is-invalid @enderror"
                            name="monto" id="monto" value="{{ old('monto') }}" min="1" step="0.01">   
                    </div>
                
                
                    <div class="col-md-1 col-lg-1">
                        <label for="name-2" class="block">Agregar</label>
                        <br>
                        <button type="button" class="btn btn-primary btn-sm" title="Nuevo" onClick="CargarMetodos()">
                           <iconify-icon icon="ic:baseline-plus" class="icon text-lg"></iconify-icon>
                    </div>
                </div>
         
            </div>
            <br>
            <div class="row">
                <div class="table-responsive scroll-sm">
                    <x-aviso-igtf-cobro />
                    <table class="table bordered-table sm-table mb-0" id="tabla_metodos">
                      <thead>
                        <tr>
                          <th scope="col">Metodo</th>
                          <th scope="col">Monto</th>
                      
                          <th scope="col" class="text-center">Accion</th>
                        </tr>
                      </thead>
                      <tbody>

                      </tbody>
                    </table>
                </div>
            </div>

            <input type="hidden" name="datos_articulos" id="datos_articulos">
            <input type="hidden" name="datos_totales" id="datos_totales">
            <input type="hidden" name="datos_pagos" id="datos_pagos">
            <!-- Botones -->
            <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
                <button type="button"
                        onclick="window.location.href='{{ route('pedidos.index') }}'"
                        class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-56 py-11 radius-8">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-primary border border-primary-600 text-md px-56 py-12 radius-8"   onclick="return CapturarDatosTabla(true);">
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
<script type="text/javascript" src="{{ asset('assets\js\FacturasVentas.js') }}"></script>

<script>
$(document).ready(function () {
    $('#id_cliente').select2({
        width: '100%',
        placeholder: 'Seleccione un cliente',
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
const BuscarArticulosBase = "{{ url('buscararticulos') }}"; // sin el parámetro

$('.js-articulos').select2({
  placeholder: 'Buscar artículo…',
  minimumInputLength: 1,
  width: '100%',
  ajax: {
    transport: function (params, success, failure) {
      const term = params.data?.term ?? '';
      if (!term) return;

      // 🔹 OBTENER EL id_almacen (ajusta según dónde lo tengas)
      const idAlmacen = $('#id_almacen').val();  // Ejemplo: input hidden o select
     
      // Evita consultar si no hay almacén
      if (idAlmacen==0 || idAlmacen=='') {
        alert('Debe seleccionar Almacen. No se puede buscar.');
        return;
      }

      // 🔹 Construcción de la URL con id_almacen y término
      const url = `${BuscarArticulosBase}/${encodeURIComponent(term)}/${idAlmacen}`;

      $.ajax({
        url,
        type: 'GET',
        dataType: 'json',
        success,
        error: failure
      });
    },
    processResults: function (resp) {
      // 🔹 Verificar si no hay artículos y mostrar mensaje en el select
      if (!resp.articulos || resp.articulos.length === 0) {
        return {
          results: [
            {
              id: null,
              text: 'Ese artículo no tiene existencia en ese almacén.',
              disabled: true  // Hace que no se pueda seleccionar
            }
          ]
        };
      }
      
      return {
        results: (resp.articulos || []).map(it => ({
          id: it.id,
          text: it.nombre,
          precio: it.precio,
          unidad: it.unidad,
          precio_compra: it.precio_compra,
          stock_actual: it.stock_actual,
          tipo_articulo: it.tipo_articulo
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


    
  

  
