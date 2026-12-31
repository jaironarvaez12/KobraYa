@extends('layouts.master')

@section('titulo', 'Inicio')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
@include('Proveedores.ProveedorDestroy')
@include('Proveedores.ProveedorActivar')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Lista de Proveedores</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="index.html" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Proveedores
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Lista de Proveedores</li>
  </ul>
</div>

         <div class="card basic-data-table">
           <div class="card-header text-end">
               <div class="d-flex justify-content-end gap-2">
                   <button id="btnFiltro" type="button"
                    class="btn btn-outline-secondary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="mdi:filter-outline" class="icon text-xl line-height-1"></iconify-icon>
                    Filtro
                    </button>
                    <div style="width: auto;">
                        <a href="{!! route('proveedores.create') !!}" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"> 
                            <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                            Nuevo
                        </a>
                    </div>
                </div>
            </div>

              <div id="panelFiltros" class="card mb-3 d-none">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">DNI</label>
                        <input type="text" id="fDni" class="form-control form-control-sm radius-8" placeholder="Buscar por DNI">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Teléfono</label>
                        <input type="text" id="fTelefono" class="form-control form-control-sm radius-8" placeholder="Buscar por teléfono">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Dirección</label>
                        <input type="text" id="fDireccion" class="form-control form-control-sm radius-8" placeholder="Buscar por dirección">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Ciudad</label>
                        <input type="text" id="fciudad" class="form-control form-control-sm radius-8" placeholder="Buscar por ciudad">
                    </div>
                    
                    <div class="col-12 d-flex gap-2 mt-4">
                        <button id="btnAplicarFiltros" class="btn btn-primary btn-sm">Aplicar</button>
                        <button id="btnLimpiarFiltros" class="btn btn-light btn-sm">Limpiar</button>
                    </div>
                    </div>
                </div>
                </div>
            <div class="card-body">
              <div class="table-responsive scroll-sm">
                <table class="table bordered-table mb-0" id="dataTable" data-page-length='10'>
                <thead>
                     <tr>
                        <th scope="col">Id</th>
                          <th scope="col">Proveedor</th>
                          <th scope="col">Direccion</th>
                          <th scope="col">Telefono</th>
                          <th scope="col">Estatus</th>
                        <th scope="col" class="d-none">DNI</th>   {{-- Oculta --}}
                          <th scope="col" class="d-none">Ciudad</th>   {{-- Oculta --}}
                          <th scope="col" class="text-center">Accion</th>
                    </tr>
                </thead>
                <tbody>
                         @if($proveedores!=null)
                            @foreach ($proveedores as $proveedor)
                                <tr data-url="{{ route('proveedores.edit', $proveedor->id_proveedor ) }}">
                                    <td>{{ $proveedor->id_proveedor }}</td>
                                    <td>  
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <span class="text-md mb-0 fw-normal text-secondary-light">{{ $proveedor->nombre_proveedor }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $proveedor->direccion }}</span></td>
                                    <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $proveedor->telefono }}</span></td>
                                    <td>
                                      @if($proveedor->activo=='SI')
                                         <span class="bg-success-focus text-success-600 border border-success-main px-24 py-4 radius-4 fw-medium text-sm">Activo</span> 
                                      @else
                                      <span class="bg-danger-focus text-danger-600 border border-danger-main px-24 py-4 radius-4 fw-medium text-sm">Inactivo</span> 
                                      @endif
                                    </td>
                                    <td class="d-none">{{ $proveedor->dni }}</td> {{-- Oculta --}}
                                    <td class="d-none">{{ $proveedor->ciudad}}</td> {{-- Oculta --}}
                                    <td class="text-center"> 
                                        <div class="d-flex align-items-center gap-10 justify-content-center">
                                            {{-- <button type="button" class="bg-info-focus bg-hover-info-200 text-info-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"> 
                                                <iconify-icon icon="majesticons:eye-line" class="icon text-xl"></iconify-icon>
                                            </button> --}}
                                            @if($proveedor->activo=='SI')
                                              <a href="{{ route('proveedores.edit', $proveedor->id_proveedor ) }}" 
                                                  class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px 
                                                          d-flex justify-content-center align-items-center rounded-circle">
                                                      <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                              </a>
                                            @endif
                                            @if($proveedor->activo=='SI')
                                              <a href="#!"
                                                  class="remove-item-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                  data-bs-toggle="modal" data-bs-target="#modal-eliminar"
                                                  data-id="{{  $proveedor->id_proveedor  }}"
                                                  data-nombre="{{  $proveedor->nombre_proveedor }}">
                                                  <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                              </a>
                                            @endif
                                            @if($proveedor->activo=='NO')
                                
                                               <a href="#!"
                                                  class="remove-item-btn bg-info-focus bg-hover-info-200 text-info-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                  data-bs-toggle="modal" data-bs-target="#modal-activar"
                                                  data-id="{{  $proveedor->id_proveedor  }}"
                                                  data-nombre="{{  $proveedor->nombre_proveedor  }}">
                                                   <iconify-icon icon="material-symbols:check-circle-outline" class="menu-icon"></iconify-icon>
                                              </a>
                                            @endif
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
    // Inicializa DataTable y guarda referencia
    const dt = new DataTable('#dataTable', {
      columnDefs: [
        { targets: -1, orderable: false, searchable: false }, // Accion
        { targets: 5, visible: false }, // DNI (oculta)
        { targets: 6, visible: false }, // CIUDAD (oculta)
      ],
      order: [[0,'asc']]
    });

    // Índices de columnas (según el thead de arriba)
    const COL_ID = 0;
    const COL_CLIENTE = 1;
    const COL_DIRECCION = 2;
    const COL_TELEFONO = 3;
    const COL_ESTATUS= 4;
    const COL_DNI = 5;       // oculta
    const COL_CIUDAD = 6;       // oculta
    const COL_ACCION = 7;

    // Toggle del panel de filtros
    const btnFiltro = document.getElementById('btnFiltro');
    const panel = document.getElementById('panelFiltros');
    btnFiltro.addEventListener('click', () => {
      panel.classList.toggle('d-none');
    });

    // Inputs
    const iDni = document.getElementById('fDni');
    const iTel = document.getElementById('fTelefono');
    const iDir = document.getElementById('fDireccion');
    const iCiu = document.getElementById('fciudad');

    // Aplicar filtros
    const aplicar = () => {
      dt.column(COL_DNI).search(iDni.value || '');
      dt.column(COL_TELEFONO).search(iTel.value || '');
      dt.column(COL_DIRECCION).search(iDir.value || '');
      dt.column(COL_CIUDAD).search(iCiu.value || '');
      dt.draw();
    };

    // Limpiar filtros
    const limpiar = () => {
      iDni.value = '';
      iTel.value = '';
      iDir.value = '';
      iCiu.value = '';
      dt.columns([COL_DNI, COL_TELEFONO, COL_DIRECCION,COL_CIUDAD]).search('');
      dt.draw();
    };

    document.getElementById('btnAplicarFiltros').addEventListener('click', aplicar);
    document.getElementById('btnLimpiarFiltros').addEventListener('click', limpiar);

    // Aplicar al presionar Enter dentro de los inputs
    [iDni, iTel, iDir,iCiu].forEach(inp => {
      inp.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') aplicar();
      });
    });
  });
</script>


<script>
    $('#modal-eliminar').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget) // Button que llama al modal
        var id = button.data('id')          // Extrae data-id
        var nombre = button.data('nombre')  // Extrae data-nombre

        action = $('#formdelete').attr('data-action').slice(0, -1); // quita el '0'
        action += id; // agrega el id real

        $('#formdelete').attr('action', action); // setea la ruta final

        var modal = $(this)
        modal.find('.modal-body h5').text('Desea Anular el Proveedor ' + nombre + ' ?')
    })
</script>
<script>
    $('#modal-activar').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget) // Button que llama al modal
        var id = button.data('id')          // Extrae data-id
        var nombre = button.data('nombre')  // Extrae data-nombre

        action = $('#formactivar').attr('data-action').slice(0, -1); // quita el '0'
        action += id; // agrega el id real

        $('#formactivar').attr('action', action); // setea la ruta final

        var modal = $(this)
        modal.find('.modal-body h5').text('Desea Activar el Proveedor ' + nombre + ' ?')
    })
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

    
  

  
