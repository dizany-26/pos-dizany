/* ===========================
   movimientos.js (COMPLETO FE)
   Requiere: Bootstrap + SweetAlert2
=========================== */

document.addEventListener('DOMContentLoaded', () => {

    const responsableCaja = document.getElementById('responsableCaja');
    const ayudaResponsableCaja = document.getElementById('ayudaResponsableCaja');
    const botonAbrirCaja = document.getElementById('btnAbrirAsignarCaja');

    const actualizarFlujoCaja = () => {
        if (!responsableCaja || !ayudaResponsableCaja || !botonAbrirCaja) return;

        const opcion = responsableCaja.options[responsableCaja.selectedIndex];
        const esCajaPropia = opcion?.dataset.propio === '1';
        const textoBoton = botonAbrirCaja.querySelector('span');

        if (!opcion?.value) {
            ayudaResponsableCaja.textContent = 'Selecciona quién será responsable del dinero y de las ventas de este turno.';
            if (textoBoton) textoBoton.textContent = 'Abrir caja';
            return;
        }

        if (esCajaPropia) {
            ayudaResponsableCaja.textContent = 'Abrirás tu propia caja. No se generará una notificación dirigida a otro usuario.';
            if (textoBoton) textoBoton.textContent = 'Abrir mi caja';
            return;
        }

        ayudaResponsableCaja.textContent = 'El usuario seleccionado recibirá una notificación con el fondo inicial asignado.';
        if (textoBoton) textoBoton.textContent = 'Asignar caja';
    };

    responsableCaja?.addEventListener('change', actualizarFlujoCaja);
    actualizarFlujoCaja();

    const panel = document.getElementById('offcanvasDetalle');
    const contenido = document.getElementById('detalleContenido');
    const panelTitle = document.getElementById('detalleMovimientoTitulo');
    if (!panel || !contenido) return;

    const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(panel);

    // ===== SweetAlert helpers (toast sin OK) =====
    const toast = (icon, text) => {
        if (typeof Swal === 'undefined') {
            alert(text);
            return;
        }
        Swal.fire({
            toast: true,
            position: 'top',
            icon,
            title: text,
            showConfirmButton: false,
            timer: 2200,
            timerProgressBar: true
        });
    };

    const toastSuccess = (text) => toast('success', text);
    const toastWarn = (text) => toast('warning', text);
    const toastError = (text) => toast('error', text);

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('.js-annul-sale-form');
        if (!form || form.dataset.confirmed === '1') return;

        event.preventDefault();
        event.stopPropagation();

        if (typeof Swal === 'undefined') {
            const motivo = window.prompt(
                'Motivo de la anulación (mínimo 10 caracteres):',
                'Venta duplicada por reintento tras error de conexión'
            );
            if (!motivo || motivo.trim().length < 10) return;
            if (!window.confirm('Se repondrá el stock y se retirará esta venta del cuadre. ¿Confirmas?')) return;
            form.elements.motivo.value = motivo.trim();
            form.dataset.confirmed = '1';
            form.submit();
            return;
        }

        const result = await Swal.fire({
            icon: 'warning',
            title: 'Anular venta',
            customClass: {
                popup: 'movement-swal payment-annul-swal'
            },
            html: 'La venta quedará registrada como <strong>anulada</strong>, se repondrá el stock y se retirará del cuadre.',
            input: 'textarea',
            inputLabel: 'Motivo de la anulación',
            inputValue: 'Venta duplicada por reintento tras error de conexión',
            inputPlaceholder: 'Escribe el motivo (mínimo 10 caracteres)',
            inputAttributes: {
                maxlength: '500',
                autocapitalize: 'sentences'
            },
            showCancelButton: true,
            confirmButtonText: '<i data-lucide="ban" width="15" height="15" stroke-width="1.85" class="me-1 dz-icon"></i> Sí, anular venta',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc3545',
            reverseButtons: true,
            focusCancel: true,
            preConfirm: (value) => {
                const motivo = String(value || '').trim();
                if (motivo.length < 10) {
                    Swal.showValidationMessage('El motivo debe tener al menos 10 caracteres.');
                    return false;
                }
                return motivo;
            }
        });

        if (!result.isConfirmed) return;

        form.elements.motivo.value = result.value;
        form.dataset.confirmed = '1';
        form.submit();
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('.js-change-payment-form');
        if (!form) return;

        event.preventDefault();
        event.stopPropagation();

        const currentMethod = String(form.dataset.currentMethod || '').toLowerCase();
        const documentNumber = form.dataset.document || 'la venta';
        const saleTotal = Number(form.dataset.total || 0);
        const methodLabels = {
            efectivo: 'Efectivo',
            yape: 'Yape',
            plin: 'Plin',
            transferencia: 'Transferencia',
            tarjeta: 'Tarjeta',
            otro: 'Otro',
            mixto: 'Pago mixto'
        };

        if (typeof Swal === 'undefined') {
            toastError('No se pudo abrir el formulario de corrección.');
            return;
        }

        const options = Object.entries(methodLabels)
            .map(([value, label]) => `<option value="${value}" ${value === currentMethod && value !== 'mixto' ? 'disabled' : ''}>${label}</option>`)
            .join('');
        const mixedMethods = Object.entries(methodLabels)
            .filter(([value]) => value !== 'mixto')
            .map(([value, label]) => `
                <div class="input-group input-group-sm swal-mixed-item">
                    <span class="input-group-text flex-grow-1">${label}</span>
                    <span class="input-group-text">S/</span>
                    <input type="number" class="form-control swal-mixed-amount" data-method="${value}" min="0" step="0.01" placeholder="0.00" inputmode="decimal" style="max-width:110px">
                </div>`)
            .join('');

        const result = await Swal.fire({
            icon: 'question',
            title: 'Corregir método de pago',
            width: 'min(560px, calc(100vw - 24px))',
            customClass: {
                popup: 'movement-swal payment-method-swal',
                htmlContainer: 'payment-method-swal-content'
            },
            html: `
                <div class="text-start">
                    <p class="mb-3">Comprobante <strong>${documentNumber}</strong><br>Método actual: <strong>${methodLabels[currentMethod] || currentMethod}</strong></p>
                    <label for="swal-payment-method" class="form-label fw-semibold">Método correcto</label>
                    <select id="swal-payment-method" class="form-select mb-3">
                        <option value="">Selecciona una opción</option>
                        ${options}
                    </select>
                    <div id="swal-mixed-payment" class="d-none mb-3 p-2 rounded border">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>Distribución del pago</strong>
                            <span>Total: S/ ${saleTotal.toFixed(2)}</span>
                        </div>
                        <div class="swal-mixed-grid">${mixedMethods}</div>
                        <div class="text-end small">Distribuido: <strong id="swal-mixed-sum">S/ 0.00</strong></div>
                    </div>
                    <label for="swal-payment-reason" class="form-label fw-semibold">Motivo de la corrección</label>
                    <textarea id="swal-payment-reason" class="form-control" rows="3" maxlength="500" placeholder="Ejemplo: Se registró efectivo por error; el cliente pagó con Yape"></textarea>
                    <small class="text-muted d-block mt-2">Se actualizarán el pago y el cuadre, sin modificar productos, stock ni importe.</small>
                </div>`,
            showCancelButton: true,
            confirmButtonText: '<i data-lucide="save" width="15" height="15" stroke-width="1.85" class="me-1 dz-icon"></i> Guardar corrección',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#1769ff',
            reverseButtons: true,
            focusCancel: true,
            didOpen: () => {
                const selector = document.getElementById('swal-payment-method');
                const mixedPanel = document.getElementById('swal-mixed-payment');
                const amounts = Array.from(document.querySelectorAll('.swal-mixed-amount'));
                const updateMixed = () => {
                    const total = amounts.reduce((sum, input) => sum + Number(input.value || 0), 0);
                    const sumLabel = document.getElementById('swal-mixed-sum');
                    if (sumLabel) sumLabel.textContent = `S/ ${total.toFixed(2)}`;
                };
                selector?.addEventListener('change', () => {
                    mixedPanel?.classList.toggle('d-none', selector.value !== 'mixto');
                });
                amounts.forEach(input => input.addEventListener('input', updateMixed));
            },
            preConfirm: () => {
                const metodo = document.getElementById('swal-payment-method')?.value || '';
                const motivo = document.getElementById('swal-payment-reason')?.value.trim() || '';
                if (!metodo) {
                    Swal.showValidationMessage('Selecciona el método de pago correcto.');
                    return false;
                }
                if (motivo.length < 10) {
                    Swal.showValidationMessage('El motivo debe tener al menos 10 caracteres.');
                    return false;
                }
                if (metodo === 'mixto') {
                    const pagos = Array.from(document.querySelectorAll('.swal-mixed-amount'))
                        .map(input => ({ metodo_pago: input.dataset.method, monto: Number(input.value || 0) }))
                        .filter(pago => pago.monto > 0);
                    const total = pagos.reduce((sum, pago) => sum + pago.monto, 0);
                    if (pagos.length < 2) {
                        Swal.showValidationMessage('El pago mixto requiere por lo menos dos métodos.');
                        return false;
                    }
                    if (Math.abs(total - saleTotal) > 0.009) {
                        Swal.showValidationMessage(`La distribución debe sumar exactamente S/ ${saleTotal.toFixed(2)}.`);
                        return false;
                    }
                    return { metodo, motivo, pagos };
                }
                return { metodo, motivo, pagos: [] };
            }
        });

        if (!result.isConfirmed) return;

        const body = new FormData(form);
        body.set('metodo_pago', result.value.metodo);
        body.set('motivo', result.value.motivo);
        result.value.pagos.forEach((pago, index) => {
            body.append(`pagos[${index}][metodo_pago]`, pago.metodo_pago);
            body.append(`pagos[${index}][monto]`, pago.monto.toFixed(2));
        });

        Swal.fire({
            title: 'Guardando corrección...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body
            });
            const contentType = response.headers.get('content-type') || '';
            const data = contentType.includes('application/json')
                ? await response.json().catch(() => ({}))
                : {};
            if (!response.ok || !data.success) {
                const validationMessage = Object.values(data.errors || {})[0]?.[0];
                const fallbackMessage = response.status === 503
                    ? 'La base de datos está temporalmente ocupada. Espera unos segundos y vuelve a intentarlo.'
                    : `No se pudo corregir el método de pago (error ${response.status || 'de conexión'}).`;
                throw new Error(data.message || validationMessage || fallbackMessage);
            }

            await Swal.fire({
                icon: 'success',
                title: 'Método corregido',
                text: `${methodLabels[data.data.anterior] || data.data.anterior} → ${methodLabels[data.data.nuevo] || data.data.nuevo}`,
                confirmButtonText: 'Entendido'
            });
            window.location.reload();
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo corregir',
                text: error.message
            });
        }
    });

    const money = (n) => `S/ ${Number(n || 0).toFixed(2)}`;

    const renderDescripcionProducto = (descripcion) => {
        const texto = String(descripcion || '').trim();
        if (!texto) return '';

        const caracteres = Array.from(texto);
        const limiteResumen = window.matchMedia('(max-width: 991.98px), (max-height: 600px) and (pointer: coarse)').matches
            ? 55
            : 90;

        if (caracteres.length <= limiteResumen) {
            return `<div class="producto-desc">${texto}</div>`;
        }

        const resumen = `${caracteres.slice(0, limiteResumen).join('').trimEnd()}…`;
        return `
            <div class="producto-desc producto-desc-short">${resumen}</div>
            <div class="producto-desc producto-desc-full d-none">${texto}</div>
            <button type="button" class="producto-desc-toggle" aria-expanded="false">Ver más</button>
        `;
    };

    const renderImagenProducto = (imagen) => `
        ${imagen ? `<img src="${imagen}" alt="Imagen del producto" class="producto-img" onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none')">` : ''}
        <span class="producto-img producto-img-placeholder ${imagen ? 'd-none' : ''}" aria-hidden="true">
            <i data-lucide="box" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
        </span>
    `;

    document.addEventListener('click', (event) => {
        const boton = event.target.closest('.producto-desc-toggle');
        if (!boton) return;

        event.preventDefault();
        event.stopPropagation();

        const producto = boton.closest('.producto-info');
        const resumen = producto?.querySelector('.producto-desc-short');
        const descripcionCompleta = producto?.querySelector('.producto-desc-full');
        if (!resumen || !descripcionCompleta) return;

        const expandido = boton.getAttribute('aria-expanded') === 'true';
        resumen.classList.toggle('d-none', !expandido);
        descripcionCompleta.classList.toggle('d-none', expandido);
        boton.setAttribute('aria-expanded', String(!expandido));
        boton.textContent = expandido ? 'Ver más' : 'Ver menos';
    }, true);

    function renderEstadoBadge(estado) {
        switch (estado) {
            case 'pagado':
                return `<span class="ui-badge ui-badge-success">Pagado</span>`;
            case 'pendiente':
                return `<span class="ui-badge ui-badge-warning">Pendiente</span>`;
            case 'credito':
                return `<span class="ui-badge ui-badge-danger">Crédito</span>`;
            default:
                return `<span class="ui-badge ui-badge-secondary">—</span>`;
        }
    }

    // ✅ NUEVO: Badge SUNAT
    function renderSunatBadge(estadoSunat) {
        const s = (estadoSunat || '').toLowerCase();
        switch (s) {
            case 'aceptado':
            case 'aceptada':
                return `<span class="ui-badge ui-badge-success">Aceptado SUNAT</span>`;
            case 'enviado':
            case 'procesando':
                return `<span class="ui-badge ui-badge-warning">Enviado a SUNAT</span>`;
            case 'rechazado':
                return `<span class="ui-badge ui-badge-danger">Rechazado SUNAT</span>`;
            case 'anulado':
                return `<span class="ui-badge ui-badge-secondary">Anulado</span>`;
            case 'pendiente':
                return `<span class="ui-badge ui-badge-secondary">SUNAT pendiente</span>`;
            default:
                return `<span class="ui-badge ui-badge-secondary">SUNAT —</span>`;
        }
    }

    // ===== Abrir detalle solamente desde el botón del ojo =====
    document.addEventListener('click', async (e) => {
        const detailButton = e.target.closest('.js-open-movement-detail');
        if (!detailButton) return;

        e.preventDefault();
        e.stopPropagation();

        const row = detailButton.closest('.mov-row');
        if (!row) return;

        const ventaId = row.dataset.refId;
        const tipoRef = row.dataset.refTipo;
        const movimientoId = row.dataset.movId;

        if (tipoRef === 'gasto') {
            offcanvas.show();
            if (panelTitle) panelTitle.textContent = 'Detalle del gasto';
            contenido.innerHTML = `<div class="text-muted">Cargando...</div>`;

            try {
                const res = await fetch(`/movimientos/gastos/${ventaId}/detalle`, {
                    headers: { 'Accept': 'application/json' }
                });
                const gasto = await res.json();
                if (!res.ok) throw new Error(gasto.message || 'No se pudo cargar el gasto');

                contenido.innerHTML = `
                    <div class="card ui-card rounded-4 detalle-card mt-2 p-3">
                        <div class="text-muted small">Concepto</div>
                        <h5 class="fw-bold mt-1 mb-3">${gasto.descripcion ?? '—'}</h5>
                        <div class="d-flex justify-content-between align-items-end">
                            <span class="text-muted">Monto pagado</span>
                            <strong class="text-danger fs-4">S/ ${Number(gasto.monto || 0).toFixed(2)}</strong>
                        </div>
                    </div>
                    <div class="card ui-card rounded-4 mt-3 p-3">
                        <div class="detalle-item">
                            <i data-lucide="circle-user" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>Responsable</span>
                            <strong>${gasto.responsable ?? '—'}</strong>
                        </div>
                        <div class="detalle-item">
                            <i data-lucide="calendar" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>Fecha y hora</span>
                            <strong>${gasto.fecha ?? '—'}</strong>
                        </div>
                        <div class="detalle-item">
                            <i data-lucide="credit-card" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>Método de pago</span>
                            <strong>${gasto.metodo_pago ?? '—'}</strong>
                        </div>
                        <div class="detalle-item">
                            <i data-lucide="check-circle-2" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>Estado</span>
                            <strong>${gasto.estado === 'activo' ? 'Registrado' : gasto.estado}</strong>
                        </div>
                    </div>
                    <div class="alert alert-info mt-3 mb-0 small">
                        Este egreso fue descontado de la caja según su método de pago.
                    </div>
                `;
            } catch (error) {
                console.error(error);
                contenido.innerHTML = `<div class="text-danger">No se pudo cargar el detalle del gasto.</div>`;
            }
            return;
        }

        if (tipoRef === 'lote') {
            offcanvas.show();
            if (panelTitle) panelTitle.textContent = 'Detalle de la compra';
            contenido.innerHTML = `<div class="text-muted">Cargando...</div>`;

            try {
                const detailUrl = row.dataset.detailUrl || `/movimientos/compras/${movimientoId}/detalle`;
                const res = await fetch(detailUrl, {
                    headers: { 'Accept': 'application/json' }
                });
                const compra = await res.json();
                if (!res.ok) throw new Error(compra.message || 'No se pudo cargar la compra');
                window.__compra = compra;
                const estaPagada = compra.estado === 'pagado';

                const historial = compra.pagos?.length
                    ? compra.pagos.map(p => `
                        <div class="detalle-item align-items-start">
                            <i data-lucide="receipt" width="15" height="15" stroke-width="1.85" class="mt-1 dz-icon"></i>
                            <span>${p.fecha}<small class="d-block text-muted">${p.metodo}${p.operacion ? ` · ${p.operacion}` : ''}</small></span>
                            <strong>${money(p.monto)}<small class="d-block text-muted fw-normal">${p.responsable}</small></strong>
                        </div>`).join('')
                    : `<div class="text-muted small">Todavía no se registraron abonos.</div>`;

                contenido.innerHTML = `
                    <div id="panel-compra-detalle">
                        <div class="card ui-card rounded-4 detalle-card mt-2 p-3">
                            <div class="text-muted small">Datos del comprobante</div>
                            <div class="d-flex justify-content-between align-items-center mt-1 mb-3 gap-2"><h5 class="fw-bold mb-0">${compra.comprobante}</h5>${estaPagada ? '<span class="ui-badge ui-badge-success">Pagado</span>' : (compra.estado === 'parcial' ? '<span class="ui-badge ui-badge-warning">Pago parcial</span>' : '<span class="ui-badge ui-badge-danger">Pendiente</span>')}</div>
                            <div class="d-flex justify-content-between align-items-center"><span>Total de compra</span><strong>${money(compra.total)}</strong></div>
                            ${!estaPagada ? `<div class="d-flex justify-content-between align-items-center mt-2"><span>Pagado</span><strong class="text-success">${money(compra.pagado)}</strong></div><div class="d-flex justify-content-between align-items-center border-top mt-2 pt-2"><span class="fw-bold">Saldo pendiente</span><strong class="text-danger fs-5">${money(compra.saldo)}</strong></div>` : ''}
                        </div>
                        <h6 class="detalle-section-title mt-4">Proveedor, fecha y lote</h6>
                        <div class="card ui-card rounded-4 p-3">
                            <div class="detalle-item"><i data-lucide="building" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Proveedor</span><strong>${compra.proveedor}</strong></div>
                            <div class="detalle-item"><i data-lucide="file-text" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Comprobante</span><strong>${compra.comprobante}</strong></div>
                            <div class="detalle-item"><i data-lucide="layers" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Lote</span><strong>${compra.numero_lote}</strong></div>
                            <div class="detalle-item"><i data-lucide="calendar" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Fecha de compra</span><strong>${compra.fecha_compra ?? '—'}</strong></div>
                            ${!estaPagada ? `<div class="detalle-item"><i data-lucide="calendar" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Vencimiento del pago</span><strong>${compra.fecha_vencimiento ?? 'Sin fecha'}</strong></div>` : ''}
                        </div>
                        <h6 class="detalle-section-title mt-4">Productos del lote</h6>
                        <div class="card ui-card rounded-4 p-3 listado-productos">${(compra.productos || []).map(p => `<div class="producto-item-pro">${renderImagenProducto(p.imagen)}<div class="producto-info"><div class="producto-nombre">${p.nombre}</div>${renderDescripcionProducto(p.descripcion)}<div class="producto-cantidad">${p.cantidad} unidades × S/ ${Number(p.costo || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 6 })}</div></div><div class="producto-precio">${money(p.subtotal)}</div></div>`).join('')}</div>
                        ${compra.pagos?.length ? `<h6 class="detalle-section-title mt-4">Historial de pagos</h6><div class="card ui-card rounded-4 p-3">${historial}</div>` : ''}
                        ${compra.puede_pagar ? `<button type="button" class="btn-soft btn-soft-warning w-100 mt-3" onclick="mostrarPagoCompra()"><i data-lucide="calculator" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Registrar pago</span></button>` : ''}
                    </div>
                    <div id="panel-compra-pago" style="display:none">
                        <h6 class="fw-semibold text-muted text-uppercase small mt-3">Pagar deuda al proveedor</h6>
                        <div class="alert alert-info small">Este pago es de tesorería y no modifica el efectivo de la caja operativa.</div>
                        <label class="form-label">Monto (saldo ${money(compra.saldo)})</label>
                        <input id="cp_monto" type="number" class="form-control ui-input mb-3" min="0.01" max="${compra.saldo}" step="0.01" value="${Number(compra.saldo).toFixed(2)}">
                        <label class="form-label">Fecha</label>
                        <input id="cp_fecha" type="date" class="form-control ui-input mb-3" value="${new Date().toISOString().slice(0, 10)}">
                        <label class="form-label">Medio utilizado</label>
                        <select id="cp_metodo" class="form-select ui-input mb-3"><option value="">Seleccionar...</option><option value="efectivo_externo">Efectivo externo</option><option value="transferencia">Transferencia</option><option value="yape">Yape</option><option value="plin">Plin</option><option value="tarjeta">Tarjeta</option><option value="otro">Otro</option></select>
                        <label class="form-label">N.º de operación (opcional)</label>
                        <input id="cp_operacion" class="form-control ui-input mb-3" maxlength="80">
                        <label class="form-label">Observación (opcional)</label>
                        <textarea id="cp_observacion" class="form-control ui-input mb-3" maxlength="500"></textarea>
                        <div class="d-flex gap-2"><button type="button" class="btn-soft btn-soft-info flex-fill" onclick="volverCompraDetalle()">Volver</button><button type="button" class="btn-soft btn-soft-success flex-fill" onclick="confirmarPagoCompra()">Confirmar pago</button></div>
                    </div>`;
                window.DizanyUI?.refreshIcons?.(contenido);
            } catch (error) {
                console.error(error);
                contenido.innerHTML = `<div class="text-danger">No se pudo cargar el detalle de la compra.</div>`;
            }
            return;
        }

        if (tipoRef !== 'venta') return;

        offcanvas.show();
        if (panelTitle) panelTitle.textContent = 'Detalle de la venta';
        contenido.innerHTML = `<div class="text-muted">Cargando...</div>`;

        try {
            const detalleUrl = new URL(`/ventas/${ventaId}/detalle`, window.location.origin);
            if (movimientoId) detalleUrl.searchParams.set('movimiento_id', movimientoId);
            const res = await fetch(detalleUrl, {
                headers: { 'Accept': 'application/json' }
            });

            // Si backend devuelve HTML por error
            const text = await res.text();
            let v;
            try { v = JSON.parse(text); }
            catch {
                console.error('Respuesta no JSON:', text);
                contenido.innerHTML = `<div class="text-danger">Error al cargar detalle</div>`;
                return;
            }

            const estado = (v.estado || '').toLowerCase(); // pagado | pendiente | credito
            const total = Number(v.total || 0);
            const saldo = Number(v.saldo || 0);
            const tipoComprobante = String(v.tipo_comprobante || v.tipo || '')
                .trim()
                .toLowerCase()
                .replace(/[\s-]+/g, '_');
            const esNotaVenta = tipoComprobante === 'nota_venta';

            // El saldo es la fuente de verdad para ventas fiadas y parciales.
            const montoCobrar = ['credito', 'pendiente'].includes(estado) ? saldo : total;
            const esVentaCredito = ['credito', 'pendiente'].includes(estado);

            // Fuente de verdad global
            window.__venta = {
                id: Number(v.id || ventaId),
                estado,
                total,
                saldo,
                montoCobrar
            };
const pdfUrl = v.pdf_url || v.url_pdf || v.pdf || v.pdfPath || null;
const xmlUrl = v.xml_url || v.url_xml || v.xml || v.xmlPath || null;
const cdrUrl = v.cdr_url || v.url_cdr || v.cdr || v.cdrPath || null;
const sol = v.sunat_sol || {};
const documentoSol = sol.documento || null;
            // Render detalle FE
            contenido.innerHTML = `
            <div id="panel-detalle">

                <!-- ===== CARD RESUMEN (Comprobante + Estados + Total) ===== -->

                <div class="card ui-card rounded-4 detalle-card mt-2 p-3">

                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small">Comprobante</div>
                            <div class="fw-bold">
                                ${(v.tipo_comprobante ?? v.tipo ?? 'Comprobante')}
                                ${(v.serie ?? '')}-${(v.numero ?? '')}
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-1 align-items-end">
                            <div id="estadoVenta"></div>
                            ${!esNotaVenta ? '<div id="estadoSunat"></div>' : ''}
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-end mt-2">
                        <div class="text-muted small fw-semibold">Total</div>

                        <div class="d-flex align-items-end gap-2">
                            <span class="text-muted fw-semibold" style="font-size:14px; line-height:1;">S/</span>
                            <span class="fw-bold" style="font-size:30px; line-height:1;">
                                ${Number(total || 0).toFixed(2)}
                            </span>
                        </div>
                    </div>

                    ${
                        esVentaCredito
                        ? `<div class="d-flex justify-content-between align-items-center border-top mt-3 pt-3">
                                <span class="text-muted">Saldo pendiente</span>
                                <strong class="text-danger fs-5">${money(saldo)}</strong>
                           </div>`
                        : ''
                    }

                </div>

                <!-- ===== DATOS ===== -->
                <div class="card ui-card rounded-4 mt-3 p-3">
                    <div class="detalle-item">
                        <i data-lucide="circle-user" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                        <span>Vendedor</span>
                        <strong class="d-flex align-items-center gap-2">
                            <span class="bg-success rounded-circle" 
                                style="width:8px;height:8px;display:inline-block;"></span>
                            ${v.vendedor ?? '—'}
                        </strong>
                    </div>
                    
                    <div class="detalle-item">
                        <i data-lucide="calendar" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                        <span>Fecha y hora</span>
                        <strong>${v.fecha_formato ?? '—'}</strong>
                    </div>

                    <div class="detalle-item">
                        <i data-lucide="credit-card" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                        <span>Método de pago</span>
                        <strong>${v.metodo_pago === 'mixto' ? 'Pago mixto' : (v.metodo_pago ?? '—')}</strong>
                    </div>

                    ${Array.isArray(v.pagos) && v.pagos.length > 1 ? `
                        <div class="border-top mt-2 pt-2">
                            <div class="text-muted small fw-semibold mb-2">Distribución del pago</div>
                            ${v.pagos.map(pago => `
                                <div class="detalle-item">
                                    <i data-lucide="wallet" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                    <span>${String(pago.metodo_pago || 'otro').replace(/^./, c => c.toUpperCase())}</span>
                                    <strong>${money(pago.monto)}</strong>
                                </div>
                            `).join('')}
                        </div>
                    ` : ''}

                    <div class="detalle-item">
                        <i data-lucide="user" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                        <span>Cliente</span>
                        <strong>${typeof v.cliente === 'string' ? v.cliente : (v.cliente?.nombre ?? '—')}</strong>
                    </div>

                    <div class="detalle-item">
                        <i data-lucide="wallet" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                        <span>Condición de pago</span>
                        <strong>${v.condicion_pago ?? (esVentaCredito ? 'Crédito' : 'Contado')}</strong>
                    </div>

                    ${v.efectivo_recibido !== null ? `
                        <div class="detalle-item">
                            <i data-lucide="banknote" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>Efectivo recibido</span>
                            <strong>${money(v.efectivo_recibido)}</strong>
                        </div>
                        <div class="detalle-item">
                            <i data-lucide="coins" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>Vuelto</span>
                            <strong>${money(v.vuelto)}</strong>
                        </div>
                    ` : ''}

                    ${esVentaCredito ? `
                        <div class="detalle-item">
                            <i data-lucide="credit-card" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>Monto abonado</span>
                            <strong class="text-success">${money(v.monto_pagado)}</strong>
                        </div>
                        <div class="detalle-item">
                            <i data-lucide="coins" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>Saldo por cobrar</span>
                            <strong class="text-danger">${money(saldo)}</strong>
                        </div>
                        <div class="detalle-item">
                            <i data-lucide="calendar" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>Vencimiento</span>
                            <strong class="${v.credito_vencido ? 'text-danger' : ''}">
                                ${v.fecha_vencimiento ?? 'Sin fecha registrada'}${v.credito_vencido ? ' · Vencido' : ''}
                            </strong>
                        </div>
                    ` : ''}

                    ${
                        v.cliente_doc
                        ? `<div class="detalle-item">
                                <i data-lucide="file-text" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                <span>Documento</span>
                                <strong>${v.cliente_doc}</strong>
                           </div>`
                        : ''
                    }

                    ${v.ganancia_movimiento !== null && v.ganancia_movimiento !== undefined ? `
                        <div class="detalle-item">
                            <i data-lucide="trending-up" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>${v.ganancia_movimiento_etiqueta || 'Ganancia de este movimiento'}</span>
                            <strong class="text-success">
                                ${money(v.ganancia_movimiento)}
                            </strong>
                        </div>
                    ` : ''}
                </div>

                ${!esNotaVenta ? `
                    <!-- ===== TRIBUTOS (FE) ===== -->
                    <h6 class="mt-4 fw-semibold text-muted small text-uppercase">
                        Información tributaria
                    </h6>

                    <div class="card ui-card rounded-4 p-3">
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Subtotal</span>
                            <strong>${money(v.subtotal || 0)}</strong>
                        </div>

                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">IGV</span>
                            <strong>${money(v.igv || 0)}</strong>
                        </div>

                        <div class="d-flex justify-content-between py-1 border-top mt-2 pt-2">
                            <span class="fw-bold">Total</span>
                            <strong class="fw-bold">${money(total)}</strong>
                        </div>
                    </div>
                ` : ''}

                ${sol.aplica ? `
                    <details class="sol-disclosure mt-4">
                        <summary class="sol-disclosure-summary">
                            <span class="sol-disclosure-title">
                                <i data-lucide="receipt" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                <span>Boleta oficial SUNAT SOL</span>
                            </span>
                            <span class="sol-disclosure-state ${documentoSol ? 'is-linked' : 'is-pending'}">
                                ${documentoSol ? 'Vinculada' : 'Pendiente'}
                            </span>
                            <i data-lucide="chevron-down" width="15" height="15" stroke-width="1.85" class="sol-disclosure-chevron dz-icon" aria-hidden="true"></i>
                        </summary>
                        <div class="sol-disclosure-body">
                    ${documentoSol ? `
                        <div class="card ui-card rounded-4 p-3 sol-linked-card">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="sol-status-icon"><i data-lucide="check" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></span>
                                <div>
                                    <div class="fw-bold">Boleta vinculada</div>
                                    <small class="text-muted">Este registro ya no puede reemplazarse.</small>
                                </div>
                            </div>
                            <div class="detalle-item"><i data-lucide="file-text" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Comprobante SUNAT</span><strong>${documentoSol.serie}-${documentoSol.numero}</strong></div>
                            <div class="detalle-item"><i data-lucide="calendar" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Fecha de emisión</span><strong>${documentoSol.fecha || '—'}</strong></div>
                            <div class="detalle-item"><i data-lucide="coins" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Total oficial</span><strong>${money(documentoSol.total)}</strong></div>
                        </div>
                    ` : sol.puede_vincular ? `
                        <form id="form-vincular-sol" class="card ui-card rounded-4 p-3 sol-link-form" action="${sol.link_url}" method="post">
                            <div class="sol-info-box mb-3">
                                <i data-lucide="info" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                <span>${esVentaCredito
                                    ? 'Emite la boleta en SUNAT SOL como venta al crédito y registra su vencimiento. Luego vincula aquí sus datos oficiales; no necesitas esperar a cobrar todo el saldo.'
                                    : 'Primero emite la boleta en SUNAT SOL. Luego registra aquí sus datos oficiales para relacionarla con esta venta.'}</span>
                            </div>
                            <div class="row g-2">
                                <div class="col-5">
                                    <label class="form-label">Serie SUNAT</label>
                                    <input name="series" class="form-control ui-input text-uppercase" maxlength="4" pattern="(?:EB01|B[A-Za-z0-9]{3})" placeholder="EB01" required>
                                </div>
                                <div class="col-7">
                                    <label class="form-label">Número</label>
                                    <input name="number" type="number" class="form-control ui-input" min="1" placeholder="125" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Fecha y hora de emisión</label>
                                    <input name="issued_at" type="datetime-local" class="form-control ui-input" required>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top mt-3 pt-3">
                                <span class="text-muted">Total de esta venta</span>
                                <strong class="fs-5">${money(total)}</strong>
                            </div>
                            <button type="submit" class="btn-soft btn-soft-primary w-100 mt-3">
                                <i data-lucide="link-2" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Vincular boleta oficial</span>
                            </button>
                        </form>
                    ` : `
                        <div class="card ui-card rounded-4 p-3 text-muted small">
                            Esta venta SEE-SOL todavía no tiene una boleta oficial vinculada. Solicita a un administrador que complete el registro.
                        </div>
                    `}
                        </div>
                    </details>
                ` : ''}

                <!-- ===== PRODUCTOS ===== -->
                <h6 class="mt-4 fw-semibold text-muted small text-uppercase">
                    Listado de productos
                </h6>

                <div class="card ui-card rounded-4 mt-3 p-3 listado-productos">
                    ${
                        Array.isArray(v.productos) && v.productos.length
                        ? v.productos.map(p => `
                            <div class="producto-item-pro">
                                <img src="${p.imagen ?? ''}" class="producto-img" onerror="this.style.display='none'">
                                <div class="producto-info">
                                    <div class="producto-nombre">${p.nombre ?? '—'}</div>
                                    ${renderDescripcionProducto(p.descripcion)}
                                    <div class="producto-cantidad">${p.cantidad_txt ?? ''}</div>
                                </div>
                                <div class="producto-precio">
                                    ${money(p.subtotal || 0)}
                                </div>
                            </div>
                        `).join('')
                        : `<div class="text-muted small">Sin productos</div>`
                    }
                </div>

                <!-- ===== ACCIONES (sticky abajo) ===== -->
                <div class="acciones-detalle sticky-actions d-flex gap-2 flex-wrap mt-3">
                    ${(pdfUrl || window.__venta?.id) ? `
                        <button class="btn-soft btn-soft-primary" type="button"
                                onclick="menuPdf('${pdfUrl || ''}', ${Number(v.id || ventaId || 0)})">
                                <i data-lucide="file-text" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                <span>PDF</span>
                        </button>` : ''}

                    ${v.xml_url ? `
                        <a class="btn-soft btn-soft-info" href="${v.xml_url}">
                            <i data-lucide="file-text" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>XML</span>
                        </a>` : ''}

                    ${v.cdr_url ? `
                        <a class="btn-soft btn-soft-success" href="${v.cdr_url}">
                            <i data-lucide="check-circle-2" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <span>CDR</span>
                        </a>` : ''}

                    ${
                        (estado === 'pendiente' || estado === 'credito')
                        ? `
                            <button class="btn-soft btn-soft-warning" onclick="mostrarCobro()">
                                <i data-lucide="calculator" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                <span>Cobrar</span>
                            </button>
                          `
                        : ''
                    }
                </div>
            </div>

            <div id="panel-cobro" style="display:none">
                <div class="cobro-venta-card">
                    <div class="cobro-venta-heading">
                        <span class="cobro-venta-icon"><i data-lucide="wallet" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></span>
                        <div>
                            <small>Cobrar venta</small>
                            <strong>Registra el pago recibido</strong>
                        </div>
                    </div>

                    <div class="cobro-total-box">
                        <span>Saldo a cobrar</span>
                        <strong>S/ <span id="cc_total">${montoCobrar.toFixed(2)}</span></strong>
                    </div>

                    <div class="cobro-form-group">
                        <label for="cc_monto">Monto recibido</label>
                        <div class="cobro-input-money">
                            <span>S/</span>
                            <input type="number"
                                id="cc_monto"
                                class="form-control ui-input"
                                placeholder="0.00"
                                min="0"
                                step="0.01">
                        </div>
                    </div>

                    <div class="cobro-form-group">
                        <label for="cc_metodo">Método de pago</label>
                        <select id="cc_metodo" class="form-select ui-input">
                            <option value="">Seleccione método</option>
                            <option value="efectivo">Efectivo</option>
                            <option value="yape">Yape</option>
                            <option value="plin">Plin</option>
                            <option value="transferencia">Transferencia</option>
                        </select>
                    </div>

                    <div class="cobro-vuelto-box">
                        <span>Vuelto</span>
                        <strong>S/ <span id="cc_vuelto">0.00</span></strong>
                    </div>

                    <div class="cobro-acciones">
                        <button type="button" class="btn-soft btn-soft-info" onclick="volverDetalle()">
                            <i data-lucide="arrow-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Volver
                        </button>

                        <button type="button" class="btn-soft btn-soft-success" onclick="confirmarCobro()">
                            <i data-lucide="check" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Registrar pago
                        </button>
                    </div>
                </div>
            </div>
            `;

            // Pintar badges
            const estadoEl = document.getElementById('estadoVenta');
            if (estadoEl) estadoEl.innerHTML = renderEstadoBadge(estado);

            const sunatEl = document.getElementById('estadoSunat');
            if (sunatEl) sunatEl.innerHTML = renderSunatBadge(v.estado_sunat);

        } catch (err) {
            console.error(err);
            contenido.innerHTML = `<div class="text-danger">Error al cargar detalle</div>`;
        }
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('#form-vincular-sol');
        if (!form) return;
        event.preventDefault();

        const submit = form.querySelector('button[type="submit"]');
        const original = submit.innerHTML;
        submit.disabled = true;
        submit.innerHTML = '<i data-lucide="loader-2" width="15" height="15" stroke-width="1.85" class="spin dz-icon"></i><span>Vinculando...</span>';

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || '',
                },
                body: new FormData(form),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const message = Object.values(data.errors || {}).flat()[0]
                    || data.message
                    || 'No se pudo vincular la boleta oficial.';
                throw new Error(message);
            }

            if (window.Swal) {
                await Swal.fire({ icon: 'success', title: 'Boleta vinculada', text: data.message, confirmButtonText: 'Entendido' });
            }
            window.location.reload();
        } catch (error) {
            if (window.Swal) Swal.fire({ icon: 'error', title: 'No se pudo vincular', text: error.message });
            else alert(error.message);
            submit.disabled = false;
            submit.innerHTML = original;
        }
    });

    // ===== Recalcular vuelto EN VIVO (funciona para pendiente y crédito) =====
    document.addEventListener('input', (e) => {
        if (e.target.id !== 'cc_monto') return;

        const vueltoEl = document.getElementById('cc_vuelto');
        if (!vueltoEl) return;

        const recibido = Number(e.target.value || 0);
        const totalCobrar = window.__venta?.montoCobrar ?? 0;

        const vuelto = recibido - totalCobrar;
        vueltoEl.innerText = (vuelto > 0) ? vuelto.toFixed(2) : '0.00';
    });

    // Exponer helpers por si los usas en otros lados
    window.__toast = { toastSuccess, toastWarn, toastError };
});

/* ===========================
   FUNCIONES GLOBALES
=========================== */

function mostrarCobro() {
    const det = document.getElementById('panel-detalle');
    const cob = document.getElementById('panel-cobro');
    if (!det || !cob) return;

    det.style.display = 'none';
    cob.style.display = 'block';

    // Mantener el campo vacío; 0.00 es solo una guía visual.
    const inputMonto = document.getElementById('cc_monto');
    const vueltoEl = document.getElementById('cc_vuelto');
    if (inputMonto) inputMonto.value = '';
    if (vueltoEl) vueltoEl.innerText = '0.00';
}

function mostrarPagoCompra() {
    document.getElementById('panel-compra-detalle').style.display = 'none';
    document.getElementById('panel-compra-pago').style.display = 'block';
}

function volverCompraDetalle() {
    document.getElementById('panel-compra-pago').style.display = 'none';
    document.getElementById('panel-compra-detalle').style.display = 'block';
}

async function confirmarPagoCompra() {
    const compra = window.__compra;
    const monto = Number(document.getElementById('cp_monto')?.value || 0);
    const metodo = document.getElementById('cp_metodo')?.value;
    if (!compra || monto <= 0 || monto > Number(compra.saldo) || !metodo) {
        window.__toast?.toastWarn('Revisa el monto y selecciona el medio de pago.');
        return;
    }

    try {
        const res = await fetch(compra.pago_url || `/movimientos/compras/${compra.movimiento_id}/pagos`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                monto,
                fecha: document.getElementById('cp_fecha')?.value,
                metodo_pago: metodo,
                numero_operacion: document.getElementById('cp_operacion')?.value || null,
                observacion: document.getElementById('cp_observacion')?.value || null
            })
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || Object.values(data.errors || {})[0]?.[0] || 'No se pudo registrar el pago');
        window.__toast?.toastSuccess(data.message);
        setTimeout(() => window.location.reload(), 700);
    } catch (error) {
        window.__toast?.toastError(error.message);
    }
}

function volverDetalle() {
    const det = document.getElementById('panel-detalle');
    const cob = document.getElementById('panel-cobro');
    if (!det || !cob) return;

    cob.style.display = 'none';
    det.style.display = 'block';
}

async function confirmarCobro() {

    const v = window.__venta;
    if (!v) return;

    const inputMonto = document.getElementById('cc_monto');
    const metodoEl = document.getElementById('cc_metodo');

    const montoIngresado = Number(inputMonto?.value || 0);
    const metodo = metodoEl?.value || '';

    const toast = (icon, text) => {
        if (typeof Swal === 'undefined') { alert(text); return; }
        Swal.fire({
            toast: true,
            position: 'top',
            icon,
            title: text,
            showConfirmButton: false,
            timer: 2200,
            timerProgressBar: true
        });
    };

    if (!montoIngresado || montoIngresado <= 0) {
        toast('warning', 'Ingrese un monto válido');
        return;
    }

    if (!metodo) {
        toast('warning', 'Seleccione método');
        return;
    }

    const totalCobrar = Number(v.montoCobrar || 0);

    if (v.estado !== 'credito' && montoIngresado < totalCobrar) {
        toast('warning', 'En una venta fiada debe pagar como mínimo el total');
        return;
    }

    const montoAEnviar = v.estado === 'credito'
        ? Math.min(montoIngresado, totalCobrar)
        : totalCobrar;

    const url = (v.estado === 'credito')
        ? `/ventas/${v.id}/pagar-credito`
        : `/ventas/${v.id}/cerrar-pendiente`;

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                monto_pagado: montoAEnviar,
                metodo_pago: metodo
            })
        });

        const text = await res.text();
        let data;
        try { data = JSON.parse(text); }
        catch {
            console.error('Respuesta no JSON:', text);
            toast('error', 'Error del servidor');
            return;
        }

        if (!res.ok || !data.success) {
            toast('error', data.message || 'Error al cobrar');
            return;
        }

        toast('success', data.message || 'Pago registrado con éxito');
        setTimeout(() => location.reload(), 900);

    } catch (err) {
        console.error(err);
        toast('error', 'Error al cobrar');
    }
}

function menuPdf(url, ventaId = null) {
    url = fixUrlHost(url);
    const idVenta = Number(ventaId || window.__venta?.id || 0);

    if (!url && !idVenta) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'warning', title: 'No hay PDF generado' });
        } else {
            alert('No hay PDF generado');
        }
        return;
    }

    if (typeof Swal === 'undefined') {
        const fallbackUrl = idVenta ? `/ventas/${idVenta}/comprobante?formato=a4` : url;
        window.open(fallbackUrl, '_blank');
        return;
    }

    const STORAGE_KEY = 'dz_movimientos_pdf_formato';
    const formatosValidos = ['a4', 'ticket_80', 'ticket_50'];
    let formatoActual = localStorage.getItem(STORAGE_KEY);
    if (!formatosValidos.includes(formatoActual)) {
        formatoActual = 'a4';
    }

    const buildFormatUrl = (formato, download = false) => {
        if (idVenta > 0) {
            return `/ventas/${idVenta}/comprobante?formato=${encodeURIComponent(formato)}${download ? '&download=1' : ''}`;
        }
        return url;
    };

    Swal.fire({
        title: 'Comprobante PDF',
        icon: 'info',
        html: `
            <p class="mb-2">Elige el formato y la acción que deseas realizar:</p>
            <div class="d-flex justify-content-center gap-2 flex-wrap mt-2" id="movPdfFormatGroup" role="group" aria-label="Formato de comprobante">
                <button type="button" class="ds-btn ds-btn-sm ${formatoActual === 'a4' ? 'ds-btn-primary' : 'ds-btn-outline'}" data-mov-format="a4">A4</button>
                <button type="button" class="ds-btn ds-btn-sm ${formatoActual === 'ticket_80' ? 'ds-btn-primary' : 'ds-btn-outline'}" data-mov-format="ticket_80">Ticket 80 mm</button>
                <button type="button" class="ds-btn ds-btn-sm ${formatoActual === 'ticket_50' ? 'ds-btn-primary' : 'ds-btn-outline'}" data-mov-format="ticket_50">Ticket 50 mm</button>
            </div>
        `,
        showCancelButton: true,
        showDenyButton: true,
        confirmButtonText: 'Abrir para imprimir',
        denyButtonText: 'Descargar',
        cancelButtonText: 'Cerrar',
        didOpen: (popup) => {
            const btns = popup.querySelectorAll('[data-mov-format]');
            btns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    formatoActual = btn.dataset.movFormat || 'a4';
                    localStorage.setItem(STORAGE_KEY, formatoActual);
                    btns.forEach((b) => {
                        const active = b.dataset.movFormat === formatoActual;
                        b.classList.toggle('ds-btn-primary', active);
                        b.classList.toggle('ds-btn-outline', !active);
                    });
                });
            });
        }
    }).then((r) => {
        if (r.isConfirmed) {
            imprimirPdf(buildFormatUrl(formatoActual, false));
        } else if (r.isDenied) {
            descargarPdf(buildFormatUrl(formatoActual, true));
        }
    });
}

function imprimirPdf(url) {

    url = fixUrlHost(url);
    window.open(url, '_blank');
}

function descargarPdf(url) {

    url = fixUrlHost(url);
    const a = document.createElement('a');
    a.href = url;
    a.download = ''; // deja que el servidor/navegador defina nombre
    document.body.appendChild(a);
    a.click();
    a.remove();
}

function fixUrlHost(url) {
    if (!url) return '';

    try {
        const currentOrigin = window.location.origin; // ej: http://192.168.1.50:8000
        const u = new URL(url, currentOrigin);

        // Un comprobante restaurado puede conservar el dominio anterior.
        // Siempre debe abrirse desde el servidor que el usuario está visitando.
        if (u.pathname.startsWith('/comprobantes/')) {
            return currentOrigin + u.pathname + u.search + u.hash;
        }

        // Si viene con localhost, lo cambiamos por el origin actual
        if (u.hostname === 'localhost' || u.hostname === '127.0.0.1') {
            const fixed = new URL(currentOrigin);
            u.protocol = fixed.protocol;
            u.host = fixed.host; // incluye puerto
        }

        return u.toString();
    } catch (e) {
        // si es una ruta relativa tipo /comprobantes/xx.pdf
        if (url.startsWith('/')) return window.location.origin + url;
        return url;
    }
}

// ================= CUADRE MENSUAL =================
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('monthlyReconciliationForm');
    if (!form) return;

    const rows = [...form.querySelectorAll('[data-monthly-row]')];
    const declaredTotal = document.getElementById('monthlyDeclaredTotal');
    const differenceTotal = document.getElementById('monthlyDifferenceTotal');
    const editButton = document.getElementById('editMonthlyReconciliation');
    const copyButton = document.getElementById('copyMonthlyExpected');
    const saveButton = form.querySelector('.monthly-save-button');
    const editMode = document.getElementById('monthlyEditMode');
    const expectedTotal = rows.reduce((sum, row) => sum + Number(row.dataset.expected || 0), 0);

    const money = value => `S/ ${Number(value || 0).toFixed(2)}`;
    const refresh = () => {
        let total = 0;
        rows.forEach(row => {
            const input = row.querySelector('[data-monthly-declared]');
            const output = row.querySelector('[data-monthly-difference]');
            const expected = Number(row.dataset.expected || 0);
            const hasValue = input.value !== '';
            const declared = hasValue ? Number(input.value || 0) : 0;
            const difference = declared - expected;
            total += declared;
            output.textContent = hasValue ? money(difference) : '—';
            output.classList.toggle('text-success', hasValue && Math.abs(difference) < 0.005);
            output.classList.toggle('text-danger', hasValue && Math.abs(difference) >= 0.005);
        });

        const difference = total - expectedTotal;
        declaredTotal.textContent = money(total);
        differenceTotal.textContent = money(difference);
        differenceTotal.classList.toggle('text-success', Math.abs(difference) < 0.005);
        differenceTotal.classList.toggle('text-danger', Math.abs(difference) >= 0.005);
    };

    rows.forEach(row => {
        const input = row.querySelector('[data-monthly-declared]');
        input.addEventListener('input', refresh);
        // Evita que la rueda del mouse cambie centavos accidentalmente
        // mientras el usuario se desplaza por el formulario.
        input.addEventListener('wheel', event => event.preventDefault(), { passive: false });
    });
    copyButton?.addEventListener('click', () => {
        rows.forEach(row => {
            row.querySelector('[data-monthly-declared]').value = Number(row.dataset.expected || 0).toFixed(2);
        });
        refresh();
    });
    editButton?.addEventListener('click', () => {
        rows.forEach(row => {
            row.querySelector('[data-monthly-declared]').readOnly = false;
        });
        const observations = document.getElementById('monthly-observations');
        if (observations) observations.readOnly = false;
        if (copyButton) copyButton.disabled = false;
        if (saveButton) {
            saveButton.disabled = false;
            saveButton.innerHTML = '<i data-lucide="save" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Guardar cambios';
        }
        if (editMode) editMode.value = '1';
        editButton.disabled = true;
        rows[0]?.querySelector('[data-monthly-declared]')?.focus();
    });
    refresh();
});
