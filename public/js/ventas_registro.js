// ===============================
// REGISTRO DE VENTA / BACKEND
// ===============================

document.addEventListener("DOMContentLoaded", () => {

    // ============================
    // ELEMENTOS
    // ============================
    const tipoComprobanteSelect = document.getElementById("tipo_comprobante");
    const estadoPagoSelect      = document.getElementById("estado_pago");

    const inputPaga  = document.getElementById("vuelto-paga");
    const inputTotal = document.getElementById("vuelto-total-venta");

    const btnConfirmar = document.getElementById("btn-confirmar-venta");

    const btnImprimir  = document.getElementById("btnImprimir");
    const btnDescargar = document.getElementById("btn-descargar");
    const btnNuevaVenta = document.getElementById("btnNuevaVenta");
    const postSaleCode = document.getElementById("post-sale-code");
    const postSaleTotal = document.getElementById("post-sale-total");

    const modalVentaExitosaElement =
        document.getElementById("modalVentaExitosa");
    if (modalVentaExitosaElement && modalVentaExitosaElement.parentElement !== document.body) {
        document.body.appendChild(modalVentaExitosaElement);
    }

    let modalVentaExitosa = null;
    let ventaEnProceso = false;
    let ventaPendienteDeReinicio = false;
    let ultimaVentaRegistrada = null;
    let formatoPostVentaActual = "a4";

    const POST_SALE_FORMATS = {
        a4: {
            sufijo: "A4",
            etiqueta: "A4",
            urlKey: "comprobante_a4_url",
        },
        ticket_80: {
            sufijo: "Ticket80",
            etiqueta: "Ticket 80 mm",
            urlKey: "comprobante_ticket_80_url",
        },
        ticket_50: {
            sufijo: "Ticket50",
            etiqueta: "Ticket 50 mm",
            urlKey: "comprobante_ticket_50_url",
        },
    };

    if (modalVentaExitosaElement && window.bootstrap) {
        modalVentaExitosa =
            bootstrap.Modal.getOrCreateInstance(modalVentaExitosaElement);
    }

    function mostrarProcesandoVenta(procesando) {
        ventaEnProceso = procesando;

        if (btnConfirmar) btnConfirmar.disabled = procesando;

        if (procesando) {
            Swal.fire({
                title: "Procesando venta",
                html: "Registrando productos, actualizando stock y generando el comprobante...",
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });
        } else if (Swal.isVisible()) {
            Swal.close();
        }
    }

    async function leerRespuestaJson(respuesta) {
        const tipoContenido = respuesta.headers.get("content-type") || "";
        if (!tipoContenido.includes("application/json")) {
            const error = new Error(
                "El servidor no respondió correctamente. La venta se verificará antes de permitir otro intento."
            );
            error.type = "connection_error";
            error.status = respuesta.status;
            throw error;
        }

        return respuesta.json();
    }

    async function enviarVentaConRecuperacion(payload, intento = 0) {
        try {
            const respuesta = await fetch("/ventas/registrar", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(payload)
            });

            const data = await leerRespuestaJson(respuesta);
            if (!respuesta.ok) throw data;
            return data;
        } catch (error) {
            const estadoTemporal = [502, 503, 504].includes(Number(error?.status));
            const falloDeRed = error instanceof TypeError;

            // El mismo request_key hace seguro este único reintento: si la primera
            // petición sí se guardó, el backend devuelve esa misma venta.
            if (intento === 0 && (estadoTemporal || falloDeRed || error?.type === "connection_error")) {
                await new Promise(resolve => window.setTimeout(resolve, 900));
                return enviarVentaConRecuperacion(payload, 1);
            }

            if (falloDeRed || estadoTemporal || error?.type === "connection_error") {
                const conexion = new Error(
                    "Helio no respondió. Conservamos el carrito; revisa Movimientos antes de volver a confirmar."
                );
                conexion.type = "connection_error";
                throw conexion;
            }

            throw error;
        }
    }

    // ============================
    // BOTONES COMPROBANTE POST-VENTA
    // ============================
    function normalizarFormatoPostVenta(formato) {
        return Object.prototype.hasOwnProperty.call(POST_SALE_FORMATS, formato)
            ? formato
            : "a4";
    }

    function obtenerConfigFormatoPostVenta(data, formato) {
        const normalized = normalizarFormatoPostVenta(formato);
        const meta = POST_SALE_FORMATS[normalized];
        const baseUrl = data?.[meta.urlKey]
            || (data?.venta_id ? `/ventas/${data.venta_id}/comprobante?formato=${normalized}` : (data?.pdf_url || "#"));
        const downloadUrl = baseUrl !== "#" && baseUrl.includes("/comprobante")
            ? `${baseUrl}${baseUrl.includes("?") ? "&" : "?"}download=1`
            : (data?.nombre_archivo ? `/storage/comprobantes/${data.nombre_archivo}` : baseUrl);
        const codigo = data?.comprobante || [data?.serie, data?.correlativo].filter(Boolean).join("-") || "comprobante";

        return {
            formato: normalized,
            sufijo: meta.sufijo,
            etiqueta: meta.etiqueta,
            baseUrl,
            downloadUrl,
            fileName: `${codigo}-${meta.sufijo}.pdf`,
        };
    }

    function aplicarFormatoPostVenta(formato) {
        const data = ultimaVentaRegistrada;
        if (!data) return;

        const cfg = obtenerConfigFormatoPostVenta(data, formato);
        formatoPostVentaActual = cfg.formato;

        document.querySelectorAll(".post-sale-format-btn").forEach(btn => {
            const active = btn.dataset.postFormat === cfg.formato;
            btn.classList.toggle("is-active", active);
            btn.setAttribute("aria-pressed", active ? "true" : "false");
        });

        if (btnImprimir) {
            btnImprimir.href = cfg.baseUrl;
            btnImprimir.target = "_blank";
        }

        if (btnDescargar) {
            btnDescargar.href = cfg.downloadUrl;
            btnDescargar.download = cfg.fileName;
        }
    }

    function configurarBotonesComprobante(data) {
        ultimaVentaRegistrada = data;

        const codigo = data.comprobante || [data.serie, data.correlativo].filter(Boolean).join("-") || "—";
        const total = Number(data.total ?? 0);

        if (postSaleCode) postSaleCode.textContent = codigo;
        if (postSaleTotal) {
            postSaleTotal.textContent = `S/ ${typeof formatPrecioDinamico === "function" ? formatPrecioDinamico(total) : total.toFixed(2)}`;
        }

        aplicarFormatoPostVenta("a4");
    }

    // ============================
    // REGISTRAR VENTA
    // ============================
    function registrarVenta() {

        if (ventaEnProceso) return;

        if (typeof window.volcarUIaVentaActiva === "function") {
            window.volcarUIaVentaActiva();
        }

        const v = ventaActiva();
        // Conservar la identidad exacta de la venta enviada. La respuesta del
        // servidor es asincrona y, si la venta activa cambia mientras llega,
        // nunca debemos eliminar otra venta que estaba en espera.
        const idVentaEnviada = v.id;
        const pedidoCatalogoEnviado = Number(v.pedido_catalogo_id || 0) || null;

        const { total } = calcularTotal();

        if (!v.productos.length) {
            return mostrarAlerta("No hay productos en la venta.");
        }

        if (typeof validarStockVentaActiva === "function" && !validarStockVentaActiva()) {
            return;
        }

        const tipoComprobante =
            tipoComprobanteSelect?.value || "boleta";

        const documento = (v.cliente?.documento || "").trim();
        const razon = (v.cliente?.razon || "").trim();
        const clienteModo = v.cliente_modo || (documento ? "con_documento" : "sin_documento");
        const tipoDocumento = v.tipo_documento || (documento.length === 11 ? "ruc" : "dni");
        const informacionAdicional = (v.informacion_adicional || "").trim();
        const ahora = new Date();
        const fecha = `${ahora.getFullYear()}-${String(ahora.getMonth() + 1).padStart(2, "0")}-${String(ahora.getDate()).padStart(2, "0")}`;
        const hora  = document.getElementById("hora_actual")?.value;

        const estadoPago =
            (estadoPagoSelect?.value || "pagado").toLowerCase();

        const metodoPago = (v.metodo_pago || "").trim();
        const formato = "a4";

        if (tipoComprobante === "factura" && (tipoDocumento !== "ruc" || documento.length !== 11 || !v.cliente?.id)) {
            document.getElementById("step2-cliente-disclosure")?.setAttribute("open", "");
            return mostrarAlerta("La factura requiere seleccionar un cliente registrado con RUC de 11 dígitos.");
        }

        if (clienteModo === "con_documento" && (!documento || !razon || !v.cliente?.id || v.cliente?.no_guardado)) {
            document.getElementById("step2-cliente-disclosure")?.setAttribute("open", "");
            return mostrarAlerta("Consulta y guarda el cliente antes de confirmar la venta.");
        }

        const dueDate = v.credit_due_date || document.getElementById("credito-vencimiento")?.value || "";
        if (["credito", "pendiente"].includes(estadoPago) && !dueDate) {
            document.getElementById("credito-vencimiento")?.focus();
            return mostrarAlerta("Selecciona la fecha de vencimiento para continuar.");
        }

        // ============================
        // MONTO PAGADO
        // ============================
        let montoPagado = 0;
        let pagos = [];

        if (estadoPago === "pagado") {
            if (!metodoPago) {
                return mostrarAlerta("Debes seleccionar un método de pago.");
            }
            if (metodoPago === "mixto") {
                try {
                    pagos = window.obtenerPagosMixtos?.() || [];
                } catch (error) {
                    return mostrarAlerta(error.message);
                }
                montoPagado = pagos.reduce((sum, pago) => sum + Number(pago.monto || 0), 0);
            } else if (metodoPago === "efectivo") {
                const efectivoTexto = String(inputPaga?.value || "").trim();
                const efectivoRecibido = efectivoTexto === ""
                    ? total
                    : parseFloat(efectivoTexto);
                if (!Number.isFinite(efectivoRecibido) || efectivoRecibido < total) {
                    inputPaga?.focus();
                    return mostrarAlerta(
                        "El efectivo recibido no puede ser menor al total de la venta."
                    );
                }
                montoPagado = total;
                pagos = [{ metodo_pago: "efectivo", monto: total, efectivo_recibido: efectivoRecibido }];
            } else {
                montoPagado = total;
                pagos = [{ metodo_pago: metodoPago, monto: total, efectivo_recibido: null }];
            }
        } else if (estadoPago === "credito") {
            const rawAdelanto = String(inputPaga?.value || "").trim();
            montoPagado = rawAdelanto === "" ? 0 : parseFloat(rawAdelanto);
            if (!Number.isFinite(montoPagado) || montoPagado < 0) {
                inputPaga?.focus();
                return mostrarAlerta("Ingresa un adelanto válido.");
            }
            if (montoPagado > 0) {
                if (!metodoPago) {
                    return mostrarAlerta("Debes seleccionar un método de pago para el adelanto.");
                }
                pagos = [{
                    metodo_pago: metodoPago,
                    monto: Math.min(montoPagado, total),
                    efectivo_recibido: metodoPago === "efectivo" ? montoPagado : null,
                }];
            }
        }
        // pendiente => 0

        if (montoPagado > 0 && !metodoPago) {
            return mostrarAlerta(
                "Debes seleccionar un método de pago."
            );
        }

        const productosEnviar = v.productos.map(it => {
            if (!it.lote_id) {
                throw new Error(`El producto ${it.nombre} no tiene lote asignado`);
            }

            const factor =
                it.tipo_venta === "paquete"
                    ? it.unidades_por_paquete
                    : it.tipo_venta === "caja"
                        ? (
                            it.unidades_por_caja ||
                            it.unidades_por_paquete * it.paquetes_por_caja
                        )
                        : 1;

            const cantidad = parseInt(it.cantidad);
            if (!cantidad || cantidad <= 0) {
                throw new Error(`Cantidad inválida para ${it.nombre}`);
            }

            return {
                producto_id: it.producto_id ?? it.id,
                lote_id: it.lote_id,
                cantidad: cantidad,
                unidades: cantidad * factor,
                presentacion: it.tipo_venta,
                descuento_tipo: it.descuento_tipo || null,
                descuento_valor: Number(it.descuento_valor || 0),
                descuento_motivo: it.descuento_motivo || null
            };
        });

        mostrarProcesandoVenta(true);

        enviarVentaConRecuperacion({
        tipo_comprobante: tipoComprobante,
        cliente_id: v.cliente?.id || null,
        documento: documento,
        cliente_modo: clienteModo,
        tipo_documento: tipoDocumento,
        informacion_adicional: informacionAdicional,
        descuento_autorizacion_token: v.descuento_autorizacion_token || null,
        fecha: fecha,
        hora: hora,
        monto_pagado: montoPagado,
        efectivo_recibido: pagos.find(pago => pago.metodo_pago === "efectivo")?.efectivo_recibido ?? null,
        metodo_pago: metodoPago,
        estado_pago: estadoPago,
        pagos: pagos,
        productos: productosEnviar,
        pedido_catalogo_id: v.pedido_catalogo_id || null,
        request_key: v.id,
        formato: formato,
        credit_due_date: ["credito", "pendiente"].includes(estadoPago) ? (v.credit_due_date || document.getElementById("credito-vencimiento")?.value) : null
})
.then(data => {

    if (!data.success) {
        throw new Error(data.message || "Error al registrar venta.");
    }

    mostrarProcesandoVenta(false);
    configurarBotonesComprobante(data);

    // 🔥 LIMPIEZA CORRECTA POS
    const idActivaAlResponder = POS.ventaActivaId;
    window.marcarBorradorEliminadoLocalmente?.(idVentaEnviada);
    delete POS.ventas[idVentaEnviada];
    window.eliminarBorradorDelServidor?.(idVentaEnviada);

    // En el flujo normal se abre una venta vacia nueva sin reutilizar ninguna
    // que estuviera en espera. Si el usuario ya habia cambiado de venta antes
    // de recibir la respuesta, se conserva esa seleccion y todos sus productos.
    if (idActivaAlResponder === idVentaEnviada || !POS.ventas[idActivaAlResponder]) {
        const idNuevaVenta = uidVenta();
        POS.ventas[idNuevaVenta] = crearVentaVacia(idNuevaVenta);
        POS.ventaActivaId = idNuevaVenta;
    }

    if (data.pedido_catalogo_atendido && pedidoCatalogoEnviado) {
        document.dispatchEvent(new CustomEvent("venta:catalogo-atendida", {
            detail: { pedidoId: pedidoCatalogoEnviado }
        }));
    }

    guardarPOSAhora();

    actualizarProductosStock();

    // El nuevo carrito debe mostrarse desde la primera fase inmediatamente,
    // sin conservar pago, vuelto ni distribución mixta de la venta terminada.
    window.limpiarFlujoVentaConfirmada?.();

    ventaPendienteDeReinicio = true;
    if (modalVentaExitosa) {
        modalVentaExitosa.show();
    } else {
        reiniciarDespuesDeVenta();
    }

    try {
        const sonidoExito = new Audio("/sonidos/success.mp3");
        window.DizanySound?.play(sonidoExito);
    } catch {}

    renderTodo();
})
.catch(error => {

  mostrarProcesandoVenta(false);

  // 👇 si vino como string o Error normal, normalizamos
  const type = error?.type;
  const validationMessage = error?.errors
      ? Object.values(error.errors).flat().find(Boolean)
      : null;
  const msg = validationMessage || error?.message || "No se pudo registrar la venta. Inténtalo nuevamente.";

  if (type === "discount_authorization_required") {
    const venta = ventaActiva();
    delete venta.descuento_autorizacion_token;
    delete venta.descuento_autorizacion_firma;
    delete venta.descuento_autorizado_por_nombre;
    guardarPOSAhora();
    Swal.fire({
        icon: "warning",
        title: "Autoriza nuevamente el descuento",
        text: msg,
        confirmButtonText: "Volver al carrito",
        confirmButtonColor: "#2563eb"
    }).then(() => {
        if (typeof showStep === "function") showStep(1);
    });
    return;
  }

 if (type === "stock") {
    Swal.fire({
        icon: "warning",
        title: "Stock insuficiente",
        html: `
            <b>${error.producto_nombre}</b><br>
            Lote: <b>${error.lote ?? '-'}</b><br>
            Disponible: <b>${error.disponible}</b><br>
            Solicitado: ${error.solicitado}
        `,

        confirmButtonText: "OK",
        confirmButtonColor: "#d33",
        allowOutsideClick: false,
        allowEscapeKey: false
        
    }).then(() => {

        // 🔄 refrescar productos visualmente
        if (typeof actualizarProductosStock === "function") {
            actualizarProductosStock();
        }

        // 🔄 volver a renderizar carrito
        if (typeof renderCarritoTreinta === "function") {
            renderCarritoTreinta();
        }

        // 🎯 foco en buscador
        document.getElementById("buscar_producto")?.focus();

    });

    return;
}

  if (type === "client_not_found") {
    Swal.fire({
        icon: "warning",
        title: "Revisa el cliente",
        text: msg,
        confirmButtonText: "Volver y revisar",
        confirmButtonColor: "#2563eb"
    }).then(() => {
        if (typeof showStep === "function") showStep(2);
        document.getElementById("documento")?.focus();
    });

    return;
  }

  if (validationMessage) {
    Swal.fire({
        icon: "warning",
        title: "Completa los datos requeridos",
        text: msg,
        confirmButtonText: "Revisar venta",
        confirmButtonColor: "#2563eb"
    });

    return;
  }

  const alertasVenta = {
    product_not_found: {
        icon: "warning",
        title: "Producto no disponible",
        confirmButtonText: "Actualizar productos"
    },
    business_rule: {
        icon: "warning",
        title: "Revisa los datos de la venta",
        confirmButtonText: "Corregir"
    },
    server_error: {
        icon: "error",
        title: "No se pudo registrar la venta",
        confirmButtonText: "Entendido"
    },
    connection_error: {
        icon: "warning",
        title: "Servidor temporalmente no disponible",
        confirmButtonText: "Revisar movimientos"
    }
  };

  if (alertasVenta[type]) {
    const alerta = alertasVenta[type];
    Swal.fire({
        icon: alerta.icon,
        title: alerta.title,
        text: msg,
        confirmButtonText: alerta.confirmButtonText,
        confirmButtonColor: type === "server_error" ? "#dc3545" : "#2563eb"
    }).then(() => {
        if (type === "product_not_found" && typeof actualizarProductosStock === "function") {
            actualizarProductosStock();
        }
        if (type === "connection_error") {
            window.location.href = "/movimientos";
        }
    });

    return;
  }


  // otros errores
  mostrarAlerta(msg);
});


}
    // ============================
    // CONTINUAR VENDIENDO
    // ============================
   function continuarVendiendo() {

    if (modalVentaExitosa) {
        modalVentaExitosa.hide();
    } else {
        reiniciarDespuesDeVenta();
    }
}

function reiniciarDespuesDeVenta() {
    if (!ventaPendienteDeReinicio) return;
    ventaPendienteDeReinicio = false;

    const venta = ventaActiva();
    // Si se seleccionó otra venta mientras estaba abierto el comprobante,
    // conservarla intacta al cerrar el modal.
    if ((venta.productos || []).length === 0) {
        venta.metodo_pago = "efectivo";
        venta.fase = 1;
    }
    window.cerrarCarritoMovil?.();

    // Guardar estado real
    if (typeof snapshotPOS === "function") {
        posSaveDebounced(snapshotPOS, 0);
    }

    // Restaurar la venta activa. Si el cajero eligió una venta en espera con el
    // comprobante abierto, sus datos se conservan y vuelven a mostrarse aquí.
    if (typeof restaurarVentaActivaEnUI === "function") {
        restaurarVentaActivaEnUI();
    }

    // 🔥 LIMPIAR ESTADO VISUAL DEL RUC
    const estadoRuc = document.getElementById("estado_ruc");
    if (estadoRuc) {
        estadoRuc.textContent = "";
        estadoRuc.classList.remove("text-success", "text-danger");
    }

    // refrescar correlativo
    if (tipoComprobanteSelect) {
        tipoComprobanteSelect.dispatchEvent(new Event("change"));
    }

    renderTodo();

    // 🔥 foco para vender rápido (ENTER)
    setTimeout(() => {
        document.getElementById("buscar_producto")?.focus();
    }, 150);
}


    function enfocarContinuarVendiendo() {
        if (!btnNuevaVenta || !modalVentaExitosaElement?.classList.contains("show")) return;
        btnNuevaVenta.focus({ preventScroll: true });
    }

    // ============================
    // EVENTOS
    // ============================
    btnConfirmar?.addEventListener("click", registrarVenta);
    btnNuevaVenta?.addEventListener("click", continuarVendiendo);
    document.querySelectorAll(".post-sale-format-btn").forEach(btn => {
        btn.addEventListener("click", () => {
            aplicarFormatoPostVenta(btn.dataset.postFormat);
            requestAnimationFrame(enfocarContinuarVendiendo);
        });
    });
    modalVentaExitosaElement?.addEventListener("shown.bs.modal", () => {
        enfocarContinuarVendiendo();
        requestAnimationFrame(enfocarContinuarVendiendo);
        setTimeout(enfocarContinuarVendiendo, 60);
    });
    modalVentaExitosaElement?.addEventListener(
        "hidden.bs.modal",
        reiniciarDespuesDeVenta
    );
    document.addEventListener("keydown", event => {
        if (event.key !== "Enter" || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey) return;
        if (!modalVentaExitosaElement?.classList.contains("show")) return;

        const activo = document.activeElement;
        if (activo === btnImprimir || activo === btnDescargar) return;

        event.preventDefault();
        continuarVendiendo();
    });

    // ============================
    // EXPONER
    // ============================
    window.registrarVenta = registrarVenta;
    window.continuarVendiendo = continuarVendiendo;

});
