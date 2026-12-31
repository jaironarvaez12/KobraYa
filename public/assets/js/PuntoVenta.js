function CargarTablaProductos(nombre, precio, id, stock, reservado = 0, servicio = false, lineaId = null, nota = '') {
  var $tbody = $("#tabla_productos>tbody");
  precio = Number(precio) || 0;
  stock  = parseInt(stock, 10) || 0;
  if (!servicio && stock < 1 && Number(reservado) > 0) {
    alert('Este producto está reservado para pedidos web pendientes.');
    return;
  }

  const esMesa = window.ROCCO_MESA === true;
  const linea = esMesa ? (lineaId || crypto.randomUUID()) : null;
  var $existe = esMesa ? $tbody.find('tr[data-linea="'+linea+'"]') : $tbody.find('tr[data-id="'+id+'"]');
  if ($existe.length) {
    var $qty   = $existe.find('input.qty');
    var actual = parseInt($qty.val(), 10) || 0;
    var nueva;

    // 👉 Si stock = 0 y tiene permiso, NO limitamos
    if (servicio || (stock === 0 && PUEDE_VENDER_SIN_STOCK)) {
      nueva = actual + 1;
      $qty.removeAttr('max'); // por si antes tenía max
    } else {
      nueva = Math.min(actual + 1, stock);
    }

    $qty.val(nueva).trigger('input');
    return;
  }

  // 👉 Armamos el input cantidad
  var attrsCantidad =
    "type='number' id='cantidad' " +
    "class='form-control form-control-sm text-center qty' " +
    "value='1' min='1' style='max-width:90px;' " +
    "oninput='if(this.value===\"\"){this.value=1;return;} " +
      "if(this.max){ this.value = Math.min(Math.max(1, +this.value), +this.max); }" +
      "else { this.value = Math.max(1, +this.value); }'";

  // Si NO está permitido vender sin stock = 0, aplicamos max
  if (!servicio && !(stock === 0 && PUEDE_VENDER_SIN_STOCK)) {
    attrsCantidad += " max='"+stock+"'";
  }

  var fila =
    "<tr data-id='"+id+"' data-stock='"+stock+"'" + (esMesa ? " data-linea='"+escapeHtml(linea)+"' data-servicio='"+(servicio ? '1' : '0')+"'" : '') + ">"
      + "<td style='display:none' id='id_articulo'>" + id + "</td>"
      + "<td id='nombre_articulo'><span data-product-name>" + escapeHtml(nombre) + "</span>"
      + (esMesa ? "<span class='rocco-preparation-badge' data-preparation-label hidden></span><label class='rocco-comanda-note'><span>Indicación para cocina</span><input type='text' class='form-control form-control-sm' aria-label='Indicación para cocina' data-nota-cocina maxlength='240' placeholder='Ej. Sin vegetales, sin mayonesa' value='"+escapeHtml(nota)+"'></label><div class='rocco-preparation-tools' data-preparation-tools hidden><small data-preparation-hint></small><button type='button' class='btn btn-sm btn-outline-primary' data-separar-preparaciones>Separar preparaciones</button></div>" : '') + "</td>"
      + "<td class='text-center'>"
        + "<input " + attrsCantidad + ">"
      + "</td>"
      + "<td class='precio text-end' id='precio'>" + precio.toFixed(2) + "</td>"
      + "<td class='subtotal text-end' id='total'>" + precio.toFixed(2) + "</td>"
      + "<th><button type='button' class='borrar remove-item-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle'><iconify-icon icon='fluent:delete-24-regular' class='menu-icon'></iconify-icon></button></th>"
    + "</tr>";

  $tbody.append(fila);
  recalcularTotales();
}

function actualizarPreparacionesMesa() {
  if (window.ROCCO_MESA !== true) return;
  const grupos = new Map();
  document.querySelectorAll('#tabla_productos tbody tr[data-id]').forEach(fila => {
    const lista = grupos.get(fila.dataset.id) || []; lista.push(fila); grupos.set(fila.dataset.id, lista);
  });
  grupos.forEach(filas => filas.forEach((fila, indice) => {
    const cantidad = Number(fila.querySelector('.qty')?.value || 0);
    const etiqueta = fila.querySelector('[data-preparation-label]');
    if (etiqueta) { etiqueta.hidden = filas.length < 2; etiqueta.textContent = 'Preparación ' + (indice + 1) + ' · ' + cantidad + (cantidad === 1 ? ' unidad' : ' unidades'); }
    const herramientas = fila.querySelector('[data-preparation-tools]');
    if (herramientas) {
      herramientas.hidden = cantidad <= 1;
      fila.querySelector('[data-preparation-hint]').textContent = 'Esta indicación aplica a las ' + cantidad + ' unidades.';
    }
  }));
}

