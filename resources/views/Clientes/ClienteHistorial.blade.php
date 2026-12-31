@extends('layouts.master')

@section('titulo', 'Historial Cliente')

@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Historial Cliente</h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{!! route('clientes.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Clientes
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Historial del Cliente</li>
        </ul>
    </div>
  <div class="card basic-data-table">
    <div class="row">
        <!-- Columna única -->
        <div class="col-md-12">
            
            <div class="card h-100 p-0 radius-12">
                <div class="card-body">
              <form method="GET" action="">
                <div class="d-flex justify-content-end gap-2">
                    <button id="btnFiltro" type="button"
                    class="btn btn-outline-secondary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="mdi:filter-outline" class="icon text-xl line-height-1"></iconify-icon>
                    Filtro
                    </button>
                   
               
                    <input type="submit" value="Imprimir" name="pdf" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2" OnClick="">
                    

                  
                </div>
                <br>
                <div id="panelFiltros" class="card mb-3 d-none">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Tipo</label>
                        <select id="tipo" name="tipo" class="form-select form-select-sm radius-8">
                            <option value="TODOS">TODOS</option>
                            <option value="FACTURA">FACTURA</option>
                            <option value="PRESUPUESTO">PRESUPUESTO</option>
                            <option value="VENTA">VENTA</option>
                            
                     
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Total</label>
                        <input type="text" id="total" name="total" class="form-control form-control-sm radius-8" placeholder="Buscar por Total">
                    </div>
                  
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Fecha</label>
                      
                         <input type="date" name="fecha" min="" id="fecha"class="form-control form-control-sm radius-8">
                    </div>
                 
                   
                    
                    <div class="col-12 d-flex gap-2 mt-4">
                        <button id="btnAplicarFiltros" type="button" class="btn btn-primary btn-sm">Aplicar</button>
                        <button id="btnLimpiarFiltros" type="button" class="btn btn-light btn-sm">Limpiar</button>
                    </div>
                    </div>
                </div>
                </div>
                </form>
                <br>
                
        
                    

                    <div class="row">
                        <div class="table-responsive scroll-sm">
                            <table class="table bordered-table mb-0" id="dataTable" data-page-length='10'>
                                <thead>
                                    <tr>
                                        {{-- <th>Id Origen</th> --}}
                                        <th>Tipo</th>
                                        <th>Código</th>
                                        <th>Total</th>
                                        <th>Fecha</th>
                                        <th>Estatus</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if($historial != null && count($historial) > 0)
                                        @foreach($historial as $item)
                                            <tr>
                                                {{-- <td id="id_movimiento">{{ $item->id_movimiento }}</td> --}}
                                                <td id="tipo">
                                                    @if($item->tipo == 'VENTA')
                                                        VENTA
                                                    @elseif($item->tipo == 'PRESUPUESTO')
                                                        PRESUPUESTO
                                                    @elseif($item->tipo == 'FACTURA')
                                                        FACTURA
                                                    @else
                                                        {{ $item->tipo }}
                                                    @endif
                                                </td>
                                                <td id="codigo">{{ $item->codigo }}</td>
                                                <td id="total">{{ $item->total }}</td>
                                                <td id="fecha">
                                                    {{ date('d-m-Y h:i A', strtotime( $item->fecha)) }}
                                                </td>
                                                <td id="estatus">{{ $item->estatus }}</td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="5" class="text-center">No hay movimientos para este cliente.</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div> <!-- /.table-responsive -->
                    </div> <!-- /.row -->

                </div> <!-- /.card-body -->
            </div> <!-- /.card -->
        </div> <!-- /.col -->
    </div> <!-- /.row -->
    </div> <!-- /.row -->

    <!-- Botones -->
    <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
        <button type="button"
                onclick="window.location.href='{{ route('clientes.index') }}'"
                class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-56 py-11 radius-8">
            Atrás
        </button>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    // Índices de columnas (según el thead de arriba)
    const COL_TIPO = 0;
    const COL_CODIGO = 1;
    const COL_TOTAL = 2;
    const COL_FECHA = 3;
    const COL_ESTATUS = 4;

    let filtroFecha = ''; // guardará el valor del input date

    // Filtro personalizado para FECHA
    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
      // Asegurarnos de que solo aplique a esta tabla
      if (settings.nTable.id !== 'dataTable') return true;

      // Si no hay fecha de filtro, no filtramos por fecha
      if (!filtroFecha) return true;

      const celda = data[COL_FECHA] || '';           // ej: "05-12-2025 01:32 PM"
      const soloFecha = celda.split(' ')[0];         // "05-12-2025"
      const partes = soloFecha.split('-');           // ["05","12","2025"]

      if (partes.length !== 3) return true;          // por si algo viene raro

      const dia  = partes[0].padStart(2, '0');
      const mes  = partes[1].padStart(2, '0');
      const anio = partes[2];

      const fechaNormalizada = `${anio}-${mes}-${dia}`; // "2025-12-05"

      // Comparamos con el valor del input date
      return fechaNormalizada === filtroFecha;
    });

    // Inicializa DataTable y guarda referencia
    const dt = new DataTable('#dataTable', {
      columnDefs: [
        { targets: -1, orderable: false, searchable: false }, // Accion
      ],
      order: [[COL_FECHA, 'asc']]
    });

    // Toggle del panel de filtros
    const btnFiltro = document.getElementById('btnFiltro');
    const panel = document.getElementById('panelFiltros');
    btnFiltro.addEventListener('click', () => {
      panel.classList.toggle('d-none');
    });

    // Inputs
    const tipo  = document.getElementById('tipo');
    const total = document.getElementById('total');
    const fecha = document.getElementById('fecha');

    // Aplicar filtros
    const aplicar = () => {
      // Guardamos la fecha del input para el filtro personalizado
      filtroFecha = fecha.value || '';

      // Tipo
      if (!tipo || tipo.value.trim() === '' || tipo.value.trim().toUpperCase() === 'TODOS') {
        dt.column(COL_TIPO).search('');
      } else {
        dt.column(COL_TIPO).search(tipo.value);
      }

      // Total
      dt.column(COL_TOTAL).search(total.value || '');

      // El filtro de fecha se aplica vía ext.search, solo redibujamos
      dt.draw();
    };

    // Limpiar filtros
    const limpiar = () => {
      tipo.value  = 'TODOS';
      total.value = '';
      fecha.value = '';
      filtroFecha = '';

      dt.columns([COL_TIPO, COL_TOTAL]).search('');
      dt.draw();
    };

    document.getElementById('btnAplicarFiltros').addEventListener('click', aplicar);
    document.getElementById('btnLimpiarFiltros').addEventListener('click', limpiar);
    tipo?.addEventListener('change', aplicar);

    // Aplicar al presionar Enter dentro de los inputs
    [tipo, total, fecha].forEach(inp => {
      inp.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') aplicar();
      });
    });
  });
</script>
@endsection