document.querySelectorAll('[data-clasificacion]').forEach((bloque) => {
    const selector = bloque.querySelector('select');
    const campos = bloque.querySelector('[data-nueva-clasificacion]');
    const nombre = campos.querySelector('[data-nombre-nuevo]');
    const actualizar = () => {
        const nuevo = selector.value === 'nueva';
        campos.hidden = !nuevo;
        campos.querySelectorAll('input').forEach((campo) => { campo.disabled = !nuevo; });
        nombre.required = nuevo;
    };

    selector.addEventListener('change', () => {
        actualizar();
        if (!campos.hidden) nombre.focus();
    });
    actualizar();
});

document.querySelectorAll('[name="tipo_articulo"]').forEach((selector) => {
    const seccion = selector.closest('form').querySelector('[data-stock-section]');
    const actualizar = () => { if (seccion) seccion.hidden = selector.value !== 'PRODUCTO'; const kit = selector.closest('form').querySelector('[data-kit-section]'); if (kit) { kit.hidden = selector.value !== 'COMPUESTO'; kit.querySelectorAll('input,select,button').forEach(c => c.disabled = kit.hidden); } }; 
    selector.addEventListener('change', actualizar);
    actualizar();
});

function precioVentaSinIva(formulario, valor) {
    const incluye = formulario.querySelector('#precio_iva')?.value === 'INCLUIDO';
    const tasa = Number(formulario.querySelector('#id_iva')?.selectedOptions[0]?.dataset.porcentaje || 0);
    return incluye ? valor / (1 + tasa / 100) : valor;
}

document.querySelectorAll('[data-precio-iva]').forEach((panel) => {
    const formulario = panel.closest('form');
    const selector = panel.querySelector('#precio_iva');
    const resumen = formulario.querySelector('[data-resumen-iva]');
    const formato = new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const dinero = valor => (panel.dataset.moneda === 'VES' ? 'Bs.' : panel.dataset.moneda) + ' ' + formato.format(valor);
    const actualizar = () => {
        const impuesto = formulario.querySelector('#id_iva');
        const valorTasa = impuesto?.selectedOptions[0]?.dataset.porcentaje;
        const tasa = valorTasa === undefined ? NaN : Number(valorTasa);
        resumen.querySelector('[data-tasa-iva]').textContent = Number.isFinite(tasa) ? 'IVA aplicable: ' + formato.format(tasa) + ' %' : 'Selecciona el impuesto aplicable';
        panel.querySelector('[data-precio-iva-ayuda]').textContent = selector.value === 'INCLUIDO'
            ? 'Escribe el precio final. El IVA ya está incluido.'
            : 'El IVA se suma al precio que escribas.';
        resumen.querySelectorAll('[data-desglose-iva]').forEach(bloque => {
            const campo = formulario.querySelector('#' + bloque.dataset.desgloseIva);
            const valor = campo.valueAsNumber;
            const valido = Number.isFinite(valor) && valor >= 0 && Number.isFinite(tasa)
                && !(bloque.dataset.desgloseIva === 'precio_mayor' && valor === 0);
            const base = valido ? precioVentaSinIva(formulario, valor) : NaN;
            const total = selector.value === 'INCLUIDO' ? valor : base * (1 + tasa / 100);
            bloque.querySelector('[data-iva-base]').textContent = valido ? dinero(base) : '—';
            bloque.querySelector('[data-iva-monto]').textContent = valido ? dinero(total - base) : '—';
            bloque.querySelector('[data-iva-total]').textContent = valido ? dinero(total) : '—';
        });
    };
    formulario.addEventListener('input', actualizar);
    formulario.addEventListener('change', actualizar);
    formulario.addEventListener('reset', () => setTimeout(actualizar, 0));
    actualizar();
});

