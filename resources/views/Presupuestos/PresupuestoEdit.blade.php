@extends('layouts.master')

@section('titulo', 'Inicio')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Añadir Presupuestos</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('usuarios.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Usuarios
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Añadir Presupuestos</li>
  </ul>
</div>
        
        <div class="card h-100 p-0 radius-12">
    <div class="card-body">
       
        
       

        
          
            <div class="row">
                <!-- Nombre -->
                <div class="col-md-4 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Fecha<span class="text-danger-600">*</span>
                    </label>
                     <input type="date" name="fecha_nacimiento" min="" id=""
                        class="form-control @error('fecha_nacimiento') is-invalid @enderror"
                         value="{{ old('fecha_nacimiento', date('Y-m-d', strtotime($presupuesto->fecha)) ?? '') }}" readonly>

                </div>
                  <div class="col-md-4 mb-3">
                        <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Almacen<span class="text-danger-600">*</span> </label>
                        <select class="form-control radius-8 form-select" id="id_almacen" name="id_almacen" disabled>
                            <option>Seleccione un almacen</option>
                            @foreach ($almacenes as $almacen)
                                <option value="{{ $almacen->id_almacen }}"
                                    @if ($almacen->id_almacen  == old('id_almacen',$presupuesto->id_almacen)) 
                                     
                                        selected = "selected" @endif>{{$almacen->id_almacen}} - {{$almacen->nombre_almacen}}</option>
                            @endforeach
                          
                        </select>
                    </div>
                  <div class="col-md-4 mb-3">
                        <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Cliente<span class="text-danger-600">*</span> </label>
                        <select class="form-control radius-8 form-select" id="id_cliente" name="id_cliente"  disabled>
                            <option>Seleccione un Cliente</option>
                            @foreach ($clientes as $cliente)
                                <option value="{{ $cliente->id_cliente}}"
                                    @if ($cliente->id_cliente  == old('id_cliente',$presupuesto->id_cliente)) 
                                        selected = "selected" @endif>{{$cliente->id_cliente}} - {{$cliente->nombre_cliente}}</option>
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
                            <th scope="col" id="impuesto1">{{$presupuesto->impuesto}}{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                            <tr>
                            <th scope="col">Descuento</th>
                            <th scope="col" id="descuento1">{{$presupuesto->descuento}}{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                            <tr>
                            <th scope="col">Envío</th>
                            <th scope="col" id="envio1">{{$presupuesto->envio}}{{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                            <tr>
                            <th scope="col">Total</th>
                            <th scope="col" id="total1"> {{$presupuesto->total}} {{ config('roccocode.currency_symbol') }}</th>
                            </tr>
                        </thead>
                        </table>
                    </div>
                </div>




                  
                <div class="col-md-4 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Impuesto sobre el presupuesto <span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="impuesto" name="impuesto" placeholder="" readonly value=" {{ old('impuesto', $presupuesto->impuesto ?? '') }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Descuento: <span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="descuento" name="descuento" placeholder=""  value=" {{ old('descuento', $presupuesto->descuento ?? '') }}" readonly>
                </div>

               

                <!-- Correo -->
                <div class="col-md-4 mb-3">
                    <label for="email" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Envío: <span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="envio" name="envio" placeholder=""  value=" {{ old('envio', $presupuesto->envio ?? '') }}" readonly>
                </div>
               
            
                <!-- Teléfono -->
                <div class="col-md-4 mb-3" id="grupo_metodo">
                    <label for="telefono" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Tipo de pago
                    </label>
                    <select class="form-control radius-8 form-select" id="id_metodo" name="id_metodo" disabled>
                          
                           @foreach ($metodos as $metodo)
                                <option value="{{ $metodo->id_metodo }}"
                                    @if ($metodo->id_metodo  == old('id_metodo',$presupuesto->id_metodo)) 
                                        selected = "selected" @endif>{{$metodo->id_metodo }} - {{$metodo->nombre_metodo }}</option>
                            @endforeach
                          
                        </select>
                </div>
             
               
            </div>
            
            <input type="hidden" name="datos_articulos" id="datos_articulos">
            <input type="hidden" name="datos_totales" id="datos_totales">
           
           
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


    
  

  
