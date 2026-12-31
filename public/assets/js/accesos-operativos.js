(() => {
    const restrictions = JSON.parse(document.getElementById('rocco-restricciones').textContent);
    if (!restrictions.length) return;

    const denied = (url, method = 'GET') => {
        const target = new URL(url, location.href);
        if (target.origin !== location.origin) return false;
        const parts = decodeURIComponent(target.pathname).split('/');
        return restrictions.some((rule) => {
            const template = decodeURIComponent(rule.path).split('/');
            return rule.method === method && template.length === parts.length
                && template.every((part, index) => part.startsWith('{') || part === parts[index]);
        });
    };

    const update = () => {
        document.querySelectorAll('a[href], tr[data-url]').forEach((element) => {
            const url = element.dataset.url || element.getAttribute('href');
            if (!url || url.startsWith('#') || !denied(url)) return;
            if (element.matches('tr')) {
                element.removeAttribute('data-url');
                element.removeAttribute('tabindex');
                element.dataset.rowAccessDenied = 'true';
            } else {
                element.hidden = true;
                element.dataset.accessDenied = 'true';
            }
        });
        document.querySelectorAll('form[action]').forEach((form) => {
            const method = (form.querySelector('input[name="_method"]')?.value || form.method).toUpperCase();
            if (!denied(form.action, method)) return;
            form.querySelectorAll('button:not([type="button"]):not([type="reset"]), input[type="submit"]').forEach((button) => {
                button.hidden = true;
                button.disabled = true;
                button.dataset.accessDenied = 'true';
            });
            const modal = form.closest('.modal');
            if (modal) {
                document.querySelectorAll('[data-bs-target]').forEach((button) => {
                    if (button.dataset.bsTarget === '#' + modal.id) {
                        button.hidden = true;
                        button.dataset.accessDenied = 'true';
                    }
                });
            }
        });
    };

    update();
    document.addEventListener('click', (event) => {
        if (event.target.closest('tr[data-row-access-denied]') && !event.target.closest('a, button, input, select')) {
            event.stopPropagation();
        }
    }, true);
    let pending = false;
    new MutationObserver(() => {
        if (pending) return;
        pending = true;
        requestAnimationFrame(() => { pending = false; update(); });
    }).observe(document.body, { childList: true, subtree: true });
})();