$(document).on('click', '[data-separar-preparaciones]', function () {
  const fila = this.closest('tr[data-id]');
  const cantidad = Number(fila.querySelector('.qty').value);
  if (!Number.isInteger(cantidad) || cantidad <= 1) return;
  const numeroFilas = document.querySelectorAll('#tabla_productos tbody tr[data-id]').length;
  if (numeroFilas + cantidad - 1 > 200) { alert('Puedes tener hasta 200 preparaciones por cuenta. Divide solo las cantidades que necesiten indicaciones distintas.'); return; }
  const nombre = fila.querySelector('[data-product-name]').textContent;
  const precio = Number(fila.querySelector('.precio').textContent);
  const nota = fila.querySelector('[data-nota-cocina]').value;
  let primeraNueva;
  fila.querySelector('.qty').value = 1;
  $(fila.querySelector('.qty')).trigger('change');
  let anterior = fila;
  for (let unidad = 1; unidad < cantidad; unidad++) {
    const linea = crypto.randomUUID();
    CargarTablaProductos(nombre, precio, Number(fila.dataset.id), Number(fila.dataset.stock), 0, fila.dataset.servicio === '1', linea, nota);
    const nueva = document.querySelector('#tabla_productos tbody tr[data-linea="' + linea + '"]');
    anterior.after(nueva); anterior = nueva; primeraNueva ||= nueva;
  }
  recalcularTotales();
  primeraNueva?.querySelector('[data-nota-cocina]').focus();
});

// Subtotal de la fila
$(document).on('input change', '#tabla_productos .qty', function () {
  var $row   = $(this).closest('tr');
  var precio = Number($row.find('.precio').text()) || 0;
  var qty    = parseInt($(this).val(), 10) || 0;
  if (qty < 0) qty = 0;
  $(this).val(qty);
  var sub    = precio * qty;
  $row.find('.subtotal').text(sub.toFixed(2));
  recalcularTotales();
});

// Recalcular cuando cambian impuestos, descuentos, envío o el tipo
$(document).on('input change', '#impuesto, #descuento, #envio, #descuento_tipo', function () {
  normalizarInputs();
  recalcularTotales();
});

function normalizarInputs() {
  // No negativos
  ['#impuesto', '#descuento', '#envio'].forEach(function(sel){
    var v = Number($(sel).val());
    if (v < 0 || isNaN(v)) v = 0;
    $(sel).val(v);
  });

  // Limitar impuesto a 0..100
  var imp = parseInt($('#impuesto').val(), 10) || 0;
  if (imp < 0) imp = 0;
  if (imp > 100) imp = 100;
  $('#impuesto').val(imp);

  // Si descuento es %, limitar a 0..100
  if ($('#descuento_tipo').val() === 'porcentaje') {
    var d = parseInt($('#descuento').val(), 10) || 0;
    if (d < 0) d = 0;
    if (d > 100) d = 100;
    $('#descuento').val(d);
  }
}

function recalcularTotales() {
  var cantidadTotal = 0;
  var subtotal = 0;

  $('#tabla_productos tbody tr').each(function() {
    var qty  = parseInt($(this).find('.qty').val(), 10) || 0;
    if (qty < 0) qty = 0;
    var sub  = parseFloat($(this).find('.subtotal').text()) || 0;
    cantidadTotal += qty;
    subtotal += sub;
  });

  // Inputs
  var descuentoInput = Number($('#descuento').val()) || 0;
  var envioMonto     = Number($('#envio').val()) || 0;
  if (envioMonto < 0) envioMonto = 0;

  // Descuento
  var tipoDesc = $('#descuento_tipo').val();
  var descuentoMonto = 0;
  if (tipoDesc === 'porcentaje') {
    var pct = parseInt(descuentoInput, 10) || 0;
    descuentoMonto = subtotal * (pct / 100);
  } else {
    descuentoMonto = descuentoInput < 0 ? 0 : descuentoInput;
  }
  if (descuentoMonto > subtotal) descuentoMonto = subtotal;

  // Impuesto en % sobre (subtotal - descuento)
  var impuestoPct   = parseInt($('#impuesto').val(), 10) || 0;
  var baseImponible = subtotal - descuentoMonto;
  if (baseImponible < 0) baseImponible = 0;
  var impuestoMonto = baseImponible * (impuestoPct / 100);

  // Total
  var total = baseImponible + impuestoMonto + envioMonto;

  // Actualizar
  $('#cantidad_total').text(cantidadTotal);
  $('#subtotal_general').text(subtotal.toFixed(2));
  $('#descuento_aplicado').text(descuentoMonto.toFixed(2));
  $('#impuesto_monto').text(impuestoMonto.toFixed(2));
  $('#envio_monto').text(envioMonto.toFixed(2));
  $('#total_general').text(total.toFixed(2));
  actualizarPreparacionesMesa();
}

