<!-- meta tags and other links -->
<!DOCTYPE html>
<html lang="es" data-theme="light">

<head>
  
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">

<title>Punto de venta · KobraYa</title>
 <link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/kobraya/simbolo.svg') }}">

<!-- remix icon font css  -->
<link rel="stylesheet" href="{{ asset('assets/css/remixicon.css') }}">
<!-- BootStrap css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/bootstrap.min.css') }}">
<!-- Apex Chart css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/apexcharts.css') }}">
<!-- Data Table css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/dataTables.min.css') }}">
<!-- Text Editor css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/editor-katex.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/lib/editor.atom-one-dark.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/lib/editor.quill.snow.css') }}">
<!-- Date picker css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/flatpickr.min.css') }}">
<!-- Calendar css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/full-calendar.css') }}">
<!-- Vector Map css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/jquery-jvectormap-2.0.5.css') }}">
<!-- Popup css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/magnific-popup.css') }}">
<!-- Slick Slider css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/slick.css') }}">
<!-- prism css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/prism.css') }}">
<!-- file upload css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/file-upload.css') }}">
<!-- audioplayer css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/audioplayer.css') }}">
<!-- main css -->
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/kobraya-theme.css') }}?v={{ filemtime(public_path('assets/css/kobraya-theme.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/kobraya-identidad.css') }}?v={{ filemtime(public_path('assets/css/kobraya-identidad.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/factura/css/style.css') }}">
<style>
  .dashboard-main{
    margin-left: 0 !important;
    padding-left: 0;          /* opcional, según tu diseño */
    width: 100%;
    max-width: 100%;
  }

  /* Header a ancho completo y pegado arriba */
  .navbar-header{
    width: 100%;
    position: sticky;         /* opcional: deja el header fijo */
    top: 0;
    z-index: 1000;
  }

  /* Si tenías clases globales que empujan el layout cuando hay aside, anúlalas */
  .body--with-sidebar,
  .layout--with-aside{
    /* quita reglas que metan margin-left/padding-left al contenido */
  }

  /* ⭐ Estilos globales para Select2 (los mantengo) */
  .select2-container {
    width: 100% !important;
  }

  .select2-container .selection {
    width: 100% !important;
    display: block;
  }

  .select2-selection--single {
    width: 100% !important;
    height: 42px !important;
    padding: 6px 11px !important;
    line-height: 26px !important;
  }

  .select2-selection__arrow {
    height: 42px !important;
  }

  /* 🔧 Ajustes SOLO para el Select2 del header (cliente) */

  /* El contenedor generado por Select2 para #id_cliente */
  .navbar-header #id_cliente + .select2-container {
    width: 100% !important;
  }

  .navbar-header #id_cliente + .select2-container .select2-selection--single {
    height: 42px !important;
    line-height: 42px !important;
    padding: 4px 8px !important;
  }

  .navbar-header #id_cliente + .select2-container .select2-selection__arrow {
    height: 42px !important;
  }
   
</style>
<link rel="stylesheet" href="{{ asset('assets/css/ticket-termico.css') }}?v={{ filemtime(public_path('assets/css/ticket-termico.css')) }}">

<link rel="stylesheet" href="{{ asset('assets/css/punto-venta-mesas.css') }}?v={{ filemtime(public_path('assets/css/punto-venta-mesas.css')) }}">
</head>

<body class="rocco-pos-page rocco-pos-page--compact">

  <!-- Theme Customization Structure Start -->
<!-- <div class="theme-customization"> -->
<div class="body-overlay"></div>




<main class="dashboard-main">
@include('PuntoVenta.PuntoVentaModal')
@include('PuntoVenta.PuntoVentaModalFactura')
@include('PuntoVenta.PuntoVentaHistorial')

@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
@include('PuntoVenta._cabecera')

