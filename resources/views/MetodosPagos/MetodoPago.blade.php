@extends('layouts.master')

@section('titulo', 'Inicio')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <div><span class="rocco-eyebrow">CONFIGURACIÓN</span><h5 class="fw-semibold mb-1">Métodos de pago</h5><p class="text-secondary-light mb-0">Configura los datos que verá el cliente y si debe adjuntar su comprobante.</p></div>
  <a href="{{ route('delivery.edit') }}" class="btn btn-outline-primary"><i class="ri-truck-line me-1"></i>Delivery y envíos</a>
</div>
         <div class="card basic-data-table">
           <div class="card-header text-end">
               <div class="d-flex justify-content-end">
                    <div style="width: auto;">
                        <a href="{!! route('metodos_pagos.create') !!}" class="btn btn-primary text-white text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"> 
                            <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                            Nuevo
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive scroll-sm">
                <table class="table bordered-table mb-0" id="dataTable" data-page-length='10'>
                <thead>
                     <tr>
                         <th scope="col">Id</th>
                          <th scope="col">Método</th>
                          <th scope="col">Cuenta de cobro</th>
                          <th scope="col">Datos que verá el cliente</th>
                          <th scope="col">Tienda web</th>
                          <th scope="col">Comprobante</th>
                        
                      
                          <th scope="col" class="text-center">Accion</th>
                    </tr>
                </thead>
                <tbody>
                          @if($metodos!=null)
                            @foreach ($metodos as $metodo)
                                 <tr data-url="{{ route('metodos_pagos.edit', $metodo->id_metodo ) }}">
                                    <td>{{ $metodo->id_metodo }}</td>
                                    <td>  
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <span class="text-md mb-0 fw-normal text-secondary-light">{{ $metodo->nombre_metodo }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $metodo->cuentaBancaria?->nombre ?: 'Sin cuenta vinculada' }}@if($metodo->cuentaBancaria)<small class="d-block text-secondary-light">{{ $metodo->cuentaBancaria->moneda }}</small>@endif</td>
                                    <td><span class="text-secondary-light">{{ Str::limit($metodo->datos_pago ?: 'Sin datos configurados', 75) }}</span></td>
                                    <td><span class="badge {{ $metodo->visible_web ? 'bg-success-focus text-success-600' : 'bg-neutral-200 text-neutral-600' }}">{{ $metodo->visible_web ? 'Visible' : 'Oculto' }}</span></td>
                                    <td><span class="badge {{ $metodo->requiere_comprobante ? 'bg-info-focus text-info-600' : 'bg-neutral-200 text-neutral-600' }}">{{ $metodo->requiere_comprobante ? 'Requerido' : 'Opcional' }}</span></td>
                                   
                                    
                                    
                                    <td class="text-center"> 
                                        <div class="d-flex align-items-center gap-10 justify-content-center">
                                            {{-- <button type="button" class="bg-info-focus bg-hover-info-200 text-info-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"> 
                                                <iconify-icon icon="majesticons:eye-line" class="icon text-xl"></iconify-icon>
                                            </button> --}}
                                            <a href="{{ route('metodos_pagos.edit', $metodo->id_metodo ) }}" 
                                                class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px 
                                                        d-flex justify-content-center align-items-center rounded-circle">
                                                    <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                            </a>
                                            {{-- <button type="button" class="remove-item-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"> 
                                                <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                            </button> --}}
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                </tbody>
                </table>
            </div>
            </div>
        </div>
    </div>

@endsection

@section('scripts')
<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>


<script>
  document.addEventListener('DOMContentLoaded', () => {
    new DataTable('#dataTable', {
      columnDefs: [{ targets: -1, orderable: false, searchable: false }],
      order: [[0,'asc']]
    });
  });
</script>
<script>
    // Hacer que las filas sean clickeables para editar, pero evitar conflicto con los botones de acción
    $('#dataTable tbody').on('click', 'tr', function(event) {
        // Si el clic no fue en un enlace (botón), redirigir a la URL de edición
        if ($(event.target).closest('a').length === 0) {
            window.location.href = $(this).data('url');
        }
    });
</script>
@endsection

    
  

  