//articulos:
// Utilidad para evitar inyecciones al pintar texto
function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

let catalogoPos = [];
let tarifaCatalogoPos = null;
let versionCatalogoPos = 0;
let catalogoPosListo = false;

function normalizarBusquedaPos(valor) {
  return String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
}

function renderArticulos(data, tarifa = null) {
  const $grid = $('#grid_articulos');
  const texto = normalizarBusquedaPos($('#buscar_producto_pos').val());
  const puedeVenderSinStock = !!window.puedeVenderSinStock;
  const productos = (Array.isArray(data) ? data : []).filter(articulo => {
    const disponible = Number(articulo.stock_disponible ?? articulo.stock_actual ?? 0) >= 1;
    const ventaSinStock = puedeVenderSinStock && Number(articulo.stock_reservado ?? 0) === 0;
    const coincide = !texto || [articulo.nombre_articulo, articulo.referencia, articulo.codigo_barra]
      .some(campo => normalizarBusquedaPos(campo).includes(texto));
    return (articulo.tipo_articulo === 'SERVICIO' || disponible || ventaSinStock) && coincide;
  });
  $('#resultados_productos_pos').text(productos.length === 1 ? '1 producto' : productos.length + ' productos');

  if (!productos.length) {
    $grid.html(`
      <div class="col-12">
        <div class="rocco-pos-products-empty">
          <iconify-icon icon="solar:box-minimalistic-outline"></iconify-icon>
          <strong>${texto ? 'No encontramos productos con esa búsqueda' : 'No hay productos disponibles'}</strong>
          <span>${texto ? 'Prueba otro nombre, referencia o código.' : 'Agrega existencias a este almacén o selecciona otro.'}</span>
        </div>
      </div>
    `);
    return;
  }

  let html = '';
  productos.forEach(a => {
      const id     = a.id_articulo;
      const nombre = a.nombre_articulo ?? '';
      const referencia = a.referencia || a.codigo_barra || '';
      const img = a.imagen_articulo;
      const stock  = Math.max(0, Number(a.stock_disponible ?? a.stock_actual ?? 0));
      const reservado = Number(a.stock_reservado ?? 0);

      // Usa COSTO como base para la tarifa (ajusta el nombre del campo según tu API)
      const costoBase = Number(a.costo ?? a.precio_costo ?? a.precio ?? 0);

      // Precio ajustado por la tarifa (margen, redondeo, menos)
      const precioA = calcularPrecioConTarifa(costoBase, tarifa);
      const precioV = precioA.toFixed(2);

      html += `
        <div class="col-md-6 col-xxl-4">
          <button type="button" class="rocco-pos-product" aria-label="Agregar ${escapeHtml(nombre)}"
            onclick='CargarTablaProductos(${escapeHtml(JSON.stringify(nombre))}, ${precioA}, ${id}, ${stock}, ${reservado}, ${a.tipo_articulo === 'SERVICIO'})'>
            <span class="rocco-pos-product__image" aria-hidden="true">
              ${img ? '<img src="' + escapeHtml(img) + '" alt="" loading="lazy">' : '<iconify-icon icon="solar:box-outline"></iconify-icon>'}
            </span>
            <span class="rocco-pos-product__info">
              <strong>${escapeHtml(nombre)}</strong>
              ${referencia ? '<small>' + escapeHtml(referencia) + '</small>' : ''}
              <small>${a.tipo_articulo === 'SERVICIO' ? 'Servicio' : 'Disponible: ' + stock}</small>
              <b>${escapeHtml(window.ROCCO_CURRENCY_SYMBOL || 'Bs.')} ${precioV}</b>
            </span>
            <iconify-icon class="rocco-pos-product__add" icon="solar:add-circle-outline" aria-hidden="true"></iconify-icon>
          </button>
        </div>
      `;
    });

  $grid.html(html);
}

// --------- CÁLCULO SEGÚN TU TARIFA ---------