<div class="dashboard-main-body rocco-pos-workspace">


  <div class="row g-3 align-items-stretch">
    <div class="col-xl-5">
      <section class="card rocco-pos-order h-100">
        <div class="rocco-pos-card-header">
          <div>
            <span class="rocco-pos-card-header__eyebrow">Venta actual</span>
            <h1>Detalle del pedido</h1>
          </div>
          <span class="rocco-pos-count"><span id="cantidad_total">0</span> uds.</span>
        </div>

        <div class="rocco-pos-order__items">
          <div class="table-responsive">
            <table class="table align-middle mb-0" id="tabla_productos">
              <thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Subtotal</th><th aria-label="Acción"></th></tr></thead>
              <tbody></tbody>
            </table>
          </div>
          <div class="rocco-pos-cart-empty" id="carrito_vacio">
            <iconify-icon icon="solar:cart-large-minimalistic-outline"></iconify-icon>
            <strong>El carrito está vacío</strong>
            <span>Selecciona un producto para comenzar la venta.</span>
          </div>
        </div>

        <div class="rocco-mesa-payment"><details class="rocco-mesa-breakdown"><summary>Ajustes y desglose <span>IVA, descuento y envío <span aria-hidden="true">⌄</span></span></summary>
        <div class="rocco-pos-adjustments">
          <div>
            <label for="impuesto" class="form-label">IVA (%)</label>
            <input type="number" id="impuesto" name="impuesto" class="form-control" value="{{ config('roccocode.iva_general', 16) }}" min="0" max="100" step="1" @cannot('editar.iva') readonly @endcannot>
          </div>
          <div>
            <label for="descuento" class="form-label">Descuento</label>
            <div class="input-group">
              <input type="number" id="descuento" name="descuento" class="form-control" value="0" min="0" step="1">
              <select id="descuento_tipo" name="descuento_tipo" class="form-select" aria-label="Tipo de descuento">
                <option value="fijo">{{ config('roccocode.currency_symbol', 'Bs.') }}</option>
                <option value="porcentaje">%</option>
              </select>
            </div>
          </div>
          <div>
            <label for="envio" class="form-label">Envío</label>
            <input type="number" id="envio" name="envio" class="form-control" value="0" min="0" step="1">
          </div>
        </div>

        <div class="rocco-pos-totals" id="tabla_totales">
          <div><span>Subtotal</span><strong><span id="subtotal_general">0.00</span></strong></div>
          <div><span>Descuento</span><strong>- <span id="descuento_aplicado">0.00</span></strong></div>
          <div><span>IVA calculado</span><strong><span id="impuesto_monto">0.00</span></strong></div>
          <div><span>Envío</span><strong><span id="envio_monto">0.00</span></strong></div>
          </div></details><div class="rocco-pos-totals">
          <div class="rocco-pos-totals__grand"><span>Total a pagar</span><strong>{{ config('roccocode.currency_symbol', 'Bs.') }} <span id="total_general">0.00</span></strong></div>
        </div>

        <x-equivalente-operacion />
        <div class="rocco-pos-order__actions">
          <button type="button" id="btn-cancelar" class="btn rocco-btn-secondary" title="Vaciar venta">
            <iconify-icon icon="solar:trash-bin-minimalistic-outline"></iconify-icon>
            Vaciar
          </button>
          <button type="button" class="btn rocco-waiting-button" id="btnGuardarConsumo" @if(!$cuentaMesa) data-bs-toggle="modal" data-bs-target="#guardarEsperaModal" @else disabled @endif>
            <iconify-icon icon="solar:clock-circle-outline"></iconify-icon>
            {{ $cuentaMesa ? 'Guardar mesa' : 'Guardar' }}
          </button>
          @if($cuentaMesa)
          <button type="button" id="btnEnviarComanda" class="btn btn-outline-primary" disabled>Enviar a cocina</button>
          @endif
          <button type="button" class="btn btn-primary rocco-pos-pay" @if($cuentaMesa) id="btnCobrarMesa" disabled @else data-bs-toggle="modal" data-bs-target="#exampleModal" @endif>
            <iconify-icon icon="solar:card-outline"></iconify-icon>
            Cobrar
          </button>
        </div>
        @if($cuentaMesa)<div class="rocco-comanda-feedback" id="comandaResultado" role="status" hidden><span></span> <a target="_blank" rel="noopener" hidden>Ver / imprimir</a></div>@endif</div>
      </section>
    </div>

    <div class="col-xl-7">
      <section class="card rocco-pos-products h-100">
        <div class="rocco-pos-card-header">
          <div>
            <span class="rocco-pos-card-header__eyebrow">Catálogo</span>
            <h2>Productos disponibles</h2>
          </div>
          <span class="rocco-pos-card-header__hint"><iconify-icon icon="solar:hand-shake-outline"></iconify-icon> Toca un producto para agregarlo</span>
        </div>
        <div class="rocco-pos-products__body">
          <div class="rocco-pos-search">
            <label class="form-label" for="buscar_producto_pos">Buscar producto</label>
            <input class="form-control" type="search" id="buscar_producto_pos" placeholder="Nombre, referencia o código de barras" autocomplete="off" aria-controls="grid_articulos">
            <small id="resultados_productos_pos" aria-live="polite"></small>
          </div>
          <div id="grid_articulos" class="row g-3"></div>
        </div>
      </section>
    </div>
  </div>
