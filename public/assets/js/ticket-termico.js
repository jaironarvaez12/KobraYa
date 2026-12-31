document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('[data-thermal-ticket]');
    const ticket = modal?.querySelector('#ticket-termico');
    if (!ticket) return;
    const ancho = modal.querySelector('[data-ticket-width]');
    const boton = modal.querySelector('[data-print-ticket]');
    const aplicarAncho = () => {
        const valor = ancho.value === '58' ? '58' : '80';
        ticket.dataset.roll = valor;
        ticket.style.setProperty('--ticket-width', valor + 'mm');
        try { localStorage.setItem('rocco-ticket-ancho', valor); } catch (_) {}
    };
    try { if (localStorage.getItem('rocco-ticket-ancho') === '58') ancho.value = '58'; } catch (_) {}
    aplicarAncho(); ancho.addEventListener('change', aplicarAncho);
    boton.addEventListener('click', async () => {
        if (boton.disabled) return;
        boton.disabled = true;
        const marco = document.createElement('iframe');
        marco.title = 'Impresión del ticket';
        marco.style.cssText = 'position:fixed;left:-10000px;top:0;width:400px;height:600px;border:0';
        document.body.append(marco);
        let limpiado = false, espera;
        const limpiar = () => {
            if (limpiado) return;
            limpiado = true; clearTimeout(espera); marco.remove(); boton.disabled = false;
        };
        try {
            const doc = marco.contentDocument;
            doc.documentElement.lang = 'es';
            doc.title = 'Comprobante de venta';
            doc.body.className = 'thermal-print-page';
            doc.body.append(doc.importNode(ticket, true));
            await new Promise((resolve, reject) => {
                const css = doc.createElement('link'); css.rel = 'stylesheet'; css.href = modal.dataset.stylesheet;
                css.onload = resolve; css.onerror = () => reject(Error('No se pudo preparar el ticket para imprimir.'));
                doc.head.append(css);
            });
            const alto = Math.ceil(doc.getElementById('ticket-termico').getBoundingClientRect().height * 25.4 / 96) + 2;
            const pagina = doc.createElement('style');
            pagina.textContent = `@page { size: ${ancho.value === '58' ? 58 : 80}mm ${Math.max(40, alto)}mm; margin: 0; }`;
            doc.head.append(pagina);
            marco.contentWindow.addEventListener('afterprint', limpiar, { once: true });
            // Algunos controladores no notifican afterprint al navegador.
            espera = setTimeout(limpiar, 300000);
            marco.contentWindow.focus(); marco.contentWindow.print();
        } catch (error) { limpiar(); alert(error.message || 'No se pudo abrir la impresión. Intenta nuevamente.'); }
    });
});