// tarifa: { margen:'120%'|120, redondeo:'00'|'5'|5|95, ajustar:'arriba'|'abajo', menos: 1|2|... }
// costoBase: número (p.ej. 14)
function calcularPrecioConTarifa(costoBase, tarifa) {
  if (!tarifa) return Number(costoBase || 0);

  const margenPct = parseMargen(tarifa.margen);      // 120 -> 120%
  const targetCts = parseCents(tarifa.redondeo);     // '00' -> 0, '95' -> 95
  const direccion = String(tarifa.ajustar || '').toLowerCase(); // 'arriba'|'abajo'
  const menosCts  = parseInt(tarifa.menos ?? 0, 10) || 0;

  // 1) aplicar margen
  let p = Number(costoBase || 0) * (1 + (margenPct / 100));

  // 2) redondeo a centavos objetivo, según dirección
  p = redondearACentimosObjetivo(p, targetCts, direccion);

  // 3) menos (cts)
  if (menosCts > 0) {
    p = p - (menosCts / 100);
  }

  // normaliza coma flotante
  return normalizarDecimales(p);
}

// --- helpers ---

function parseMargen(margen) {
  if (margen == null) return 0;
  const s = String(margen).trim().replace('%', '');
  const v = parseFloat(s);
  return isNaN(v) ? 0 : v;
}

function parseCents(val) {
  if (val == null || val === '') return 0;
  const s = String(val).trim();
  const v = parseInt(s, 10);
  if (isNaN(v)) return 0;
  return Math.min(99, Math.max(0, v)); // 0..99
}

// Redondea para que los CENTAVOS queden EXACTAMENTE = targetCents,
// moviéndose hacia 'arriba' (>=) o 'abajo' (<=) respecto al precio original.
function redondearACentimosObjetivo(precio, targetCents, direccion) {
  let p = Number(precio || 0);

  // separa euros y centavos actuales
  let euros = Math.floor(p);
  let cents = Math.round((p - euros) * 100);

  // corrige overflow de centavos
  if (cents >= 100) {
    euros += 1;
    cents = 0;
  }

  const up = (direccion === 'abajo') ? false : true; // default: arriba

  if (up) {
    // mínimo precio >= p con centavos = target
    if (cents <= targetCents) {
      return euros + targetCents / 100;
    } else {
      return (euros + 1) + targetCents / 100;
    }
  } else {
    // máximo precio <= p con centavos = target
    if (cents >= targetCents) {
      return euros + targetCents / 100;
    } else {
      return (euros - 1) + targetCents / 100;
    }
  }
}

function normalizarDecimales(n) {
  const fixed = Math.round(n * 100) / 100;
  return Number(fixed.toFixed(2));
}

// Cargar artículos por almacén (AJAX)
function CargarArticulosPorAlmacen() {
  const version = ++versionCatalogoPos;
  catalogoPosListo = false;
  $('#resultados_productos_pos').text('');
  const idAlm = $('#id_almacen').val();
  const idCli = $('#id_cliente').val();

  const urlArt = $('#id_almacen').data('url');          // p.ej. /almacenes/articulos
  const urlTar = $('#id_cliente').data('url-tarifa');   //     -> /tarifaclientes
  $('#grid_articulos').html(`
    <div class="col-12"><div class="text-center py-4">Cargando artículos...</div></div>
  `);

  if (!idAlm || idAlm === '0') {
    $('#grid_articulos').html(`
      <div class="col-12"><div class="alert alert-info mb-0">Seleccione un depósito.</div></div>
    `);
    return;
  }

  const reqArt = $.get(`${urlArt}/${idAlm}`);
  const reqTar = (Number(idCli) > 0 && urlTar) ? $.get(`${urlTar}/${idCli}`) : $.Deferred().resolve(null);

  return $.when(reqArt, reqTar)
    .done(function(resArt, resTar){
      if (version !== versionCatalogoPos) return;
      // $.when con $.get -> [data, status, jqXHR]
      const articulos = Array.isArray(resArt) ? resArt[0] : resArt;
      const respTar   = resTar && Array.isArray(resTar) ? resTar[0] : resTar;

      // Normalizamos tarifa: objeto o null (si backend devolvió array, tomo la primera)
      const tarifa = Array.isArray(respTar) ? (respTar[0] || null) : respTar;

      catalogoPos = articulos;
      tarifaCatalogoPos = tarifa;
      catalogoPosListo = true;
      renderArticulos(catalogoPos, tarifaCatalogoPos);
    })
    .fail(function(){
      if (version !== versionCatalogoPos) return;
      $('#grid_articulos').html(`
        <div class="col-12"><div class="alert alert-danger mb-0">Error cargando artículos o tarifa.</div></div>
      `);
    });
}

