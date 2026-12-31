@extends('layouts.master')

@section('titulo', 'Ventas')


@section('contenido')
<link rel="stylesheet" href="{{ asset('assets/css/ventas-listado.css') }}?v={{ filemtime(public_path('assets/css/ventas-listado.css')) }}">
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjValidacion')
@include('Pedidos.PedidosDestroy')
@php
    $estadosFacturados = ['FACTURADO', 'FACTURADO Y EN PROCESO', 'EN PROCESO Y FACTURADO'];
    $estadosVenta = ['CERRADO' => 'Cerrada', 'EN PROCESO' => 'En proceso', 'FACTURADO' => 'Facturada', 'EN PROCESO Y FACTURADO' => 'Facturada en proceso', 'ANULADO' => 'Anulada'];
    $estadosPago = ['PAGADO' => 'Pagada', 'PARCIAL' => 'Pago parcial', 'NO PAGADO' => 'Pendiente de pago'];
@endphp
<div class="dashboard-main-body rocco-operation rocco-sales-page">
    <x-operacion-encabezado area="Operación" titulo="Ventas" descripcion="Consulta tus ventas, sus facturas y las salidas de inventario registradas.">
        <a class="btn btn-primary" href="{{ route('punto.index') }}">Ir al punto de venta</a>
    </x-operacion-encabezado>


        <div class="card basic-data-table rocco-operation-list">
           <div class="card-header text-end">
               <div class="d-flex justify-content-end gap-2">

                 <button id="btnFiltro" type="button" aria-controls="panelFiltros" aria-expanded="false"
                    class="btn btn-outline-secondary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="mdi:filter-outline" class="icon text-xl line-height-1"></iconify-icon>
                    Filtros
                    </button>
                     {{-- BOTÓN GENERAR FACTURA (se muestra solo si hay seleccionados) --}}
                    <button id="btnGenerarFactura" type="button"
                        class="btn btn-warning text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2 d-none">
                        <iconify-icon icon="mdi:file-document-outline" class="icon text-xl line-height-1"></iconify-icon>
                        Facturar selección
                    </button>
                    <div style="width: auto;">
                        <a href="{{ route('pedidos.create') }}" aria-label="Nueva venta"
                        class="btn btn-primary text-sm btn-sm px-10 py-8 radius-6 d-flex align-items-center gap-1">
                            <iconify-icon icon="ic:baseline-plus" class="icon text-lg line-height-1"></iconify-icon>
                            Nuevo
                        </a>
                    </div>
                </div>
            </div>
             <div id="panelFiltros" class="card mb-3 d-none">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label for="fcli" class="form-label mb-1">Cliente</label>
                        <input type="text" id="fcli" class="form-control form-control-sm radius-8" placeholder="Buscar por Cliente">
                    </div>
                   <div class="col-12 col-md-3">
                        <label for="fest" class="form-label mb-1">Estado de la venta</label>
                        <select id="fest" class="form-select form-select-sm radius-8">
                            <option value="">Todas</option>
                            @foreach ($estadosVenta as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                   <div class="col-12 col-md-3">
                        <label for="festp" class="form-label mb-1">Estado de pago</label>
                        <select id="festp" class="form-select form-select-sm radius-8">
                            <option value="">Todos</option>
                            @foreach ($estadosPago as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-12 col-md-3">
                        <label for="falm" class="form-label mb-1">Almacén</label>
                        <input type="text" id="falm" class="form-control form-control-sm radius-8" placeholder="Buscar por almacén">
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="fmon" class="form-label mb-1">Monto</label>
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
                        <th scope="col" class="text-center" style="width:40px;">
                            <div class="form-check mb-0 d-flex justify-content-center">
                                <input class="form-check-input" type="checkbox" id="select-all" aria-label="Seleccionar ventas de esta página para facturar">
                            </div>
                        </th>
                        <th scope="col">Id</th>
                        <th scope="col">Creado por</th>
                        <th scope="col" style="display: none">Id Cliente</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Almacén</th>
                        <th scope="col">Total</th>
                        <th scope="col">Estado de pago</th>
                        <th scope="col">Estado de la venta</th>
                        <th scope="col">Fecha</th>
                    
                        <th scope="col" class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                        @foreach ($pedidos as $pedido)
                             @php($facturada = in_array($pedido->estatus, $estadosFacturados, true))
                             <tr data-url="{{ route('pedidos.show', $pedido->id_venta) }}">
                                <td class="text-center">
                                    <div class="form-check mb-0 d-flex justify-content-center">
                                       @if($pedido->estatus !== 'ANULADO' && !$facturada)
                                            {{-- Checkbox seleccionable --}}
                                            <input
                                                class="form-check-input row-check"
                                                type="checkbox"
                                                aria-label="Seleccionar venta {{ $pedido->id_venta }} para facturar"
                                                value="{{ $pedido->id_venta }}"
                                                data-idcliente="{{ $pedido->id_cliente }}">
                                        @else
                                            {{-- Checkbox deshabilitado --}}
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                disabled>
                                        @endif
                                    </div>
                                </td>
                                <td title="Registrada por {{ $pedido->name }}">{{ $pedido->id_venta }}</td>
                                <td>  
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <span class="text-md mb-0 fw-normal text-secondary-light">{{ $pedido->name }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td style="display: none"><span class="text-md mb-0 fw-normal text-secondary-light">{{ $pedido->id_cliente }}</span></td>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $pedido->nombre_cliente }}</span><small class="rocco-sale-warehouse">{{ $pedido->nombre_almacen }}</small></td>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ $pedido->nombre_almacen}}</span></td>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ number_format((float) $pedido->total, 2, ',', '.') }} {{ $pedido->moneda_operacion ?? '' }}</span></td>
                                <td data-search="{{ $pedido->estado_pago }}"><span class="rocco-sale-status {{ $pedido->estado_pago === 'PAGADO' ? 'is-paid' : 'is-pending' }}">{{ $estadosPago[$pedido->estado_pago] ?? $pedido->estado_pago }}</span></td>
                                @php($estadoVenta = $pedido->estatus === 'FACTURADO Y EN PROCESO' ? 'EN PROCESO Y FACTURADO' : $pedido->estatus)
                                <td data-search="{{ $estadoVenta }}"><span class="rocco-sale-status {{ $estadoVenta === 'ANULADO' ? 'is-cancelled' : 'is-sale' }}">{{ $estadosVenta[$estadoVenta] ?? $estadoVenta }}</span></td>
                                <td><span class="text-md mb-0 fw-normal text-secondary-light">{{ \Carbon\Carbon::parse($pedido->fecha_creacion)->timezone('America/Caracas')->format('d/m/Y h:i A') }}</span></td>
                                <td class="text-center"> 
                                    <div class="rocco-sale-actions">
                                        <a href="{{ route('pedidos.show', $pedido->id_venta) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Ver venta ↗</a>
                                        <a href="{{ route('facturapedidoventa', $pedido->id_venta) }}" target="_blank" rel="noopener" class="rocco-sale-print" title="Imprimir ticket en otra pestaña" aria-label="Imprimir venta {{ $pedido->id_venta }} en otra pestaña"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M7 8V3h10v5M7 17H4V8h16v9h-3M7 14h10v7H7z"/><path d="M16 11h1"/></svg></a>
                                        <div class="dropdown">
                                            <button class="rocco-sale-more" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" aria-label="Más acciones de la venta {{ $pedido->id_venta }}">⋯</button>
                                            <ul class="dropdown-menu dropdown-menu-end rocco-sale-menu">
                                                @if($facturada)<li><a class="dropdown-item" href="{{ route('verfacturaventalistado', $pedido->id_venta) }}" target="_blank" rel="noopener">Ver factura ↗</a></li>
                                                @elseif($pedido->estatus !== 'ANULADO')<li><a class="dropdown-item" href="{{ route('crearfactura', $pedido->id_venta) }}" target="_blank" rel="noopener">Generar factura ↗</a></li>@endif
                                                @if($pedido->despachos_count)<li><a class="dropdown-item" href="{{ route('pedidos.show', $pedido->id_venta) }}#salida-inventario" target="_blank" rel="noopener">Ver salida de inventario ↗</a></li>@endif
                                                @if($pedido->estatus !== 'ANULADO')<li><hr class="dropdown-divider"></li><li><button type="button" class="dropdown-item text-danger remove-item-btn" data-bs-toggle="modal" data-bs-target="#modal-eliminar" data-venta="{{ $pedido->id_venta }}" data-url="{{ route('pedidos.destroy', $pedido->id_venta) }}">Anular venta</button></li>@endif
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                </tbody>
                </table>
            </div>
            </div>
        </div>
    </div>

