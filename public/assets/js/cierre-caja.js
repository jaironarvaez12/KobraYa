document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('[data-cierre-caja]');
    if (!modal) return;
    const contenedor = modal.querySelector('[data-cierre-recuentos]');
    const error = modal.querySelector('[data-cierre-error]');
    const boton = modal.querySelector('[data-guardar-cierre]');
    const pendientesPanel = modal.querySelector('[data-cierre-pendientes]');
    const formato = new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let monedas = [], historial = null;
    const mostrarError = mensaje => { error.textContent = mensaje; error.classList.remove('d-none'); };
    const limpiarError = () => error.classList.add('d-none');
    const calcular = () => monedas.forEach((fila, i) => {
        const bloque = contenedor.querySelector(`[data-conteo="${i}"]`);
        const contado = Number(bloque.querySelector('[data-contado]').value || 0);
        const remanente = Number(bloque.querySelector('[data-remanente]').value || 0);
        const diferencia = Math.round((contado - fila.efectivo_teorico) * 100) / 100;
        bloque.querySelector('[data-diferencia]').textContent = formato.format(diferencia) + (diferencia < 0 ? ' · Faltante' : diferencia > 0 ? ' · Sobrante' : ' · Cuadrada');
        bloque.querySelector('[data-diferencia]').classList.toggle('text-danger-600', diferencia !== 0);
        bloque.querySelector('[data-retirado]').textContent = formato.format(contado - remanente);
    });
    modal.addEventListener('show.bs.modal', async () => {
        limpiarError(); boton.disabled = true; monedas = [];
        pendientesPanel.hidden = true;
        historial = document.getElementById('id_historial_caja')?.value;
        contenedor.textContent = 'Cargando totales…';
        if (!historial) { mostrarError('No hay una sesión de caja seleccionada.'); return; }
        try {
            const respuesta = await fetch(modal.dataset.totalesUrl.replace(':id', historial), { headers: { Accept: 'application/json' } });
            const datos = await respuesta.json();
            if (!respuesta.ok) throw Error(datos.message || 'No se pudieron consultar los totales.');
            const pendientes = datos.pendientes_cierre || { total: 0 };
            if (pendientes.total > 0) {
                pendientesPanel.hidden = false;
                pendientesPanel.querySelector('[data-pendientes-total]').textContent = pendientes.total;
                const lista = pendientesPanel.querySelector('ul'); lista.replaceChildren();
                (pendientes.detalle || []).forEach(cuenta => {
                    const item = document.createElement('li');
                    item.textContent = cuenta.nombre + (cuenta.desde ? ' · Abierta desde ' + cuenta.desde : ' · Pendiente de resolver');
                    lista.append(item);
                });
                pendientesPanel.querySelector('[data-ver-mesas]')?.toggleAttribute('hidden', !pendientes.mesas);
                pendientesPanel.querySelector('[data-ver-cuentas]')?.toggleAttribute('hidden', !pendientes.cuentas);
                contenedor.textContent = ''; return;
            }
            monedas = datos.monedas || [];
            contenedor.innerHTML = '';
            monedas.forEach((fila, i) => {
                const bloque = document.createElement('section');
                bloque.className = 'rocco-cash-count'; bloque.dataset.conteo = i;
                const titulo = document.createElement('h3'); titulo.className = 'fs-6'; titulo.textContent = fila.moneda === 'SIN_MONEDA' ? 'Histórico sin moneda registrada' : fila.moneda;
                bloque.append(titulo);
                const conceptos = [['Fondo inicial',fila.fondo_inicial],['Cobros en efectivo',fila.total_efectivo],['Cambio entregado',fila.cambio],['Abonos recibidos en caja',fila.abonos_efectivo],['Pagos desde caja',fila.pagos_efectivo],['Cobros bancarios',fila.total_banco],['Otros medios',fila.total_otros],['Efectivo esperado',fila.efectivo_teorico]];
                const lista = document.createElement('dl'); lista.className = 'rocco-cash-concepts';
                conceptos.forEach(([etiqueta, valor]) => { const grupo=document.createElement('div'), dt=document.createElement('dt'), dd=document.createElement('dd'); dt.textContent=etiqueta;dd.textContent=formato.format(valor);grupo.append(dt,dd);lista.append(grupo); });
                bloque.append(lista);
                bloque.insertAdjacentHTML('beforeend', `<div class="row g-3"><div class="col-md-6"><label class="form-label" for="contado-${i}">Efectivo contado *</label><input class="form-control" id="contado-${i}" data-contado type="number" min="0" step="0.01" placeholder="0,00" required></div><div class="col-md-6"><label class="form-label" for="remanente-${i}">Fondo que dejas en caja</label><input class="form-control" id="remanente-${i}" data-remanente type="number" min="0" step="0.01" value="0"></div></div><div class="rocco-cash-result"><span>Diferencia <strong data-diferencia></strong></span><span>Efectivo a retirar <strong data-retirado></strong></span></div>`);
                contenedor.append(bloque);
            });
            boton.disabled = !monedas.length; calcular();
        } catch (e) { contenedor.textContent = ''; mostrarError(e.message); }
    });
    contenedor.addEventListener('input', calcular);
    boton.addEventListener('click', async () => {
        limpiarError();
        const entradas = [...contenedor.querySelectorAll('[data-contado],[data-remanente]')];
        for (const campo of entradas) if (!campo.checkValidity() || (campo.hasAttribute('data-contado') && campo.value === '')) { campo.reportValidity(); campo.focus(); return; }
        const recuentos = monedas.map((fila,i) => { const bloque=contenedor.querySelector(`[data-conteo="${i}"]`);return {moneda:fila.moneda,efectivo_recuento:Number(bloque.querySelector('[data-contado]').value),efectivo_remanente:Number(bloque.querySelector('[data-remanente]').value || 0)}; });
        if (!confirm('¿Confirmar el cierre? Los importes y las diferencias quedarán registrados.')) return;
        boton.disabled = true;
        try {
            const respuesta = await fetch(modal.dataset.guardarUrl, { method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({id_historial_caja:historial,recuentos,observaciones_cierre:document.getElementById('observaciones-cierre').value}) });
            const datos = await respuesta.json();
            if (!respuesta.ok) throw Error(Object.values(datos.errors || {}).flat().join(' ') || datos.message || 'No se pudo guardar el cierre.');
            sessionStorage.removeItem('id_historial_caja');
            if (datos.requiere_revision) alert('Cierre registrado con diferencias. Se generó una alerta para revisión.');
            location.assign(modal.dataset.regresoUrl);
        } catch (e) { mostrarError(e.message);boton.disabled=false; }
    });
});
