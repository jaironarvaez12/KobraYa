@extends('layouts.master')

@section('titulo', 'Inicio')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Lista de presupuestos</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('presupuestos.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        presupuestos
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Lista de presupuestos</li>
  </ul>
</div>

        <div class="card h-100 p-0 radius-12">
            
            <div class="card-body p-24">
                
                 <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-end">
                    @if($presupuesto->estatus!='PROCESADO' && $presupuesto->estatus!='ANULADO')
                        <a href="{{ route('generarventa',$presupuesto->id_presupuesto ) }}"
                            class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                            target="_blank">
                            <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                            Generar Venta
                        </a>
                    @endif
                     @if( $presupuesto->estatus!='ANULADO')
                  
                
                        <a href="{{ route('facturapresupuesto',  $presupuesto->id_presupuesto) }}"
                            class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                            target="_blank">
                            Imprimir Presupuesto
                        </a>
                      
                @endif     
                    
                </div>                  
                
                {{-- === Cabeceras: Cliente | Empresa | Factura === --}}
                <div class="row g-16 mb-24">
                    {{-- Información del cliente --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <h6 class="text-md text-primary-light mb-16">Informacion del Cliente</h6>
                        <ul class="list-unstyled m-0 d-flex flex-column gap-2 text-secondary-light">
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $presupuesto->nombre_cliente }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $presupuesto->correo }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $presupuesto->telefono  }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $presupuesto->direccion  }}</span>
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
                            <span>{{ $presupuesto->nombre_tienda }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $presupuesto->correo_tienda }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $presupuesto->telefono_tienda  }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $presupuesto->direccion_tienda }}</span>
                            </li>
                        </ul>
                        </div>
                    </div>

                    {{-- Información de factura --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <h6 class="text-md text-primary-light mb-16">Informacion del Presupuesto</h6>
                        <div class="d-flex flex-column gap-2 text-secondary-light">
                            <div class="d-flex justify-content-between">
                                <span>Numero de Presupuesto :</span>
                                <span class="fw-medium text-gray-900">{{ $presupuesto->id_presupuesto }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Estatus :</span>
                                <span class="fw-medium text-gray-900">{{ $presupuesto->estatus }}</span>
                            </div>
                          
                            <div class="d-flex justify-content-between">
                                <span>Depósito :</span>
                                <span class="fw-medium text-gray-900"> {{ $presupuesto->nombre_almacen }}</span>
                            </div>
                           
                        </div>
                        </div>
                    </div>
                </div>


                <h6 class="text-md text-primary-light mb-16">Resumen de presupuesto</h6>
                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0">
                      <thead>
                        <tr>
                          <th scope="col">Producto</th>
                          <th scope="col">Precio </th>
                          <th scope="col">Cantidad</th>
                          <th scope="col">Total</th>
                        </tr>
                      </thead>
                      <tbody>


                       @foreach ($articulos as $articulo)
                            <tr>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->nombre_articulo }}</span></td>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->precio }}</span></td>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->cantidad }}</span></td>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->total }}</span></td>
                              
                                
                            </tr>
                        @endforeach 
                        
                      
                      </tbody>
                    </table>
                </div>

                {{-- === Detalles de pago + Resumen lateral === --}}
                <div class="row g-16 justify-content-end">
                    
                   

                    {{-- Resumen de totales (lateral derecho) --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <div class="mb-8 fw-semibold"></div>
                        <div class="d-flex justify-content-between align-items-center mb-12">
                            <span class="text-secondary-light">Impuesto</span>
                            <span class="fw-medium"> {{ $presupuesto->impuesto }}{{ config('roccocode.currency_symbol') }}</span>
                        </div>

                        
                        <div class="d-flex justify-content-between align-items-center mb-12">
                            <span class="text-secondary-light">Descuento</span>
                            <span class="fw-medium">{{ $presupuesto->descuento }}{{ config('roccocode.currency_symbol') }} </span>
                        </div>

                        
                        <div class="d-flex justify-content-between align-items-center mb-16">
                            <span class="text-secondary-light">Envío</span>
                            <span class="fw-medium"> {{ $presupuesto->envio }}{{ config('roccocode.currency_symbol') }} </span>
                        </div>

                        <div class="border-top pt-12 d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Total</span>
                            <span class="fw-bold text-danger-600">{{ $presupuesto->total }}{{ config('roccocode.currency_symbol') }} </span>
                        </div>
                        </div>
                    </div>
                </div>

               
            </div>
        </div>
    </div>

@endsection

@section('scripts')

@endsection

    
  

  