</div>
</main>

<div class="modal fade" id="guardarEsperaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content radius-16">
      <div class="modal-header">
        <div>
          <h5 class="modal-title">Guardar venta en espera</h5>
          <p class="text-sm text-secondary-light mb-0">No descuenta inventario ni registra movimientos de caja.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <label for="nombre_venta_espera" class="form-label fw-semibold">Referencia</label>
        <input type="text" id="nombre_venta_espera" class="form-control" maxlength="120" placeholder="Ej. Pedido de María / Mesa 4">
        <div id="esperaAlert" class="alert alert-danger d-none mt-3 mb-0"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnGuardarEspera">Guardar y limpiar</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="ventasEsperaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content radius-16">
      <div class="modal-header">
        <div>
          <h5 class="modal-title">Ventas en espera</h5>
          <p class="text-sm text-secondary-light mb-0">Recupere el carrito cuando el cliente esté listo para pagar.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <div class="table-responsive">
          <table class="table align-middle">
            <thead><tr><th>Referencia</th><th>Cliente</th><th>Guardada</th><th class="text-end">Total</th><th></th></tr></thead>
            <tbody>
              @forelse ($ventasEnEspera as $pendiente)
                <tr id="espera-row-{{ $pendiente->id }}">
                  <td><strong>{{ $pendiente->nombre }}</strong><small class="d-block text-secondary-light">Por {{ $pendiente->usuario?->name }}</small></td>
                  <td>{{ $pendiente->cliente?->nombre_cliente }}</td>
                  <td>{{ $pendiente->created_at->format('d/m/Y h:i A') }}</td>
                  <td class="text-end fw-semibold">{{ config('roccocode.currency_symbol') }} {{ number_format((float) ($pendiente->totales['total'] ?? 0), 2, ',', '.') }}</td>
                  <td class="text-end">
                    <button type="button" class="btn btn-primary btn-sm" onclick="recuperarVentaEspera({{ $pendiente->id }}).catch(() => alert('No se pudo recuperar la venta.'))">Recuperar</button>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="cancelarVentaEspera({{ $pendiente->id }})" aria-label="Eliminar"><i class="ri-delete-bin-line"></i></button>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-secondary-light py-24">No hay ventas pendientes.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
  
 <!-- jQuery library js -->
<script src="{{ asset('assets/js/lib/jquery-3.7.1.min.js') }}"></script>
<!-- Bootstrap js -->
<script src="{{ asset('assets/js/lib/bootstrap.bundle.min.js') }}"></script>
<!-- Apex Chart js -->
<script src="{{ asset('assets/js/lib/apexcharts.min.js') }}"></script>
<!-- Data Table js -->
<script src="{{ asset('assets/js/lib/dataTables.min.js') }}"></script>
<!-- Iconify Font js -->
<script src="{{ asset('assets/js/lib/iconify-icon.min.js') }}"></script>
<!-- jQuery UI js -->
<script src="{{ asset('assets/js/lib/jquery-ui.min.js') }}"></script>
<!-- Vector Map js -->
<script src="{{ asset('assets/js/lib/jquery-jvectormap-2.0.5.min.js') }}"></script>
<script src="{{ asset('assets/js/lib/jquery-jvectormap-world-mill-en.js') }}"></script>
<!-- Popup js -->
<script src="{{ asset('assets/js/lib/magnifc-popup.min.js') }}"></script>
<!-- Slick Slider js -->
<script src="{{ asset('assets/js/lib/slick.min.js') }}"></script>
<!-- prism js -->
<script src="{{ asset('assets/js/lib/prism.js') }}"></script>
<!-- file upload js -->
<script src="{{ asset('assets/js/lib/file-upload.js') }}"></script>
<!-- audioplayer -->
<script src="{{ asset('assets/js/lib/audioplayer.js') }}"></script>

