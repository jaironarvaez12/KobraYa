@extends('layouts.master')

@section('titulo', 'Historial de Cajas')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjValidacion')
@include('Pedidos.PedidosDestroy')
<div class="dashboard-main-body">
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
                        <label class="form-label mb-1">Cliente</label>
                        <input type="text" id="fcli" class="form-control form-control-sm radius-8" placeholder="Buscar por Cliente">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Monto</label>
                        <input type="text" id="fmonto" class="form-control form-control-sm radius-8" placeholder="Buscar por Monto">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Fecha</label>
                      
                         <input type="date" name="ffecha" min="" id="ffecha"class="form-control form-control-sm radius-8">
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
                        <th>Id Venta</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th>Monto</th>
                        {{-- <th>Accion</th> --}}
                    </tr>
                </thead>
                <tbody>
                  @if($ventas!=null)
                            @foreach ($ventas as $venta)
                       <tr data-url="{{ route('pedidos.show', $venta->id_venta ) }}">
                                 <td>{{ $venta->id_venta }}</td>
                                <td>{{ $venta->nombre_cliente }}</td>
                                <td>{{ date('d-m-Y h:i A', strtotime( $venta->fecha_creacion)) }}</td>
                                <td>{{ $venta->total }}</td>
                                {{-- <td class="text-center"> 
                                        <div class="d-flex align-items-center gap-10 justify-content-center">
                                          
                                          
                                            <a href="{{ route('pedidos.show',$venta->id_venta) }}" 
                                              class="bg-info-focus bg-hover-info-200 text-info-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">
                                              <iconify-icon icon="majesticons:eye-line" class="icon text-xl"></iconify-icon>
                                            </a>
                                    
                                            
                                            
                                        </div>
                                    </td> --}}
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
    
        
        { targets: 2, className: 'text-start' }, // Fecha alineada a la izquierda


     
      ],
      order: [[1, 'asc']]
    });

    // Índices de columnas
    const COL_ID          = 0;
    const COL_CLIENTE     = 1;
    const COL_FECHA       = 2;
    const COL_TOTAL       = 3;

    // Toggle del panel de filtros
    const btnFiltro = document.getElementById('btnFiltro');
    const panel     = document.getElementById('panelFiltros');

    if (btnFiltro && panel) {
      btnFiltro.addEventListener('click', () => {
        panel.classList.toggle('d-none');
      });
    }

    // Inputs filtros
    const iCliente  = document.getElementById('fcli');
    const iFecha  = document.getElementById('ffecha');

    const iMonto  = document.getElementById('fmonto');

    const aplicar = () => {
      dt.column(COL_CLIENTE).search(iCliente?.value?.trim()  || '');
      dt.column(COL_FECHA).search(iFecha?.value?.trim()   || '');
      dt.column(COL_TOTAL).search(iMonto?.value?.trim()    || '');

      // if (!iCliente || iFecha.value.trim() === '' || iMonto.value.trim().toUpperCase() === 'TODOS') {
      //   dt.column(COL_ESTADO).search('');
      // }

      // if (!iEstP || iEstP.value.trim() === '' || iEstP.value.trim().toUpperCase() === 'TODOS') {
      //   dt.column(COL_ESTADOPAGO).search('');
      // }

      dt.draw();
    };

    const limpiar = () => {
      if (iCliente)  iCliente.value  = '';
      if (iFecha)  iFecha.value  = '';
      if (iMonto) iMonto.value = '';
    

      dt.columns([COL_CLIENTE, COL_FECHA, COL_TOTAL]).search('');
      dt.draw();
    };

    const btnAplicar = document.getElementById('btnAplicarFiltros');
    const btnLimpiar = document.getElementById('btnLimpiarFiltros');

    if (btnAplicar) btnAplicar.addEventListener('click', aplicar);
    if (btnLimpiar) btnLimpiar.addEventListener('click', limpiar);

    [iCliente, iFecha, iMonto].forEach(inp => {
      if (!inp) return;
      inp.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') aplicar();
      });
    });

    // iEst?.addEventListener('change', aplicar);
    // iEstP?.addEventListener('change', aplicar);


   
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

    
  

  
