// Navegación completa por teclado para el POS de escritorio.
// Reutiliza los clics, validaciones y flujos existentes sin duplicar lógica.
(function () {
    "use strict";

    const esNavegadorMovil = /Android|iPhone|iPad|iPod|IEMobile|Opera Mini|Mobile/i
        .test(navigator.userAgent || "")
        || (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1);
    const esDispositivoNoEscritorio = () => esNavegadorMovil
        || window.matchMedia("(max-width: 1199.98px), (hover: none) and (pointer: coarse) and (max-width: 1366px)").matches;

    if (esDispositivoNoEscritorio()) return;

    let productoActivo = -1;
    let carritoActivo = -1;
    let restaurarFocoEnCarrito = false;
    let totalResultadosPrevios = 0;

    const $ = (selector, contexto = document) => contexto.querySelector(selector);
    const $$ = (selector, contexto = document) => Array.from(contexto.querySelectorAll(selector));
    const visible = elemento => Boolean(
        elemento &&
        !elemento.hidden &&
        elemento.getClientRects().length &&
        getComputedStyle(elemento).display !== "none" &&
        getComputedStyle(elemento).visibility !== "hidden"
    );
    const pasoActivo = () => $(".step-panel.is-active")?.id || "step-1";
    const escribiendo = elemento => Boolean(
        elemento?.matches?.("input, textarea, select, [contenteditable='true'], .select2-search__field")
        || elemento?.closest?.("[contenteditable='true']")
    );
    const modalVisible = () => $$(".modal.show, .swal2-container").some(visible);

    function enfocar(elemento, seleccionar = false) {
        if (!visible(elemento)) return false;
        elemento.focus({ preventScroll: true });
        if (seleccionar && typeof elemento.select === "function") elemento.select();
        elemento.scrollIntoView({ block: "nearest", inline: "nearest" });
        return true;
    }

    function tarjetasProducto() {
        return $$("#resultados-busqueda .product-card.agregar-carrito:not(.agotado)");
    }

    function marcarProducto(indice) {
        const tarjetas = tarjetasProducto();
        if (!tarjetas.length) {
            productoActivo = -1;
            return false;
        }
        productoActivo = Math.max(0, Math.min(indice, tarjetas.length - 1));
        tarjetas.forEach((tarjeta, i) => {
            const activa = i === productoActivo;
            tarjeta.classList.toggle("keyboard-active", activa);
            tarjeta.tabIndex = activa ? 0 : -1;
            tarjeta.setAttribute("role", "button");
            tarjeta.setAttribute("aria-label", `Agregar ${tarjeta.querySelector(".product-name")?.textContent?.trim() || "producto"}`);
        });
        enfocar(tarjetas[productoActivo]);
        return true;
    }

    function limpiarProductoActivo() {
        productoActivo = -1;
        tarjetasProducto().forEach(tarjeta => tarjeta.classList.remove("keyboard-active"));
    }

    function navegarGrilla(tarjetaActual, tecla) {
        const tarjetas = tarjetasProducto();
        if (!tarjetas.length) return;

        const indiceActual = tarjetas.indexOf(tarjetaActual);
        if (indiceActual === -1) {
            marcarProducto(0);
            return;
        }

        if (tecla === "ArrowRight") {
            marcarProducto(Math.min(tarjetas.length - 1, indiceActual + 1));
            return;
        }
        if (tecla === "ArrowLeft") {
            marcarProducto(Math.max(0, indiceActual - 1));
            return;
        }

        // Detectar filas reales en pantalla para soportar 2, 3, 4 o más columnas dinámicas.
        const rectActual = tarjetaActual.getBoundingClientRect();
        const centroXActual = rectActual.left + rectActual.width / 2;
        const filas = [];

        tarjetas.forEach((card, idx) => {
            const rect = card.getBoundingClientRect();
            const filaExistente = filas.find(fila => Math.abs(fila.top - rect.top) < 20);
            const entrada = { idx, centroX: rect.left + rect.width / 2 };
            if (filaExistente) {
                filaExistente.items.push(entrada);
            } else {
                filas.push({ top: rect.top, items: [entrada] });
            }
        });

        filas.sort((a, b) => a.top - b.top);
        const filaActualIdx = filas.findIndex(fila => fila.items.some(item => item.idx === indiceActual));
        if (filaActualIdx === -1) return;

        const siguienteFilaIdx = tecla === "ArrowDown" ? filaActualIdx + 1 : filaActualIdx - 1;
        if (siguienteFilaIdx < 0 || siguienteFilaIdx >= filas.length) return;

        const objetivo = filas[siguienteFilaIdx].items.reduce((mejor, candidato) => {
            const distMejor = Math.abs(mejor.centroX - centroXActual);
            const distCand = Math.abs(candidato.centroX - centroXActual);
            return distCand < distMejor ? candidato : mejor;
        });

        marcarProducto(objetivo.idx);
    }

    function itemsCarrito() {
        return $$("#carrito-lista .carrito-item");
    }

    function marcarCarrito(indice) {
        const items = itemsCarrito();
        if (!items.length) {
            carritoActivo = -1;
            return false;
        }
        carritoActivo = Math.max(0, Math.min(indice, items.length - 1));
        items.forEach((item, i) => {
            const activo = i === carritoActivo;
            item.classList.toggle("keyboard-active", activo);
            item.tabIndex = activo ? 0 : -1;
        });
        enfocar(items[carritoActivo]);
        return true;
    }

    function prepararProductos() {
        const tarjetas = tarjetasProducto();
        if (tarjetas.length !== totalResultadosPrevios) {
            totalResultadosPrevios = tarjetas.length;
            if (productoActivo >= tarjetas.length) productoActivo = -1;
        }
        tarjetas.forEach((tarjeta, indice) => {
            const activa = indice === productoActivo && productoActivo >= 0;
            tarjeta.classList.toggle("keyboard-active", activa);
            tarjeta.tabIndex = activa ? 0 : (indice === 0 && productoActivo < 0 ? 0 : -1);
            tarjeta.setAttribute("role", "button");
        });
    }

    function prepararCarrito() {
        const items = itemsCarrito();
        if (carritoActivo >= items.length) carritoActivo = items.length - 1;
        items.forEach((item, indice) => {
            const activo = indice === carritoActivo && carritoActivo >= 0;
            item.tabIndex = activo ? 0 : (indice === 0 && carritoActivo < 0 ? 0 : -1);
            item.classList.toggle("keyboard-active", activo);
        });
        if (restaurarFocoEnCarrito && document.activeElement === document.body && pasoActivo() === "step-1" && items.length) {
            restaurarFocoEnCarrito = false;
            marcarCarrito(Math.max(0, carritoActivo));
        } else if (!items.length) {
            restaurarFocoEnCarrito = false;
        }
    }

    function metodosVisibles() {
        return $$(".metodo-pago-item").filter(visible);
    }

    function prepararMetodos() {
        const metodos = metodosVisibles();
        const activo = metodos.findIndex(item => item.classList.contains("active"));
        metodos.forEach((item, indice) => {
            item.setAttribute("role", "radio");
            item.setAttribute("aria-checked", item.classList.contains("active") ? "true" : "false");
            item.tabIndex = indice === (activo >= 0 ? activo : 0) ? 0 : -1;
        });
    }

    function comprobantesVisibles() {
        return $$(".step2-voucher-option").filter(visible);
    }

    function prepararComprobantes() {
        const comprobantes = comprobantesVisibles();
        const activo = comprobantes.findIndex(item => item.classList.contains("active"));
        comprobantes.forEach((item, indice) => {
            item.setAttribute("aria-pressed", item.classList.contains("active") ? "true" : "false");
            item.tabIndex = indice === (activo >= 0 ? activo : 0) ? 0 : -1;
        });
    }

    function prepararOrdenFoco() {
        ["vuelto-total-venta", "vuelto-mostrar"].forEach(id => {
            const campo = document.getElementById(id);
            if (campo) campo.tabIndex = -1;
        });
        ["btn-volver-step1", "btn-confirmar-venta"].forEach(id => {
            const boton = document.getElementById(id);
            if (boton) boton.tabIndex = 0;
        });
        prepararProductos();
        prepararCarrito();
        prepararComprobantes();
        prepararMetodos();
    }

    function enfocarPaso() {
        window.setTimeout(() => {
            const paso = pasoActivo();
            if (paso === "step-1") {
                enfocar(document.getElementById("buscar_producto"), true);
                return;
            }
            const comprobante = comprobantesVisibles().find(item => item.classList.contains("active"))
                || comprobantesVisibles()[0];
            enfocar(comprobante);
        }, 80);
    }

    function seleccionarMetodo(valor) {
        const item = $(`.metodo-pago-item[data-value="${valor}"]`);
        if (!visible(item)) return false;
        item.click();
        prepararMetodos();
        enfocar(item);
        return true;
    }

    function seleccionarComprobante(valor) {
        const boton = $(`.step2-voucher-option[data-comprobante="${valor}"]`);
        if (!visible(boton)) return false;
        boton.click();
        prepararComprobantes();
        enfocar(boton);
        return true;
    }

    function seleccionarValor(select, valor) {
        if (!select || !Array.from(select.options).some(opcion => opcion.value === valor)) return false;
        select.value = valor;
        window.jQuery?.(select).trigger("change.select2");
        select.dispatchEvent(new Event("change", { bubbles: true }));
        enfocar(select);
        return true;
    }

    function ayuda() {
        if (!window.Swal) return;
        Swal.fire({
            title: "Atajos de teclado · Ventas POS",
            width: "min(760px, 95vw)",
            buttonsStyling: false,
            customClass: {
                popup: "ds-keyboard-help-swal",
                title: "ds-keyboard-help-title",
                htmlContainer: "ds-keyboard-help-body",
                confirmButton: "ds-btn ds-btn-primary"
            },
            html: `<div class="ds-keyboard-help-modal text-start">
                <section class="ds-kb-card">
                    <h6>A. Accesos principales</h6>
                    <ul>
                        <li><kbd class="ds-kbd">F1</kbd><span>Mostrar ayuda de atajos</span></li>
                        <li><kbd class="ds-kbd">F2</kbd><span>Buscar productos (Paso 1)</span></li>
                        <li><kbd class="ds-kbd">F3</kbd><span>Enfocar y navegar carrito (Paso 1)</span></li>
                        <li><kbd class="ds-kbd">F4</kbd><span>Enfocar selección de cliente (Paso 2)</span></li>
                        <li><kbd class="ds-kbd">F5</kbd><span>Seleccionar comprobante (Paso 2)</span></li>
                        <li><kbd class="ds-kbd">F6</kbd><span>Guardar venta en espera (Paso 2)</span></li>
                        <li><kbd class="ds-kbd">F7</kbd><span>Enfocar métodos de pago (Paso 2)</span></li>
                        <li><kbd class="ds-kbd">F8</kbd><span>Enfocar botón Continuar (Paso 1)</span></li>
                        <li><kbd class="ds-kbd">F9</kbd><span>Enfocar Confirmar venta (Paso 2)</span></li>
                    </ul>
                </section>
                <section class="ds-kb-card">
                    <h6>B. Productos (Paso 1)</h6>
                    <ul>
                        <li><kbd class="ds-kbd">↑</kbd> <kbd class="ds-kbd">↓</kbd> <kbd class="ds-kbd">←</kbd> <kbd class="ds-kbd">→</kbd><span>Recorrer grilla por filas y columnas</span></li>
                        <li><kbd class="ds-kbd">Enter</kbd><span>Agregar producto seleccionado al carrito</span></li>
                    </ul>
                    <h6 class="mt-3">C. Carrito (Paso 1)</h6>
                    <ul>
                        <li><kbd class="ds-kbd">↑</kbd> <kbd class="ds-kbd">↓</kbd><span>Recorrer productos en canasta</span></li>
                        <li><kbd class="ds-kbd">+</kbd> / <kbd class="ds-kbd">−</kbd><span>Aumentar o disminuir cantidad</span></li>
                        <li><kbd class="ds-kbd">P</kbd><span>Cambiar presentación del producto</span></li>
                        <li><kbd class="ds-kbd">D</kbd><span>Abrir descuento del producto</span></li>
                        <li><kbd class="ds-kbd">Supr</kbd><span>Quitar producto seleccionado</span></li>
                    </ul>
                </section>
                <section class="ds-kb-card">
                    <h6>D. Cliente y comprobante (Paso 2)</h6>
                    <ul>
                        <li><kbd class="ds-kbd">F4</kbd><span>Enfocar cliente</span></li>
                        <li><kbd class="ds-kbd">C</kbd> / <kbd class="ds-kbd">S</kbd><span>Con documento / Público general</span></li>
                        <li><kbd class="ds-kbd">F5</kbd><span>Enfocar comprobante</span></li>
                        <li><kbd class="ds-kbd">B</kbd> <kbd class="ds-kbd">F</kbd> <kbd class="ds-kbd">N</kbd><span>Boleta · Factura · Nota de venta</span></li>
                    </ul>
                    <h6 class="mt-3">F. Navegación global</h6>
                    <ul>
                        <li><kbd class="ds-kbd">Tab</kbd><span>Avanzar al siguiente control</span></li>
                        <li><kbd class="ds-kbd">Shift + Tab</kbd><span>Retroceder al control anterior</span></li>
                        <li><kbd class="ds-kbd">Enter</kbd><span>Ejecutar o seleccionar control enfocado</span></li>
                        <li><kbd class="ds-kbd">Esc</kbd><span>Cerrar modal o volver según contexto</span></li>
                    </ul>
                </section>
                <section class="ds-kb-card">
                    <h6>E. Condición y método de pago (Paso 2)</h6>
                    <ul>
                        <li><kbd class="ds-kbd">1</kbd> <kbd class="ds-kbd">2</kbd> <kbd class="ds-kbd">3</kbd><span>Pagado · Pendiente · Crédito</span></li>
                        <li><kbd class="ds-kbd">E</kbd><span>Efectivo</span></li>
                        <li><kbd class="ds-kbd">Y</kbd><span>Yape</span></li>
                        <li><kbd class="ds-kbd">P</kbd><span>Plin</span></li>
                        <li><kbd class="ds-kbd">T</kbd><span>Tarjeta</span></li>
                        <li><kbd class="ds-kbd">R</kbd><span>Transferencia</span></li>
                        <li><kbd class="ds-kbd">M</kbd><span>Mixto</span></li>
                        <li><kbd class="ds-kbd">O</kbd><span>Otro</span></li>
                    </ul>
                </section>
            </div>
            <p class="ds-kb-security-note mb-0 mt-2">Las letras rápidas se desactivan automáticamente mientras escribes en cualquier campo editable.</p>`,
            confirmButtonText: "Cerrar"
        });
    }

    function enfocarCliente() {
        if (pasoActivo() !== "step-2") return false;

        const disclosure = document.getElementById("step2-cliente-disclosure");
        const documento = document.getElementById("documento");
        const accion = document.getElementById("step2-agregar-documento");
        const focoDentroDelEditor = Boolean(
            disclosure?.open
            && document.activeElement?.closest?.(".step2-disclosure-body")
        );

        if (focoDentroDelEditor && visible(accion)) return enfocar(accion);
        if (disclosure?.open && visible(documento)) return enfocar(documento, true);
        return enfocar(accion || disclosure?.querySelector("summary"));
    }

    function enfocarComprobante() {
        if (pasoActivo() !== "step-2") return false;
        const comprobantes = comprobantesVisibles();
        const activo = comprobantes.find(item => item.classList.contains("active")) || comprobantes[0];
        return enfocar(activo);
    }

    function enfocarMetodo() {
        if (pasoActivo() !== "step-2") return false;
        prepararMetodos();
        const metodos = metodosVisibles();
        const activo = metodos.find(item => item.classList.contains("active")) || metodos[0];
        return enfocar(activo);
    }

    function manejarCarrito(evento) {
        const foco = evento.target;
        if (pasoActivo() !== "step-1" || escribiendo(foco)) return false;

        const enCarrito = Boolean(foco?.closest?.("#carrito-lista"));
        if (!enCarrito) return false;

        const items = itemsCarrito();
        const item = foco.closest(".carrito-item") || (carritoActivo >= 0 ? items[carritoActivo] : null);
        if (!item) return false;

        const indice = items.indexOf(item);
        const tecla = evento.key;

        if (tecla === "ArrowDown" || tecla === "ArrowUp") {
            evento.preventDefault();
            marcarCarrito(indice + (tecla === "ArrowDown" ? 1 : -1));
            return true;
        }
        if (tecla === "+" || tecla === "Add") {
            evento.preventDefault();
            restaurarFocoEnCarrito = true;
            carritoActivo = indice;
            item.querySelector(".btn-sumar")?.click();
            return true;
        }
        if (tecla === "-" || tecla === "Subtract") {
            evento.preventDefault();
            restaurarFocoEnCarrito = true;
            carritoActivo = indice;
            item.querySelector(".btn-restar")?.click();
            return true;
        }
        if (tecla === "Delete") {
            evento.preventDefault();
            restaurarFocoEnCarrito = true;
            carritoActivo = Math.max(0, indice);
            item.querySelector(".eliminar-item")?.click();
            return true;
        }
        if (tecla.toLowerCase() === "d") {
            evento.preventDefault();
            carritoActivo = indice;
            item.querySelector(".btn-descuento")?.click();
            return true;
        }
        if (tecla.toLowerCase() === "p") {
            const select = item.querySelector("select.tipo-venta");
            if (!select || select.options.length < 2) return true;
            evento.preventDefault();
            restaurarFocoEnCarrito = true;
            carritoActivo = indice;
            select.selectedIndex = (select.selectedIndex + 1) % select.options.length;
            select.dispatchEvent(new Event("change", { bubbles: true }));
            return true;
        }
        return false;
    }

    document.addEventListener("keydown", evento => {
        if (esDispositivoNoEscritorio()) return;

        const tecla = evento.key;
        const foco = document.activeElement;
        const ventaExitosa = document.getElementById("modalVentaExitosa")?.classList.contains("show");

        if (ventaExitosa) {
            if (!escribiendo(foco) && !evento.ctrlKey && !evento.altKey && !evento.metaKey) {
                const k = tecla.toLowerCase();
                if (k === "i") {
                    evento.preventDefault();
                    document.getElementById("btnImprimir")?.click();
                } else if (k === "a") {
                    evento.preventDefault();
                    document.querySelector('.post-sale-format-btn[data-post-format="a4"]')?.click();
                } else if (k === "8") {
                    evento.preventDefault();
                    document.querySelector('.post-sale-format-btn[data-post-format="ticket_80"]')?.click();
                } else if (k === "5") {
                    evento.preventDefault();
                    document.querySelector('.post-sale-format-btn[data-post-format="ticket_50"]')?.click();
                }
            }
            return;
        }

        if (tecla === "F1") {
            evento.preventDefault();
            if (!modalVisible()) ayuda();
            return;
        }

        // Si hay un modal abierto (descuento, cliente manual, ordenamiento, alertas),
        // respetar su foco y navegación nativa sin disparar atajos detrás.
        if (modalVisible()) return;

        const paso = pasoActivo();

        if (tecla === "F2") {
            evento.preventDefault();
            if (paso === "step-1") {
                limpiarProductoActivo();
                enfocar(document.getElementById("buscar_producto"), true);
            }
            return;
        }
        if (tecla === "F3") {
            evento.preventDefault();
            if (paso === "step-1") {
                limpiarProductoActivo();
                marcarCarrito(Math.max(0, carritoActivo));
            }
            return;
        }
        if (tecla === "F4") {
            evento.preventDefault();
            enfocarCliente();
            return;
        }
        if (tecla === "F5") {
            evento.preventDefault();
            enfocarComprobante();
            return;
        }
        if (tecla === "F6") {
            evento.preventDefault();
            if (paso === "step-2") {
                window.guardarVentaActualEnEspera?.();
            }
            return;
        }
        if (tecla === "F7") {
            evento.preventDefault();
            enfocarMetodo();
            return;
        }
        if (tecla === "F8") {
            evento.preventDefault();
            if (paso === "step-1") {
                enfocar(document.getElementById("btn-ir-step2"));
            }
            return;
        }
        if (tecla === "F9") {
            evento.preventDefault();
            if (paso === "step-2") {
                const boton = document.getElementById("btn-confirmar-venta");
                if (visible(boton) && !boton.disabled) enfocar(boton);
            }
            return;
        }
        if (tecla === "Escape") {
            evento.preventDefault();
            if (paso === "step-2") {
                document.getElementById("btn-volver-step1")?.click();
            } else if (foco?.closest?.(".product-card.agregar-carrito, #carrito-lista")) {
                limpiarProductoActivo();
                enfocar(document.getElementById("buscar_producto"), true);
            }
            return;
        }

        if (manejarCarrito(evento)) return;

        if (paso === "step-1" && foco?.id === "buscar_producto") {
            if (tecla === "ArrowDown" || tecla === "ArrowUp") {
                const tarjetas = tarjetasProducto();
                if (!tarjetas.length) return;
                evento.preventDefault();
                evento.stopImmediatePropagation();
                marcarProducto(tecla === "ArrowDown" ? 0 : tarjetas.length - 1);
            }
            return;
        }

        const tarjeta = paso === "step-1" ? foco?.closest?.(".product-card.agregar-carrito") : null;
        if (tarjeta) {
            if (["ArrowDown", "ArrowRight", "ArrowUp", "ArrowLeft"].includes(tecla)) {
                evento.preventDefault();
                navegarGrilla(tarjeta, tecla);
            } else if (tecla === "Enter" || tecla === " ") {
                evento.preventDefault();
                tarjeta.click();
                limpiarProductoActivo();
            }
            return;
        }

        const metodo = paso === "step-2" ? foco?.closest?.(".metodo-pago-item") : null;
        if (metodo && !escribiendo(foco)) {
            const metodos = metodosVisibles();
            const indice = metodos.indexOf(metodo);
            if (["ArrowLeft", "ArrowUp", "ArrowRight", "ArrowDown"].includes(tecla)) {
                evento.preventDefault();
                const avance = tecla === "ArrowRight" || tecla === "ArrowDown" ? 1 : -1;
                const siguiente = (indice + avance + metodos.length) % metodos.length;
                metodos.forEach((item, i) => item.tabIndex = i === siguiente ? 0 : -1);
                enfocar(metodos[siguiente]);
                return;
            }
            if (tecla === "Enter" || tecla === " ") {
                evento.preventDefault();
                metodo.click();
                prepararMetodos();
                return;
            }
        }

        const comprobante = paso === "step-2" ? foco?.closest?.(".step2-voucher-option") : null;
        if (comprobante) {
            const comprobantes = comprobantesVisibles();
            const indice = comprobantes.indexOf(comprobante);
            if (["ArrowLeft", "ArrowUp", "ArrowRight", "ArrowDown"].includes(tecla)) {
                evento.preventDefault();
                const avance = tecla === "ArrowRight" || tecla === "ArrowDown" ? 1 : -1;
                const siguiente = (indice + avance + comprobantes.length) % comprobantes.length;
                comprobantes.forEach((item, i) => item.tabIndex = i === siguiente ? 0 : -1);
                enfocar(comprobantes[siguiente]);
                return;
            }
            if (tecla === "Enter" || tecla === " ") {
                evento.preventDefault();
                comprobante.click();
                prepararComprobantes();
                return;
            }
        }

        if (escribiendo(foco) || evento.ctrlKey || evento.altKey || evento.metaKey) return;
        if (paso !== "step-2") return;

        const key = tecla.toLowerCase();
        const comprobantes = { b: "boleta", n: "nota_venta", f: "factura" };
        const condiciones = { "1": "pagado", "2": "pendiente", "3": "credito" };
        const pagos = { e: "efectivo", y: "yape", p: "plin", t: "tarjeta", r: "transferencia", m: "mixto", o: "otro" };

        if (comprobantes[key]) {
            evento.preventDefault();
            seleccionarComprobante(comprobantes[key]);
        } else if (condiciones[key]) {
            evento.preventDefault();
            seleccionarValor(document.getElementById("estado_pago"), condiciones[key]);
        } else if (pagos[key]) {
            evento.preventDefault();
            seleccionarMetodo(pagos[key]);
        } else if (key === "c") {
            evento.preventDefault();
            document.getElementById("cliente-con-documento")?.click();
            enfocar(document.getElementById("documento"), true);
        } else if (key === "s") {
            evento.preventDefault();
            document.getElementById("cliente-sin-documento")?.click();
        }
    }, true);

    document.addEventListener("pointerdown", evento => {
        const item = evento.target.closest?.(".carrito-item");
        if (item) {
            const items = itemsCarrito();
            carritoActivo = items.indexOf(item);
            items.forEach((el, i) => {
                el.classList.toggle("keyboard-active", i === carritoActivo);
                el.tabIndex = i === carritoActivo ? 0 : -1;
            });
        }
    });

    document.addEventListener("DOMContentLoaded", () => {
        prepararOrdenFoco();

        document.getElementById("btn-atajos-venta")?.addEventListener("click", () => {
            if (!esDispositivoNoEscritorio() && !modalVisible()) ayuda();
        });

        let focusSyncPending = false;
        const schedulePrepararOrdenFoco = () => {
            if (focusSyncPending) return;
            focusSyncPending = true;
            window.requestAnimationFrame(() => {
                focusSyncPending = false;
                prepararOrdenFoco();
            });
        };

        const observer = new MutationObserver(() => schedulePrepararOrdenFoco());
        [document.getElementById("resultados-busqueda"), document.getElementById("carrito-lista"), document.querySelector(".venta-steps")]
            .filter(Boolean)
            .forEach(elemento => observer.observe(elemento, { childList: true, subtree: true, attributes: true, attributeFilter: ["class", "style"] }));

        document.querySelectorAll(".step-panel").forEach(panel => {
            new MutationObserver(cambios => {
                if (cambios.some(cambio => cambio.attributeName === "class") && panel.classList.contains("is-active")) {
                    prepararOrdenFoco();
                    enfocarPaso();
                }
            }).observe(panel, { attributes: true, attributeFilter: ["class"] });
        });

        const modalVenta = document.getElementById("modalVentaExitosa");
        modalVenta?.addEventListener("shown.bs.modal", () => enfocar(document.getElementById("btnNuevaVenta")));

        const btnIrStep2 = document.getElementById("btn-ir-step2");
        if (btnIrStep2) btnIrStep2.title = "Continuar · F8 + Enter";
        const btnConfirmar = document.getElementById("btn-confirmar-venta");
        if (btnConfirmar) btnConfirmar.title = "Confirmar venta · F9 + Enter";
    });
})();
