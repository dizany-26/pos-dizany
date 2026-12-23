(function () {
    'use strict';

    const searchableNames = /(producto|proveedor|cliente|usuario|responsable|categoria|marca|empresa)/i;
    const excludedSelects = /(?:barcode.*camera|camera.*select)/i;

    function initSelect(select) {
        if (!window.jQuery?.fn?.select2 || !select.matches('select')) return;
        if (select.classList.contains('select2-hidden-accessible')) return;
        if (select.classList.contains('swal2-select') || select.closest('.swal2-popup')) return;
        // Flatpickr usa un <select> propio para el mes. Convertirlo a Select2
        // rompe el encabezado del calendario y termina ocultando el año.
        if (select.closest('.flatpickr-calendar')) return;
        if (select.dataset.nativeSelect !== undefined || excludedSelects.test(select.id || '')) return;
        if (select.closest('[data-native-controls]')) return;
        select.classList.add('form-select');

        const options = Array.from(select.options);
        const firstEmpty = options.find(option => option.value === '');
        const identity = `${select.name || ''} ${select.id || ''}`;
        const searchable = select.dataset.selectSearch === 'true'
            || (select.dataset.selectSearch !== 'false' && (options.length > 8 || searchableNames.test(identity)));
        const modal = select.closest('.modal');
        const configuredParent = select.dataset.selectDropdownParent;
        const resolvedParent = configuredParent === 'body'
            ? document.body
            : (configuredParent ? document.querySelector(configuredParent) : null) || (modal ? document.body : null) || document.body;

        window.jQuery(select).select2({
            width: '100%',
            placeholder: firstEmpty?.textContent?.trim() || 'Seleccionar...',
            allowClear: Boolean(firstEmpty),
            minimumResultsForSearch: searchable ? 0 : Infinity,
            dropdownCssClass: 'ui-modern-select-dropdown',
            dropdownParent: window.jQuery(resolvedParent)
        });

        if (modal && resolvedParent === document.body) {
            window.jQuery(select)
                .off('select2:open.uiModalFocus select2:close.uiModalFocus')
                .on('select2:open.uiModalFocus', function () {
                    const instance = window.bootstrap?.Modal?.getInstance(modal);
                    if (modal.dataset.bsFocus !== 'false' && instance?._config?.focus !== false) {
                        instance?._focustrap?.deactivate();
                    }
                })
                .on('select2:close.uiModalFocus', function () {
                    const instance = window.bootstrap?.Modal?.getInstance(modal);
                    if (modal.dataset.bsFocus !== 'false' && instance?._config?.focus !== false) {
                        instance?._focustrap?.activate();
                    }
                });
        }

        // Select2 actualiza el <select> oculto mediante jQuery. Algunas pantallas
        // escuchan el evento nativo para ejecutar sus filtros; este puente mantiene
        // ambos mecanismos sincronizados sin obligar a cada vista a conocer Select2.
        let nativeChangeAt = 0;
        select.addEventListener('change', () => {
            nativeChangeAt = window.performance.now();
        });

        window.jQuery(select)
            .off('select2:select.uiNativeBridge select2:clear.uiNativeBridge')
            .on('select2:select.uiNativeBridge select2:clear.uiNativeBridge', function () {
                if (window.performance.now() - nativeChangeAt < 50) return;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            });

        if (searchable) {
            window.jQuery(select).on('select2:open.uiModernControls', function () {
                const input = document.querySelector('.select2-container--open .select2-search__field');
                if (!input) return;
                input.placeholder = 'Buscar...';
                input.focus();
            });
        }
    }

    function initCalendar(input) {
        if (typeof window.flatpickr !== 'function' || input._flatpickr) return;
        if (input.dataset.nativeCalendar !== undefined || input.closest('[data-native-controls]')) return;

        const isDateTime = input.type === 'datetime-local';
        window.flatpickr(input, {
            locale: 'es',
            dateFormat: isDateTime ? 'Y-m-d\\TH:i' : 'Y-m-d',
            altInput: true,
            altFormat: isDateTime ? 'd F Y, H:i' : 'd F Y',
            enableTime: isDateTime,
            time_24hr: true,
            allowInput: true,
            disableMobile: true,
            minDate: input.min || undefined,
            maxDate: input.max || undefined
        });
    }

    function hydrateTableCardLabels(table) {
        if (!table?.matches?.('.theme-shell table') || table.dataset.noCard !== undefined) return;
        const tbody = table.tBodies?.[0];
        if (!tbody) return;

        const headerCells = Array.from(table.tHead?.rows?.[0]?.cells || []);
        const labels = headerCells.map(cell => (cell.dataset.label || cell.textContent || '').replace(/\s+/g, ' ').trim());

        for (const row of tbody.rows) {
            Array.from(row.cells).forEach((cell, idx) => {
                if (cell.hasAttribute('colspan')) return;
                const label = (cell.getAttribute('data-label') || labels[idx] || '').replace(/\s+/g, ' ').trim();
                if (!cell.hasAttribute('data-label') && label) {
                    cell.setAttribute('data-label', label);
                }

                const isActionCell = /^acci[oó]n(?:es)?$/i.test(label)
                    || Boolean(cell.querySelector('.action-buttons, .ds-table-actions, .acciones-lote, .movement-row-actions'));
                if (isActionCell) {
                    cell.classList.add('dz-card-actions-cell');
                    return;
                }

                const isImageCell = /^imagen$/i.test(label)
                    || cell.classList.contains('ui-card-image')
                    || Boolean(cell.querySelector('img'));
                if (isImageCell) {
                    cell.classList.add('dz-card-image-cell');
                    return;
                }

                if (!cell.querySelector(':scope > .dz-card-value, :scope > .movement-card-value')) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'dz-card-value';
                    while (cell.firstChild) {
                        wrapper.appendChild(cell.firstChild);
                    }
                    cell.appendChild(wrapper);
                }
            });
        }
    }

    function initialize(root) {
        const scope = root?.querySelectorAll ? root : document;
        scope.querySelectorAll('select').forEach(initSelect);
        scope.querySelectorAll('input[type="date"],input[type="datetime-local"]').forEach(initCalendar);
        if (scope.matches?.('table')) {
            hydrateTableCardLabels(scope);
        } else {
            scope.querySelectorAll?.('table').forEach(hydrateTableCardLabels);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initialize(document);

        new MutationObserver(mutations => {
            for (const mutation of mutations) {
                for (const node of mutation.addedNodes) {
                    if (node.nodeType !== Node.ELEMENT_NODE) continue;
                    const tag = node.tagName;
                    if (tag === 'SVG' || tag === 'PATH' || tag === 'OPTION' || tag === 'SPAN' && node.classList?.contains('select2-container')) continue;
                    if (node.closest?.('.flatpickr-calendar, .select2-dropdown')) continue;

                    if (tag === 'SELECT') {
                        initSelect(node);
                        continue;
                    }
                    if (tag === 'INPUT') {
                        if (node.type === 'date' || node.type === 'datetime-local') {
                            initCalendar(node);
                        }
                        continue;
                    }
                    if (tag === 'TR' || tag === 'TBODY') {
                        hydrateTableCardLabels(node.closest('table'));
                        continue;
                    }
                    if (tag === 'TABLE') {
                        hydrateTableCardLabels(node);
                    }
                    if (node.querySelector?.('select, input[type="date"], input[type="datetime-local"], table')) {
                        initialize(node);
                    }
                }
            }
        }).observe(document.body, { childList: true, subtree: true });
    });
})();
