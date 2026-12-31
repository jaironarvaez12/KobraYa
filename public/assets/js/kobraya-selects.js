(function () {
    'use strict';
    var source = document.currentScript;
    var serial = 0;
    var language = {
        noResults: function () { return 'No hay coincidencias'; },
        searching: function () { return 'Buscando…'; },
        errorLoading: function () { return 'No se pudieron cargar las opciones'; },
        inputTooShort: function (args) { return 'Escribe '+(args.minimum-args.input.length)+' carácter(es) más para buscar'; },
        inputTooLong: function (args) { return 'Elimina '+(args.input.length-args.maximum)+' carácter(es)'; },
        loadingMore: function () { return 'Cargando más opciones…'; },
        maximumSelected: function (args) { return 'Puedes seleccionar hasta '+args.maximum+' opciones'; }
    };

    function load(url) {
        return new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = url; script.onload = resolve; script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    function start($) {
        var pending = new Set();
        var frame = null;

        function refresh(select) {
            var widget = $(select).data('select2');
            if (!widget) return;
            // Actualizar la vista sin emitir change: el selector de sucursal envía su formulario.
            widget.dataAdapter.current(function (data) { widget.trigger('selection:update', {data: data}); });
        }

        function label(select) {
            var explicit = select.getAttribute('aria-label');
            var associated = select.labels && select.labels[0];
            return explicit || (associated && associated.textContent.trim().replace(/\s+/g, ' ')) || select.name || 'Seleccionar opción';
        }

        function clearError(select, force) {
            if (!force && !select.validity.valid) return;
            var widget = $(select).data('select2');
            if (widget) widget.$selection.removeAttr('aria-invalid aria-errormessage');
            var error = document.getElementById(select.dataset.kobrayaError);
            if (error) error.hidden = true;
        }

        function enhance(select) {
            if (!select.isConnected || select.closest('[data-native-select]') || select.size > 1) return;
            var $select = $(select);
            var widget = $select.data('select2');
            // Los selectores de productos remotos mantienen su configuración AJAX.
            if (!widget && (select.matches('.js-articulos') || select.hasAttribute('data-ajax--url'))) return;
            if (!widget) {
                var modal = select.closest('.modal');
                var empty = select.options.length && select.options[0].value === '';
                var options = {
                    theme: 'kobraya', width: select.style.width || '100%',
                    dropdownParent: $(modal || document.body),
                    minimumResultsForSearch: select.options.length > 6 || select.querySelector('optgroup') ? 0 : Infinity,
                    language: language
                };
                if (empty) {
                    options.placeholder = select.dataset.placeholder || select.options[0].textContent || 'Seleccionar…';
                    options.allowClear = !select.required;
                }
                $select.select2(options);
                widget = $select.data('select2');
            }
            if (select.dataset.kobrayaSelect === 'ready') return;
            select.dataset.kobrayaSelect = 'ready';
            var sidebar = !!select.closest('.rocco-store-panel');
            widget.$container.addClass('kobraya-select2').toggleClass('kobraya-select2--sidebar', sidebar)
                .toggleClass('kobraya-select2--compact', !!select.closest('.input-group, .dt-length, .platform-users-filters, .rocco-pos-header'));
            widget.$dropdown.addClass('kobraya-select2-dropdown').toggleClass('kobraya-select2-dropdown--sidebar', sidebar);
            widget.$selection.attr('aria-label', label(select));
            var associated = select.labels && select.labels[0];
            if (associated) {
                if (!associated.id) associated.id = 'kobraya-select-label-'+(++serial);
                var currentLabel = widget.$selection.attr('aria-labelledby');
                widget.$selection.attr('aria-labelledby', associated.id+(currentLabel ? ' '+currentLabel : ''));
            }
            if (select.required) widget.$selection.attr('aria-required', 'true');
            $select.on('select2:open.kobraya', function () {
                var search = widget.$dropdown.find('.select2-search__field');
                search.attr('aria-label', 'Buscar en '+label(select)).attr('placeholder', select.dataset.searchPlaceholder || 'Escribe para buscar…');
                if (search.is(':visible')) search.trigger('focus');
            }).on('change.kobraya', function () { clearError(select); });
            select.addEventListener('invalid', function (event) {
                event.preventDefault();
                var errorId = select.dataset.kobrayaError || ('kobraya-select-error-'+(++serial));
                select.dataset.kobrayaError = errorId;
                var error = document.getElementById(errorId);
                if (!error) {
                    error = document.createElement('small'); error.id = errorId; error.className = 'kobraya-select-error';
                    widget.$container[0].insertAdjacentElement('afterend', error);
                }
                error.textContent = select.validationMessage; error.hidden = false;
                widget.$selection.attr({'aria-invalid': 'true', 'aria-errormessage': errorId});
                widget.$selection[0].focus();
            });
        }

        function schedule(select) {
            pending.add(select);
            if (frame !== null) return;
            frame = requestAnimationFrame(function () {
                frame = null;
                pending.forEach(function (item) { if (item.isConnected) { enhance(item); refresh(item); } });
                pending.clear();
            });
        }

        document.querySelectorAll('select').forEach(enhance);
        document.addEventListener('reset', function (event) {
            requestAnimationFrame(function () {
                event.target.querySelectorAll('select').forEach(function (select) { refresh(select); clearError(select, true); });
            });
        });
        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                var select = mutation.target.closest && mutation.target.closest('select');
                if (select) schedule(select);
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.matches('select')) schedule(node);
                    node.querySelectorAll('select').forEach(schedule);
                });
            });
        }).observe(document.body, {childList: true, subtree: true});
    }

    (async function () {
        try {
            if (!window.jQuery) await load(source.dataset.jquerySrc);
            if (!window.jQuery.fn.select2) await load(source.dataset.select2Src);
            window.jQuery.fn.select2.defaults.set('language', language);
            window.jQuery(function () { start(window.jQuery); });
        } catch (error) {
            // El control HTML sigue funcionando si no se puede cargar la mejora visual.
            console.warn('No se pudo cargar la presentación de los selectores de KobraYa.');
        }
    })();
})();
