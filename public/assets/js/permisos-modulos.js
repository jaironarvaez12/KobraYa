document.querySelectorAll('.rocco-permission-table').forEach((table) => {
    table.addEventListener('change', (event) => {
        if (!event.target.matches('input[type="checkbox"]')) return;

        const row = event.target.closest('tr');
        const view = row.querySelector('input[value="ver"]');
        if (event.target !== view && event.target.checked) view.checked = true;
        if (event.target === view && !view.checked) {
            row.querySelectorAll('input[type="checkbox"]').forEach((input) => {
                input.checked = false;
            });
        }
    });
});

if (location.hash.startsWith('#perfil-')) {
    const profile = document.getElementById(location.hash.slice(1));
    if (profile?.matches('details.rocco-profile')) profile.open = true;
}
