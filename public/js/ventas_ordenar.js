// ===============================
// ORDENAR PRODUCTOS / MODAL
// ===============================

document.addEventListener("DOMContentLoaded", () => {
    const STORAGE_KEY = "dizany_pos_sort_order";
    const modalOrdenarEl = document.getElementById("modalOrdenar");
    const modalOrdenar =
        (window.bootstrap && modalOrdenarEl)
            ? bootstrap.Modal.getOrCreateInstance(modalOrdenarEl)
            : null;

    const btnOrdenar = document.getElementById("btn-ordenar");
    const ordenBtns = Array.from(document.querySelectorAll(".orden-btn"));
    const validTypes = new Set(ordenBtns.map(btn => btn.dataset.type).filter(Boolean));

    function readSavedOrder() {
        try {
            const value = window.sessionStorage?.getItem(STORAGE_KEY) || null;
            return value && validTypes.has(value) ? value : null;
        } catch {
            return null;
        }
    }

    function saveOrder(tipo) {
        try {
            if (!window.sessionStorage) return;
            if (tipo) window.sessionStorage.setItem(STORAGE_KEY, tipo);
            else window.sessionStorage.removeItem(STORAGE_KEY);
        } catch {
            // Ignore storage errors in restricted contexts
        }
    }

    let ordenAplicada = readSavedOrder();
    let ordenBorrador = ordenAplicada;

    function syncOrdenButtons(tipoActivo) {
        ordenBtns.forEach(btn => {
            const isSelected = Boolean(tipoActivo && btn.dataset.type === tipoActivo);
            btn.classList.toggle("active", isSelected);
            btn.setAttribute("aria-pressed", String(isSelected));
        });
    }

    function syncTriggerState() {
        if (!btnOrdenar) return;
        const activeBtn = ordenAplicada
            ? ordenBtns.find(btn => btn.dataset.type === ordenAplicada)
            : null;
        btnOrdenar.classList.toggle("is-sorted", Boolean(ordenAplicada));
        btnOrdenar.setAttribute("aria-pressed", String(Boolean(ordenAplicada)));
        const label = activeBtn ? `Orden: ${activeBtn.textContent.trim()}` : "Ordenar productos";
        btnOrdenar.setAttribute("data-tooltip", label);
        btnOrdenar.setAttribute("aria-label", label);
    }

    if (btnOrdenar && modalOrdenar) {
        btnOrdenar.addEventListener("click", () => modalOrdenar.show());
    }

    if (modalOrdenarEl) {
        modalOrdenarEl.addEventListener("show.bs.modal", () => {
            ordenBorrador = ordenAplicada;
            syncOrdenButtons(ordenBorrador);
        });
    }

    ordenBtns.forEach(btn => {
        btn.setAttribute("aria-pressed", "false");
        btn.addEventListener("click", () => {
            ordenBorrador = btn.dataset.type || null;
            syncOrdenButtons(ordenBorrador);
        });
    });

    function datoProducto(producto, campo) {
        const completo = (window.PRODUCTOS_SNAPSHOT || [])
            .find(p => Number(p.id) === Number(producto.id));
        return producto[campo] ?? completo?.[campo];
    }

    function valorOrden(producto, tipo) {
        const completo = (window.PRODUCTOS_SNAPSHOT || [])
            .find(p => Number(p.id) === Number(producto.id));

        switch (tipo) {
            case "az":
            case "za":
                return String(datoProducto(producto, "nombre") || "");
            case "precio_asc":
            case "precio_desc":
                return Number(
                    producto.precio_venta_actual
                    ?? completo?.precio_venta_actual
                    ?? producto.lotes_fifo?.[0]?.precio_unidad
                    ?? completo?.lotes_fifo?.[0]?.precio_unidad
                    ?? producto.precio_venta
                    ?? completo?.precio_venta
                    ?? producto.precio
                    ?? completo?.precio
                    ?? 0
                );
            case "stock_asc":
            case "stock_desc":
                return Number(producto.stock_total ?? completo?.stock_total ?? datoProducto(producto, "stock") ?? 0);
            case "menos_vendidos":
            case "mas_vendidos":
                return Number(datoProducto(producto, "total_vendido_30d") ?? datoProducto(producto, "total_vendido") ?? 0);
            case "fecha_asc":
            case "fecha_desc":
                return Date.parse(datoProducto(producto, "created_at") || "") || Number(producto.id || 0);
            default:
                return 0;
        }
    }

    function aplicarOrden(lista) {
        if (!ordenAplicada || !Array.isArray(lista)) return lista;
        const descendente = ["za", "precio_desc", "stock_desc", "mas_vendidos", "fecha_desc"]
            .includes(ordenAplicada);
        return [...lista].sort((a, b) => {
            const primero = valorOrden(a, ordenAplicada);
            const segundo = valorOrden(b, ordenAplicada);
            const diferencia = typeof primero === "string"
                ? primero.localeCompare(segundo, "es", { sensitivity: "base" })
                : primero - segundo;
            return descendente ? -diferencia : diferencia;
        });
    }

    function refrescarGrilla() {
        const listaActual = window.obtenerListaVisiblePOS?.() || [];
        window.renderGrillaProductos?.(listaActual);
    }

    function ordenarProductos(tipo) {
        ordenAplicada = tipo && validTypes.has(tipo) ? tipo : null;
        ordenBorrador = ordenAplicada;
        saveOrder(ordenAplicada);
        syncOrdenButtons(ordenAplicada);
        syncTriggerState();
        refrescarGrilla();
    }

    window.aplicarOrdenProductosPOS = aplicarOrden;

    const btnLimpiarOrden = document.getElementById("btn-limpiar-orden");
    if (btnLimpiarOrden) {
        btnLimpiarOrden.addEventListener("click", () => {
            ordenarProductos(null);
            if (modalOrdenar) modalOrdenar.hide();
        });
    }

    const btnAplicarOrden = document.getElementById("btn-aplicar-orden");
    if (btnAplicarOrden) {
        btnAplicarOrden.addEventListener("click", () => {
            ordenarProductos(ordenBorrador);
            if (modalOrdenar) modalOrdenar.hide();
        });
    }

    syncOrdenButtons(ordenAplicada);
    syncTriggerState();
    if (ordenAplicada && typeof window.renderGrillaProductos === "function") {
        refrescarGrilla();
    }

    window.ordenarProductos = ordenarProductos;
});