@endsection

@section('scripts')


<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>
<script src="{{ asset('assets/js/ventas-listado.js') }}?v={{ filemtime(public_path('assets/js/ventas-listado.js')) }}" defer></script>


<script>
document.addEventListener('DOMContentLoaded', () => {
  // Inicializa DataTable y guarda referencia
  const dt = new DataTable('#dataTable', {
    language: {
      emptyTable: 'Todavía no hay ventas registradas.',
      zeroRecords: 'No hay ventas que coincidan con la búsqueda.'
    },
    columnDefs: [
      { targets: 0, orderable: false, searchable: false },  // checkbox
      { targets: -1, orderable: false, searchable: false }, // Acción
      { targets: [2, 3, 5], visible: false }, // Autor en detalle; almacén junto al cliente. Los filtros siguen disponibles.
    ],
    order: [[1, 'asc']]
  });

  // Índices de columnas
  const COL_ID          = 1;
  const COL_CREADO      = 2;
  const COL_IDCLIENTE   = 3;
  const COL_CLIENTE     = 4;
  const COL_ALMACEN     = 5;
  const COL_TOTAL       = 6;
  const COL_ESTADOPAGO  = 7;
  const COL_ESTADO      = 8;
  const COL_FECHA       = 9;
  const COL_ACCION      = 10;

  // Toggle del panel de filtros
  const btnFiltro = document.getElementById('btnFiltro');
  const panel     = document.getElementById('panelFiltros');

  if (btnFiltro && panel) {
    btnFiltro.addEventListener('click', () => {
      const oculto = panel.classList.toggle('d-none');
      btnFiltro.setAttribute('aria-expanded', String(!oculto));
    });
  }

  // Inputs filtros
  const iCli  = document.getElementById('fcli');
  const iEst  = document.getElementById('fest');
  const iEstP = document.getElementById('festp');
  const iAlm  = document.getElementById('falm');
  const iMon  = document.getElementById('fmon');

  const aplicar = () => {
    dt.column(COL_CLIENTE).search(iCli?.value?.trim()  || '');
    dt.column(COL_ESTADO).search(iEst?.value ?? '', { exact: true });
    dt.column(COL_ESTADOPAGO).search(iEstP?.value ?? '', { exact: true });
    dt.column(COL_ALMACEN).search(iAlm?.value?.trim()  || '');
    dt.column(COL_TOTAL).search(iMon?.value?.trim()    || '');

    dt.draw();
  };

  const limpiar = () => {
    if (iCli)  iCli.value  = '';
    if (iEst)  iEst.value  = '';
    if (iEstP) iEstP.value = '';
    if (iAlm)  iAlm.value  = '';
    if (iMon)  iMon.value  = '';

    dt.columns([COL_CLIENTE, COL_ESTADO, COL_ESTADOPAGO, COL_ALMACEN, COL_TOTAL]).search('');
    dt.draw();
  };

  const btnAplicar = document.getElementById('btnAplicarFiltros');
  const btnLimpiar = document.getElementById('btnLimpiarFiltros');

  if (btnAplicar) btnAplicar.addEventListener('click', aplicar);
  if (btnLimpiar) btnLimpiar.addEventListener('click', limpiar);

  [iCli, iEst, iEstP, iAlm, iMon].forEach(inp => {
    if (!inp) return;
    inp.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') aplicar();
    });
  });

  iEst?.addEventListener('change', aplicar);
  iEstP?.addEventListener('change', aplicar);

  // ================== CHECKBOXES + GENERAR FACTURA ==================
  const table      = document.getElementById('dataTable');
  const selectAll  = document.getElementById('select-all');
  const btnGenerar = document.getElementById('btnGenerarFactura');

  const generarFacturaUrl = "{{ route('facturascrearloteventas') }}";

  // IDs seleccionados en TODAS las páginas
  const selectedIds = new Set();

  // ID_CLIENTE que está bloqueando la selección
  let selectedClienteId = null;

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

  // Select-all respetando el cliente y manteniendo selección global
  if (selectAll && table) {
    selectAll.addEventListener('change', (e) => {
      const checked = e.target.checked;

      if (!checked) {
        // Quitar selección de los visibles y sacarlos del Set
        table.querySelectorAll('.row-check:not(:disabled)').forEach(ch => {
          ch.checked = false;
          selectedIds.delete(ch.value);
        });

        // Si ya no queda nada en ninguna página, liberamos cliente
        if (selectedIds.size === 0) {
          selectedClienteId = null;
        }

        actualizarBoton();
        return;
      }

      // checked = true
      // Si no hay cliente base, tomamos el del primer checkbox visible
      if (!selectedClienteId) {
        const first = table.querySelector('.row-check:not(:disabled)');
        if (!first) return;
        selectedClienteId = first.dataset.idcliente;
      }

      let huboBloqueos = false;

      table.querySelectorAll('.row-check:not(:disabled)').forEach(ch => {
        const cliId = ch.dataset.idcliente;

        if (cliId === selectedClienteId) {
          ch.checked = true;
          selectedIds.add(ch.value);
        } else {
          ch.checked = false;
          selectedIds.delete(ch.value);
          huboBloqueos = true;
        }
      });

      if (huboBloqueos) {
        alert('Solo puedes seleccionar ventas del mismo cliente.');
      }

      actualizarBoton();
    });
  }

  // Cuando se marca/desmarca un checkbox de fila
  if (table) {
    table.addEventListener('change', (e) => {
      const target = e.target;
      if (!target.classList.contains('row-check')) return;

      const id        = target.value;
      const clienteId = target.dataset.idcliente;

      if (target.checked) {
        // Se intenta marcar
        if (!selectedClienteId) {
          // Primer checkbox: fijamos el cliente
          selectedClienteId = clienteId;
        } else if (clienteId !== selectedClienteId) {
          // Intento de marcar un cliente distinto: bloquear
          target.checked = false;
          alert('Solo puedes seleccionar ventas del mismo cliente.');
          actualizarBoton();
          return;
        }

        selectedIds.add(id);
      } else {
        // Se desmarcó uno
        selectedIds.delete(id);

        // Si ya no hay ninguno marcado en ninguna página, liberamos el cliente
        if (selectedIds.size === 0) {
          selectedClienteId = null;
        }
      }

      // Actualizar estado del "select all" en la página actual
      if (selectAll) {
        const total    = table.querySelectorAll('.row-check:not(:disabled)').length;
        const marcados = table.querySelectorAll('.row-check:not(:disabled):checked').length;
        selectAll.checked = total > 0 && total === marcados.length;
      }

      actualizarBoton();
    });
  }

  // Captura de IDs y redirección para generar facturas en lote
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
    const { url, venta } = event.relatedTarget.dataset;
    $('#formdelete').attr('action', url);
    $('#anular-venta-mensaje').text('¿Quieres anular la venta #' + venta + '?');
  });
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

        const url = this.dataset.url;
        if (url) window.location.href = url;
    });
</script>
@endsection

    
  

  