// Bind change y carga inicial si hay old()
// Dispara la carga al cambiar almacén o cliente
$('#id_almacen, #id_cliente').on('change', CargarArticulosPorAlmacen);
$('#buscar_producto_pos').on('input', () => {
  if (catalogoPosListo) renderArticulos(catalogoPos, tarifaCatalogoPos);
});

// Carga inicial (si ya hay un almacén seleccionado por old())
$(function () {
  if ($('#id_almacen').val() && $('#id_almacen').val() !== '0') {
    CargarArticulosPorAlmacen();
  }
});




//OBTENER DATOS DE LA TABLA 
function CapturarDatosTabla()
{
    var idalmacen =$('#id_almacen').val();
    var idcliente =$('#id_cliente').val();

      // Validaciones básicas

    if (idalmacen == 0 || idalmacen === '') {
        alert('DEBE SELECCIONAR UN ALMACEN');
        return false;
    }
    const esClienteOcasional = $('#id_cliente option:selected').attr('data-ocasional') === '1'
      && Boolean(document.getElementById('venta_espera_id')?.value);
    if (idcliente == null || idcliente === '' || (idcliente == 0 && !esClienteOcasional)) {
        alert('DEBE SELECCIONAR UN CLIENTE');
        return false;
    }
    $('#datos_cliente').val(idcliente); //PASA DATOS DE LA TABLA A CAMPO OCULTO APRA ENVIAR POR POST
    $('#datos_almacen').val(idalmacen); //PASA DATOS DE LA TABLA A CAMPO OCULTO APRA ENVIAR POR POST


    let lista_ventas = [];
    
    document.querySelectorAll('#tabla_productos tbody tr').forEach(function(e){
        let fila = {
            id_articulo: e.querySelector('#id_articulo').innerText,
            nombre_articulo: e.querySelector('#nombre_articulo').innerText,
            precio: e.querySelector('#precio').innerText,
            cantidad: e.querySelector('#cantidad')?.value ,
            total: e.querySelector('#total').innerText,
            linea_id: e.dataset.linea || null,
            nota: e.querySelector('[data-nota-cocina]')?.value.trim() || '',
            
        };

        lista_ventas.push(fila);
    });

    $('#datos_venta').val(JSON.stringify(lista_ventas)); //PASA DATOS DE LA TABLA A CAMPO OCULTO APRA ENVIAR POR POST
    console.log(lista_ventas)


    
    
    const lista_totales = [{
    subtotal : document.querySelector('#subtotal_general')?.textContent.trim()  || '0.00',
    descuento: document.querySelector('#descuento_aplicado')?.textContent.trim()|| '0.00',
    impuesto : document.querySelector('#impuesto_monto')?.textContent.trim()    || '0.00',
    envio    : document.querySelector('#envio_monto')?.textContent.trim()       || '0.00',
    total    : document.querySelector('#total_general')?.textContent.trim()     || '0.00',
    cambio    : document.querySelector('#cambio_modal')?.textContent.trim()     || '0.00',
  }];


    $('#datos_totales').val(JSON.stringify(lista_totales)); //PASA DATOS DE LA TABLA A CAMPO OCULTO APRA ENVIAR POR POST
    console.log(lista_totales)

   

let lista_pagos = [];
    
    document.querySelectorAll('#tabla_pagos tbody tr').forEach(function(e){
        let fila = {
            id_metodo: e.querySelector('#id_metodo').innerText,
            nombre_metodo: e.querySelector('#nombre_metodo').innerText,
            cantidad: e.querySelector('#cantidad').value,   
        };

        lista_pagos.push(fila);
    });

    
    $('#datos_pagos').val(JSON.stringify(lista_pagos)); //PASA DATOS DE LA TABLA A CAMPO OCULTO APRA ENVIAR POR POST
    console.log(lista_pagos)

    return lista_pagos,lista_totales,lista_ventas;

}
// prueba


// Utilidad
function toNumber(v) { v = Number(v); return isNaN(v) ? 0 : v; }
function fmt(n) { return (toNumber(n)).toFixed(2); }

// Al abrir el modal: setear Total a pagar a partir del total general de la vista
document.getElementById('exampleModal').addEventListener('show.bs.modal', function () {
  const totalGeneral = document.querySelector('#total_general')?.textContent || '0';
  document.querySelector('#total_general_modal').textContent = fmt(totalGeneral);
  recalcularPagosModal(); // reinicia pagado/por pagar/cambio en base a lo que ya hubiera
});


