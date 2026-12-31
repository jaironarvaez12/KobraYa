@extends('layouts.master')

@section('titulo', 'Presupuestos')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
@include('Presupuestos.PresupuestoDestroy')
<div class="dashboard-main-body rocco-operation">
    <x-operacion-encabezado area="Ventas" titulo="Presupuestos" descripcion="Prepara una cotización y revisa si sigue pendiente, se convirtió en venta o fue anulada.">
        <a class="btn btn-primary" href="{{ route('presupuestos.create') }}">Nuevo presupuesto</a>
    </x-operacion-encabezado>

        
        <div class="card basic-data-table rocco-operation-list">
           <div class="card-header text-end">
                <div class="d-flex justify-content-end gap-2">


                 <button id="btnFiltro" type="button"
                    class="btn btn-outline-secondary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="mdi:filter-outline" class="icon text-xl line-height-1"></iconify-icon>
                    Filtro
                    </button>
                </div>
            </div>
            <div id="panelFiltros" class="card mb-3 d-none">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Cliente</label>
                        <input type="text" id="fcli" class="form-control form-control-sm radius-8" placeholder="Buscar por Cliente">
                    </div>
                   <div class="col-12 col-md-3">
                        <label class="form-label mb-1" for="fest">Estado</label>
                        <select id="fest" class="form-select form-select-sm radius-8">
                            <option value="TODOS">Todos</option>
                            <option value="GENERADO">Pendiente</option>
                            <option value="PROCESADO">Convertido en venta</option>
                            <option value="ANULADO">Anulado</option>
                     
                        </select>
                    </div>
                   <div class="col-12 col-md-3">
                        <label class="form-label mb-1">METODO DE PAGO</label>
                        <select id="fmet" class="form-select form-select-sm radius-8">
                                    <option value="TODOS">TODOS</option>
                            @foreach ($metodos as $metodo)
                            <option value="{{ $metodo->id_metodo }}"
                                @if ($metodo->id_metodo  == old('fmet')) 
                                    selected = "selected" @endif>{{$metodo->id_metodo}} - {{$metodo->nombre_metodo}}</option>
                        @endforeach
                     
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Monto</label>
                        <input type="text" id="fmon" class="form-control form-control-sm radius-8" placeholder="Buscar por Monto">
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
                        <th scope="col">Creado por</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Almacen</th>
                        <th scope="col">Estatus</th>
                        <th scope="col">Total</th>
                        <th scope="col">Metodos</th>
                        <th scope="col">Fecha</th>
                    
                        <th scope="col" class="text-center">Accion</th>
                    </tr>
                </thead>
                <tbody>
                         @if($presupuestos!=null)
                            @foreach ($presupuestos as $presupuesto)
                                 <tr data-url="{{ route('presupuestos.show', $presupuesto->id_presupuesto ) }}">
                                    <td>{{ $presupuesto->id_presupuesto }}</td>
                                    <td>{{ $presupuesto->name }}</td>
                                    <td>  
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <span class="text-md mb-0 fw-normal text-secondary-light">{{ $presupuesto->nombre_cliente }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>  
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <span class="text-md mb-0 fw-normal text-secondary-light">{{ $presupuesto->nombre_almacen }}</span>
                                            </div>
                                        </div>
                                    </td>
                                   
                                    <td data-search="{{ $presupuesto->estatus }}"><span class="rocco-operation-tag {{ $presupuesto->estatus === 'PROCESADO' ? 'rocco-operation-tag--ok' : 'rocco-operation-tag--muted' }}">{{ ['GENERADO' => 'Pendiente', 'PROCESADO' => 'Convertido en venta', 'ANULADO' => 'Anulado'][$presupuesto->estatus] ?? $presupuesto->estatus }}</span></td>
                                    <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $presupuesto->total }}</span></td>
                                 
                                    <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $presupuesto->nombre_metodo }}</span></td>
                                    <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $presupuesto->fecha }}</span></td>
                                    
                                    <td class="text-center"> 
                                        <div class="d-flex align-items-center gap-10 justify-content-center">
                                          
                                             <a href="{{ route('presupuestos.show', $presupuesto->id_presupuesto ) }}" 
                                                class="bg-info-focus bg-hover-info-200 text-info-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle 
                                                        d-flex justify-content-center align-items-center rounded-circle">
                                                      <iconify-icon icon="majesticons:eye-line" class="icon text-xl"></iconify-icon>
                                            </a>
                                             <a href="{{ route('facturapresupuesto', $presupuesto->id_presupuesto ) }}" 
                                                class="bg-warning-focus bg-hover-warning-200 text-warning-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">
                                                
                                                <iconify-icon icon="mdi:printer-outline" class="icon text-xl"></iconify-icon>
                                            </a>
                                            @if($presupuesto->estatus=='GENERADO')
                                                <a href="#!"
                                                    class="remove-item-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                    data-bs-toggle="modal" data-bs-target="#modal-eliminar"
                                                    data-id="{{ $presupuesto->id_presupuesto }}"
                                                    data-nombre="{{ $presupuesto->id_presupuesto }}">
                                                    <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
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
        // { targets: 4, visible: false }, // DNI (oculta)
        // { targets: 5, visible: false }, // CIUDAD (oculta)
      ],
      order: [[0,'asc']]
    });

    // Índices de columnas (según el thead de arriba)
    const COL_ID = 0;
    const COL_CREADO = 1;
    const COL_CLIENTE = 2;
    const COL_ALMACEN = 3;
    const COL_ESTATUS = 4;
    const COL_TOTAL = 5;       // oculta
    const COL_METODO = 6;       // oculta
    const COL_FECHA = 7;
    const COL_ACCION = 8;

    // Toggle del panel de filtros
    const btnFiltro = document.getElementById('btnFiltro');
    const panel = document.getElementById('panelFiltros');
    btnFiltro.addEventListener('click', () => {
      panel.classList.toggle('d-none');
    });

    // Inputs
    const iCli = document.getElementById('fcli');
    const iEst = document.getElementById('fest');
    const iMet = document.getElementById('fmet');
    const iMon = document.getElementById('fmon');

    // Aplicar filtros
    const aplicar = () => {
      dt.column(COL_CLIENTE).search(iCli.value || '');
      dt.column(COL_ESTATUS).search(iEst.value || '');
      dt.column(COL_METODO).search(iMet.value || '');
      dt.column(COL_TOTAL).search(iMon.value || '');



        // Estado: si es "TODO" o vacío => no filtrar (mostrar todos)
    if (!iEst || iEst.value === '' || iEst.value.toUpperCase() === 'TODOS') {
        dt.column(COL_ESTATUS).search('');
    }
    if (!iMet || iMet.value === '' || iMet.value.toUpperCase() === 'TODOS') {
        dt.column(COL_METODO).search('');
    }
    
      dt.draw();
    };

    // Limpiar filtros
    const limpiar = () => {
      iCli.value = '';
      iEst.value = 'TODOS';
      iMet.value = 'TODOS';
      iMon.value = '';
      dt.columns([COL_CLIENTE, COL_ESTATUS,COL_METODO,COL_TOTAL]).search('');
      dt.draw();
    };

    document.getElementById('btnAplicarFiltros').addEventListener('click', aplicar);
    document.getElementById('btnLimpiarFiltros').addEventListener('click', limpiar);

    // Aplicar al presionar Enter dentro de los inputs
    [iCli, iEst,iMet,iMon].forEach(inp => {
      inp.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') aplicar();
      });
    });


      // Filtrado inmediato al cambiar selects
  iEst?.addEventListener('change', aplicar);
  iMet?.addEventListener('change', aplicar);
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
        modal.find('.modal-body h5').text('Desea Anular el Presupuesto ' + nombre + ' ?')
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

    
  

  
