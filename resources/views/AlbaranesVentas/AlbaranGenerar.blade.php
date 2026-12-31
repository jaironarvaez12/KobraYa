@extends('layouts.master')

@section('titulo', 'Inicio')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Crear Albaran</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('albaranes.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Albaranes
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Generar Albaran</li>
  </ul>
</div>

        <div class="card h-100 p-0 radius-12">
            
            <div class="card-body p-24">
                
               
            @if($AlbaranCreado != null)
                <div class="alert alert-success background-success">
                    <strong>El Albaran Ya Fue Generado <a href="{{route('albaranesventas.show', $AlbaranCreado->id_albaran_venta )}}" class="text-white"> Albaran # {{$AlbaranCreado->id_albaran_venta}}</a></strong> 
                </div>
            @else
             <form method="POST" action="{{ route('albaranesventas.store') }}">
                @csrf                 {{-- === Cabeceras: Cliente | Empresa | Factura === --}}
                <div class="row g-16 mb-24">
                    {{-- Información del cliente --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <h6 class="text-md text-primary-light mb-16">Informacion del Cliente</h6>
                        <ul class="list-unstyled m-0 d-flex flex-column gap-2 text-secondary-light">
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $Albaran[0]->nombre_cliente }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $Albaran[0]->correo }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $Albaran[0]->telefono  }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $Albaran[0]->direccion  }}</span>
                            </li>
                        </ul>
                        </div>
                    </div>

                    {{-- Información de la empresa --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <h6 class="text-md text-primary-light mb-16">Informacion de la Empresa</h6>
                        <ul class="list-unstyled m-0 d-flex flex-column gap-2 text-secondary-light">
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $Albaran[0]->nombre_tienda }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $Albaran[0]->correo_tienda }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $Albaran[0]->telefono_tienda  }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $Albaran[0]->direccion_tienda }}</span>
                            </li>
                        </ul>
                        </div>
                    </div>

                    {{-- Información de factura --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <h6 class="text-md text-primary-light mb-16">Informacion de la Factura</h6>
                        <div class="d-flex flex-column gap-2 text-secondary-light">
                            <div class="d-flex justify-content-between">
                            <span>Referencia :</span>
                            <span class="fw-medium text-gray-900">{{ $Albaran[0]->id_venta }}</span>
                            </div>
                        
                            <div class="d-flex justify-content-between">
                            <span>Depósito :</span>
                            <span class="fw-medium text-gray-900"> {{ $Albaran[0]->nombre_almacen }}</span>
                            </div>
                           
                        </div>
                        </div>
                    </div>
                </div>


                <h6 class="text-md text-primary-light mb-16">Resumen de pedido</h6>
                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0">
                      <thead>
                        <tr>
                          <th scope="col">Producto</th>
                          {{-- <th scope="col">Precio </th> --}}
                          <th scope="col">Unidad </th>

                          <th scope="col">Cantidad</th>
                          {{-- <th scope="col">Total</th> --}}
                        </tr>
                      </thead>
                      <tbody>


                       @foreach ($Albaran as $articulo)
                            <tr>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->nombre_articulo }}</span></td>
                                {{-- <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->precio }}</span></td> --}}
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->nombre_unidad }}</span></td>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->cantidad }}</span></td>
                                {{-- <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->total }}</span></td> --}}
                              
                                
                            </tr>
                        @endforeach 
                        
                      
                      </tbody>
                    </table>
                </div>

                {{-- === Detalles de pago + Resumen lateral === --}}
                <div class="row g-16 justify-content-end">
                    
                   

                    {{-- Resumen de totales (lateral derecho) --}}
                    {{-- <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <div class="mb-8 fw-semibold"></div>
                        <div class="d-flex justify-content-between align-items-center mb-12">
                            <span class="text-secondary-light">Impuesto</span>
                            <span class="fw-medium"> {{ $pedido->impuesto }}€</span>
                        </div>

                        
                        <div class="d-flex justify-content-between align-items-center mb-12">
                            <span class="text-secondary-light">Descuento</span>
                            <span class="fw-medium">{{ $pedido->descuento }}€ </span>
                        </div>

                        
                        <div class="d-flex justify-content-between align-items-center mb-16">
                            <span class="text-secondary-light">Envío</span>
                            <span class="fw-medium"> {{ $pedido->envio }}€ </span>
                        </div>

                        <div class="border-top pt-12 d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Total</span>
                            <span class="fw-bold text-danger-600">{{ $pedido->total }}€ </span>
                        </div>
                        </div>
                    </div>
                </div> --}}

                   <input type="hidden" name="id_venta" id="id_venta" value="{{ $Albaran[0]->id_venta }}">
                   <input type="hidden" name="id_almacen" id="id_almacen" value="{{ $Albaran[0]->id_almacen }}">
                <!-- Botones -->
                <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
                    
                    <button type="submit" class="btn btn-primary border border-primary-600 text-md px-56 py-12 radius-8" >
                        Guardar
                    </button>
                </div>
            </form>   
            @endif
             
            </div>
        </div>
    </div>

@endsection

@section('scripts')

@endsection

    
  

  