@extends('layouts.master')

@section('titulo', 'Inicio')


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
      <a href="{!! route('comppedidos.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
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
         <span class="bg-success-focus text-success-600 border border-success-main px-24 py-4 radius-4 fw-medium text-sm">Estado de pago: {{$pedido->estado_pago}}</span> 
         <span class="bg-success-focus text-success-600 border border-success-main px-24 py-4 radius-4 fw-medium text-sm">Estado de Recepcion: {{$pedido->estado_recepcion}}</span> 
        
       

        <form method="POST" action=" {{ route('comppedidos.update', $pedido->id_pedido) }}" >
            @csrf 
            @method('put')
            <div class="row">
                <!-- Nombre -->
                <div class="col-md-4 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Fecha<span class="text-danger-600">*</span>
                    </label>
                     <input type="date" name="fecha_nacimiento" min="" id=""
                        class="form-control @error('fecha_nacimiento') is-invalid @enderror"
                         value="{{ old('fecha_nacimiento', date('Y-m-d', strtotime($pedido->fecha)) ?? '') }}" readonly>

                </div>
                  <div class="col-md-4 mb-3">
                        <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Almacen<span class="text-danger-600">*</span> </label>
                        <select class="form-control radius-8 form-select @error('id_almacen') is-invalid @enderror" id="id_almacen" name="id_almacen" disabled>
                            <option>Seleccione un almacen</option>
                            @foreach ($almacenes as $almacen)
                                <option value="{{ $almacen->id_almacen }}"
                                    @if ($almacen->id_almacen  == old('id_almacen',$pedido->id_almacen)) 
                                     
                                        selected = "selected" @endif>{{$almacen->id_almacen}} - {{$almacen->nombre_almacen}}</option>
                            @endforeach
                          
                        </select>
                    </div>
                  <div class="col-md-4 mb-3">
                        <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Proveedor<span class="text-danger-600">*</span> </label>
                        <select class="form-control radius-8 form-select @error('id_proveedor') is-invalid @enderror" id="id_proveedor" name="id_proveedor"  disabled>
                            <option>Seleccione un Proveedor</option>
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor->id_proveedor }}"
                                    @if ($proveedor->id_proveedor  == old('id_proveedor',$pedido->id_proveedor)) 
                                        selected = "selected" @endif>{{$proveedor->id_proveedor}} - {{$proveedor->nombre_proveedor}}</option>
                            @endforeach
                          
                        </select>
                    </div>
                </div>
             
             
                <br>

                <div class="row">
                
                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0" id="tabla_articulos">
                      <thead>
                        <tr>
                          <th scope="col">Producto</th>
                          <th scope="col" >Costo</th>
                          <th scope="col">Unidad</th>
                          <th scope="col" >Cantidad</th>
                          <th scope="col" class="text-end">Total Parcial</th>
                      
                      
                        </tr>
                      </thead>
                      <tbody>
                        @foreach ($articulos as $articulo)

                        <td>{{$articulo->nombre_articulo}}</td>
                        <td>{{$articulo->precio}}</td>
                        <td>{{$articulo->nombre_unidad}}</td>
                        <td>{{$articulo->cantidad}}</td>
                        <td class="text-end">{{$articulo->total}}</td>
                      
                            
                        @endforeach

                       
                       
                        
                      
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
                            <th scope="col" id="impuesto1">{{$pedido->impuesto}}{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                            <tr>
                            <th scope="col">Descuento</th>
                            <th scope="col" id="descuento1">{{$pedido->descuento}}{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                            <tr>
                            <th scope="col">Envío</th>
                            <th scope="col" id="envio1">{{$pedido->envio}}{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                            <tr>
                            <th scope="col">Total</th>
                            <th scope="col" id="total1"> {{$pedido->total}} {{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                        </thead>
                        </table>
                    </div>
                </div>




                  
                <div class="col-md-4 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Impuesto sobre el pedido <span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="impuesto" name="impuesto" placeholder="" readonly value=" {{ old('impuesto', $pedido->impuesto ?? '') }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Descuento: <span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="descuento" name="descuento" placeholder=""  value=" {{ old('descuento', $pedido->descuento ?? '') }}" readonly>
                </div>

               

                <!-- Correo -->
                <div class="col-md-4 mb-3">
                    <label for="email" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Envío: <span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="envio" name="envio" placeholder=""  value=" {{ old('envio', $pedido->envio ?? '') }}" readonly>
                </div>
               
            
                <!-- Teléfono -->
                <div class="col-md-4 mb-3" id="grupo_metodo">
                    <label for="telefono" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Tipo de pago
                    </label>
                    <select class="form-control radius-8 form-select" id="id_metodo" name="id_metodo" disabled>
                          
                           @foreach ($metodos as $metodo)
                                <option value="{{ $metodo->id_metodo }}"
                                    @if ($metodo->id_metodo  == old('id_metodo',$pedido->id_metodo)) 
                                        selected = "selected" @endif>{{$metodo->id_metodo }} - {{$metodo->nombre_metodo }}</option>
                            @endforeach
                          
                        </select>
                </div>
                <div class="col-md-4 mb-3" id="grupo_cantidad">
                   <label for="telefono" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Cantidad Pagada:
                    </label>
                    <input type="text" class="form-control radius-8" id="cantidad_pago" name="cantidad_pago"value=" {{ old('cantidad_pago', $pedido->cantidad_pago ?? '') }}" readonly  >
                </div>
                @if($pedido->estado_pago!='PAGADO')
                    <div class="col-md-4 mb-3" id="grupo_cantidad">
                        <label for="telefono" class="form-label fw-semibold text-primary-light text-sm mb-8">
                            Cantidad a Pagar:
                        </label>
                        <input type="text" class="form-control radius-8" id="pagar" name="pagar"value=" {{$pedido->total- $pedido->cantidad_pago  }}"  >
                    </div>
                @endif
                
               
            </div>
            <input type="hidden" name="total" id="total"  value=" {{$pedido->total- $pedido->cantidad_pago  }}">
            <input type="hidden" name="datos_articulos" id="datos_articulos">
            <input type="hidden" name="datos_totales" id="datos_totales">
            <!-- Botones -->
            <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
                <button type="button"
                        onclick="window.location.href='{{ route('comppedidos.index') }}'"
                        class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-56 py-11 radius-8">
                    Cancelar
                </button>
                @if($pedido->estado_pago!='PAGADO')
                    <button type="submit" class="btn btn-primary border border-primary-600 text-md px-56 py-12 radius-8" onClick="CapturarDatosTabla()">
                        Guardar
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>

    </div>
@endsection


@section('scripts')
<script>
      var BuscarArticulos = "{{ url('buscararticulos') }}"; 
</script>

@endsection


    
  

  
