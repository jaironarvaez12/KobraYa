@extends('layouts.master')

@section('titulo', 'Facturas')


@section('contenido')
<style>
/* Contenedor del buscador */
#dataTable_wrapper .dt-search {
  text-align: left !important;
}

/* Texto dentro del input */
#dataTable_wrapper .dt-search input.dt-input {
  text-align: left;
}

</style>
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body rocco-operation">
    <x-operacion-encabezado area="Ventas" titulo="Facturas" descripcion="Consulta los documentos de venta generados para tus clientes.">
        <a class="btn btn-outline-primary" href="{{ route('pedidos.index') }}">Volver a Ventas</a>
    </x-operacion-encabezado>
        <div class="card basic-data-table rocco-operation-list">
            <div class="card-header text-end">
                <div class="d-flex justify-content-end gap-2">
                    <button id="btnFiltro" type="button"
                    class="btn btn-outline-secondary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="mdi:filter-outline" class="icon text-xl line-height-1"></iconify-icon>
                    Filtro
                    </button>

                    <div style="width: auto;">
                    <a href="{!! route('facturas.create') !!}" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                        <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                        Crear factura manual
                    </a>
                    </div>
                </div>
            </div>
            <div id="panelFiltros" class="card mb-3 d-none">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Codigo Factura</label>
                        <input type="text" id="fDni" class="form-control form-control-sm radius-8" placeholder="Buscar por Codigo Factura">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Proveedor</label>
                        <input type="text" id="fTelefono" class="form-control form-control-sm radius-8" placeholder="Buscar por Proveedor">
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
                        <th scope="col">Codigo Factura</th>
                          <th scope="col">Numero de Venta Origen</th>
                          <th scope="col">Cliente</th>
                    
                    
            
                          <th scope="col" class="text-center">Accion</th>
                    </tr>
                </thead>
                <tbody>
                         @if($facturas!=null)
                            @foreach ($facturas as $factura)
                                <tr data-url="{{ route('verfacturaventa', $factura->id_factura) }}">
                                   <td>{{ $factura->id_factura }}</td>
                                    <td>{{ $factura->codigo_factura }}</td>
                                    <td>  
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <a href="{{ route('pedidos.show', $factura->origen) }}" class="text-md mb-0 fw-normal text-secondary-light" style="text-decoration: none;">
                                                    Venta {{ $factura->origen }}
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                    <td ><span class="text-md mb-0 fw-normal text-secondary-light">{{ $factura->nombre_cliente }}</span></td>
                                   
                                    
                                  
                                    <td class="text-center"> 
                                        <div class="d-flex align-items-center gap-10 justify-content-center">
                                            {{-- <button type="button" class="bg-info-focus bg-hover-info-200 text-info-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"> 
                                                <iconify-icon icon="majesticons:eye-line" class="icon text-xl"></iconify-icon>
                                            </button> --}}
                                            <a href="{{ route('verfacturaventa', $factura->id_factura) }}" target="_blank" rel="noopener" title="Ver factura en otra pestaña"
                                                class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px 
                                                        d-flex justify-content-center align-items-center rounded-circle">
                                                    <iconify-icon icon="mdi:file-document-outline" class="menu-icon"></iconify-icon>
                                            </a>
                                         
                                           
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



       

@endsection



@section('scripts')
<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    // Inicializa DataTable y guarda referencia
    const dt = new DataTable('#dataTable', {
      columnDefs: [
        { targets: -1, orderable: false, searchable: false }, // Accion
  
      ],
      order: [[0,'asc']]
    });

    // Índices de columnas (según el thead de arriba)
    const COL_ID = 0;
    const COL_CODIGO = 1;
    const COL_DIRECCION = 2;
    const COL_TELEFONO = 3;


    // Toggle del panel de filtros
    const btnFiltro = document.getElementById('btnFiltro');
    const panel = document.getElementById('panelFiltros');
    btnFiltro.addEventListener('click', () => {
      panel.classList.toggle('d-none');
    });

    // Inputs
    const iDni = document.getElementById('fDni');
    const iTel = document.getElementById('fTelefono');
    console.log(iTel);
    
  

    // Aplicar filtros
    const aplicar = () => {
      dt.column(COL_CODIGO).search(iDni.value || '');
      dt.column(COL_TELEFONO).search(iTel.value || '');
    
      dt.draw();
    };

    // Limpiar filtros
    const limpiar = () => {
      iDni.value = '';
      iTel.value = '';
    
      dt.columns([COL_CODIGO, COL_TELEFONO]).search('');
      dt.draw();
    };

    document.getElementById('btnAplicarFiltros').addEventListener('click', aplicar);
    document.getElementById('btnLimpiarFiltros').addEventListener('click', limpiar);

    // Aplicar al presionar Enter dentro de los inputs
    [iDni, iTel].forEach(inp => {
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
        modal.find('.modal-body h5').text('Desea Anular el Factura ' + nombre + ' ?')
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
        modal.find('.modal-body h5').text('Desea Activar el Factura ' + nombre + ' ?')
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



    
  

  