function CargarTablaMetodos() {
    var metodo = $("#mp_metodo option:selected").text();
   
    var Idmetodo =$('#mp_metodo').val();
    var monto =$('#mp_monto').val();

  
    if(Idmetodo== 0 || metodo=='')
        {
            alert('DEBE SELECCIONAR UN METODO');
            return; 
        }
      
    if(monto<= 0 || monto=='')
    {
        alert('DEBE INGRESAR UN MONTO VALIDO');
        return; 
    }
  


      $("#tabla_pagos>tbody").append(
    "<tr>"
    + "<td id='id_metodo' style='display: none' > " + Idmetodo + "</td>"
    + "<td id='nombre_metodo' class='mp-metodo'>" + metodo + "</td>"
    + "<td id='monto' class='text-end'>"
        + "<input type='number' id='cantidad' name='cantidad'  class='form-control form-control-sm text-end mp-monto' "
        + "min='1' step='0.001' value='" + monto + "' style='max-width:120px;'>"
    + "</td>"
    + "<th class='text-center'><button type='button' class='btn btn-sm btn-outline-danger mp-del'>Quitar</button></th>"
    + "</tr>"
);
   


  recalcularPagosModal();
       
   
    
}





// Mientras escribe
document.addEventListener('input', function (e) {
  if (e.target.matches('.mp-monto')) {
    // Si está vacío, no forzamos nada (dejamos escribir)
    if (e.target.value.trim() === '') {
      return;
    }

    let v = toNumber(e.target.value);
    if (v < 0) v = 0;
    e.target.value = v; // dejamos sin decimales mientras escribe
    recalcularPagosModal();
  }
});

// Cuando pierde el foco
document.addEventListener('blur', function (e) {
  if (e.target.matches('.mp-monto')) {
    let v = toNumber(e.target.value);
    if (v < 0) v = 0;
    e.target.value = fmt(v); // ya formateado (ej: 1.00)
    recalcularPagosModal();
  }
}, true);

// Quitar pago
document.addEventListener('click', function (e) {
  if (e.target.matches('.mp-del')) {
    e.target.closest('tr').remove();
    recalcularPagosModal();
  }
});

