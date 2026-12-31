@extends('layouts.master')

@section('titulo', 'Historial Articulo')


@section('contenido')

@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Historial Articulos</h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="{!! route('articulos.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Articulos
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Historial del Articulo</li>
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
                      <a href="{!! route('imprimirmovimientos',$articulos[0]->id_articulo) !!}" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"> 
                            <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                            Imprimir
                        </a>
                 
                </div>
          </div>
          <div id="panelFiltros" class="card mb-3 d-none">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                   
                   <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Origen</label>
                        <select id="origen" class="form-select form-select-sm radius-8">
                          <option value="CARGA DE STOCK">CARGA DE STOCK</option>
                          <option value="VENTA">VENTA</option>
                          <option value="COMPRA">COMPRA</option>
                          <option value="FACTURA">FACTURA</option>
                      
                        </select>
                    </div>
                      <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Fecha</label>
                       
                         <input type="date" name="fecha" min="" id="fecha"class="form-control form-control-sm radius-8">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Stock Entrada</label>
                        <input type="number" id="entrada" class="form-control form-control-sm radius-8" placeholder="Buscar por Stock de Entrada">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1">Stock Salida</label>
                        <input type="number" id="salida" class="form-control form-control-sm radius-8" placeholder="Buscar por Stock de Salida">
                    </div>
                 
                    <div class="col-12 d-flex gap-2 mt-4">
                        <button id="btnAplicarFiltros" class="btn btn-primary btn-sm">Aplicar</button>
                        <button id="btnLimpiarFiltros" class="btn btn-light btn-sm">Limpiar</button>
                    </div>
                    </div>
                </div>
            </div>

            <!-- Columna derecha -->
        
             
                    <div class="card-body">
                    
                    
                       <div class="row">
                          
                        <div class="table-responsive scroll-sm">
                            <table class="table bordered-table mb-0" id="dataTable" data-page-length='10'>
                                <thead>
                                    <th scope="col">Id Movimiento</th>
                                    <th scope="col">Nombre Articulo</th>
                                    <th scope="col">Origen</th>
                                    <th scope="col">Fecha</th>
                                    <th scope="col">Stock Entrada</th>
                                    <th scope="col">Stock Salida</th>
                                    <th scope="col">prueba</th>
                                  
                                </thead>
                                <tbody>
                                   
                                    @if($articulos != null)
                                        @foreach($articulos as $articulo)
                                       
                                            <tr>
                                                
                                                <td id='id_movimiento'>{{$articulo->id_movimiento}}</td>
                                                <td id='nombre_articulo'>{{$articulo->nombre_articulo}}</td>

                                                <td id='origen' >
                                                    @if($articulo->tipo=='ART')
                                                        CARGA DE STOCK
                                                    @elseif($articulo->tipo=='VENT')
                                                        VENTA
                                                    @elseif($articulo->tipo=='COMP')
                                                        COMPRA
                                                    @elseif($articulo->tipo=='FACT')
                                                        FACTURA
                                                  
                                                    @endif
                                                 
                                                </td>
                                                <td id='fecha'>{{ date('d-m-Y h:i A', strtotime($articulo->fecha)) }} </td>
                                                <td id='stock_entrada' >{{$articulo->entrada}}</td>
                                                <td id='stock_salida' >{{$articulo->salida}}</td>
                                                <td>ee</td>
                                    
                                            
                                               
                                            </tr>
                                        @endforeach
                                    @endif
                                  
                                </tbody>
                            </table>
                         </div>


                    </div>
                </div>
  
        


           <input type="hidden" name="datos_articulos" id="datos_articulos">
        <!-- Botones -->
        <div class="d-flex align-items-center justify-content-center gap-3 mt-3">

            
            <button type="button"
                    onclick="window.location.href='{{ route('articulos.edit', $articulos[0]->id_articulo) }}'"
                    class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-56 py-11 radius-8">
                Atras
            </button>
           
        </div>
    </form>

</div>


