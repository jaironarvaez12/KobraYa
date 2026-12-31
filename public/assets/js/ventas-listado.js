document.addEventListener('DOMContentLoaded', () => {
    // Mantener el menú fuera del contenedor de la tabla para que no se recorte.
    document.addEventListener('show.bs.dropdown', event => {
        const boton = event.target.closest('.rocco-sale-more');
        if (!boton) return;
        const contenedor = boton.parentElement;
        const menu = contenedor.querySelector('.rocco-sale-menu');
        if (!menu) return;
        document.body.append(menu);
        boton.addEventListener('hidden.bs.dropdown', () => contenedor.append(menu), { once: true });
    });
});
