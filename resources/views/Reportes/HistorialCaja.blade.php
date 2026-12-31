@extends('layouts.master')

@section('titulo', 'Historial de Cajas')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjValidacion')
@include('Pedidos.PedidosDestroy')
<div class="dashboard-main-body">
    <div class="text-end mb-3"><a href="{{ route('cierres-caja.index') }}" class="btn btn-outline-primary">Revisar cierres y diferencias</a></div>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Lista de Movimientos</h6>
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


        <div class="card basic-data-table">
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
                        <label class="form-label mb-1">Vendedor</label>
                        <input type="text" id="fDni" class="form-control form-control-sm radius-8" placeholder="Buscar por Vendedor">
                    </div>
                   <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Estatus</label>
                        <select id="estatus" class="form-select form-select-sm radius-8">
                            <option value="TODOS">TODOS</option>
                            <option value="ABIERTA">ABIERTA</option>
                            <option value="CERRADA">CERRADA</option>
                     
                        </select>
                    </div>
                     <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Fecha Apertura</label>
                      
                         <input type="datetime-local" name="fecha" id="fecha" class="form-control form-control-sm radius-8">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Fecha Cierre</label>
                      
                         <input type="datetime-local" name="fechacierre" min="" id="fechacierre"class="form-control form-control-sm radius-8">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Monto</label>
                        <input type="number" id="monto" class="form-control form-control-sm radius-8" placeholder="Buscar por Monto">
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
                    
                        <th scope="col">id_historial</th>
                        <th scope="col">Id Caja</th>
                     
                        <th scope="col">Vendedor</th>
                        <th scope="col">Fecha Apertura</th>
                        <th scope="col">Fecha Cierre</th>
                        <th scope="col">Estatus</th>
                        <th scope="col">Total</th>
                       
                    
                        <th scope="col" class="text-center">Accion</th>
                    </tr>
                </thead>
                <tbody>
                  @if($historial!=null)
                      @foreach ($historial as $pedido)
                             <tr data-url="{{ route('reporteshistorialcajadetalle', $pedido->id_historial_caja) }}">
                               
                                <td>{{ $pedido->id_historial_caja }}</td>
                                <td>{{ $pedido->id_caja }}</td>
                            
                                <td>{{ $pedido->name }}</td>
                                <td>{{ date('d-m-Y h:i A', strtotime( $pedido->fecha_creacion)) }}</td>
                                <td>
                                  @if($pedido->estatus=='CERRADA')
                                      {{ date('d-m-Y h:i A', strtotime($pedido->updated_at)) }}
                                  @else
                                    SIN CERRAR
                                  @endif
                                 

                                </td>
                                <td>{{ $pedido->estatus }}</td>
                                <td >{{ $pedido->total }}</td>
                               

                                <td class="text-center"> 
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                       
                                        <a href="{{ route('reporteshistorialcajadetalle', $pedido->id_historial_caja ) }}" 
                                            class="bg-info-focus bg-hover-info-200 text-info-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">
                                            <iconify-icon icon="majesticons:eye-line" class="icon text-xl"></iconify-icon>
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
    </div>

@endsection

@section('scripts')


<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>


<script>
  document.addEventListener('DOMContentLoaded', () => {
    const dt = new DataTable('#dataTable', {
      columnDefs: [
        { targets: -1, orderable: false, searchable: false }, // Acción
        { targets: 3, className: 'text-start' }, // Fecha Apertura
        { targets: 4, className: 'text-start' }, // Fecha Cierre
        { targets: 6, className: 'text-end' },   // Total derecha
      ],
      order: [[0, 'desc']]
    });

    // Índices de columnas
    const COL_ID        = 0;
    const COL_CAJA      = 1;
    const COL_VENDEDOR  = 2;
    const COL_FECHA_A   = 3;
    const COL_FECHA_C   = 4;
    const COL_ESTATUS   = 5;
    const COL_TOTAL     = 6;
    const COL_ACCION    = 7;

    // Toggle panel filtros
    const btnFiltro = document.getElementById('btnFiltro');
    const panel     = document.getElementById('panelFiltros');

    if (btnFiltro && panel) {
      btnFiltro.addEventListener('click', () => {
        panel.classList.toggle('d-none');
      });
    }

    // Inputs filtros
    const vendedor    = document.getElementById('fDni');
    const fecha       = document.getElementById('fecha');       // apertura
    const fechacierre = document.getElementById('fechacierre'); // cierre
    const estatus     = document.getElementById('estatus');
    const monto       = document.getElementById('monto');

    // 👉 SOLO FECHA: de "2025-12-11" o "2025-12-11T22:57" a "11-12-2025"
    const formatearFechaFiltro = (valor) => {
      if (!valor) return '';

      const [datePart] = valor.split('T'); // "2025-12-11"
      if (!datePart) return '';

      const [year, month, day] = datePart.split('-'); // ["2025","12","11"]
      return `${day}-${month}-${year}`;               // "11-12-2025"
    };

    const aplicar = () => {
      const api = dt; // por claridad

      // --- VENDEDOR ---
      const vendedorTxt = (vendedor?.value || '').trim();
      api.column(COL_VENDEDOR).search(vendedorTxt, false, false, true);

      // --- FECHA APERTURA ---
      const fechaFormato = formatearFechaFiltro((fecha?.value || '').trim());
      api.column(COL_FECHA_A).search(fechaFormato, false, false, true);

      // --- FECHA CIERRE ---
      const fechaCierreFormato = formatearFechaFiltro((fechacierre?.value || '').trim());
      api.column(COL_FECHA_C).search(fechaCierreFormato, false, false, true);

      // --- ESTATUS ---
      const estatusVal = estatus?.value || '';
      // "TODOS" => no filtrar
      api.column(COL_ESTATUS).search(
        estatusVal === 'TODOS' ? '' : estatusVal,
        false,
        false,
        true
      );

      // --- MONTO ---
      const montoVal = (monto?.value || '').trim();
      api.column(COL_TOTAL).search(montoVal, false, false, true);

      api.draw();
    };

    const limpiar = () => {
      if (vendedor)    vendedor.value    = '';
      if (fecha)       fecha.value       = '';
      if (fechacierre) fechacierre.value = '';
      if (estatus)     estatus.value     = 'TODOS';
      if (monto)       monto.value       = '';

      dt.columns([COL_VENDEDOR, COL_FECHA_A, COL_FECHA_C, COL_ESTATUS, COL_TOTAL]).search('');
      dt.draw();
    };

    const btnAplicar = document.getElementById('btnAplicarFiltros');
    const btnLimpiar = document.getElementById('btnLimpiarFiltros');

    if (btnAplicar) btnAplicar.addEventListener('click', (e) => {
      e.preventDefault(); // por si está dentro de un <form>
      aplicar();
    });

    if (btnLimpiar) btnLimpiar.addEventListener('click', (e) => {
      e.preventDefault();
      limpiar();
    });

    [vendedor, fecha, fechacierre, estatus, monto].forEach(inp => {
      if (!inp) return;
      inp.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          aplicar();
        }
      });
    });

    estatus?.addEventListener('change', aplicar);
  });
</script>


<script>
  $('#modal-eliminar').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget) // Button que llama al modal
    var id     = button.data('id')      // Extrae data-id
    var nombre = button.data('nombre')  // Extrae data-nombre

    var action = $('#formdelete').attr('data-action').slice(0, -1); // quita el '0'
    action += id; // agrega el id real

    $('#formdelete').attr('action', action); // setea la ruta final

    var modal = $(this)
    modal.find('.modal-body h5').text('Desea Anular el Pedido ' + nombre + ' ?')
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

    
  

  
