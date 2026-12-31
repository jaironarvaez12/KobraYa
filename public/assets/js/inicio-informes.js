(() => {
    'use strict';
    if (typeof ApexCharts === 'undefined') return;
    const numero = new Intl.NumberFormat('es-VE', { maximumFractionDigits: 2 });
    const base = {
        chart: { height: 280, fontFamily: 'Inter, sans-serif', toolbar: { show: false }, animations: { enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches } },
        colors: ['#3882F6', '#0d9488'],
        dataLabels: { enabled: false },
        stroke: { width: [0, 3], curve: 'straight' },
        plotOptions: { bar: { borderRadius: 4, columnWidth: '45%' } },
        grid: { borderColor: '#e8edf4', strokeDashArray: 4 },
        legend: { position: 'top', horizontalAlign: 'left' },
        yaxis: { labels: { formatter: (valor) => numero.format(valor) } },
        tooltip: { y: { formatter: (valor) => valor == null ? 'Costo pendiente' : numero.format(valor) } },
        noData: { text: 'No hay datos para este período' },
    };
    document.querySelectorAll('[data-grafica-facturacion]').forEach((elemento) => {
        const datos = JSON.parse(elemento.querySelector('[data-chart-values]').textContent);
        const etiquetas = datos.meses.map((fila) => new Date(fila.mes + '-01T12:00:00').toLocaleDateString('es-VE', { month: 'short', year: '2-digit' }));
        new ApexCharts(elemento, { ...base, chart: { ...base.chart, type: 'line' },
            series: [
                { name: 'Facturación neta · ' + datos.moneda, type: 'column', data: datos.meses.map((fila) => fila.ingresos) },
                { name: 'Utilidad bruta · ' + datos.moneda, type: 'line', data: datos.meses.map((fila) => fila.ganancia) },
            ], xaxis: { categories: etiquetas },
        }).render();
    });
    document.querySelectorAll('[data-grafica-vencimientos]').forEach((elemento) => {
        const datos = JSON.parse(elemento.querySelector('[data-chart-values]').textContent);
        const tramos = ['vencidas', 'semana', 'mes', 'despues'];
        new ApexCharts(elemento, { ...base, chart: { ...base.chart, type: 'bar' }, stroke: { width: 0 },
            series: ['cobrar', 'pagar'].map((tipo) => ({ name: (tipo === 'cobrar' ? 'Por cobrar' : 'Por pagar') + ' · ' + datos.moneda,
                data: tramos.map((tramo) => Number(datos[tipo]?.[tramo] || 0)) })),
            xaxis: { categories: ['Ya vencidas', 'Hoy a 7 días', '8 a 30 días', 'Más de 30 días'] },
            responsive: [{ breakpoint: 600, options: { chart: { height: 320 }, plotOptions: { bar: { horizontal: true } }, stroke: { width: 0 } } }],
        }).render();
    });
})();
