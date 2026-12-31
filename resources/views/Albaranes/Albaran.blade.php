@extends('layouts.master')

@section('titulo', 'Inicio')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
@include('Albaranes.AlbaranDestroy')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Lista de Albaranes</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      {{-- <a href="{!! route('albaranes.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Albaranes
      </a> --}}
    </li>
    <li>-</li>
    <li class="fw-medium">Lista de Albaranes</li>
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
                      {{-- BOTÓN GENERAR FACTURA (se muestra solo si hay seleccionados) --}}
                    <button id="btnGenerarFactura"
                        class="btn btn-warning text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2 d-none">
                        <iconify-icon icon="mdi:file-document-outline" class="icon text-xl line-height-1"></iconify-icon>
                        Generar factura
                    </button>

                    {{-- <div style="width: auto;">
                        <a href="{!! route('albaranes.create') !!}" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"> 
                            <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                            Nuevo
                        </a>
                    </div> --}}
                </div>
            </div>
               <div id="panelFiltros" class="card mb-3 d-none">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                    
                   <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Estatus</label>
                        <select id="fest" class="form-select form-select-sm radius-8">
                            <option value="TODOS">TODOS</option>
                            <option value="RECIBIDO">RECIBIDO</option>
                            <option value="PROCESADO">PROCESADO</option>
                            <option value="ANULADO">ANULADO</option>
                     
                        </select>
                    </div>
                 
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Almacen</label>
                        <input type="text" id="falm" class="form-control form-control-sm radius-8" placeholder="Buscar por Almacen">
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
                       <th scope="col" class="text-center" style="width:40px;">
                            <div class="form-check mb-0 d-flex justify-content-center">
                                <input class="form-check-input" type="checkbox" id="select-all">
                            </div>
                          </th>
                        <th scope="col">Id</th>
                          <th scope="col">Id Compra</th>
                           <th scope="col" >Id Proveedor</th>
                           <th scope="col">Nombre Proveedor</th>
                          <th scope="col">Almacen</th>
                          <th scope="col">Estatus</th>
                         
                          <th scope="col">Fecha</th>
                      
                          <th scope="col" class="text-center">Accion</th>
                    </tr>
                </thead>
                <tbody>
                         @if($albaranes!=null)
                            @foreach ($albaranes as $albaran)
                                 <tr data-url="{{ route('albaranes.show', $albaran->id_albaran ) }}">
                                   <td class="text-center">
                                        <div class="form-check mb-0 d-flex justify-content-center">
                                            @if($albaran->estatus!= 'FACTURADO' && $albaran->estatus != 'ANULADO' && $albaran->estatus != 'RECIBIDO Y FACTURADO')
                                                {{-- Checkbox seleccionable --}}
                                               <input class="form-check-input row-check" type="checkbox"
                                                  value="{{  $albaran->id_albaran  }}"
                                                  data-idproveedor="{{ $albaran->id_proveedor }}">
                                            @else
                                                
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    disabled>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $albaran->id_albaran }}</td>
                                    <td>  
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <span class="text-md mb-0 fw-normal text-secondary-light">{{ $albaran->id_pedido }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td >{{ $albaran->id_proveedor }}</td>
                                    <td >{{ $albaran->nombre_proveedor }}</td>
                                    <td>  
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <span class="text-md mb-0 fw-normal text-secondary-light">{{ $albaran->nombre_almacen }}</span>
                                            </div>
                                        </div>
                                    </td>
                                   
                                  
                                    <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ strtoupper($albaran->estatus) }}</span></td>
                                    <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ date('d-m-Y g:i:s A', strtotime($albaran->fecha_creacion))}}</span></td>
                                    
                                    <td class="text-center"> 
                                        <div class="d-flex align-items-center gap-10 justify-content-center">
                                          
                                             <a href="{{ route('albaranes.show', $albaran->id_albaran ) }}" 
                                                class="bg-info-focus bg-hover-info-200 text-info-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle 
                                                        d-flex justify-content-center align-items-center rounded-circle">
                                                      <iconify-icon icon="majesticons:eye-line" class="icon text-xl"></iconify-icon>
                                            </a>
                                         
                                            @if( $albaran->estatus=='RECIBIDO')
                                            
                                                <a href="#!"
                                                    class="remove-item-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                    data-bs-toggle="modal" data-bs-target="#modal-eliminar"
                                                    data-id="{{ $albaran->id_albaran }}"
                                                    data-nombre="{{ $albaran->id_albaran }}">
                                                    <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                                </a>
                                         

                                            @endif
                                             @if($albaran->estatus == 'FACTURADO' || $albaran->estatus == 'RECIBIDO Y FACTURADO')
                                                <a href="{{ route('verfacturacompralistado', $albaran->id_pedido ) }}" 
                                                  class="bg-success-focus bg-hover-success-200 text-success-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle 
                                                        d-flex justify-content-center align-items-center rounded-circle">
                                                      <iconify-icon icon="mdi:file-document-outline" class="icon text-xl"></iconify-icon>
                                                </a>
                                            @else
                                               <a href="{{ route('crearfacturacompra', $albaran->id_pedido ) }}" 
                                                  class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle 
                                                        d-flex justify-content-center align-items-center rounded-circle">
                                                      <iconify-icon icon="mdi:file-document-outline" class="icon text-xl"></iconify-icon>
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
      { targets: -1, orderable: false, searchable: false }, // Acción
      { targets: 3, visible: false } // ID PROVEEDOR (oculta)
    ],
    order: [[0,'asc']]
  });

  // Índices de columnas
  const COL_CHECKBOX     = 0;
  const COL_ID           = 1;
  const COL_COMPRA       = 2;
  const COL_ID_PROVEEDOR = 3;
  const COL_PROVEEDOR    = 4;
  const COL_ALMACEN      = 5;
  const COL_ESTATUS      = 6;
  const COL_FECHA        = 7;
  const COL_ACCION       = 8;

  // ====== FILTROS ======
  const btnFiltro = document.getElementById('btnFiltro');
  const panel     = document.getElementById('panelFiltros');
  btnFiltro.addEventListener('click', () => {
    panel.classList.toggle('d-none');
  });

  const iEst = document.getElementById('fest');
  const iAlm = document.getElementById('falm');

  const aplicar = () => {
    dt.column(COL_ESTATUS).search(iEst.value || '');
    dt.column(COL_ALMACEN).search(iAlm.value || '');

    if (!iEst || iEst.value === '' || iEst.value.toUpperCase() === 'TODOS') {
      dt.column(COL_ESTATUS).search('');
    }

    dt.draw();
  };

  const limpiar = () => {
    iEst.value = 'TODOS';
    iAlm.value = '';
    dt.columns([COL_ESTATUS, COL_ALMACEN]).search('');
    dt.draw();
  };

  document.getElementById('btnAplicarFiltros').addEventListener('click', aplicar);
  document.getElementById('btnLimpiarFiltros').addEventListener('click', limpiar);

  [iAlm, iEst].forEach(inp => {
    inp.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') aplicar();
    });
  });

  iEst?.addEventListener('change', aplicar);


  // ================== CHECKBOXES + GENERAR FACTURA ==================
  const table      = document.getElementById('dataTable');
  const selectAll  = document.getElementById('select-all');
  const btnGenerar = document.getElementById('btnGenerarFactura');

  const generarFacturaUrl = "{{ route('facturascrearlotealbaran') }}";

  // IDs seleccionados en TODAS las páginas
  const selectedIds = new Set();

  // Para bloquear selección a UN SOLO PROVEEDOR
  let selectedProveedorId = null; // se llenará con data-idproveedor

  const actualizarBoton = () => {
    if (!btnGenerar) return;
    btnGenerar.classList.toggle('d-none', selectedIds.size === 0);
  };

  // Cuando DataTables redibuja (cambio de página, filtro, etc.)
  dt.on('draw', () => {
    if (!table) return;

    // Reaplicar checks visibles según selectedIds
    table.querySelectorAll('.row-check').forEach(ch => {
      ch.checked = selectedIds.has(ch.value);
    });

    // Actualizar estado del "select all" en la página actual
    if (selectAll) {
      const visibles = table.querySelectorAll('.row-check:not(:disabled)');
      const marcados = table.querySelectorAll('.row-check:not(:disabled):checked');
      selectAll.checked = visibles.length > 0 && visibles.length === marcados.length;
    }

    actualizarBoton();
  });

  // SELECT ALL respetando proveedor y manteniendo selección global
  if (selectAll && table) {
    selectAll.addEventListener('change', (e) => {
      const checked = e.target.checked;

      if (!checked) {
        // Desmarcar todos los visibles y quitarlos del Set
        table.querySelectorAll('.row-check:not(:disabled)').forEach(ch => {
          ch.checked = false;
          selectedIds.delete(ch.value);
        });

        // Si ya no queda nada en ninguna página, liberamos proveedor
        if (selectedIds.size === 0) {
          selectedProveedorId = null;
        }

        actualizarBoton();
        return;
      }

      // checked = true
      // Si no hay proveedor base, tomamos el del primer checkbox visible
      if (!selectedProveedorId) {
        const first = table.querySelector('.row-check:not(:disabled)');
        if (!first) return;
        selectedProveedorId = first.dataset.idproveedor;
      }

      let huboBloqueos = false;

      table.querySelectorAll('.row-check:not(:disabled)').forEach(ch => {
        const provId = ch.dataset.idproveedor;

        if (provId === selectedProveedorId) {
          ch.checked = true;
          selectedIds.add(ch.value);
        } else {
          ch.checked = false;
          selectedIds.delete(ch.value);
          huboBloqueos = true;
        }
      });

      if (huboBloqueos) {
        alert('Solo puedes seleccionar pedidos del mismo proveedor.');
      }

      actualizarBoton();
    });
  }

  // Checkbox por fila (una sola fila marcada / desmarcada)
  if (table) {
    table.addEventListener('change', (e) => {
      const target = e.target;
      if (!target.classList.contains('row-check')) return;

      const id          = target.value;
      const proveedorId = target.dataset.idproveedor;

      if (target.checked) {
        // Intentan marcar
        if (!selectedProveedorId) {
          // Primer seleccionado: fijamos proveedor base
          selectedProveedorId = proveedorId;
        } else if (proveedorId !== selectedProveedorId) {
          // Diferente proveedor -> no permitimos
          target.checked = false;
          alert('Solo puedes seleccionar pedidos del mismo proveedor.');
          actualizarBoton();
          return;
        }

        selectedIds.add(id);
      } else {
        // Desmarcar
        selectedIds.delete(id);

        // Si ya no queda nada seleccionado en ninguna página, liberamos proveedor
        if (selectedIds.size === 0) {
          selectedProveedorId = null;
        }
      }

      // Actualizar estado del "select all" en página actual
      if (selectAll) {
        const total    = table.querySelectorAll('.row-check:not(:disabled)').length;
        const marcados = table.querySelectorAll('.row-check:not(:disabled):checked').length;
        selectAll.checked = total > 0 && total === marcados.length;
      }

      actualizarBoton();
    });
  }

  // Botón GENERAR FACTURA usando TODOS los seleccionados (todas las páginas)
  if (btnGenerar) {
    btnGenerar.addEventListener('click', () => {
      if (!selectedIds.size) return;

      const params = new URLSearchParams();
      [...selectedIds].forEach(id => params.append('pedidos[]', id));

      window.location.href = generarFacturaUrl + '?' + params.toString();
    });
  }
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
        modal.find('.modal-body h5').text('Desea Anular el Albaran ' + nombre + ' ?')
    })
</script>
<script>
      // Hacer que las filas sean clickeables para editar, pero evitar conflicto 
    // con botones, enlaces, inputs (checkbox), etc.
    $('#dataTable tbody').on('click', 'tr', function(event) {
        const $target = $(event.target);

        // Si el clic fue en un enlace, botón, input, label, etc., NO redirigir
        if ($target.closest('a, button, input, label, .form-check-input, .row-check').length > 0) {
            return; // salimos sin hacer nada
        }

        // Si no, redirigimos a la URL de edición
        window.location.href = $(this).data('url');
    });
</script>
@endsection

    
  

  
