document.addEventListener('DOMContentLoaded', () => {
    const mostrarSalida = () => {
        if (location.hash !== '#salida-inventario') return;
        const salida = document.getElementById('salida-inventario');
        if (!salida) return;
        salida.open = true;
        requestAnimationFrame(() => salida.scrollIntoView({ block: 'start' }));
    };
    mostrarSalida();
    window.addEventListener('hashchange', mostrarSalida);
});
