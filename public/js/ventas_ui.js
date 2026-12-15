// ============================
// TOTALES / CÁLCULOS GLOBALES
// ============================

/**
 * Formatea un número a 2 o 3 decimales dependiendo si el tercer decimal es cero.
 * Usa toLocaleString para el formato de moneda peruano (comas/puntos).
 */
function formatPrecioDinamico(precio) {
    // Verificar si el precio tiene un tercer decimal distinto de cero
    const precioRedondeadoA2 = Math.round(precio * 100) / 100;
    const usaTresDecimales = Math.abs(precio - precioRedondeadoA2) > 0.0001; // Un pequeño margen de error

    if (usaTresDecimales) {
        // Formato con 3 decimales: 0.125 -> 0,125
        return precio.toLocaleString('es-PE', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
    } else {
        // Formato con 2 decimales: 1.5 -> 1,50 | 1.0 -> 1,00
        return precio.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
}

function productosParaAutorizarDescuento(venta) {
    return (venta?.productos || [])
        .filter(item => Number(item.descuento_valor || 0) > 0)
        .map(item => ({
            producto_id: Number(item.producto_id || item.id),
            cantidad: parseInt(item.cantidad) || 0,
            presentacion: item.tipo_venta || "unidad",
            descuento_tipo: item.descuento_tipo || "monto",
            descuento_valor: Number(item.descuento_valor || 0),
            descuento_motivo: String(item.descuento_motivo || "").trim(),
            nombre: item.nombre || "Producto",
            precio_original: calcularPrecioFinal(Number(item.precio_unitario || 0))
        }));
}

function firmaDescuentosVenta(venta) {
    return JSON.stringify(productosParaAutorizarDescuento(venta).map(item => ({
        producto_id: item.producto_id,
        cantidad: item.cantidad,
        presentacion: item.presentacion,
        descuento_tipo: item.descuento_tipo,
        descuento_valor: Number(item.descuento_valor).toFixed(4),
        descuento_motivo: item.descuento_motivo
    })));
}

function escaparHtmlDescuento(valor) {
    return String(valor ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

async function solicitarAutorizacionDescuentos(venta) {
    const productos = productosParaAutorizarDescuento(venta);
    if (!productos.length) return true;

    const filas = productos.map(item => {
        const descuentoUnitario = item.descuento_tipo === "porcentaje"
            ? item.precio_original * item.descuento_valor / 100
            : item.descuento_valor / Math.max(1, item.cantidad);
        const descuentoTotal = item.descuento_tipo === "porcentaje"
            ? descuentoUnitario * item.cantidad
            : item.descuento_valor;
        const precioFinal = Math.max(0, item.precio_original - descuentoUnitario);
        const etiqueta = item.descuento_tipo === "porcentaje"
            ? `${formatPrecioDinamico(item.descuento_valor)}%`
            : `S/ ${formatPrecioDinamico(item.descuento_valor)} total`;

        return `<div class="border rounded-3 p-2 mb-2 text-start">
            <div class="d-flex justify-content-between gap-2 fw-bold small">
                <span>${escaparHtmlDescuento(item.nombre)}</span>
                <span class="text-success text-nowrap">− S/ ${formatPrecioDinamico(descuentoTotal)}</span>
            </div>
            <div class="small text-muted mt-1">${item.cantidad} ${escaparHtmlDescuento(item.presentacion)} · S/ ${formatPrecioDinamico(item.precio_original)} → S/ ${formatPrecioDinamico(precioFinal)} · ${etiqueta}</div>
            <div class="small mt-1">Motivo: ${escaparHtmlDescuento(item.descuento_motivo)}</div>
        </div>`;
    }).join("");

    const totalDescuento = productos.reduce((total, item) => {
        const unitario = item.descuento_tipo === "porcentaje"
            ? item.precio_original * item.descuento_valor / 100
            : 0;
        return total + (item.descuento_tipo === "porcentaje"
            ? unitario * item.cantidad
            : item.descuento_valor);
    }, 0);

    const resultado = await Swal.fire({
        icon: "warning",
        title: "Autorizar descuentos",
        width: 520,
        html: `<div class="text-start">
            <p class="small mb-2">Revisa los descuentos preparados por el vendedor. La clave aprobará únicamente esta lista.</p>
            <div style="max-height:220px;overflow:auto" class="pe-1">${filas}</div>
            <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2 mb-3"><span>Descuento total</span><span class="text-success">− S/ ${formatPrecioDinamico(totalDescuento)}</span></div>
            <label class="form-label small fw-bold" for="swal-admin-usuario">Usuario o correo del administrador</label>
            <input type="text" tabindex="-1" aria-hidden="true" autocomplete="username" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">
            <input type="password" tabindex="-1" aria-hidden="true" autocomplete="current-password" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">
            <input id="swal-admin-usuario" name="discount-admin-identity" class="form-control mb-2" autocomplete="one-time-code" autocapitalize="none" spellcheck="false" data-lpignore="true" data-1p-ignore="true" maxlength="100" value="" readonly>
            <label class="form-label small fw-bold" for="swal-admin-clave">Contraseña</label>
            <div class="position-relative">
                <input id="swal-admin-clave" name="discount-admin-secret" class="form-control pe-5" type="password" autocomplete="one-time-code" data-lpignore="true" data-1p-ignore="true" maxlength="255" value="" readonly>
                <button id="swal-admin-ver-clave" class="btn position-absolute top-50 end-0 translate-middle-y border-0 bg-transparent shadow-none text-muted me-1" type="button" tabindex="-1" title="Mostrar contraseña" aria-label="Mostrar contraseña">
                    <i data-lucide="eye" width="16" height="16" class="dz-icon" aria-hidden="true"></i>
                </button>
            </div>
        </div>`,
        showCancelButton: true,
        confirmButtonText: "Autorizar y continuar",
        cancelButtonText: "Cancelar",
        showLoaderOnConfirm: true,
        allowOutsideClick: () => !Swal.isLoading(),
        didOpen: () => {
            const usuario = document.getElementById("swal-admin-usuario");
            const clave = document.getElementById("swal-admin-clave");
            const botonVer = document.getElementById("swal-admin-ver-clave");

            usuario.value = "";
            clave.value = "";
            const habilitarEscritura = (campo) => {
                campo.addEventListener("focus", () => campo.removeAttribute("readonly"), { once: true });
                campo.addEventListener("pointerdown", () => campo.removeAttribute("readonly"), { once: true });
            };
            habilitarEscritura(usuario);
            habilitarEscritura(clave);

            botonVer.addEventListener("click", () => {
                const visible = clave.type === "text";
                clave.type = visible ? "password" : "text";
                botonVer.title = visible ? "Mostrar contraseña" : "Ocultar contraseña";
                botonVer.setAttribute("aria-label", botonVer.title);
                botonVer.innerHTML = `<i data-lucide="${visible ? 'eye' : 'eye-off'}" width="16" height="16" class="dz-icon" aria-hidden="true"></i>`;
                window.DizanyUI?.refreshIcons(botonVer);
                clave.focus();
            });
        },
        preConfirm: async () => {
            const usuario = document.getElementById("swal-admin-usuario")?.value.trim() || "";
            const clave = document.getElementById("swal-admin-clave")?.value || "";
            if (!usuario || !clave) {
                return Swal.showValidationMessage("Ingresa el usuario o correo y la contraseña del administrador.");
            }

            try {
                const response = await fetch("/ventas/autorizar-descuentos", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || ""
                    },
                    body: JSON.stringify({ usuario, clave, productos })
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.message || "No se pudo autorizar el descuento.");
                }
                return data;
            } catch (error) {
                return Swal.showValidationMessage(error.message || "No se pudo validar al administrador.");
            }
        }
    });

    if (!resultado.isConfirmed) return false;

    venta.descuento_autorizacion_token = resultado.value.token;
    venta.descuento_autorizacion_firma = firmaDescuentosVenta(venta);
    venta.descuento_autorizado_por_nombre = resultado.value.admin;
    guardarPOSAhora();
    return true;
}

// ===============================
// UI / STEPS / CLIENTE / PAGO / VUELTO / SERIE-CORRELATIVO
// ===============================

// ============================
// showStep (GLOBAL)
// ============================
function showStep(n) {
    const paso = Number(n) >= 2 ? 2 : 1;
    document.querySelectorAll(".step-panel").forEach(p => p.classList.remove("is-active"));
    document.getElementById("step-" + paso)?.classList.add("is-active");

    const v = ventaActiva();
    if (v) v.fase = paso;

    if (typeof snapshotPOS === "function") {
        posSaveDebounced(snapshotPOS, 10);
    }

    if (paso === 2) {
        actualizarResumenClienteFase2();
        actualizarPanelCobroUnificado();
        if (window.esPanelMovilFullscreen?.()) {
            document.querySelector(".treinta-col.derecha")?.classList.add("is-mobile-cart-open");
            document.body.classList.add("mobile-cart-open");
            document.getElementById("btn-carrito-movil")?.setAttribute("aria-expanded", "true");
        }
    }

    window.sincronizarEncabezadoPanelMovil?.(paso);
}

function actualizarResumenClienteFase2() {
    const resumen = document.getElementById("step2-cliente-resumen");
    if (!resumen) return;

    const comprobanteSelect = document.getElementById("tipo_comprobante");
    const conDocumento = document.getElementById("cliente-con-documento")?.checked;
    const razon = document.getElementById("razon_social")?.value?.trim();
    const documento = document.getElementById("documento")?.value?.trim();
    const iconoGuardar = document.getElementById("icono-save");
    const pendienteGuardar = iconoGuardar ? !iconoGuardar.classList.contains("d-none") : false;
    const cliente = conDocumento
        ? (razon || documento || "Cliente por identificar")
        : "Público general";

    resumen.textContent = cliente;

    document.querySelectorAll(".step2-voucher-option").forEach(button => {
        const active = button.dataset.comprobante === comprobanteSelect?.value;
        button.classList.toggle("active", active);
        button.setAttribute("aria-pressed", active ? "true" : "false");
    });

    const disclosure = document.getElementById("step2-cliente-disclosure");
    disclosure?.classList.toggle("has-document", !!conDocumento);
    disclosure?.classList.toggle("needs-save", pendienteGuardar);
    const estadoCliente = document.getElementById("step2-cliente-estado");
    if (estadoCliente) estadoCliente.textContent = pendienteGuardar ? "Cliente · Falta guardar" : "Cliente";
    const documentoButton = document.getElementById("step2-agregar-documento");
    const documentoAction = documentoButton?.querySelector("span");
    const esFactura = comprobanteSelect?.value === "factura";
    if (documentoAction) {
        documentoAction.textContent = esFactura
            ? "RUC obligatorio"
            : (pendienteGuardar
                ? "Guardar cliente"
                : (conDocumento ? "Usar público general" : "Agregar documento"));
    }
    if (documentoButton) {
        documentoButton.disabled = esFactura;
        documentoButton.classList.toggle("is-required", esFactura);
    }
    if (disclosure && (comprobanteSelect?.value === "factura" || conDocumento) && !razon) {
        disclosure.open = true;
    } else if (disclosure && conDocumento && !pendienteGuardar && razon && (documento?.length === 8 || documento?.length === 11)) {
        // Una vez identificado el cliente, dejar solo el resumen visible para
        // devolver espacio a los datos de pago. El resumen sigue permitiendo
        // abrir el editor cuando sea necesario.
        disclosure.open = false;
    }
}

// ============================
// HELPERS: estado cliente no guardado
// ============================
function leerEstadoClienteNoGuardado() {
    const iconoSave = document.getElementById("icono-save");
    return iconoSave ? !iconoSave.classList.contains("d-none") : false;
}

// ============================
// Volcar UI -> Venta activa (GLOBAL)
// ============================
function volcarUIaVentaActiva() {
    const v = ventaActiva();
    if (!v) return;

    const documentoInput = document.getElementById("documento");
    const razonInput     = document.getElementById("razon_social");
    const direccionInput = document.getElementById("direccion");
    const hiddenMetodoPago = document.getElementById("metodo_pago");
    const estadoPago = document.getElementById("estado_pago");
    const tipoComprobante = document.getElementById("tipo_comprobante");
    const tipoDocumento = document.getElementById("tipo_documento_cliente");
    const informacionAdicional = document.getElementById("informacion_adicional");
    const efectivoRecibido = document.getElementById("vuelto-paga");
    const vencimientoCredito = document.getElementById("credito-vencimiento");
    const clienteModo = document.querySelector('input[name="cliente_documento_modo"]:checked');

    if (!v.cliente) {
        v.cliente = { documento: "", razon: "", direccion: "", no_guardado: false };
    }

    v.cliente.documento   = documentoInput?.value || "";
    v.cliente.razon       = razonInput?.value || "";
    v.cliente.direccion   = direccionInput?.value || "";
    v.cliente.no_guardado = leerEstadoClienteNoGuardado();
    v.cliente.sin_documento = clienteModo?.value === "sin_documento";

    v.tipo_comprobante = tipoComprobante?.value || "boleta";
    v.cliente_modo = clienteModo?.value || "sin_documento";
    v.tipo_documento = tipoDocumento?.value || "dni";
    v.informacion_adicional = informacionAdicional?.value || "";

    v.metodo_pago = hiddenMetodoPago?.value || "";
    v.estado_pago = (estadoPago?.value || "pagado").toLowerCase();
    v.formato_pdf = v.formato_pdf || "a4";
    v.efectivo_recibido = efectivoRecibido?.value || "";
    v.credit_due_date = vencimientoCredito?.value || "";

    if (window.actualizarAliasVentaDesdeCliente) {
        actualizarAliasVentaDesdeCliente();
    }

    if (typeof snapshotPOS === "function") {
        posSaveDebounced(snapshotPOS, 50);
    }

    if (typeof window.renderVentasEsperaPanel === "function") {
        window.renderVentasEsperaPanel();
    }
}

// ============================
// Restaurar venta -> UI (GLOBAL)
// ============================
function restaurarVentaActivaEnUI() {
    const v = ventaActiva();
    if (!v) return;

    const documentoInput = document.getElementById("documento");
    const razonInput     = document.getElementById("razon_social");
    const direccionInput = document.getElementById("direccion");
    const hiddenMetodoPago = document.getElementById("metodo_pago");
    const estadoPago = document.getElementById("estado_pago");
    const tipoComprobante = document.getElementById("tipo_comprobante");
    const tipoDocumento = document.getElementById("tipo_documento_cliente");
    const informacionAdicional = document.getElementById("informacion_adicional");
    const efectivoRecibido = document.getElementById("vuelto-paga");
    const vencimientoCredito = document.getElementById("credito-vencimiento");

    v.tipo_comprobante = v.tipo_comprobante || "boleta";
    v.cliente_modo = v.cliente_modo || (v.cliente?.documento ? "con_documento" : "sin_documento");
    v.tipo_documento = v.tipo_documento || (v.cliente?.documento?.length === 11 ? "ruc" : "dni");
    v.informacion_adicional = v.informacion_adicional || "";

    if (tipoComprobante) tipoComprobante.value = v.tipo_comprobante;
    if (tipoDocumento) tipoDocumento.value = v.tipo_documento;
    const modoRadio = document.querySelector(`input[name="cliente_documento_modo"][value="${v.cliente_modo}"]`);
    if (modoRadio) modoRadio.checked = true;

    if (documentoInput) documentoInput.value = v.cliente?.documento || "";
    if (razonInput)     razonInput.value     = v.cliente?.razon || "";
    if (direccionInput) direccionInput.value = v.cliente?.direccion || "";
    if (informacionAdicional) informacionAdicional.value = v.informacion_adicional;
    if (efectivoRecibido) efectivoRecibido.value = v.efectivo_recibido || "";
    if (vencimientoCredito) vencimientoCredito.value = v.credit_due_date || "";

    if (typeof window.actualizarFlujoClienteComprobante === "function") {
        window.actualizarFlujoClienteComprobante(true);
    }

    if (estadoPago) {
        estadoPago.value = v.estado_pago || "pagado";
        window.jQuery?.(estadoPago).trigger("change.select2");
        manejarEstadoVenta();
    }

    if (hiddenMetodoPago) hiddenMetodoPago.value = v.metodo_pago || "";

    document.querySelectorAll(".metodo-pago-item").forEach(item => {
        item.classList.toggle("active", (v.metodo_pago || "") === item.dataset.value);
    });

    if (!v.metodo_pago) {
        const efectivo = document.querySelector('.metodo-pago-item[data-value="efectivo"]');
        if (efectivo && hiddenMetodoPago) {
            efectivo.classList.add("active");
            hiddenMetodoPago.value = "efectivo";
            v.metodo_pago = "efectivo";
        }
    }

    const fase = Number(v.fase || 1) >= 2 ? 2 : 1;
    showStep(fase);

    actualizarResumenClienteFase2();
    actualizarPanelCobroUnificado();

    document.querySelectorAll(".step2-voucher-option").forEach(button => {
        button.addEventListener("click", () => {
            const comprobante = document.getElementById("tipo_comprobante");
            if (!comprobante || comprobante.value === button.dataset.comprobante) return;

            comprobante.value = button.dataset.comprobante;
            comprobante.dispatchEvent(new Event("change", { bubbles: true }));

            if (comprobante.value !== "factura") {
                const documento = document.getElementById("documento")?.value?.trim();
                const razon = document.getElementById("razon_social")?.value?.trim();
                if (!documento && !razon) {
                    const modoSin = document.getElementById("cliente-sin-documento");
                    if (modoSin && !modoSin.checked) {
                        modoSin.checked = true;
                        modoSin.dispatchEvent(new Event("change", { bubbles: true }));
                    }
                }
            }

            actualizarResumenClienteFase2();
        });
    });

    const extraDisclosure = document.getElementById("step2-extra-disclosure");
    if (extraDisclosure && v.informacion_adicional) extraDisclosure.open = true;
}

// Restablece únicamente los controles transitorios de la venta terminada.
// Las demás ventas guardadas en espera viven en POS y no se modifican aquí.
function limpiarFlujoVentaConfirmada() {
    const estadoPago = document.getElementById("estado_pago");
    const inputTotal = document.getElementById("vuelto-total-venta");
    const inputPaga = document.getElementById("vuelto-paga");
    const inputVuelto = document.getElementById("vuelto-mostrar");
    const vencimiento = document.getElementById("credito-vencimiento");
    const pagoLabel = document.getElementById("step3-pago-label");
    const resultadoLabel = document.getElementById("step3-resultado-label");

    if (estadoPago) {
        estadoPago.value = "pagado";
        window.jQuery?.(estadoPago).trigger("change.select2");
    }
    if (inputTotal) inputTotal.value = "0.00";
    if (inputPaga) {
        inputPaga.value = "";
        inputPaga.placeholder = "Opcional";
        inputPaga.classList.remove("is-invalid");
    }
    if (inputVuelto) inputVuelto.value = "S/ 0.00";
    if (vencimiento) {
        vencimiento.value = "";
        vencimiento.required = false;
    }
    if (pagoLabel) pagoLabel.textContent = "Efectivo recibido";
    if (resultadoLabel) resultadoLabel.textContent = "Vuelto";

    document.getElementById("checkout-dynamic-panel")?.classList.add("d-none");
    document.getElementById("credito-vencimiento-wrap")?.classList.add("d-none");
    document.getElementById("step3-pago-wrap")?.classList.add("d-none");
    document.getElementById("step3-resultado-wrap")?.classList.add("d-none");
    window.limpiarPagoMixto?.();

    restaurarVentaActivaEnUI();
    manejarEstadoVenta();
    actualizarResumen();
    actualizarBotonCarrito();
}

// ============================
// Totales / resumen (usa calcularTotal del carrito)
// ============================
function actualizarResumen() {
    if (typeof calcularTotal !== "function") return;

    const { subtotal, igv, total, igvPercent } = calcularTotal();
    const descuento = typeof descuentoTotalCarrito === "function" ? descuentoTotalCarrito() : 0;

    const opEl   = document.getElementById("resumen-op-gravadas");
    const igvEl  = document.getElementById("resumen-igv-monto");
    const totEl  = document.getElementById("resumen-total");
    const igvPEl = document.getElementById("resumen-igv-porcentaje");

    if (opEl)   opEl.innerText   = "S/ " + subtotal.toFixed(2);
    const descuentoEl = document.getElementById("resumen-descuento-monto");
    const descuentoRow = document.getElementById("resumen-descuento-row");
    if (descuentoEl) descuentoEl.innerText = "- S/ " + descuento.toFixed(2);
    if (descuentoRow) descuentoRow.style.display = descuento > 0 ? "flex" : "none";
    if (igvEl)  igvEl.innerText  = "S/ " + igv.toFixed(2);
    if (totEl)  totEl.innerText  = "S/ " + total.toFixed(2);
    if (igvPEl) igvPEl.innerText = igvPercent.toFixed(0) + "%";

    const totalFooter = document.getElementById("total-general-footer");
    if (totalFooter) totalFooter.innerText = total.toFixed(2);

    const opGravadasInput = document.querySelector('[name="op_gravadas"]');
    const totalInput      = document.querySelector('[name="total"]');
    const montoPagadoInput = document.querySelector('[name="monto_pagado"]');
    const vueltoTotalInput = document.getElementById("vuelto-total-venta");

    if (opGravadasInput) opGravadasInput.value = subtotal.toFixed(2);
    if (totalInput) totalInput.value = total.toFixed(2);
    if (montoPagadoInput) montoPagadoInput.value = total.toFixed(2);
    if (vueltoTotalInput) vueltoTotalInput.value = formatPrecioDinamico(total);

    if (document.getElementById("step-2")?.classList.contains("is-active")) {
        actualizarPanelCobroUnificado();
    }
}

// ============================
// Botón carrito (step2)
// ============================
function actualizarBotonCarrito() {
    const btnIrStep2 = document.getElementById("btn-ir-step2");
    if (!btnIrStep2) return;

    const v = ventaActiva();
    const cantidad = (v.productos || []).length;
    const { total } = calcularTotal();
    const totalFormateado = formatPrecioDinamico(total);
    const mobileCount = document.getElementById("mobile-cart-count");
    const mobileTotal = document.getElementById("mobile-cart-total");
    const mobilePanelCount = document.getElementById("mobile-cart-panel-count");
    const mobileLauncher = document.getElementById("btn-carrito-movil");

    if (mobileCount) mobileCount.textContent = cantidad;
    if (mobileTotal) mobileTotal.textContent = `S/ ${totalFormateado}`;
    if (mobilePanelCount) {
        mobilePanelCount.textContent = `${cantidad} ${cantidad === 1 ? "producto" : "productos"}`;
    }
    mobileLauncher?.classList.toggle("has-items", cantidad > 0);

    if (cantidad === 0) {
        btnIrStep2.disabled = true;
        btnIrStep2.innerHTML = `
            <span class="ds-badge ds-badge-secondary me-2">0</span>
            <span class="flex-grow-1 text-start">Continuar</span>
            <span class="fw-semibold ds-num">S/ ${totalFormateado}</span>
        `;
        return;
    }

    btnIrStep2.disabled = false;
    btnIrStep2.innerHTML = `
        <span class="ds-badge ds-badge-secondary me-2">${cantidad}</span>
        <span class="flex-grow-1 text-start">Continuar</span>
        <span class="fw-semibold ds-num">S/ ${totalFormateado}</span>
        <i data-lucide="arrow-right" width="15" height="15" class="dz-icon ms-2"></i>
    `;
}

function actualizarMontosRapidosEfectivo(total) {
    const contenedor = document.getElementById("step3-quick-cash");
    const metodo = document.getElementById("metodo_pago")?.value;
    if (!contenedor) return;

    if (metodo !== "efectivo" || !Number.isFinite(total) || total <= 0) {
        contenedor.classList.add("d-none");
        contenedor.replaceChildren();
        return;
    }

    const candidatos = [
        (Math.floor(total / 10) + 1) * 10,
        (Math.floor(total / 20) + 1) * 20,
        (Math.floor(total / 50) + 1) * 50,
        (Math.floor(total / 100) + 1) * 100
    ];
    const montos = [...new Set(candidatos)]
        .filter(monto => monto > total + 0.001 && monto !== 100)
        .slice(0, 3);

    const opciones = [
        { etiqueta: "Exacto", monto: total, exacto: true },
        ...montos.map(monto => ({ etiqueta: `S/ ${monto.toFixed(0)}`, monto, exacto: false })),
        { etiqueta: "S/ 100", monto: 100, exacto: false }
    ];

    contenedor.replaceChildren(...opciones.map(opcion => {
        const boton = document.createElement("button");
        boton.type = "button";
        boton.className = `step3-quick-cash-btn${opcion.exacto ? " is-exact is-selected" : ""}`;
        boton.textContent = opcion.etiqueta;
        boton.dataset.amount = opcion.monto.toFixed(2);
        boton.setAttribute("aria-label", opcion.exacto
            ? `Pagar importe exacto de S/ ${formatPrecioDinamico(opcion.monto)}`
            : `Efectivo recibido S/ ${opcion.monto.toFixed(0)}`);
        return boton;
    }));
    contenedor.classList.remove("d-none");
}

// ============================
// Panel unificado de cobro (#step-2 Finalizar venta)
// ============================
function actualizarPanelCobroUnificado() {
    const panel = document.getElementById("checkout-dynamic-panel");
    const pagoWrap = document.getElementById("step3-pago-wrap");
    const resultadoWrap = document.getElementById("step3-resultado-wrap");
    const mixtoWrap = document.getElementById("pago-mixto-wrap");
    const dueWrap = document.getElementById("credito-vencimiento-wrap");
    const quickCash = document.getElementById("step3-quick-cash");
    const inputTotalVenta = document.getElementById("vuelto-total-venta");
    const inputPaga = document.getElementById("vuelto-paga");
    const inputVuelto = document.getElementById("vuelto-mostrar");
    const dueInput = document.getElementById("credito-vencimiento");
    const pagoLabel = document.getElementById("step3-pago-label");
    const resultadoLabel = document.getElementById("step3-resultado-label");

    const estado = (document.getElementById("estado_pago")?.value || "pagado").toLowerCase();
    const metodo = (document.getElementById("metodo_pago")?.value || "").toLowerCase();
    const { total } = typeof calcularTotal === "function" ? calcularTotal() : { total: 0 };

    if (inputTotalVenta) inputTotalVenta.value = formatPrecioDinamico(total);
    document.getElementById("step-2")?.setAttribute("data-payment-state", estado);

    [pagoWrap, resultadoWrap, mixtoWrap, dueWrap, quickCash].forEach(el => el?.classList.add("d-none"));
    if (dueInput) dueInput.required = false;

    if (estado === "pendiente") {
        panel?.classList.remove("d-none");
        dueWrap?.classList.remove("d-none");
        if (dueInput) {
            dueInput.required = true;
            dueInput.value = ventaActiva()?.credit_due_date || dueInput.value || new Date().toISOString().slice(0, 10);
            ventaActiva().credit_due_date = dueInput.value;
            guardarPOSAhora();
        }
        return;
    }

    if (estado === "credito") {
        panel?.classList.remove("d-none");
        pagoWrap?.classList.remove("d-none");
        resultadoWrap?.classList.remove("d-none");
        dueWrap?.classList.remove("d-none");
        if (pagoLabel) pagoLabel.textContent = "Adelanto recibido";
        if (resultadoLabel) resultadoLabel.textContent = "Saldo pendiente";
        if (inputPaga) {
            inputPaga.value = ventaActiva()?.efectivo_recibido || "";
            inputPaga.placeholder = "Ingresa el adelanto (0 si no deja)";
            inputPaga.classList.remove("is-invalid");
        }
        if (dueInput) {
            dueInput.required = true;
            dueInput.value = ventaActiva()?.credit_due_date || dueInput.value || new Date().toISOString().slice(0, 10);
            ventaActiva().credit_due_date = dueInput.value;
            guardarPOSAhora();
        }
        if (inputVuelto) inputVuelto.value = `Saldo pendiente: S/ ${formatPrecioDinamico(total)}`;
        inputPaga?.dispatchEvent(new Event("input", { bubbles: true }));
        return;
    }

    if (metodo === "mixto") {
        panel?.classList.remove("d-none");
        mixtoWrap?.classList.remove("d-none");
        window.prepararPagoMixto?.(total);
        return;
    }

    if (metodo === "efectivo") {
        panel?.classList.remove("d-none");
        pagoWrap?.classList.remove("d-none");
        resultadoWrap?.classList.remove("d-none");
        if (pagoLabel) pagoLabel.textContent = "Efectivo recibido";
        if (resultadoLabel) resultadoLabel.textContent = "Vuelto";
        if (inputPaga) {
            inputPaga.value = ventaActiva()?.efectivo_recibido || "";
            inputPaga.placeholder = "Importe exacto (opcional)";
        }
        if (inputVuelto) inputVuelto.value = "S/ 0.00";
        actualizarMontosRapidosEfectivo(total);
        inputPaga?.dispatchEvent(new Event("input", { bubbles: true }));
        return;
    }

    // Yape, Plin, Tarjeta, Transferencia u Otro (pagado): confirmación directa sin campos extra.
    panel?.classList.add("d-none");
}

function activarEfectivoPorDefecto(items, hiddenMetodoPago) {
    items.forEach(i => {
        i.classList.remove("active");
        if (i.dataset.value === "efectivo") {
            i.classList.add("active");
        }
    });

    if (hiddenMetodoPago) {
        hiddenMetodoPago.value = "efectivo";
    }
}

// Estado de venta: dinámica pago
// ============================
function manejarEstadoVenta() {
    const estadoPagoSelect = document.getElementById("estado_pago");
    const hiddenMetodoPago = document.getElementById("metodo_pago");
    const items = document.querySelectorAll(".metodo-pago-item");
    const opcionesMetodoPago = document.querySelector(".metodo-pago-opciones");

    const estado = (estadoPagoSelect?.value || "pagado").toLowerCase();
    opcionesMetodoPago?.classList.toggle("is-pending", estado === "pendiente");

    items.forEach(i => i.classList.remove("d-none", "active"));

    if (estado === "pendiente") {
        items.forEach(i => {
            if (i.dataset.value !== "otro") i.classList.add("d-none");
            else i.classList.add("active");
        });
        if (hiddenMetodoPago) hiddenMetodoPago.value = "otro";
        actualizarPanelCobroUnificado();
        return;
    }

    if (estado === "credito") {
        items.forEach(i => {
            i.classList.remove("d-none", "active");
            if (i.dataset.value === "mixto") i.classList.add("d-none");
        });
        activarEfectivoPorDefecto(items, hiddenMetodoPago);
        actualizarPanelCobroUnificado();
        return;
    }

    // Pagado: todos los métodos visibles, efectivo seleccionado si no hay otro válido.
    const actual = (hiddenMetodoPago?.value || "").toLowerCase();
    const metodoValido = actual && document.querySelector(`.metodo-pago-item[data-value="${actual}"]`);
    if (metodoValido) {
        metodoValido.classList.add("active");
    } else {
        activarEfectivoPorDefecto(items, hiddenMetodoPago);
    }
    actualizarPanelCobroUnificado();
}

// ============================
// DOM
// ============================
document.addEventListener("DOMContentLoaded", () => {

    document.getElementById("btn-cerrar-step2")?.addEventListener("click", () => showStep(1));

    document.getElementById("step3-quick-cash")?.addEventListener("click", event => {
        const boton = event.target.closest(".step3-quick-cash-btn");
        if (!boton) return;

        const inputPaga = document.getElementById("vuelto-paga");
        if (!inputPaga) return;

        boton.parentElement?.querySelectorAll(".step3-quick-cash-btn")
            .forEach(item => item.classList.toggle("is-selected", item === boton));
        inputPaga.value = boton.classList.contains("is-exact") ? "" : (boton.dataset.amount || "");
        inputPaga.dispatchEvent(new Event("input", { bubbles: true }));
        const usaTecladoFisico = window.matchMedia("(hover: hover) and (pointer: fine)").matches;
        if (!boton.classList.contains("is-exact") && usaTecladoFisico) {
            inputPaga.focus();
        } else if (!usaTecladoFisico) {
            inputPaga.blur();
        }
    });

    // Estado pago dinámica
    const estadoPagoSelect = document.getElementById("estado_pago");
    estadoPagoSelect?.addEventListener("change", () => {
        manejarEstadoVenta();
        volcarUIaVentaActiva();
    });
    manejarEstadoVenta();

    ["tipo_comprobante", "cliente-sin-documento", "cliente-con-documento", "documento", "razon_social"]
        .forEach(id => {
            const control = document.getElementById(id);
            control?.addEventListener("change", actualizarResumenClienteFase2);
            control?.addEventListener("input", actualizarResumenClienteFase2);
        });
    actualizarResumenClienteFase2();

    document.getElementById("step2-agregar-documento")?.addEventListener("click", event => {
        event.preventDefault();
        event.stopPropagation();
        const disclosure = document.getElementById("step2-cliente-disclosure");
        const modoCon = document.getElementById("cliente-con-documento");
        const modoSin = document.getElementById("cliente-sin-documento");
        const esFactura = document.getElementById("tipo_comprobante")?.value === "factura";
        const iconoGuardar = document.getElementById("icono-save");
        const pendienteGuardar = iconoGuardar ? !iconoGuardar.classList.contains("d-none") : false;
        if (esFactura) return;

        if (modoCon?.checked) {
            if (pendienteGuardar) {
                if (disclosure) disclosure.open = true;
                requestAnimationFrame(() => document.getElementById("btn-cliente-accion")?.focus());
                return;
            }
            if (modoSin) {
                modoSin.checked = true;
                modoSin.dispatchEvent(new Event("change", { bubbles: true }));
            }
            return;
        }

        if (disclosure) disclosure.open = true;
        if (modoCon) {
            modoCon.checked = true;
            modoCon.dispatchEvent(new Event("change", { bubbles: true }));
        }
        requestAnimationFrame(() => document.getElementById("documento")?.focus());
    });

    document.querySelector("#step2-cliente-disclosure > summary")?.addEventListener("click", event => {
        const iconoGuardar = document.getElementById("icono-save");
        const pendienteGuardar = iconoGuardar ? !iconoGuardar.classList.contains("d-none") : false;
        const disclosure = document.getElementById("step2-cliente-disclosure");
        if (!document.getElementById("cliente-con-documento")?.checked) {
            event.preventDefault();
        } else if (pendienteGuardar && disclosure?.open) {
            // Mientras falte guardar se puede abrir, pero no volver a ocultar
            // accidentalmente el formulario y su acción principal.
            event.preventDefault();
        }
    });

    // Cliente / método de pago -> volcar y actualizar panel dinámico unificado
    const documentoInput = document.getElementById("documento");
    const razonInput     = document.getElementById("razon_social");
    const direccionInput = document.getElementById("direccion");
    const hiddenMetodoPago = document.getElementById("metodo_pago");

    documentoInput?.addEventListener("input", () => volcarUIaVentaActiva());
    razonInput?.addEventListener("input", () => volcarUIaVentaActiva());
    direccionInput?.addEventListener("input", () => volcarUIaVentaActiva());

    document.querySelectorAll(".metodo-pago-item").forEach(item => {
        item.addEventListener("click", () => {
            document.querySelectorAll(".metodo-pago-item").forEach(i => i.classList.remove("active"));
            item.classList.add("active");
            if (hiddenMetodoPago) hiddenMetodoPago.value = item.dataset.value;
            volcarUIaVentaActiva();
            actualizarPanelCobroUnificado();
        });
    });

    // Navegación steps (solo Carrito <-> Finalizar venta)
    const btnIrStep2 = document.getElementById("btn-ir-step2");
    const btnVolverStep1 = document.getElementById("btn-volver-step1") || document.getElementById("btn-volver-carrito");

    btnIrStep2?.addEventListener("click", async () => {
        const v = ventaActiva();
        if (!v.productos.length) return mostrarAlerta("Agrega al menos un producto antes de continuar.");
        if (!validarStockVentaActiva()) {
            return;
        }
        const descuentos = productosParaAutorizarDescuento(v);
        if (descuentos.length && !window.USUARIO_ES_ADMIN) {
            const firmaActual = firmaDescuentosVenta(v);
            const autorizacionVigente = v.descuento_autorizacion_token
                && v.descuento_autorizacion_firma === firmaActual;

            if (!autorizacionVigente && !await solicitarAutorizacionDescuentos(v)) {
                return;
            }
        } else if (!descuentos.length) {
            delete v.descuento_autorizacion_token;
            delete v.descuento_autorizacion_firma;
            delete v.descuento_autorizado_por_nombre;
        }

        showStep(2);
    });

    btnVolverStep1?.addEventListener("click", () => showStep(1));

    // Vuelto / saldo en vivo
    const inputTotalVenta = document.getElementById("vuelto-total-venta");
    const inputPaga       = document.getElementById("vuelto-paga");
    const inputVuelto     = document.getElementById("vuelto-mostrar");

    inputPaga?.addEventListener("input", () => {
        const rawVal = String(inputPaga.value || "").trim();
        const monto = parseFloat(rawVal || 0);
        const total = parseFloat(inputTotalVenta?.value || 0);
        const estado = (estadoPagoSelect?.value || "pagado").toLowerCase();

        const venta = ventaActiva();
        venta.efectivo_recibido = inputPaga.value || "";
        posSaveDebounced(snapshotPOS, 50);

        document.querySelectorAll("#step3-quick-cash .step3-quick-cash-btn").forEach(boton => {
            const esExactoVacio = boton.classList.contains("is-exact") && inputPaga.value === "";
            const coincideMonto = !boton.classList.contains("is-exact")
                && Math.abs(Number(boton.dataset.amount) - monto) < 0.001;
            boton.classList.toggle("is-selected", esExactoVacio || coincideMonto);
        });

        if (estado === "credito") {
            inputPaga.classList.remove("is-invalid");
            let saldo = total - (Number.isFinite(monto) ? monto : 0);
            if (saldo < 0) saldo = 0;
            if (inputVuelto) inputVuelto.value = `Saldo pendiente: S/ ${formatPrecioDinamico(saldo)}`;
            return;
        }

        const insuficiente = rawVal !== "" && (!Number.isFinite(monto) || monto < total);
        inputPaga.classList.toggle("is-invalid", insuficiente);

        let vuelto = (Number.isFinite(monto) ? monto : 0) - total;
        if (vuelto < 0) vuelto = 0;
        if (inputVuelto) inputVuelto.value = `S/ ${formatPrecioDinamico(vuelto)}`;
    });

    document.getElementById("credito-vencimiento")?.addEventListener("change", event => {
        const venta = ventaActiva();
        venta.credit_due_date = event.target.value || "";
        guardarPOSAhora();
    });

    // Inicial UI
    actualizarResumen();
    actualizarBotonCarrito();

});

// ============================
// EXPONER UI (OBLIGATORIO)
// ============================
window.showStep = showStep;
window.volcarUIaVentaActiva = volcarUIaVentaActiva;
window.restaurarVentaActivaEnUI = restaurarVentaActivaEnUI;
window.actualizarResumenClienteFase2 = actualizarResumenClienteFase2;
window.limpiarFlujoVentaConfirmada = limpiarFlujoVentaConfirmada;
window.actualizarResumen = actualizarResumen;
window.actualizarBotonCarrito = actualizarBotonCarrito;
window.manejarEstadoVenta = manejarEstadoVenta;
window.actualizarPanelCobroUnificado = actualizarPanelCobroUnificado;
window.prepararFase3 = actualizarPanelCobroUnificado;
window.prepararFase3Credito = actualizarPanelCobroUnificado;

document.addEventListener("DOMContentLoaded", () => {
    const categoriasTrack = document.querySelector(".ventas-categorias");
    if (!categoriasTrack) return;

    categoriasTrack.addEventListener("wheel", (event) => {
        if (window.innerWidth < 992) return;
        if (categoriasTrack.scrollWidth <= categoriasTrack.clientWidth) return;
        if (Math.abs(event.deltaY) <= Math.abs(event.deltaX)) return;
        event.preventDefault();
        categoriasTrack.scrollLeft += event.deltaY;
    }, { passive: false });

    let isPointerDown = false;
    let dragged = false;
    let startX = 0;
    let startScrollLeft = 0;

    categoriasTrack.addEventListener("mousedown", (event) => {
        if (window.innerWidth < 992 || event.button !== 0) return;
        isPointerDown = true;
        dragged = false;
        startX = event.pageX;
        startScrollLeft = categoriasTrack.scrollLeft;
    });

    window.addEventListener("mousemove", (event) => {
        if (!isPointerDown) return;
        const delta = event.pageX - startX;
        if (!dragged && Math.abs(delta) > 5) {
            dragged = true;
            categoriasTrack.classList.add("is-dragging");
        }
        if (dragged) {
            categoriasTrack.scrollLeft = startScrollLeft - delta;
        }
    });

    window.addEventListener("mouseup", () => {
        if (!isPointerDown) return;
        isPointerDown = false;
        categoriasTrack.classList.remove("is-dragging");
        if (dragged) {
            window.setTimeout(() => { dragged = false; }, 0);
        }
    });

    categoriasTrack.addEventListener("click", (event) => {
        if (!dragged) return;
        event.preventDefault();
        event.stopPropagation();
    }, true);
});