<!-- main js -->
<script src="{{ asset('assets/js/app.js') }}"></script>

<script src="{{ asset('assets/js/homeOneChart.js') }}"></script>


<!-- jQuery (debes tener solo UNA versión en toda la página) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="{{ asset('assets/factura/js/jquery.min.js') }}"></script>
<!-- Select2 JS (DEBE ir después de jQuery) -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">

<script src="{{ asset('assets/factura/js/jspdf.min.js') }}"></script>
<script src="{{ asset('assets/factura/js/html2canvas.min.js') }}"></script>
<script src="{{ asset('assets/factura/js/main.js') }}"></script>

<script>
  window.puedeVenderSinStock = @json(auth()->user()->can('vender_stock'));
  // Si usas Gate::allows:
  // window.puedeVenderSinStock = @json(Gate::allows('vender_stock'));
</script>
<script>
  const PUEDE_VENDER_SIN_STOCK = @json(auth()->user()->can('vender_stock'));
  window.ROCCO_CURRENCY_SYMBOL = @json(config('roccocode.currency_symbol', 'Bs.'));
  window.ROCCO_MESA = @json((bool) $cuentaMesa);
</script>
<script type="text/javascript" src="{{ asset('assets/js/PuntoVenta.js') }}?v={{ filemtime(public_path('assets/js/PuntoVenta.js')) }}"></script>
<script>
  const URL_GUARDAR_ESPERA = @json(route('ventas-espera.store'));
  const URL_VER_ESPERA = @json(route('ventas-espera.show', ['ventaEnEspera' => '__ID__']));
  const URL_CANCELAR_ESPERA = @json(route('ventas-espera.destroy', ['ventaEnEspera' => '__ID__']));

  function articulosCarrito() {
    return Array.from(document.querySelectorAll('#tabla_productos tbody tr[data-id]')).map((fila) => ({
      id_articulo: Number(fila.dataset.id),
      nombre_articulo: fila.querySelector('[data-product-name]')?.textContent.trim() || fila.querySelector('#nombre_articulo')?.textContent.trim() || '',
      linea_id: fila.dataset.linea || null,
      nota: fila.querySelector('[data-nota-cocina]')?.value.trim() || '',
      precio: Number(fila.querySelector('#precio')?.textContent || 0),
      cantidad: Number(fila.querySelector('.qty')?.value || 0),
      total: Number(fila.querySelector('#total')?.textContent || 0),
      stock: Number(fila.dataset.stock || 0),
    }));
  }

  function estadoTotales() {
    return {
      impuesto_pct: Number(document.getElementById('impuesto')?.value || 0),
      descuento: Number(document.getElementById('descuento')?.value || 0),
      descuento_tipo: document.getElementById('descuento_tipo')?.value || 'fijo',
      envio: Number(document.getElementById('envio')?.value || 0),
      subtotal: Number(document.getElementById('subtotal_general')?.textContent || 0),
      total: Number(document.getElementById('total_general')?.textContent || 0),
    };
  }

  document.getElementById('btnGuardarEspera')?.addEventListener('click', async function () {
    const alerta = document.getElementById('esperaAlert');
    const articulos = articulosCarrito();
    const nombre = document.getElementById('nombre_venta_espera')?.value.trim();
    const cliente = Number(document.getElementById('id_cliente')?.value || 0);
    const almacen = Number(document.getElementById('id_almacen')?.value || 0);
    alerta?.classList.add('d-none');

    if (!nombre || !cliente || !almacen || articulos.length === 0) {
      if (alerta) { alerta.textContent = 'Indique una referencia y agregue al menos un producto.'; alerta.classList.remove('d-none'); }
      return;
    }

    this.disabled = true;
    try {
      const respuesta = await fetch(URL_GUARDAR_ESPERA, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify({ nombre, id_cliente: cliente, id_almacen: almacen, articulos, totales: estadoTotales() }),
      });
      const data = await respuesta.json();
      if (!respuesta.ok) throw new Error(data.message || 'No se pudo guardar la venta.');
      window.location.reload();
    } catch (error) {
      if (alerta) { alerta.textContent = error.message; alerta.classList.remove('d-none'); }
      this.disabled = false;
    }
  });

  async function recuperarVentaEspera(id) {
    const respuesta = await fetch(URL_VER_ESPERA.replace('__ID__', id), { headers: { 'Accept': 'application/json' } });
    if (!respuesta.ok) throw new Error('No se pudo recuperar la venta.');
    const venta = await respuesta.json();
    if (venta.mesa_id && !@json((bool)$cuentaMesa)) {
      window.location.href = @json(route('punto.index')) + '?cuenta_mesa=' + venta.id;
      return;
    }
    $('#id_cliente').val(String(venta.id_cliente ?? 0)).trigger('change');
    $('#id_almacen').val(String(venta.id_almacen)).trigger('change');
    if (venta.mesa_id) await CargarArticulosPorAlmacen();
    $('#tabla_productos tbody').empty();
    (venta.articulos || []).forEach((item) => {
      const actual = catalogoPos.find((articulo) => Number(articulo.id_articulo) === Number(item.id_articulo));
      const servicio = item.tipo_articulo === 'SERVICIO' || actual?.tipo_articulo === 'SERVICIO';
      const linea = venta.mesa_id ? (item.linea_id || crypto.randomUUID()) : null;
      CargarTablaProductos(item.nombre_articulo, Number(venta.mesa_id ? (actual?.precio ?? item.precio) : item.precio), Number(item.id_articulo), Number(actual?.stock_disponible ?? item.stock ?? item.cantidad), 0, servicio, linea, item.nota || '');
      const fila = linea ? document.querySelector(`#tabla_productos tbody tr[data-linea="${linea}"]`) : document.querySelector(`#tabla_productos tbody tr[data-id="${item.id_articulo}"]`);
      if (fila) { fila.querySelector('.qty').value = item.cantidad; $(fila.querySelector('.qty')).trigger('change'); }
    });
    document.getElementById('impuesto').value = venta.totales.impuesto_pct ?? 16;
    document.getElementById('descuento').value = venta.totales.descuento ?? 0;
    document.getElementById('descuento_tipo').value = venta.totales.descuento_tipo ?? 'fijo';
    document.getElementById('envio').value = venta.totales.envio ?? 0;
    document.getElementById('venta_espera_id').value = venta.id;
    if (venta.mesa_id) document.getElementById('mesa_version').value = venta.version;
    recalcularTotales();
    bootstrap.Modal.getInstance(document.getElementById('ventasEsperaModal'))?.hide();
  }

  async function cancelarVentaEspera(id) {
    if (!confirm('¿Desea retirar esta venta de la lista de espera?')) return;
    const respuesta = await fetch(URL_CANCELAR_ESPERA.replace('__ID__', id), {
      method: 'DELETE',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
    });
    if (respuesta.ok) document.getElementById(`espera-row-${id}`)?.remove();
  }

  @if($cuentaMesa)
  document.addEventListener('DOMContentLoaded', async () => {
    const guardar = document.getElementById('btnGuardarConsumo');
    const cobrar = document.getElementById('btnCobrarMesa');
    const enviar = document.getElementById('btnEnviarComanda');
    try { await recuperarVentaEspera(@json($cuentaMesa->id)); }
    catch (_) { alert('No se pudo cargar la cuenta. Recarga la página antes de continuar.'); return; }
    guardar.disabled = false; cobrar.disabled = false; enviar.disabled = false;
    document.getElementById('nombre_venta_espera').value = @json($cuentaMesa->nombre);
    async function guardarConsumo(cobrarAhora = false, enviarCocina = false) {
      guardar.disabled = true; cobrar.disabled = true; enviar.disabled = true;
      try {
        if (cobrarAhora && articulosCarrito().length === 0) throw new Error('Agrega al menos un producto para cobrar la cuenta.');
        const respuesta = await fetch(@json(route('restaurante.update', $cuentaMesa)), {
          method: 'PUT',
          headers: { 'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content },
          body: JSON.stringify({
            version:Number(document.getElementById('mesa_version').value),
            id_cliente:Number(document.getElementById('id_cliente').value),
            id_almacen:Number(document.getElementById('id_almacen').value),
            comensales:Number(document.getElementById('mesa-comensales-pos').value),
            nota_mesa:document.getElementById('mesa-nota-pos').value,
            articulos:articulosCarrito(), totales:estadoTotales()
          })
        });
        const datos = await respuesta.json();
        if (!respuesta.ok) throw new Error(Object.values(datos.errors || {}).flat().join('\n') || datos.message || 'No se pudo guardar la mesa.');
        document.getElementById('mesa_version').value = datos.version;
        document.getElementById('venta_espera_id').value = @json($cuentaMesa->id);
        if (enviarCocina) {
          const envio = await fetch(@json(route('restaurante.comandas.store', $cuentaMesa)), {
            method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
            body:JSON.stringify({version:datos.version,clave_envio:crypto.randomUUID()})
          });
          const resultado = await envio.json();
          if (!envio.ok) throw new Error(Object.values(resultado.errors || {}).flat().join('\n') || resultado.message || 'No se pudo enviar a cocina.');
          document.getElementById('mesa_version').value = resultado.version;
          const mensaje = document.getElementById('comandaResultado'); mensaje.hidden = false;
          mensaje.querySelector('span').textContent = resultado.codigo ? resultado.codigo + ' · ' + resultado.message : resultado.message;
          const enlace = mensaje.querySelector('a'); enlace.hidden = !resultado.imprimir_url;
          if (resultado.imprimir_url) enlace.href = resultado.imprimir_url;
        } else if (cobrarAhora) {
          await recuperarVentaEspera(@json($cuentaMesa->id));
          bootstrap.Modal.getOrCreateInstance(document.getElementById('exampleModal')).show();
        } else {
          window.location.href = @json(route('restaurante.index'));
        }
      } catch(error) { alert(error.message); }
      finally { guardar.disabled = false; cobrar.disabled = false; enviar.disabled = false; }
    }
    guardar.addEventListener('click', () => guardarConsumo(false));
    enviar.addEventListener('click', () => guardarConsumo(false, true));
    cobrar.addEventListener('click', () => {
      if (!document.getElementById('id_historial_caja').value) {
        window.solicitarCajaMesa?.(); return;
      }
      guardarConsumo(true);
    });
  });
  @endif
</script>


<script>
  $('#btn-cancelar').on('click', function () {
    $('#tabla_productos tbody').empty(); // Elimina todas las filas
    recalcularTotales(); // Si quieres recalcular después
});

</script>
<script>
    var leer = "{{ url('stockarticulos') }}"; 
</script>
{{-- prueba  --}}

<script>
  const HISTORIAL_ABIERTO = @json($historialAbierto ? [
    'id_caja'           => $historialAbierto->id_caja,
    'id_historial_caja' => $historialAbierto->id_historial_caja,
    'fecha_creacion'    => $historialAbierto->fecha_creacion
  ] : null);
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {

  const CSRF      = document.querySelector('meta[name="csrf-token"]')?.content;
  const inputHist = document.getElementById('id_historial_caja');
  const inputCaja = document.getElementById('id_caja');

  // -----------------------
  // Storage helpers
  // -----------------------
  const getSavedCaja = () => sessionStorage.getItem('pv_caja_id');
  const getSavedHist = () => sessionStorage.getItem('pv_hist_id');

  const setSaved = (cajaId, histId) => {
    sessionStorage.setItem('pv_caja_id', String(cajaId));
    sessionStorage.setItem('pv_hist_id', String(histId));
  };

  const clearSaved = () => {
    sessionStorage.removeItem('pv_caja_id');
    sessionStorage.removeItem('pv_hist_id');
  };

  window.resetCaja = () => { clearSaved(); location.reload(); };

  // -----------------------
  // SI EL BACKEND YA MANDÓ UN HISTORIAL ABIERTO
  // -----------------------
  if (typeof HISTORIAL_ABIERTO !== 'undefined' && HISTORIAL_ABIERTO) {

    const { id_historial_caja, id_caja } = HISTORIAL_ABIERTO;

    setSaved(id_caja, id_historial_caja);

    if (inputHist) inputHist.value = String(id_historial_caja);
    if (inputCaja) inputCaja.value = String(id_caja);

    // No mostramos modal ni ejecutamos código extra
    return;
  }

  // -----------------------
  // Si NO hay historial abierto: aplicar valores guardados
  // -----------------------
  const savedCaja = getSavedCaja();
  const savedHist = getSavedHist();

  if (savedHist && inputHist) inputHist.value = savedHist;
  if (savedCaja && inputCaja) inputCaja.value = savedCaja;

  // -----------------------
  // Modal de selección de caja
  // -----------------------
  const modalEl  = document.getElementById('modalSeleccionCaja');
  const modal    = new bootstrap.Modal(modalEl, { backdrop: 'static', keyboard: false });
  const btnAbrir = document.getElementById('btnAbrirCaja');
  const select   = document.getElementById('select_caja');
  const alertBx  = document.getElementById('cajaAlert');

  const showError = (msg) => { 
    if (alertBx) { 
      alertBx.textContent = msg; 
      alertBx.classList.remove('d-none'); 
    } 
  };
  
  const hideError = () => alertBx?.classList.add('d-none');

  if (@json((bool)$cuentaMesa)) {
    // Taking an order does not require opening the cashier shift.
    if (inputHist) inputHist.value = '';
    if (inputCaja) inputCaja.value = '';
    window.solicitarCajaMesa = () => modal.show();
  } else {
    modal.show();
  }

  if (savedCaja && select) {
    const opt = [...select.options].find(o => o.value == savedCaja);
    if (opt) select.value = savedCaja;
  }

  // -----------------------
  // Modal de Cierre
  // -----------------------
  const abrirModalCierre = (idHist, fechaCaja = '') => {

    if (inputHist) inputHist.value = String(idHist);

    const titulo = document.querySelector('#modalCierreCaja .modal-title');

    if (titulo && fechaCaja) {
      const partes = fechaCaja.split('-');
      const fechaBonita = `${partes[2]}/${partes[1]}/${partes[0]}`;
      titulo.textContent = `Cierre de Caja  Fecha: ${fechaBonita}`;
    }

    const cierreEl = document.getElementById('modalCierreCaja');
    if (cierreEl) {
      const cierreModal = new bootstrap.Modal(cierreEl);
      cierreModal.show();
    }
  };

    // -----------------------
  // Abrir caja
  // -----------------------
  btnAbrir?.addEventListener('click', async () => {

    hideError();

    const selectedCaja = select?.value || '';
    if (!selectedCaja) {
      showError('Selecciona una caja.');
      return;
    }

    btnAbrir.disabled = true;

    try {

      const res = await fetch(`{{ route('cajas.abrir') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': CSRF,
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          id_caja: selectedCaja,
          dinero_remanente: document.getElementById('fondo-inicial')?.value === '' ? null : document.getElementById('fondo-inicial')?.value,
          current_hist_id: getSavedHist() ? Number(getSavedHist()) : null
        })
      });

      const data = await res.json().catch(() => ({}));

      console.log('Respuesta de cajas.abrir =>', data);

      // 409 → Debe cerrar la caja anterior
      if (res.status === 409 && data?.needs_close) {
        clearSaved();

        showError(data?.message || 'Existe un historial ABIERTA de otro día. Debes cerrarlo.');

        abrirModalCierre(data?.id_historial_caja, data?.fecha_creacion || '');

        btnAbrir.disabled = false;
        return;
      }

      if (!res.ok) {
        showError(data?.message || 'No se pudo abrir la caja.');
        btnAbrir.disabled = false;
        return;
      }

      // -----------------------
      // Caja abierta correctamente
      // -----------------------
      // 👀 Ajusta aquí según cómo venga la respuesta real del backend
      const cajaId = data?.id_caja 
                  ?? data?.caja_id 
                  ?? selectedCaja;

      const histId = data?.id_historial_caja 
                  ?? data?.historial_caja_id 
                  ?? data?.historial?.id_historial_caja 
                  ?? data?.id 
                  ?? null;

      console.log('cajaId calculado =>', cajaId);
      console.log('histId calculado  =>', histId);

      // Si sigue siendo 0 o null, el problema es el backend
      if (!histId || Number(histId) === 0) {
        showError('El backend no está enviando un id_historial_caja válido (viene 0 o null). Revisa la respuesta JSON.');
        btnAbrir.disabled = false;
        return;
      }

      // Guardar en storage
      setSaved(cajaId, histId);

      if (inputHist) inputHist.value = String(histId);
      if (inputCaja) inputCaja.value = String(cajaId);

      // 🔥 ACTUALIZAR VARIABLE GLOBAL SIN RECARGAR
      window.HISTORIAL_ABIERTO = {
        id_historial_caja: histId,
        id_caja: cajaId,
      };

      modal.hide();

    } catch (e) {
      console.error('Error en fetch cajas.abrir =>', e);
      showError('Error de red. Inténtalo nuevamente.');
    } finally {
      btnAbrir.disabled = false;
    }
  });

});

</script>


<script>
  $(document).ready(function () {
    $('#id_cliente').select2({
        width: '100%',
        placeholder: 'Seleccione un cliente',
        allowClear: true,
        minInputLength: 1,
        language: {
            inputTooShort: function () {
                return 'Escribe al menos 1 carácter…';
            },
            searching: function () {
                return 'Buscando…';
            },
            noResults: function () {
                return 'Sin resultados';
            }
        }
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('id_cliente');
    const tbody  = document.querySelector('#tabla_cliente tbody');

    // Si no existen, salimos para no romper nada
    if (!select || !tbody) return;

    function cargarDatosCliente() {
        const option = select.options[select.selectedIndex];
        if (!option) return;

        // Leer data-* de forma segura
        const nombre    = option.getAttribute('data-nombre')    || '';
        const direccion = option.getAttribute('data-direccion') || '';
        const telefono  = option.getAttribute('data-telefono')  || '';

        tbody.replaceChildren();
        document.getElementById('clienteInfo').hidden = !direccion && !telefono;
        [['Dirección', direccion], ['Teléfono', telefono]].filter(([, value]) => value).forEach(([label, value]) => {
            const fila = document.createElement('tr');
            const titulo = document.createElement('td'); titulo.className = 'fw-bold bg-light'; titulo.textContent = label;
            const contenido = document.createElement('td'); contenido.textContent = value;
            fila.append(titulo, contenido); tbody.append(fila);
        });
    }

    // Evento normal de cambio (funciona con o sin Select2)
    select.addEventListener('change', cargarDatosCliente);

    // Si estás usando jQuery + Select2, enganchamos también el evento de Select2
    if (window.jQuery) {
        const $select = jQuery(select);

        // Por si Select2 ya está inicializado o se inicializa luego
        $select.on('select2:select', cargarDatosCliente);
    }

    // Cargar datos al iniciar
    cargarDatosCliente();
});
</script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const facturaModalEl = document.getElementById('facturaModal');
    if (!facturaModalEl) return;

    const tieneFactura = @json((bool) $factura);

    if (tieneFactura) {
      const facturaModal = new bootstrap.Modal(facturaModalEl);

      facturaModalEl.addEventListener('hidden.bs.modal', () => {
        window.location.href = "{{ url('punto') }}";
      });

      facturaModal.show();


    }
  });
</script>

@yield('scripts')
@include('PuntoVenta.PuntoVentaCaja')
@include('PuntoVenta.PuntoVentaCierreCaja')
</body>
</html>
