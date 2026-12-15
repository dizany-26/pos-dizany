// ===============================
// PRODUCTOS / GRILLA / BÚSQUEDA
// ===============================

document.addEventListener("DOMContentLoaded", () => {


    // ============================
    // FUNCIÓN DE FORMATO DINÁMICO (NUEVA)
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


    // ============================
    // ELEMENTOS
    // ============================
    const buscarInput   = document.getElementById("buscar_producto");
    const limpiarBusquedaBtn = document.getElementById("limpiar_busqueda_producto");
    const resultadosDiv = document.getElementById("resultados-busqueda");
    let versionBusqueda = 0;
    let listaVisible = [];
    let temporizadorBusqueda = null;
    let controladorBusqueda = null;

    function actualizarBotonLimpiarBusqueda() {
        if (!limpiarBusquedaBtn || !buscarInput) return;
        limpiarBusquedaBtn.hidden = buscarInput.value.length === 0;
    }

    function enfocarBuscadorPOS(inmediato = false) {
        if (!buscarInput) return;

        const aplicarFoco = () => {
            buscarInput.focus({ preventScroll: true });
            buscarInput.select?.();
        };

        if (inmediato) {
            aplicarFoco();
            return;
        }

        window.setTimeout(aplicarFoco, 150);
    }

    function normalizarTexto(valor) {
        return String(valor || "")
            .trim()
            .toLowerCase();
    }

    function normalizarCodigo(valor) {
        return String(valor || "")
            .replace(/[^0-9A-Za-z]/g, "")
            .trim();
    }

    // ============================
    // CACHE DE PRODUCTOS
    // ============================
    window.productosCache = new Map(); // id => producto

    function cacheProductos(lista) {
        if (!Array.isArray(lista)) return;
        lista.forEach(p => {
            if (p && p.id != null) productosCache.set(Number(p.id), p);
        });
    }

    // ============================
    // CARD PRODUCTO
    // ============================
    function crearCardProducto(prod) {

    let nombreImagen = String(prod.imagen || "").trim();
    if (
        nombreImagen.includes("<") ||
        nombreImagen.includes(">") ||
        nombreImagen.includes("=") ||
        nombreImagen.includes('"') ||
        nombreImagen.includes("'")
    ) {
        nombreImagen = "";
    }

    const imgSrc = nombreImagen
        ? `/uploads/productos/${nombreImagen}`
        : "/img/sin-imagen.png";

    // 🔥 STOCK VIENE DEL BACKEND (SUMA DE LOTES)
    const disponible = Number(prod.stock || 0);
    const stockMinimo = Number(prod.stock_minimo ?? 10);
    const sinStock = disponible <= 0;
    const stockBajo = !sinStock && disponible <= stockMinimo;

    const stockHtml = sinStock
        ? `<i data-lucide="x-circle" width="13" height="13" class="dz-icon"></i> <span>Sin stock</span>`
        : (stockBajo
            ? `<i data-lucide="triangle-alert" width="13" height="13" class="dz-icon"></i> <span>Stock bajo · ${disponible}</span>`
            : `<i data-lucide="package-check" width="13" height="13" class="dz-icon"></i> <span>${disponible} disp.</span>`);

    const stockStateClass = sinStock ? "is-out" : (stockBajo ? "is-low" : "is-ok");

    // 🔥 PRECIO VIENE DEL BACKEND (LOTE FEFO)
    let precioBase = 0;

    if (Array.isArray(prod.lotes_fifo) && prod.lotes_fifo.length > 0) {
        precioBase = parseFloat(prod.lotes_fifo[0].precio_unidad || 0);
    } else if (prod.precio_venta != null) {
        precioBase = parseFloat(prod.precio_venta || 0);
    }

    const precioFinal = calcularPrecioFinal(precioBase);

    // 👇 AHORA USA LA FUNCIÓN DINÁMICA
    const precioFormateado = formatPrecioDinamico(precioFinal);

    // 🔥 TEXTO DE PRECIO PARA LA GRILLA
    const precioBadgeHtml = precioBase > 0
        ? `<span class="product-price-badge ${sinStock ? "is-muted" : ""}">S/ ${precioFormateado}</span>`
        : "";

    const v = ventaActiva();
    const enCarrito = (v.productos || [])
        .some(it => Number(it.id) === Number(prod.id));

    return `
        <div class="col-6 col-lg-4 col-xl-3 mb-3 d-flex">
            <div class="product-card agregar-carrito
                ${sinStock ? "agotado" : ""}
                ${enCarrito ? "en-carrito" : ""}"
                data-id="${prod.id}">

                <div class="product-img-wrapper">
                    <img src="${imgSrc}" alt="${prod.nombre}" class="product-img" loading="lazy" decoding="async">
                    ${precioBadgeHtml}
                </div>

                <div class="product-info">
                    <div class="product-name" title="${prod.nombre}">
                        ${prod.nombre}
                    </div>

                    <div class="product-desc" title="${prod.descripcion || ""}">
                        ${cortar(prod.descripcion, 40) || "&nbsp;"}
                    </div>

                    <div class="product-stock ${stockStateClass}">
                        ${stockHtml}
                    </div>
                </div>
            </div>
        </div>
    `;
}


    // ============================
    // RENDER GRILLA
    // ============================
    function renderGrillaProductos(lista) {
        if (!resultadosDiv) return;

        listaVisible = Array.isArray(lista) ? lista : [];
        const productosOrdenados = typeof window.aplicarOrdenProductosPOS === "function"
            ? window.aplicarOrdenProductosPOS(listaVisible)
            : listaVisible;

        resultadosDiv.classList.remove("d-none");

        const htmlChunks = [];

        // tarjeta crear producto (admin)
        if (window.USUARIO_ES_ADMIN) {
            htmlChunks.push(`
                <div class="col-6 col-lg-4 col-xl-3 mb-3 d-flex">
                    <div class="product-card crear-producto-card show">
                        <div class="crear-producto-center">
                            <div class="crear-producto-icon"><i data-lucide="plus" width="22" height="22" stroke-width="2" class="dz-icon"></i></div>
                            <span>Crear producto</span>
                        </div>
                    </div>
                </div>
            `);
        }

        if (productosOrdenados.length === 0) {
            htmlChunks.push(`
                <div class="col-12 text-center text-muted py-3">
                    No se encontraron productos
                </div>
            `);
            resultadosDiv.innerHTML = htmlChunks.join("");
            window.DizanyUI?.refreshIcons?.(resultadosDiv);
            return;
        }

        cacheProductos(productosOrdenados);

        productosOrdenados.forEach((prod) => {
            htmlChunks.push(crearCardProducto(prod));
        });

        resultadosDiv.innerHTML = htmlChunks.join("");

        const cards = resultadosDiv.querySelectorAll(".product-card.agregar-carrito");
        if (cards.length) {
            requestAnimationFrame(() => {
                cards.forEach((card, idx) => {
                    card.style.transitionDelay = Math.min(idx, 12) * 0.015 + "s";
                    card.classList.add("show");
                });
            });
        }

        window.DizanyUI?.refreshIcons?.(resultadosDiv);
    }

    // Delegación única para clics en grilla de productos y tarjeta crear
    if (resultadosDiv && !resultadosDiv.dataset.delegatedClickBound) {
        resultadosDiv.dataset.delegatedClickBound = "1";
        resultadosDiv.addEventListener("click", async (event) => {
            if (event.target.closest(".crear-producto-card")) {
                window.location.href = "/productos/create";
                return;
            }

            const card = event.target.closest(".product-card.agregar-carrito");
            if (!card) return;

            const id = Number(card.dataset.id);
            const prod = productosCache.get(id);

            if (!prod) {
                return mostrarAlerta(
                    "No se pudo obtener la información del producto."
                );
            }

            // En móvil debe ejecutarse dentro del gesto del usuario para
            // que el navegador vuelva a abrir el teclado inmediatamente.
            enfocarBuscadorPOS(true);

            try {
                await agregarProductoDesdeBusqueda(prod);
            } catch (error) {
                console.error(error);
                mostrarAlerta("No se pudo agregar el producto.");
            }
        });
    }

    async function buscarProductosApi(searchTerm, signal) {
        const response = await fetch(`/buscar-producto?search=${encodeURIComponent(searchTerm)}`, {
            headers: { "Accept": "application/json" },
            signal
        });
        if (!response.ok) {
            const error = new Error("No se pudo buscar en este momento.");
            error.status = response.status;
            throw error;
        }

        const list = await response.json();
        cacheProductos(list);
        return list;
    }

    async function agregarProductoDesdeBusqueda(prod) {
        if (!prod) {
            return { added: false, reason: "missing" };
        }

        if (Number(prod.stock || 0) <= 0) {
            mostrarAlerta(`No hay stock para "${prod.nombre}".`);
            enfocarBuscadorPOS();
            return { added: false, reason: "out_of_stock" };
        }

        const v = ventaActiva();
        if ((v.productos || []).some(it => Number(it.id) === Number(prod.id))) {
            mostrarAlerta(`El producto "${prod.nombre}" ya está en la canasta.`);
            enfocarBuscadorPOS();
            return { added: false, reason: "duplicate" };
        }

        const agregado = await agregarProductoAVentaActiva(prod);
        if (!agregado) {
            enfocarBuscadorPOS();
            return { added: false, reason: "unavailable" };
        }

        const carritoLista = document.getElementById("carrito-lista");
        carritoLista?.scrollTo({ top: 0, behavior: "smooth" });
        buscarInput.value = "";
        actualizarBotonLimpiarBusqueda();
        enfocarBuscadorPOS();
        renderGrillaProductos(window.PRODUCTOS_SNAPSHOT || []);
        return { added: true, reason: "added", product: prod };
    }

    async function resolverBusquedaPOS(searchTerm, options = {}) {
        const { render = true } = options;
        const term = String(searchTerm || "").trim();

        if (!term) {
            if (render) {
                renderGrillaProductos(window.PRODUCTOS_SNAPSHOT || []);
            }
            enfocarBuscadorPOS();
            return { added: false, reason: "empty" };
        }

        const list = await buscarProductosApi(term);

        if (render) {
            renderGrillaProductos(list);
        }

        if (!list.length) {
            mostrarAlerta("No se encontraron productos");
            enfocarBuscadorPOS();
            return { added: false, reason: "not_found" };
        }

        const codigoNormalizado = normalizarCodigo(term);
        const nombreNormalizado = normalizarTexto(term);

        const coincidenciaExacta = list.find(prod =>
            normalizarCodigo(prod.codigo_barras) === codigoNormalizado ||
            normalizarTexto(prod.nombre) === nombreNormalizado
        );

        const candidato = coincidenciaExacta || (list.length === 1 ? list[0] : null);

        if (!candidato) {
            enfocarBuscadorPOS();
            return { added: false, reason: "multiple_matches", results: list };
        }

        return agregarProductoDesdeBusqueda(candidato);
    }

    // ============================
    // ACTUALIZAR STOCK DESDE BACKEND
    // ============================
    function actualizarProductosStock() {
        fetch("/productos/iniciales")
            .then(res => res.json())
            .then(lista => {
                if (Array.isArray(lista)) {
                    window.PRODUCTOS_INICIALES = lista;
                    window.PRODUCTOS_SNAPSHOT = [...lista]; // 🔥 CLAVE
                    renderGrillaProductos(lista);
                    window.renderCarritoTreinta?.();
                }
            });
    }

    // ============================
    // FILTRO CATEGORÍAS
    // ============================
    const botonesCategorias =
        document.querySelectorAll(".btn-filtro-categoria");

    if (botonesCategorias.length) {
        botonesCategorias.forEach(btn => {
            btn.addEventListener("click", () => {

                botonesCategorias.forEach(b =>
                    b.classList.remove("active")
                );
                btn.classList.add("active");

                const catID = Number(btn.dataset.cat);

                if (
                    !window.PRODUCTOS_INICIALES ||
                    !Array.isArray(window.PRODUCTOS_INICIALES)
                ) return;

                if (catID === 0) {
                    return renderGrillaProductos(window.PRODUCTOS_SNAPSHOT);
                }

                const filtrados =
                    window.PRODUCTOS_SNAPSHOT.filter(
                        p => Number(p.categoria_id) === catID
                    );

                renderGrillaProductos(filtrados);
            });
        });
    }

    // ============================
    // BUSCAR PRODUCTO (AJAX)
    // ============================
    if (buscarInput) {
        buscarInput.addEventListener("input", () => {

            const q = buscarInput.value.trim();
            const versionActual = ++versionBusqueda;
            actualizarBotonLimpiarBusqueda();

            if (!q) {
                renderGrillaProductos(window.PRODUCTOS_SNAPSHOT || []);
                return;
            }

            window.clearTimeout(temporizadorBusqueda);
            controladorBusqueda?.abort();

            temporizadorBusqueda = window.setTimeout(() => {
                controladorBusqueda = new AbortController();

                buscarProductosApi(q, controladorBusqueda.signal)
                .then(list => {
                    if (
                        versionActual === versionBusqueda &&
                        buscarInput.value.trim() === q
                    ) {
                        renderGrillaProductos(list);
                    }
                })
                .catch(error => {
                    if (error?.name === "AbortError") return;

                    if (versionActual === versionBusqueda) {
                        mostrarAlerta("El servidor demoró en responder. Intenta buscar nuevamente.");
                    }
                });
            }, 300);
        });

        buscarInput.addEventListener("keydown", async (event) => {
            if (event.key !== "Enter") return;

            event.preventDefault();

            try {
                await resolverBusquedaPOS(buscarInput.value, { render: true });
            } catch (error) {
                console.error(error);
                mostrarAlerta("Error al buscar productos");
            }
        });

        limpiarBusquedaBtn?.addEventListener("click", () => {
            buscarInput.value = "";
            buscarInput.dispatchEvent(new Event("input", { bubbles: true }));
            buscarInput.focus();
        });

        actualizarBotonLimpiarBusqueda();
    }

    // ============================
    // INICIAL
    // ============================
    actualizarProductosStock();
    enfocarBuscadorPOS();

    // ============================
    // EXPONER
    // ============================
    window.renderGrillaProductos = renderGrillaProductos;
    window.obtenerListaVisiblePOS = () => listaVisible;
    window.actualizarProductosStock = actualizarProductosStock;
    window.buscarProductosPOS = buscarProductosApi;
    window.posResolverYAgregarProducto = resolverBusquedaPOS;
    window.posAgregarProductoDesdeBusqueda = agregarProductoDesdeBusqueda;

});