function recalcularPagosModal() {
  const base = toNumber(document.querySelector('#total_general')?.textContent || 0);
  let restante = base, impuesto = 0;
  const round = n => Math.round((n + Number.EPSILON) * 100) / 100;
  const tasa = toNumber(document.querySelector('#tabla_pagos')?.dataset.igtf);
  [...document.querySelectorAll('#tabla_pagos tbody tr')].sort((a,b) => toNumber(a.dataset.efectivo)-toNumber(b.dataset.efectivo)).forEach(row => {
    const monto = Math.max(0, toNumber(row.querySelector('.mp-monto')?.value));
    const aplicado = Math.min(restante, monto); restante = round(Math.max(0, restante - aplicado));
    const extra = row.dataset.igtf === '1' ? round(aplicado * tasa / 100) : 0;
    impuesto = round(impuesto + extra);
    const detalle = row.querySelector('.mp-igtf');
    if (detalle) { detalle.hidden = extra <= 0; detalle.textContent = 'IGTF: ' + fmt(extra) + ' · Cobrar: ' + fmt(monto + extra); }
  });
  const total = round(base + impuesto);
  document.querySelector('#total_general_modal').textContent = fmt(total);
  document.querySelector('#igtf_modal').textContent = fmt(impuesto);
  document.querySelector('[data-resumen-igtf]')?.toggleAttribute('hidden', impuesto <= 0);

  // Sumar pagos
  let pagado = 0;
  document.querySelectorAll('#tabla_pagos tbody .mp-monto').forEach(inp => {
    pagado += toNumber(inp.value);
  });

  pagado += impuesto;
  // Por pagar (si negativo, será 0 y el resto va a "cambio")
  const porPagar = Math.max(0, total - pagado);
  const cambio   = Math.max(0, pagado - total);

  // Mostrar en pantalla
  document.querySelector('#pagado_modal').textContent    = fmt(pagado);
  document.querySelector('#por_pagar_modal').textContent = fmt(porPagar);
  document.querySelector('#cambio_modal').textContent    = fmt(cambio);

  const hayMetodos = document.querySelectorAll('#tabla_pagos tbody tr').length > 0;
  document.getElementById('pagos_vacios')?.toggleAttribute('hidden', hayMetodos);
  document.getElementById('pagos_disponibles')?.toggleAttribute('hidden', !hayMetodos);
  document.getElementById('pagos_ayuda')?.toggleAttribute('hidden', !hayMetodos);
  const credito = document.getElementById('venta_credito');
  const clienteRegistrado = Number(document.getElementById('id_cliente')?.value || 0) > 0;
  if (credito) {
    credito.disabled = !clienteRegistrado;
    if (!clienteRegistrado) credito.checked = false;
    document.getElementById('credito_opciones')?.classList.toggle('d-none', !credito.checked);
  }
  document.getElementById('credito_cliente_aviso')?.toggleAttribute('hidden', clienteRegistrado);
  const confirmar = document.getElementById('confirmarCobro');
  if (confirmar) confirmar.disabled = !document.querySelector('#tabla_productos tbody tr')
      || (!(credito?.checked) && (!hayMetodos || porPagar > 0.01));

  // Guardar en input oculto
  document.getElementById('datos_pagados').value = JSON.stringify({
    total: total,
    pagado: pagado,
    por_pagar: porPagar,
    cambio: cambio
  });
}
// Al enviar el form, asegurar que los pagos están guardados
document.querySelector('#exampleModal form').addEventListener('submit', function(event){
  if (this.dataset.enviando === '1') { event.preventDefault(); return; }
  recalcularPagosModal();
  if (CapturarDatosTabla() === false) { event.preventDefault(); return; }
  const total = toNumber(document.getElementById('total_general_modal').textContent);
  const recibido = toNumber(document.getElementById('pagado_modal').textContent);
  const credito = document.getElementById('venta_credito').checked;
  const error = document.getElementById('pagos_error');
  let mensaje = '';
  if (!document.querySelector('#tabla_productos tbody tr')) mensaje = 'Agrega un producto antes de cobrar.';
  else if (!document.getElementById('datos_cliente').value || !document.getElementById('datos_almacen').value) mensaje = 'Selecciona el cliente y el almacén antes de cobrar.';
  else if (!credito && recibido + 0.01 < total) mensaje = 'Completa el importe del pago antes de confirmar.';
  else if (credito && recibido > total + 0.01) mensaje = 'El abono inicial no puede superar el total de la venta.';
  if (mensaje) { event.preventDefault(); error.textContent = mensaje; error.hidden = false; return; }
  this.dataset.enviando = '1';
  const boton = document.getElementById('confirmarCobro');
  boton.disabled = true; boton.textContent = 'Procesando…';
});

document.addEventListener('DOMContentLoaded', function () {
  const credito = document.getElementById('venta_credito');
  const opciones = document.getElementById('credito_opciones');
  credito?.addEventListener('change', function () {
    opciones?.classList.toggle('d-none', !credito.checked);
    recalcularPagosModal();
  });
  const totalPedido = document.getElementById('total_general');
  if (totalPedido) new MutationObserver(recalcularPagosModal).observe(totalPedido, {childList:true, subtree:true, characterData:true});
  if (window.jQuery) jQuery('#exampleModal').on('shown.bs.modal', recalcularPagosModal);
  recalcularPagosModal();

  document.getElementById('actualizarMetodosPago')?.addEventListener('click', async function () {
    const error = document.getElementById('pagos_error');
    error.hidden = true; this.disabled = true;
    try {
      const importes = new Map([...document.querySelectorAll('#tabla_pagos tbody tr')].map(fila => [fila.dataset.metodoId, fila.querySelector('.mp-monto').value]));
      const respuesta = await fetch(this.dataset.url, {headers: {'Accept':'application/json'}});
      if (!respuesta.ok) throw new Error('No se pudieron actualizar los métodos. Intenta de nuevo.');
      const datos = await respuesta.json();
      const tabla = document.getElementById('tabla_pagos');
      tabla.querySelector('tbody').innerHTML = datos.html;
      tabla.dataset.igtf = datos.igtf;
      tabla.querySelectorAll('tbody tr').forEach(fila => { fila.querySelector('.mp-monto').value = importes.get(fila.dataset.metodoId) || '0'; });
      recalcularPagosModal();
    } catch(e) { error.textContent = e.message; error.hidden = false; }
    finally { this.disabled = false; }
  });
});