document.querySelectorAll('[data-ganancia]').forEach((calculadora) => {
    const formulario = calculadora.closest('form');
    const costo = formulario.querySelector('#precio_compra');
    const mensaje = calculadora.querySelector('[data-error-ganancia]');
    const porcentajeLocal = new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const porcentajePequeno = new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 6 });
    const montoLocal = new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const moneda = formulario.querySelector('[name="moneda_precio"]')?.value || '';

    calculadora.querySelectorAll('[data-aplicar-ganancia]').forEach((boton) => {
        const clave = boton.dataset.aplicarGanancia;
        const campoPrecio = formulario.querySelector('#' + clave);
        const entrada = calculadora.querySelector('#ganancia_' + clave);
        const resultado = formulario.querySelector('[data-ganancia-actual="' + clave + '"]');
        const indicador = resultado.closest('[data-profit-feedback]');
        const descripcion = indicador.querySelector('[data-profit-message]');

        const mostrarGanancia = () => {
            const base = costo.valueAsNumber;
            const precio = precioVentaSinIva(formulario, campoPrecio.valueAsNumber);
            indicador.dataset.estado = 'pendiente';
            campoPrecio.classList.remove('rocco-price-below-cost');
            resultado.textContent = '—';
            if (clave === 'precio_mayor' && !(campoPrecio.valueAsNumber > 0)) {
                descripcion.textContent = 'Opcional · Sin precio al mayor definido.';
                mensaje.textContent = '';
                return;
            }
            if (Number.isFinite(precio) && precio >= 0 && Number.isFinite(base) && base > 0) {
                const diferencia = precio - base;
                const porcentaje = diferencia / base * 100;
                const formato = porcentaje !== 0 && Math.abs(porcentaje) < .005 ? porcentajePequeno : porcentajeLocal;
                resultado.textContent = (porcentaje > 0 ? '+' : '') + formato.format(porcentaje) + ' %';
                indicador.dataset.estado = diferencia < 0 ? 'perdida' : (diferencia > 0 ? 'ganancia' : 'equilibrio');
                campoPrecio.classList.toggle('rocco-price-below-cost', diferencia < 0);
                const monto = (moneda === 'VES' ? 'Bs.' : moneda) + ' ' + montoLocal.format(Math.abs(diferencia));
                descripcion.textContent = diferencia < 0
                    ? 'Por debajo del costo · Pierdes ' + monto + ' por unidad.'
                    : (diferencia > 0 ? 'Ganas ' + monto + ' por unidad, antes de impuestos.' : 'Precio igual al costo · Sin ganancia.');
            } else {
                descripcion.textContent = !(base > 0)
                    ? 'Ingresa un costo mayor que cero para calcular el porcentaje.'
                    : 'Ingresa un precio de venta para ver la ganancia.';
            }
            mensaje.textContent = '';
        };

        boton.addEventListener('click', () => {
            const base = costo.valueAsNumber;
            const porcentaje = entrada.valueAsNumber;
            if (!(base > 0) || !Number.isFinite(porcentaje) || porcentaje < 0) {
                mensaje.textContent = 'Ingresa un costo mayor que cero y un porcentaje válido.';
                return;
            }

            const factorIva = precioVentaSinIva(formulario, 1);
            const precio = base * (1 + porcentaje / 100) / factorIva;
            if (!Number.isFinite(precio) || precio >= 1e21) {
                mensaje.textContent = 'El precio calculado supera el límite del formulario.';
                return;
            }
            campoPrecio.value = precio.toFixed(2);
            campoPrecio.dispatchEvent(new Event('input', { bubbles: true }));
            mostrarGanancia();
        });

        costo.addEventListener('input', mostrarGanancia);
        costo.addEventListener('change', mostrarGanancia);
        campoPrecio.addEventListener('input', mostrarGanancia);
        campoPrecio.addEventListener('change', mostrarGanancia);
        formulario.querySelector('#precio_iva')?.addEventListener('change', mostrarGanancia);
        formulario.querySelector('#id_iva')?.addEventListener('change', mostrarGanancia);
        formulario.addEventListener('reset', () => setTimeout(mostrarGanancia, 0));
        mostrarGanancia();
    });
});

document.querySelectorAll('[data-precios-bcv]').forEach((panel) => {
    const formulario = panel.closest('form');
    const factor = panel.dataset.factor === '' ? NaN : Number(panel.dataset.factor);
    const moneda = panel.dataset.moneda === 'VES' ? 'Bs.' : 'USD';
    const formato = new Intl.NumberFormat('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const actualizar = () => {
      const nota = panel.querySelector('[data-bcv-iva]');
      if (nota) nota.textContent = formulario.querySelector('#precio_iva')?.value === 'INCLUIDO' ? 'los precios de venta incluyen IVA' : 'los precios de venta no incluyen IVA';
      panel.querySelectorAll('[data-equivalente]').forEach((salida) => {
        const campo = formulario.querySelector('#' + salida.dataset.equivalente);
        const valor = campo?.valueAsNumber;
        salida.textContent = campo?.value !== '' && Number.isFinite(valor) && Number.isFinite(factor)
            ? moneda + ' ' + formato.format(valor * factor) : '—';
      });
    };
    formulario.addEventListener('input', actualizar);
    formulario.addEventListener('change', actualizar);
    actualizar();
});