@endsection


@section('scripts')

<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // Índices según tu thead
  const COL_ID      = 0;
  const COL_NOMBRE  = 1;
  const COL_ORIGEN  = 2;
  const COL_FECHA   = 3;
  const COL_ENTRADA = 4;
  const COL_SALIDA  = 5;

  let filtroFecha = ''; // valor del <input type="date">

  // 🔹 Filtro personalizado para FECHA (24-10-2025 04:51 PM)
  if (window.DataTable && DataTable.ext && DataTable.ext.search) {
    DataTable.ext.search.push(function (settings, data, dataIndex) {
      // Solo aplicar a la tabla con id="dataTable"
      if (settings.nTable.id !== 'dataTable') return true;

      // Si no hay fecha seleccionada, no filtramos por fecha
      if (!filtroFecha) return true;

      const celda = data[COL_FECHA] || '';       // ej: "24-10-2025 04:51 PM"
      const soloFecha = celda.split(' ')[0];     // "24-10-2025"
      const partes = soloFecha.split('-');       // ["24","10","2025"]

      if (partes.length !== 3) return true;

      const dia  = partes[0].padStart(2, '0');
      const mes  = partes[1].padStart(2, '0');
      const anio = partes[2];

      const fechaNormalizada = `${anio}-${mes}-${dia}`; // "2025-10-24"

      // Comparamos contra el <input type="date"> (yyyy-mm-dd)
      return fechaNormalizada === filtroFecha;
    });
  }

  // 🔹 Inicializa DataTable
  const dt = new DataTable('#dataTable', {
    order: [[COL_FECHA, 'asc']],
    pageLength: 10,
    columnDefs: [
      { targets: COL_FECHA, className: 'text-start' }
      // IMPORTANTE: no ponemos searchable:false en la última columna
    ]
  });

  // 🔹 Toggle del panel de filtros (opcional)
  const btnFiltro = document.getElementById('btnFiltro');
  const panel     = document.getElementById('panelFiltros');

  if (btnFiltro && panel) {
    btnFiltro.addEventListener('click', () => {
      panel.classList.toggle('d-none');
    });
  }

  // 🔹 Inputs de filtros (los de tu formulario)
  const origen  = document.getElementById('origen');   // select o input
  const fecha   = document.getElementById('fecha');    // <input type="date">
  const entrada = document.getElementById('entrada');  // input texto/numero
  const salida  = document.getElementById('salida');   // input texto/numero

  // 🔹 Aplicar filtros
  const aplicar = () => {
    // Fecha para el filtro personalizado
    filtroFecha = fecha?.value || '';

    // Origen (texto completo)
    dt.column(COL_ORIGEN).search(origen?.value || '');

    // Stock entrada y salida
    dt.column(COL_ENTRADA).search(entrada?.value || '');
    dt.column(COL_SALIDA).search(salida?.value || '');

    dt.draw();
  };

  // 🔹 Limpiar filtros
  const limpiar = () => {
    if (origen)  origen.value  = 'CARGA DE STOCK'; // o 'TODOS', según tu lógica
    if (fecha)   fecha.value   = '';
    if (entrada) entrada.value = '';
    if (salida)  salida.value  = '';

    filtroFecha = '';

    // Limpia búsquedas de columnas (FECHA va por ext.search)
    dt.columns([COL_ORIGEN, COL_ENTRADA, COL_SALIDA]).search('');

    dt.draw();
  };

  // 🔹 Botones
  document.getElementById('btnAplicarFiltros')?.addEventListener('click', aplicar);
  document.getElementById('btnLimpiarFiltros')?.addEventListener('click', limpiar);

  // 🔹 Enter en cualquier input aplica filtros
  [origen, fecha, entrada, salida].forEach(inp => {
    if (!inp) return;
    inp.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') aplicar();
    });
  });

  // 🔹 Cambio de origen aplica directo
  origen?.addEventListener('change', aplicar);
});
</script>
@endsection


    
  