document.addEventListener('click', function (event) {
  const completar = event.target.closest('[data-completar-pago]');
  const limpiar = event.target.closest('[data-limpiar-pago]');
  const boton = completar || limpiar;
  if (!boton) return;
  const fila = boton.closest('tr');
  const entrada = fila.querySelector('.mp-monto');
  const otros = [...document.querySelectorAll('#tabla_pagos tbody tr')].filter(row => row !== fila)
    .reduce((suma, row) => suma + Math.max(0, toNumber(row.querySelector('.mp-monto').value)), 0);
  entrada.value = limpiar ? '0.00' : fmt(Math.max(0, toNumber(document.getElementById('total_general').textContent) - otros));
  recalcularPagosModal();
  entrada.focus();
});


$(document).on('click', '.borrar', function(event) {

     
     $(this).closest('tr').remove();
    recalcularTotales()
});



// ---------- Config ----------
const RUTA_STOCK = 'stockarticulos/'; // GET /stockarticulos/{id_articulo}/{id_almacen}

// Cambia esto por tu select/variable real de almacén:
function getIdAlmacenActual() {
  return $('#id_almacen').val() || 1; // por ejemplo
}

// ---------- Lector ----------
// function iniciarLectorBarras() {
//   let $scan = $('#barcode_scanner');
//   if (!$scan.length) {
//     $('body').append("<input id='barcode_scanner' type='text' autocomplete='off' style='position:fixed;left:-9999px;opacity:0;'>");
//     $scan = $('#barcode_scanner');
//   }

//   const refocus = () => { if (!$scan.is(':focus')) $scan.focus(); };
//   refocus();
//   setInterval(refocus, 1500); // mantiene el foco

//   Cuando el lector envía Enter, buscamos y cargamos
//   $scan.on('keydown', function (e) {
//     if (e.key === 'Enter') {
//       const codigo = this.value.trim();
//       this.value = '';
//       if (!codigo) return;
//       buscarYAgregarPorCodigo(codigo, getIdAlmacenActual()); // <-- pasar almacén
//     }
//   });
// }

// Busca y agrega con tu función CargarTablaProductos(...)
function buscarYAgregarPorCodigo(idArticulo, idAlmacen) {
  obtenerProductoPorCodigo(idArticulo, idAlmacen)
    .done(function(p) {
      // Caso 1: el backend devuelve null (p == null) cuando stock = 0
      if (!p) { 
        avisarSinStock('Artículo'); 
        return; 
      }

      // Caso 2: vino objeto pero sin id (no encontrado real)
      if (!p.id) { 
        avisarNoEncontrado(idArticulo); 
        return; 
      }

      // Caso 3: hay objeto, pero stock <= 0
      const stock = Number(p.stock_disponible ?? p.stock ?? p.stock_actual ?? 0);
      if (stock <= 0 && p.tipo_articulo !== 'SERVICIO') {
        avisarSinStock(p.nombre || 'Artículo'); 
        return; 
      }

      // OK, hay stock
      CargarTablaProductos(p.nombre, Number(p.precio), p.id, stock, 0, p.tipo_articulo === 'SERVICIO');
    })
    .fail(function(xhr) {
      // Si decides devolver 404 en backend cuando no hay stock, avisamos aquí:
      if (xhr && xhr.status === 404) {
        avisarSinStock('Artículo');
        return;
      }
      // Otros errores de red/servidor:
      avisarErrorConexion(idArticulo);
      console.error('Error consultando el artículo:', idArticulo, '| status:', xhr?.status);
    });
}


// Llama a tu endpoint Laravel /stockarticulos/{id_articulo}/{id_almacen}
function obtenerProductoPorCodigo(idArticulo, idAlmacen) {
  console.log(idAlmacen);
  return $.ajax({
    url: RUTA_STOCK + encodeURIComponent(idArticulo) + '/' + encodeURIComponent(idAlmacen),
    method: 'GET',
    dataType: 'json',
    cache: false
  });
}

// Opcional: mensajes
function avisarNoEncontrado(codigo) {
  console.warn('Artículo no encontrado para código:', codigo);
}
function avisarErrorConexion(codigo) {
  console.error('Error consultando el artículo con código:', codigo);
}

// // Arranque
// $(function () {
//   iniciarLectorBarras();
// });

// --------- Tester opcional (si lo usas) ---------
$(function () {
  $('#btn_test_scan').on('click', function () {
    const code = $('#barcode_test').val().trim();
    if (!code) return;
    buscarYAgregarPorCodigo(code, getIdAlmacenActual());
    $('#barcode_test').val('');
  });
  $('#barcode_test').on('keydown', function (e) {
    if (e.key === 'Enter') $('#btn_test_scan').click();
  });
});

function avisarSinStock(nombre) {
  alert((nombre || 'Artículo') + ' sin stock disponible');
}
