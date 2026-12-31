(() => {
    const currency = document.querySelector('[data-cart-total]')?.closest('.cart-summary')?.querySelector('small')?.textContent?.trim() || '';
    const storeKey = document.body.dataset.storeKey || location.hostname;
    const key = `store-cart:${storeKey}`;
    let cart = [];
    try { cart = JSON.parse(sessionStorage.getItem(key) || '[]'); } catch (_) { cart = []; }
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
    const money = value => Number(value).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' })[character]);
    const itemKey = item => `${item.id}|${item.color || ''}|${item.size || ''}`;
    cart = cart.map(item => ({ ...item, color: item.color || '', size: item.size || '', key: item.key || itemKey(item) }));
    const save = () => sessionStorage.setItem(key, JSON.stringify(cart));
    const subtotal = () => cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
    const deliveryCost = () => {
        if ($('[data-delivery-type]')?.value !== 'DELIVERY') return 0;
        return Number($('[data-delivery-zone]')?.dataset.deliveryPrice || 0);
    };
    const igtf = () => Math.round((subtotal() + deliveryCost()) * Number($('[data-payment-method]')?.selectedOptions?.[0]?.dataset.igtf || 0)) / 100;
    const total = () => subtotal() + deliveryCost() + igtf();
    const quantity = () => cart.reduce((sum, item) => sum + item.quantity, 0);

    function render() {
        const lines = $('[data-cart-lines]');
        if (!lines) return;
        lines.innerHTML = cart.map(item => `<article class="cart-line">
            <div class="cart-line__image">${item.image ? `<img src="${escapeHtml(item.image)}" alt="">` : escapeHtml(item.name.slice(0, 1))}</div>
            <div><strong>${escapeHtml(item.name)}</strong>${item.color || item.size ? `<em>${item.color ? `Color: ${escapeHtml(item.color)}` : ''}${item.color && item.size ? ' · ' : ''}${item.size ? `Talla: ${escapeHtml(item.size)}` : ''}</em>` : ''}<small>${currency} ${money(item.price)}</small><div class="quantity"><button type="button" data-less="${escapeHtml(item.key)}">−</button><b>${item.quantity}</b><button type="button" data-more="${escapeHtml(item.key)}">+</button></div></div>
            <button class="remove-line" type="button" data-remove="${escapeHtml(item.key)}" aria-label="Quitar ${escapeHtml(item.name)}">×</button>
        </article>`).join('');
        $$('[data-cart-count]').forEach(node => node.textContent = quantity());
        $$('[data-cart-total],[data-checkout-subtotal]').forEach(node => node.textContent = money(subtotal()));
        $$('[data-checkout-delivery]').forEach(node => node.textContent = money(deliveryCost()));
        $$('[data-checkout-igtf]').forEach(node => node.textContent = money(igtf()));
        $('[data-checkout-igtf-row]')?.toggleAttribute('hidden', igtf() <= 0);
        $$('[data-checkout-total]').forEach(node => node.textContent = money(total()));
        $('[data-cart-empty]')?.toggleAttribute('hidden', cart.length > 0);
        lines.toggleAttribute('hidden', cart.length === 0);
        $('[data-open-checkout]')?.toggleAttribute('disabled', cart.length === 0);
        const submitOrder = $('[data-submit-order]');
        if (submitOrder) submitOrder.disabled = cart.length === 0 || submitOrder.dataset.paymentReady !== '1';
        const input = $('[data-checkout-items]');
        if (input) input.value = JSON.stringify(cart.map(item => ({ id_articulo: item.id, cantidad: item.quantity, variante_color: item.color || null, variante_talla: item.size || null })));
        save();
    }

    function openCart(open = true) {
        $('[data-cart-drawer]')?.classList.toggle('open', open);
        $('[data-cart-backdrop]')?.classList.toggle('open', open);
        $('[data-cart-drawer]')?.setAttribute('aria-hidden', String(!open));
        document.body.classList.toggle('no-scroll', open);
    }
    function openCheckout(open = true) {
        $('[data-checkout-modal]')?.classList.toggle('open', open);
        $('[data-checkout-modal]')?.setAttribute('aria-hidden', String(!open));
        document.body.classList.toggle('no-scroll', open);
    }

    let pendingProduct = null;
    const decodeOptions = encoded => {
        try {
            const bytes = Uint8Array.from(atob(encoded || ''), character => character.charCodeAt(0));
            return JSON.parse(new TextDecoder().decode(bytes));
        } catch (_) { return { colores: [], tallas: [] }; }
    };
    const addItem = product => {
        product.key = itemKey(product);
        const existing = cart.find(item => item.key === product.key);
        if (existing) existing.quantity = product.service ? existing.quantity + 1 : Math.min(product.stock, existing.quantity + 1);
        else cart.push({ ...product, quantity: 1 });
        render();
        openCart(true);
    };
    const openVariant = (product, options) => {
        pendingProduct = { ...product, options, color: options.colores?.length === 1 ? options.colores[0] : '', size: options.tallas?.length === 1 ? options.tallas[0] : '' };
        $('[data-variant-name]').textContent = product.name;
        $('[data-variant-price]').textContent = money(product.price);
        const image = $('[data-variant-image]');
        image.innerHTML = product.image ? `<img src="${escapeHtml(product.image)}" alt="">` : `<span>${escapeHtml(product.name.slice(0, 1))}</span>`;
        const renderOptions = (values, rootSelector, sectionSelector, field) => {
            const section = $(sectionSelector), root = $(rootSelector);
            section.toggleAttribute('hidden', !values?.length);
            root.innerHTML = (values || []).map(value => `<button type="button" data-variant-field="${field}" data-variant-value="${escapeHtml(value)}" class="${values.length === 1 ? 'selected' : ''}">${escapeHtml(value)}</button>`).join('');
        };
        renderOptions(options.colores, '[data-color-buttons]', '[data-color-options]', 'color');
        renderOptions(options.tallas, '[data-size-buttons]', '[data-size-options]', 'size');
        $('[data-variant-error]').hidden = true;
        $('[data-variant-modal]').classList.add('open');
        $('[data-variant-modal]').setAttribute('aria-hidden', 'false');
        document.body.classList.add('no-scroll');
    };
    const closeVariant = () => {
        $('[data-variant-modal]')?.classList.remove('open');
        $('[data-variant-modal]')?.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('no-scroll');
        pendingProduct = null;
    };

    document.addEventListener('click', event => {
        const add = event.target.closest('[data-add-product]');
        if (add) {
            const product = { id: Number(add.dataset.id), name: add.dataset.name, price: Number(add.dataset.price), stock: Math.floor(Number(add.dataset.stock)), service: add.dataset.service === '1', image: add.dataset.image, color: '', size: '' };
            const options = decodeOptions(add.dataset.variantOptions);
            if ((options.colores?.length || 0) > 1 || (options.tallas?.length || 0) > 1) openVariant(product, options);
            else addItem({ ...product, color: options.colores?.[0] || '', size: options.tallas?.[0] || '' });
            return;
        }
        const more = event.target.closest('[data-more]'), less = event.target.closest('[data-less]'), remove = event.target.closest('[data-remove]');
        if (more) { const item = cart.find(i => i.key === more.dataset.more); if (item) item.quantity = item.service ? item.quantity + 1 : Math.min(item.stock, item.quantity + 1); render(); }
        if (less) { const item = cart.find(i => i.key === less.dataset.less); if (item) item.quantity = Math.max(1, item.quantity - 1); render(); }
        if (remove) { cart = cart.filter(i => i.key !== remove.dataset.remove); render(); }
        const variantOption = event.target.closest('[data-variant-field]');
        if (variantOption && pendingProduct) {
            pendingProduct[variantOption.dataset.variantField] = variantOption.dataset.variantValue;
            $$(`[data-variant-field="${variantOption.dataset.variantField}"]`).forEach(button => button.classList.toggle('selected', button === variantOption));
            $('[data-variant-error]').hidden = true;
        }
        if (event.target.closest('[data-confirm-variant]') && pendingProduct) {
            const needsColor = (pendingProduct.options.colores?.length || 0) > 0;
            const needsSize = (pendingProduct.options.tallas?.length || 0) > 0;
            if ((needsColor && !pendingProduct.color) || (needsSize && !pendingProduct.size)) { $('[data-variant-error]').hidden = false; return; }
            const { options, ...product } = pendingProduct;
            closeVariant(); addItem(product); return;
        }
        if (event.target.closest('[data-close-variant]') || event.target === $('[data-variant-modal]')) closeVariant();
        if (event.target.closest('[data-open-cart]')) openCart(true);
        if (event.target.closest('[data-close-cart]') || event.target.matches('[data-cart-backdrop]')) openCart(false);
        if (event.target.closest('[data-open-checkout]')) { render(); openCart(false); openCheckout(true); }
        if (event.target.closest('[data-close-checkout]') || event.target === $('[data-checkout-modal]')) openCheckout(false);
    });

    const filter = () => {
        const term = ($('[data-product-search]')?.value || '').trim().toLowerCase();
        const category = $('[data-category-filter]')?.value || '';
        let visible = 0;
        $$('[data-product-card]').forEach(card => {
            const show = (!term || card.dataset.search.includes(term)) && (!category || card.dataset.category === category);
            card.hidden = !show; if (show) visible++;
        });
        $('[data-empty-filter]')?.toggleAttribute('hidden', visible > 0);
    };
    $('[data-product-search]')?.addEventListener('input', filter);
    $('[data-category-filter]')?.addEventListener('change', filter);
    $$('[data-collection-link]').forEach(link => link.addEventListener('click', () => {
        const select = $('[data-category-filter]');
        if (!select) return;
        const requested = link.dataset.collectionLink;
        const option = [...select.options].find(item => item.value.includes(requested));
        if (option) { select.value = option.value; filter(); }
    }));
    const requestedCategory = new URLSearchParams(location.search).get('categoria');
    if (requestedCategory && $('[data-category-filter]')) {
        const option = [...$('[data-category-filter]').options].find(item => item.value.includes(requestedCategory));
        if (option) { $('[data-category-filter]').value = option.value; filter(); }
    }
    const syncDeliveryFields = () => {
        const delivery = $('[data-delivery-type]')?.value === 'DELIVERY';
        $('[data-delivery-address]')?.toggleAttribute('hidden', !delivery);
        $('[data-delivery-address] textarea')?.toggleAttribute('required', delivery);
        $('[data-delivery-zone-search]')?.toggleAttribute('required', delivery);
        if (!delivery) $('[data-delivery-zone-search]')?.setCustomValidity('');
        render();
    };
    $('[data-delivery-type]')?.addEventListener('change', syncDeliveryFields);
    const normalizeText = value => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
    const deliveryZone = $('[data-delivery-zone]');
    const deliveryZoneSearch = $('[data-delivery-zone-search]');
    const deliveryZoneOptions = $$('[data-delivery-zone-option]');
    const deliveryZoneSummary = $('[data-delivery-zone-summary]');
    const syncZoneSearch = () => {
        const option = deliveryZoneOptions.find(item => item.dataset.zoneId === deliveryZone?.value);
        if (deliveryZoneSearch && option?.value) deliveryZoneSearch.value = option.value;
        if (deliveryZone && option) deliveryZone.dataset.deliveryPrice = option.dataset.deliveryPrice || '0';
        if (deliveryZoneSummary) deliveryZoneSummary.textContent = option
            ? `Tarifa ${currency} ${money(option.dataset.deliveryPrice || 0)}`
            : 'Selecciona una zona de la lista para calcular el delivery.';
        deliveryZoneSearch?.setCustomValidity('');
        render();
    };
    deliveryZoneSearch?.addEventListener('input', () => {
        const term = normalizeText(deliveryZoneSearch.value);
        const match = deliveryZoneOptions.find(option => normalizeText(option.value) === term);
        if (deliveryZone) {
            deliveryZone.value = match?.dataset.zoneId || '';
            deliveryZone.dataset.deliveryPrice = match?.dataset.deliveryPrice || '0';
        }
        if (deliveryZoneSummary) deliveryZoneSummary.textContent = match
            ? `Tarifa ${currency} ${money(match.dataset.deliveryPrice || 0)}`
            : 'Selecciona una zona de la lista para calcular el delivery.';
        deliveryZoneSearch.setCustomValidity(deliveryZoneSearch.value && !match ? 'Selecciona una zona de la lista.' : '');
        render();
    });
    if (deliveryZone?.value) syncZoneSearch();
    syncDeliveryFields();

    const syncPayment = () => {
        render();
        const option = $('[data-payment-method]')?.selectedOptions?.[0];
        const selected = Boolean(option?.value);
        const requiresReceipt = option?.dataset.requiresReceipt === '1';
        const details = option?.dataset.paymentDetails?.trim() || '';
        const detailsPanel = $('[data-payment-details-panel]');
        const proof = $('[data-payment-proof]');
        const proofInput = $('[data-payment-proof-input]');

        detailsPanel?.toggleAttribute('hidden', !selected);
        if ($('[data-payment-instructions]')) {
            $('[data-payment-instructions]').textContent = details || 'La tienda confirmará los datos vigentes de este método al revisar el pedido.';
        }
        proof?.toggleAttribute('hidden', !selected);
        proofInput?.toggleAttribute('required', selected && requiresReceipt);
        if ($('[data-proof-required-label]')) {
            $('[data-proof-required-label]').textContent = requiresReceipt ? '(obligatorio)' : '(opcional)';
        }
    };
    $('[data-payment-method]')?.addEventListener('change', syncPayment);
    syncPayment();

    $('[data-payment-proof-input]')?.addEventListener('change', event => {
        const preview = $('[data-payment-proof-preview]');
        const file = event.currentTarget.files?.[0];
        if (!preview) return;
        if (!file) {
            preview.removeAttribute('src');
            preview.hidden = true;
            return;
        }
        preview.src = URL.createObjectURL(file);
        preview.hidden = false;
    });

    $('[data-use-location]')?.addEventListener('click', event => {
        const button = event.currentTarget;
        const input = $('[name="ubicacion_google_maps"]');
        const status = $('[data-location-status]');
        if (!navigator.geolocation) {
            if (status) status.textContent = 'Tu navegador no permite obtener la ubicación. Puedes pegar un enlace de Google Maps.';
            return;
        }
        button.disabled = true;
        button.textContent = 'Obteniendo ubicación…';
        if (status) status.textContent = 'Autoriza el acceso a tu ubicación en el navegador.';
        navigator.geolocation.getCurrentPosition(position => {
            const latitude = position.coords.latitude.toFixed(6);
            const longitude = position.coords.longitude.toFixed(6);
            if (input) input.value = `https://www.google.com/maps?q=${latitude},${longitude}`;
            if (status) status.textContent = 'Ubicación lista. Se incluirá en el mensaje de WhatsApp.';
            button.disabled = false;
            button.textContent = '✓ Ubicación agregada';
        }, error => {
            if (status) status.textContent = error.code === 1
                ? 'No se autorizó la ubicación. Puedes pegar un enlace de Google Maps.'
                : 'No pudimos obtener la ubicación. Intenta de nuevo o pega un enlace.';
            button.disabled = false;
            button.textContent = '⌖ Usar mi ubicación actual';
        }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 });
    });
    $('[data-checkout-form]')?.addEventListener('submit', event => {
        if (!cart.length) { event.preventDefault(); return; }
        const button = $('[data-submit-order]'); if (button) { button.disabled = true; button.textContent = 'Enviando pedido…'; }
    });
    if (document.querySelector('.store-alert.error')) openCheckout(true);
    render();
})();
