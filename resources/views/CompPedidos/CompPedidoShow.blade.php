@extends('layouts.master')

@section('titulo', 'Inicio')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
<div class="dashboard-main-body">
    <x-tasa-operacion :documento="$pedido" :imprimir="false" />
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Lista de Pedidos</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('pedidos.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Pedidos
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Lista de Pedidos</li>
  </ul>
</div>

        <div class="card h-100 p-0 radius-12">
            
            <div class="card-body p-24">
                
                 <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-end">
               
                   

                  
                       
                    
                    {{-- <a href="{{ route('facturapedido', $pedido->id_pedido) }}"
                        class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                        target="_blank">
                        Imprimir Compra
                    </a> --}}
                      <a href="{{ route('crearfacturacompra',  $pedido->id_pedido) }}"
                            class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                            target="_blank">
                            Generar Factura
                        </a>
                    
                 
                </div>                   {{-- === Cabeceras: Cliente | Empresa | Factura === --}}
                <div class="row g-16 mb-24">
                    {{-- Información del cliente --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <h6 class="text-md text-primary-light mb-16">Informacion del Proveedor</h6>
                        <ul class="list-unstyled m-0 d-flex flex-column gap-2 text-secondary-light">
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $pedido->nombre_proveedor }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $pedido->correo }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $pedido->telefono  }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $pedido->direccion  }}</span>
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
                            <span>{{ $pedido->nombre_tienda }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $pedido->correo_tienda }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $pedido->telefono_tienda  }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $pedido->direccion_tienda }}</span>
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
                            <span class="fw-medium text-gray-900">{{ $pedido->id_pedido }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                            <span>Estado_Recepcion :</span>
                            <span class="badge bg-success-50 text-success-600 border-0 px-10 py-4 radius-8">
                                {{ $pedido->estado_recepcion }}
                            </span>
                            </div>
                            <div class="d-flex justify-content-between">
                            <span>Depósito :</span>
                            <span class="fw-medium text-gray-900"> {{ $pedido->nombre_almacen }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                            <span>Estado de pago :</span>
                            <span class="badge bg-success-50 text-success-600 border-0 px-10 py-4 radius-8">
                                {{ $pedido->estado_pago }}
                            </span>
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
                            <span class="fw-medium"> {{ $pedido->impuesto }}{{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }}</span>
                        </div>

                        
                        <div class="d-flex justify-content-between align-items-center mb-12">
                            <span class="text-secondary-light">Descuento</span>
                            <span class="fw-medium">{{ $pedido->descuento }}{{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }} </span>
                        </div>

                        
                        <div class="d-flex justify-content-between align-items-center mb-16">
                            <span class="text-secondary-light">Envío</span>
                            <span class="fw-medium"> {{ $pedido->envio }}{{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }} </span>
                        </div>

                        <div class="border-top pt-12 d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Total</span>
                            <span class="fw-bold text-danger-600">{{ $pedido->total }}{{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }} </span>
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

    
  

  
