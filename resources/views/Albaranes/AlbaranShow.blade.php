@extends('layouts.master')

@section('titulo', 'Inicio')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('Albaranes.AlbaranIngresarModal')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Ver Albaran</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('albaranes.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Albaranes
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Ver Albaran</li>
  </ul>
</div>

        <div class="card h-100 p-0 radius-12">
            
            <div class="card-body p-24">
                @if($albaran->estatus!='ANULADO')
                    <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-end">
                
                        <a href="{{ route('facturaalbaran', $albaran->id_albaran) }}"
                            class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                            target="_blank">
                            Imprimir
                        </a>
                    </div>    
                @endif    {{-- === Cabeceras: Cliente | Empresa | Factura === --}}
                <div class="row g-16 mb-24">
                    {{-- Información del cliente --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <h6 class="text-md text-primary-light mb-16">Informacion del Proveedor</h6>
                        <ul class="list-unstyled m-0 d-flex flex-column gap-2 text-secondary-light">
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $albaran->nombre_proveedor }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $albaran->correo }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $albaran->telefono  }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $albaran->direccion  }}</span>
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
                            <span>{{ $albaran->nombre_tienda }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $albaran->correo_tienda }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $albaran->telefono_tienda  }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                            <span class="text-secondary">•</span>
                            <span>{{ $albaran->direccion_tienda }}</span>
                            </li>
                        </ul>
                        </div>
                    </div>

                    {{-- Información de factura --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <h6 class="text-md text-primary-light mb-16">Informacion del Pedido</h6>
                        <div class="d-flex flex-column gap-2 text-secondary-light">
                            <div class="d-flex justify-content-between">
                                <span>Estatus Albaran:</span>
                                <span class="fw-medium text-gray-900">{{$albaran->estatus }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Referencia Albaran:</span>
                                <span class="fw-medium text-gray-900">{{$albaran->id_albaran }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Referencia Pedido :</span>
                                <span class="fw-medium text-gray-900">{{$albaran->id_pedido }}</span>
                            </div>
                        
                            <div class="d-flex justify-content-between">
                                <span>Almacen Destino :</span>
                                <span class="fw-medium text-gray-900"> {{ $albaran->nombre_almacen }}</span>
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
                
                          <th scope="col">Unidad </th>

                          <th scope="col">Cantidad</th>
                  
                        </tr>
                      </thead>
                      <tbody>


                       @foreach ($articulos as $articulo)
                            <tr>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->nombre_articulo }}</span></td>
                          
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->nombre_unidad }}</span></td>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->cantidad }}</span></td>
                            
                              
                                
                            </tr>
                        @endforeach 
                        
                      
                      </tbody>
                    </table>
                </div>

           
                    
                   

                    

                  
                <!-- Botones -->
                @if($albaran->estatus!='PROCESADO' && $albaran->estatus!='FACTURADO' && $albaran->estatus!='ANULADO')
                    <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
                       
                        <button type="button" class="btn btn-primary border border-primary-600 text-md px-56 py-12 radius-8"
                            data-bs-toggle="modal" data-bs-target="#exampleModal">
                            Ingresar a Inventario
                        </button>
                    </div>
                    
                @endif
                
            </div>
        </div>
    </div>

@endsection

@section('scripts')

@endsection

    
  

  