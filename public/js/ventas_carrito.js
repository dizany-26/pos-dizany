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


// ============================
// TOTALES / CÁLCULOS GLOBALES
// ============================

function calcularSubtotal() {
    const v = ventaActiva();
    return (v.productos || []).reduce(
        (s, it) =>
            s +
            (precioBaseConDescuento(it) *
             (parseInt(it.cantidad) || 0)),
        0
    );
}

function descuentoPublicoUnitario(it) {
    const valor = Math.max(0, parseFloat(it.descuento_valor || 0));
    if (!valor) return 0;
    const precioPublico = calcularPrecioFinal(parseFloat(it.precio_unitario || 0));
    const cantidad = Math.max(1, parseInt(it.cantidad) || 1);
    return it.descuento_tipo === "porcentaje"
        ? precioPublico * Math.min(valor, 99.99) / 100
        : Math.min(valor / cantidad, Math.max(0, precioPublico - 0.01));
}

function precioBaseConDescuento(it) {
    const precioBase = parseFloat(it.precio_unitario || 0);
    const factorImpuesto = 1 + (obtenerIGVPercent() / 100);
    return Math.max(0, precioBase - (descuentoPublicoUnitario(it) / factorImpuesto));
}

function descuentoTotalCarrito() {
    return (ventaActiva().productos || []).reduce(
        (total, it) => total + descuentoPublicoUnitario(it) * (parseInt(it.cantidad) || 0),
        0
    );
}

function obtenerIGVPercent() {
    const treatment = document.getElementById("tax-treatment")?.value || "gravada";
    if (treatment !== "gravada") return 0;
    const el = document.getElementById("igv-config");
    const val = el ? parseFloat(el.value) : 0;
    return isNaN(val) ? 0 : val;
}

function calcularTotal() {
    const subtotal = calcularSubtotal();
    const igvPercent = obtenerIGVPercent();
    const igv = subtotal * igvPercent / 100;

    return {
        subtotal,
        igv,
        total: subtotal + igv,
        igvPercent
    };
}


function getProdId(it) {
  return Number(it.producto_id || it.id);
}

function recolectarGrupoFIFO(items, indexBase) {
  const base = items[indexBase];
  if (!base) return null;

  const pid = getProdId(base);
  const tipo = base.tipo_venta;

  const idxs = [];
  let total = 0;

  for (let k = 0; k < items.length; k++) {
    const it = items[k];
    if (getProdId(it) === pid && it.tipo_venta === tipo) {
      idxs.push(k);
      total += (parseInt(it.cantidad) || 0);
    }
  }

  return { pid, tipo, idxs, total };
}

function factorPresentacion(it) {
    if (it.tipo_venta === "paquete") {
        return parseInt(it.unidades_por_paquete) || 0;
    }
    if (it.tipo_venta === "caja") {
        const uc = parseInt(it.unidades_por_caja) || 0;
        if (uc > 0) return uc;

        const up = parseInt(it.unidades_por_paquete) || 0;
        const pc = parseInt(it.paquetes_por_caja) || 0;
        return up * pc;
    }
    return 1; // unidad
}


// 👉 EXPONER TOTALES
window.calcularTotal = calcularTotal;
window.descuentoTotalCarrito = descuentoTotalCarrito;
// ===============================
// CARRITO / ITEMS / CANTIDADES
// ===============================

document.addEventListener("DOMContentLoaded", () => {

    // ============================
    // ESTILOS INPUT CANTIDAD (SIN FLECHAS)
    // ============================
    (function injectInputCantidadStyles() {
        if (document.getElementById("input-cantidad-style")) return;

        const st = document.createElement("style");
        st.id = "input-cantidad-style";
        st.innerHTML = `
            /* Quitar flechas de input number */
            input[type=number]::-webkit-inner-spin-button,
            input[type=number]::-webkit-outer-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            input[type=number] {
                -moz-appearance: textfield;
            }
        `;
        document.head.appendChild(st);
    })();


    // ============================
    // ELEMENTOS
    // ============================
    const carritoLista = document.getElementById("carrito-lista");
    const buscarInput  = document.getElementById("buscar_producto");
    const btnIrStep2   = document.getElementById("btn-ir-step2");

    // Evita pedir al servidor los mismos lotes en cada pulsacion de + o -.
    // El plazo corto mantiene vigente la informacion y permite varios ajustes
    // consecutivos sin la latencia de una solicitud por cada clic.
    const cacheLotesFIFO = new Map();
    const DURACION_CACHE_FIFO = 10000;

    function guardarLotesFIFO(productoId, lotes) {
        if (!Array.isArray(lotes)) return;
        cacheLotesFIFO.set(Number(productoId), {
            lotes,
            vence: Date.now() + DURACION_CACHE_FIFO
        });
    }

    async function obtenerLotesFIFO(productoId) {
        const id = Number(productoId);
        const guardado = cacheLotesFIFO.get(id);
        if (guardado?.lotes && guardado.vence > Date.now()) return guardado.lotes;
        if (guardado?.promesa) return guardado.promesa;

        const promesa = fetch(`/ventas/stock-fifo/${id}`)
            .then(async response => {
                const lotes = await response.json();
                if (!response.ok || !Array.isArray(lotes) || !lotes.length) {
                    throw new Error("No hay stock disponible");
                }
                guardarLotesFIFO(id, lotes);
                return lotes;
            })
            .catch(error => {
                cacheLotesFIFO.delete(id);
                throw error;
            });

        cacheLotesFIFO.set(id, { promesa, vence: Date.now() + DURACION_CACHE_FIFO });
        return promesa;
    }

    async function descomponerFIFO(producto, cantidadPresentaciones, tipoVenta) {
        const lotes = await obtenerLotesFIFO(producto.id);

        let factor = 1;
        if (tipoVenta === "paquete") {
            factor = parseInt(producto.unidades_por_paquete) || 0;
        } else if (tipoVenta === "caja") {
            factor = parseInt(producto.unidades_por_caja) || 0;
            if (factor <= 0) {
                const up = parseInt(producto.unidades_por_paquete) || 0;
                const pc = parseInt(producto.paquetes_por_caja) || 0;
                factor = up * pc;
            }
        }

        if (factor <= 0) {
            throw new Error("Presentación inválida. Revisa la configuración del producto.");
        }

        const cantidad = parseInt(cantidadPresentaciones) || 0;
        let unidadesRestantes = cantidad * factor;
        let subtotal = 0;
        const tramosPrecio = [];
        const lotesAsignacion = [...lotes];

        if (tipoVenta !== "unidad") {
            const indiceLoteCompleto = lotesAsignacion.findIndex(
                lote => (parseInt(lote.stock) || 0) >= unidadesRestantes
            );
            if (indiceLoteCompleto > 0) {
                const [loteCompleto] = lotesAsignacion.splice(indiceLoteCompleto, 1);
                lotesAsignacion.unshift(loteCompleto);
            }
        }

        for (const lote of lotesAsignacion) {
            if (unidadesRestantes <= 0) break;

            const stockUnidades = parseInt(lote.stock || 0);
            if (stockUnidades <= 0) continue;

            const unidadesTomadas = Math.min(stockUnidades, unidadesRestantes);
            const precioPresentacion = parseFloat(
                tipoVenta === "paquete"
                    ? lote.precio_paquete
                    : tipoVenta === "caja"
                        ? lote.precio_caja
                        : lote.precio_unidad
            ) || 0;

            if (precioPresentacion <= 0) {
                throw new Error(`El lote ${lote.numero_lote || lote.id} no tiene precio para ${tipoVenta}.`);
            }

            const subtotalTramo = Math.round(
                unidadesTomadas * (precioPresentacion / factor) * 100
            ) / 100;

            subtotal += subtotalTramo;
            tramosPrecio.push({
                lote_id: Number(lote.id),
                numero_lote: lote.numero_lote || lote.id,
                unidades: unidadesTomadas,
                precio_presentacion: precioPresentacion,
                subtotal: subtotalTramo
            });
            unidadesRestantes -= unidadesTomadas;
        }

        if (unidadesRestantes > 0) {
            throw new Error("Stock insuficiente");
        }

        const primerLote = lotesAsignacion[0];

        return [{
            id: Number(producto.id),
            producto_id: Number(producto.id),
            lote_id: Number(primerLote.id),
            nombre: producto.nombre,
            imagen: producto.imagen,
            descripcion: producto.descripcion,
            tipo_venta: tipoVenta,
            cantidad,
            precio_unitario: subtotal / cantidad,
            precio_venta: parseFloat(primerLote.precio_unidad || 0),
            precio_paquete: parseFloat(primerLote.precio_paquete || 0),
            precio_caja: parseFloat(primerLote.precio_caja || 0),
            stock_lote: lotes.reduce(
                (total, lote) => total + (parseInt(lote.stock) || 0),
                0
            ),
            unidades_por_paquete: producto.unidades_por_paquete || 0,
            paquetes_por_caja: producto.paquetes_por_caja || 0,
            unidades_por_caja: producto.unidades_por_caja || 0,
            tramos_precio: tramosPrecio
        }];
    }
    window.descomponerFIFO = descomponerFIFO;
    // ============================
    // AGREGAR PRODUCTO A VENTA ACTIVA
    // ============================
    async function agregarProductoAVentaActiva(producto) {

    const ventaObjetivoId = ventaActiva()?.id;

    // ✅ pedir lotes FIFO (con precios por presentación)
    const res = await fetch(`/ventas/stock-fifo/${producto.id}`);
    const lotes = await res.json();

    if (res.ok && Array.isArray(lotes) && lotes.length) {
        guardarLotesFIFO(producto.id, lotes);
    }

    const loteFIFO = Array.isArray(lotes) ? lotes[0] : null;
    if (!loteFIFO) {
        mostrarAlerta(`No hay lotes con stock para "${producto.nombre}".`);
        return false;
    }

    const item = {
        // 🔹 identificación correcta
        id: Number(producto.id),
        producto_id: Number(producto.id),   // 🔥 CLAVE para agrupar
        lote_id: Number(loteFIFO.id),        // 🔥 FIFO

        nombre: producto.nombre,
        imagen: producto.imagen || "",
        descripcion: producto.descripcion || "",

        // Stock total disponible entre todos los lotes; lote_id conserva el FEFO.
        stock_lote: lotes.reduce(
            (total, lote) => total + (parseInt(lote.stock) || 0),
            0
        ),

        cantidad: 1,
        tipo_venta: "unidad",

        // ✅ precios vienen del LOTE (FIFO)
        precio_venta: parseFloat(loteFIFO.precio_unidad || 0),
        precio_paquete: parseFloat(loteFIFO.precio_paquete || 0),
        precio_caja: parseFloat(loteFIFO.precio_caja || 0),

        // ✅ precio unitario inicial
        precio_unitario: parseFloat(loteFIFO.precio_unidad || 0),

        // presentaciones (del producto)
        unidades_por_paquete: producto.unidades_por_paquete
            ? parseInt(producto.unidades_por_paquete)
            : 0,

        paquetes_por_caja: producto.paquetes_por_caja
            ? parseInt(producto.paquetes_por_caja)
            : 0,
        unidades_por_caja: producto.unidades_por_caja
            ? parseInt(producto.unidades_por_caja)
            : 0
    };


    // Validación stock (tu lógica actual)
    const prodActual = productosCache.get(item.id) || producto;
    if (stockDisponible(prodActual) < unidadesRealesDeItem(item)) {
        mostrarAlerta("No hay stock suficiente.");
        return false;
    }

    // Re-resolver la venta viva tras la espera asíncrona para evitar sobrescrituras o referencias obsoletas.
    const vActual = (ventaObjetivoId && POS.ventas?.[ventaObjetivoId]) || ventaActiva();
    if (!Array.isArray(vActual.productos)) vActual.productos = [];
    if (vActual.productos.some(it => Number(it.id) === Number(item.id))) {
        return false;
    }

    vActual.productos.push(item);

    window.marcarVentaModificada?.(vActual.id);
    posSaveDebounced(snapshotPOS, 10);
    actualizarContadorVentasEspera?.();
    renderCarritoTreinta();
    return true;
}

    // ============================
    // COLOR BADGE STOCK
    // ============================
    function getStockBadgeColor(stock) {
        if (stock >= 20) return "bg-success";
        if (stock >= 6) return "bg-warning";
        return "bg-danger";
    }


    //___________________________________
    function buildBaseProductoFromItem(it) {
  return {
    id: Number(it.producto_id || it.id),
    nombre: it.nombre,
    imagen: it.imagen,
    descripcion: it.descripcion,
    unidades_por_paquete: it.unidades_por_paquete || 0,
    paquetes_por_caja: it.paquetes_por_caja || 0,
    unidades_por_caja: it.unidades_por_caja || 0
  };
}

/**
 * Recalcula y reemplaza TODAS las filas del grupo (mismo producto + tipo_venta)
 * usando descomponerFIFO (FEFO con presentaciones completas cuando es posible).
 */
async function recalcularYReemplazarGrupo(items, indexBase, totalDeseado, nuevoTipo) {
  const ventaObjetivoId = ventaActiva()?.id;
  const grupoInicial = recolectarGrupoFIFO(items, indexBase);
  if (!grupoInicial) return;

  const baseItem = items[indexBase];
  const baseProducto = buildBaseProductoFromItem(baseItem);

  const nuevosItems = await descomponerFIFO(baseProducto, totalDeseado, nuevoTipo);
  const vLive = (ventaObjetivoId && POS.ventas?.[ventaObjetivoId]) || ventaActiva();
  const liveItems = vLive?.productos || items;
  const indiceActual = liveItems.findIndex(
    it => getProdId(it) === grupoInicial.pid && it.tipo_venta === grupoInicial.tipo
  );
  if (indiceActual === -1) return;
  const grupo = recolectarGrupoFIFO(liveItems, indiceActual);
  if (!grupo) return;

  const baseActual = liveItems[indiceActual] || baseItem;
  const conservarDescuento = nuevoTipo === baseActual.tipo_venta;
  if (conservarDescuento && baseActual.descuento_tipo === 'monto' && Number(baseActual.descuento_valor || 0) > 0) {
    const nuevoPrecio = calcularPrecioFinal(Number(nuevosItems[0]?.precio_unitario || 0));
    if (Number(baseActual.descuento_valor) >= nuevoPrecio * totalDeseado) {
      throw new Error('El descuento supera el total de la nueva cantidad. Edita o quita el descuento primero.');
    }
  }
  nuevosItems.forEach(item => {
    item.descuento_tipo = conservarDescuento ? (baseActual.descuento_tipo || null) : null;
    item.descuento_valor = conservarDescuento ? Number(baseActual.descuento_valor || 0) : 0;
    item.descuento_motivo = conservarDescuento ? (baseActual.descuento_motivo || "") : "";
  });

  // borrar filas antiguas del grupo sobre el arreglo vivo
  grupo.idxs.sort((a, b) => b - a).forEach(idx => liveItems.splice(idx, 1));

  // insertar el grupo recalculado
  const insertAt = Math.min(...grupo.idxs);
  liveItems.splice(insertAt, 0, ...nuevosItems);
  window.marcarVentaModificada?.(vLive?.id);
  posSaveDebounced(snapshotPOS, 10);
  actualizarContadorVentasEspera?.();
}

    // ============================
    // RENDER CARRITO
    // ============================
    function renderCarritoTreinta() {
        if (!carritoLista) return;

        const v = ventaActiva();
        const items = v.productos || [];

        const unidadesCarritoPorProducto = new Map();
        items.forEach(item => {
            const pid = Number(item.producto_id || item.id);
            unidadesCarritoPorProducto.set(
                pid,
                (unidadesCarritoPorProducto.get(pid) || 0) + unidadesRealesDeItem(item)
            );
        });

        carritoLista.innerHTML = "";

        if (!items.length) {
            const btnActivo = document.querySelector(".btn-filtro-categoria.active");
            const nombreCat = btnActivo ? btnActivo.textContent.trim() : "productos";
            let textoCategoria = "tu catálogo";
            if (nombreCat && nombreCat.toLowerCase() !== "todos") textoCategoria = `la categoría ${nombreCat.toLowerCase()}`;

            carritoLista.innerHTML = `
                <div class="empty-cart-premium text-center py-5">
                    
                    <!-- ILUSTRACIÓN SVG -->
                    <div class="empty-illustration mb-3 d-inline-flex align-items-center justify-content-center">
                        <svg viewBox="0 0 120 96" width="112" height="90" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <linearGradient id="dzCartHalo" x1="20" y1="12" x2="100" y2="84" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="var(--ds-primary, #2563eb)" stop-opacity="0.18"/>
                                    <stop offset="100%" stop-color="var(--ds-primary, #2563eb)" stop-opacity="0.04"/>
                                </linearGradient>
                            </defs>
                            <!-- Halo suave de fondo -->
                            <circle cx="60" cy="48" r="40" fill="url(#dzCartHalo)"/>
                            <circle cx="60" cy="48" r="39.25" stroke="var(--ds-primary, #2563eb)" stroke-opacity="0.16" stroke-width="1.5" stroke-dasharray="4 4"/>

                            <!-- Carrito moderno geométrico -->
                            <path d="M27 30H34.5L41.8 60.5C42.3 62.6 44.2 64 46.3 64H78.4C80.6 64 82.5 62.5 83 60.3L87.5 39H36.8"
                                  stroke="var(--ds-primary, #2563eb)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M40 46H85.5M41.5 54H83.5"
                                  stroke="var(--ds-primary, #2563eb)" stroke-opacity="0.32" stroke-width="1.8" stroke-linecap="round"/>
                            <circle cx="48" cy="73" r="4.2" fill="var(--ds-surface, #ffffff)" stroke="var(--ds-primary, #2563eb)" stroke-width="2.4"/>
                            <circle cx="77" cy="73" r="4.2" fill="var(--ds-surface, #ffffff)" stroke="var(--ds-primary, #2563eb)" stroke-width="2.4"/>

                            <!-- Badge sutil de agregar -->
                            <circle cx="86" cy="27" r="10" fill="var(--ds-primary, #2563eb)"/>
                            <path d="M86 22.8V31.2M81.8 27H90.2" stroke="#ffffff" stroke-width="2.1" stroke-linecap="round"/>
                        </svg>
                    </div>

                    <h5 class="fw-bold mb-1">Tu carrito está vacío</h5>
                    <p class="text-muted small mb-2">
                        Agrega productos desde <strong>${textoCategoria}</strong> para iniciar tu venta.
                    </p>

                    <button type="button" class="ds-btn ds-btn-primary ds-btn-sm btn-empezar-compra">
                        <i data-lucide="search" width="14" height="14" class="dz-icon"></i> Empezar a buscar productos
                    </button>
                </div>
            `;

            // Cuando está vacío en móvil, cerrar panel y enfocar el buscador del catálogo
            const btnBuscar = carritoLista.querySelector(".btn-empezar-compra");
            if (btnBuscar) {
                btnBuscar.addEventListener("click", () => {
                    window.cerrarCarritoMovil?.();
                    if (buscarInput) {
                        window.setTimeout(() => {
                            buscarInput.focus({ preventScroll: true });
                            buscarInput.scrollIntoView({ behavior: "smooth", block: "center" });
                        }, 180);
                    }
                });
            }

            actualizarResumen();
            actualizarBotonCarrito();
            return;
        }

        items.forEach((p, index) => {
            const imgSrc = p.imagen ? `/uploads/productos/${p.imagen}` : "/img/sin-imagen.png";

            const precioUnitario = parseFloat(p.precio_unitario || 0); // FIJO
            const precioPublicoOriginal = calcularPrecioFinal(precioUnitario);
            const descuentoUnitario = descuentoPublicoUnitario(p);
            const precioUnitarioFinal = Math.max(0, precioPublicoOriginal - descuentoUnitario);
            const subtotal = precioUnitarioFinal * (parseInt(p.cantidad) || 0);


            const unidades = unidadesRealesDeItem(p);
            
            // 👇 USA LA FUNCIÓN DINÁMICA
            const subtotalFormateado = formatPrecioDinamico(subtotal);

            // ===============================
            // 🔥 STOCK POR LOTE (FIFO)
            // ===============================
            let stockMostrar = 0;
            let stockClase = "bg-success";

            const pid = Number(p.producto_id || p.id);
            const stockTotal = stockRealProducto(p);
            const unidadesConsumidas = unidadesCarritoPorProducto.get(pid) || 0;
            const queda = Math.max(0, stockTotal - unidadesConsumidas);

            stockMostrar = queda;

            if (queda <= 0) stockClase = "bg-danger";
            else if (queda <= 5) stockClase = "bg-warning";

            const card = `
                <div class="carrito-item border-bottom pb-3 mb-3" data-index="${index}">
                    <div class="carrito-item-cabecera">
                        <div class="carrito-producto-resumen">
                            <img src="${imgSrc}" alt="${p.nombre}" class="carrito-thumb">
                            <div class="carrito-producto-info">
                                <span class="fw-semibold small carrito-producto-nombre">${p.nombre}</span>
                            </div>
                        </div>
                        <div class="carrito-item-acciones">
                            <span class="badge ${stockClase} carrito-stock-badge">Quedará: ${stockMostrar}</span>
                            <button type="button" class="ds-btn ds-btn-sm ds-btn-icon ${descuentoUnitario > 0 ? 'ds-btn-success' : 'ds-btn-info'} btn-descuento carrito-descuento-icono" data-index="${index}" title="${descuentoUnitario > 0 ? 'Editar descuento' : 'Aplicar descuento'}" aria-label="${descuentoUnitario > 0 ? 'Editar descuento' : 'Aplicar descuento'}">
                                <i data-lucide="tag" width="14" height="14" class="dz-icon" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="ds-btn ds-btn-sm ds-btn-icon ds-btn-danger eliminar-item" data-index="${index}" title="Quitar producto" aria-label="Quitar producto">
                                <i data-lucide="trash-2" width="14" height="14" class="dz-icon" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="carrito-item-controles mt-2">
                        <div class="carrito-presentacion-control">
                            <span class="d-block extra-small text-muted mb-1">Presentación</span>
                            <select class="form-select form-select-sm tipo-venta" data-index="${index}" data-native-select>
                                <option value="unidad" ${p.tipo_venta === "unidad" ? "selected" : ""}>Unidad</option>
                                ${
                                    p.unidades_por_paquete > 0 && p.precio_paquete > 0
                                        ? `<option value="paquete" ${p.tipo_venta === "paquete" ? "selected" : ""}>Paquete (${p.unidades_por_paquete})</option>`
                                        : ""
                                }
                                ${
                                    p.precio_caja > 0
                                        ? (() => {
                                            let texto = "Caja";
                                            if (p.unidades_por_caja > 0) {
                                                texto = `Caja (${p.unidades_por_caja} und.)`;
                                            } else if (p.paquetes_por_caja > 0 && p.unidades_por_paquete > 0) {
                                                texto = `Caja (${p.paquetes_por_caja * p.unidades_por_paquete} und.)`;
                                            } else if (p.unidades_por_paquete > 0) {
                                                texto = `Caja (${p.unidades_por_paquete} und.)`;
                                            }
                                            return `<option value="caja" ${p.tipo_venta === "caja" ? "selected" : ""}>${texto}</option>`;
                                        })()
                                        : ""
                                }
                            </select>
                        </div>

                        <div class="carrito-cantidad-control">
                            <button type="button" class="carrito-qty-btn btn-restar" data-index="${index}" aria-label="Disminuir cantidad">−</button>
                            <input type="number" min="1" class="form-control form-control-sm text-center cambiar-cantidad"
                                data-index="${index}" value="${p.cantidad}" aria-label="Cantidad">
                            <button type="button" class="carrito-qty-btn btn-sumar" data-index="${index}" aria-label="Aumentar cantidad">+</button>
                        </div>

                        <div class="text-end carrito-precio-control">
                            <div class="fw-semibold small">
                                S/ ${formatPrecioDinamico(precioUnitarioFinal)}
                                ${obtenerIGVPercent() > 0 ? '<span class="d-block text-success extra-small">Incl. IGV</span>' : ''}
                            </div>
                        </div>
                    </div>

                    <div class="mt-2 small carrito-precio-resumen">
                        <span class="text-muted">Precio por <strong>${unidades}</strong> unidades:</span>
                        <span class="fw-semibold"> S/ ${subtotalFormateado}</span>
                        ${descuentoUnitario > 0 ? `<span class="text-success ms-1" title="Descuento aplicado a esta presentación">(− S/ ${formatPrecioDinamico(descuentoUnitario * (parseInt(p.cantidad) || 0))} dto.)</span>` : ''}
                    </div>
                </div>
            `;
            carritoLista.insertAdjacentHTML("beforeend", card);
        });

        // Select2 solo para la presentación del carrito. Se inicializa aquí porque
        // estos controles se reconstruyen cada vez que cambia una cantidad.
        if (window.jQuery?.fn?.select2) {
            window.jQuery(carritoLista)
                .find("select.tipo-venta")
                .each(function () {
                    window.jQuery(this).select2({
                        width: "100%",
                        minimumResultsForSearch: Infinity,
                        dropdownCssClass: "ui-modern-select-dropdown carrito-presentacion-dropdown",
                        dropdownParent: window.jQuery(document.body)
                    });
                });
        }

        actualizarResumen();
        actualizarBotonCarrito();
    }

    // ============================
    // Carrito eventos (delegación) + validación stock con reservas
    // ============================
    if (carritoLista) {

        async function cambiarPresentacion(select) {
            if (!select || select.dataset.procesandoPresentacion === "1") return;
            select.dataset.procesandoPresentacion = "1";

            const v = ventaActiva();
            const i = Number(select.dataset.index);
            const it = v.productos[i];
            if (!it) {
                delete select.dataset.procesandoPresentacion;
                return;
            }

            const tipoAnterior = it.tipo_venta;
            const nuevoTipo = select.value;

            if (nuevoTipo === tipoAnterior) {
                delete select.dataset.procesandoPresentacion;
                return;
            }

            try {
                // 🔢 calcular factor de presentación
                let factor = 1;
                if (nuevoTipo === "paquete") factor = it.unidades_por_paquete || 0;
                if (nuevoTipo === "caja") {
                    factor = it.unidades_por_caja || 0;
                    if (factor <= 0) {
                        factor = (it.unidades_por_paquete || 0) * (it.paquetes_por_caja || 0);
                    }
                }

                if (factor <= 0) {
                    throw new Error("Presentación inválida");
                }

                // Recalcular con el stock total disponible y distribución FEFO.
                await recalcularYReemplazarGrupo(v.productos, i, 1, nuevoTipo);
                renderCarritoTreinta();

            } catch (err) {
                mostrarAlerta(err.message || "Stock insuficiente para esta presentación");
                it.tipo_venta = tipoAnterior;
                it.cantidad = 1;
                posSaveDebounced(snapshotPOS, 10);
                renderCarritoTreinta();
            }
        }

        if (window.jQuery?.fn?.select2) {
            window.jQuery(carritoLista).on(
                "change.ventasCarrito",
                "select.tipo-venta",
                function () {
                    cambiarPresentacion(this);
                }
            );
        } else {
            carritoLista.addEventListener("change", (e) => {
                if (!e.target.classList.contains("tipo-venta")) return;
                cambiarPresentacion(e.target);
            });
        }

        carritoLista.addEventListener("input", async (e) => {

    if (!e.target.classList.contains("cambiar-cantidad")) return;

    const v = ventaActiva();
    const i = Number(e.target.dataset.index);
    const it = v.productos[i];
    if (!it) return;

    let cant = parseInt(e.target.value);

    if (isNaN(cant) || cant < 1) {
        it.cantidad = 1;
        return;
    }

    // 🔥 actualizar modelo inmediatamente
    it.cantidad = cant;
    posSaveDebounced(snapshotPOS, 50);

});
carritoLista.addEventListener("blur", async (e) => {

    if (!e.target.classList.contains("cambiar-cantidad")) return;

    const v = ventaActiva();
    const i = Number(e.target.dataset.index);
    const it = v.productos[i];
    if (!it) return;

    let cant = parseInt(e.target.value);
    if (isNaN(cant) || cant < 1) cant = 1;

    try {
        await recalcularYReemplazarGrupo(v.productos, i, cant, it.tipo_venta);
        renderCarritoTreinta();
    } catch (err) {
        const mensaje = err.message || "Stock insuficiente";

        try {
            await recalcularYReemplazarGrupo(v.productos, i, 1, it.tipo_venta);
        } catch (resetError) {
            it.cantidad = 1;
            posSaveDebounced(snapshotPOS, 10);
        }

        renderCarritoTreinta();
        mostrarAlerta(mensaje);
    }

}, true);



        carritoLista.addEventListener("click", async (e) => {
            const v = ventaActiva();

            const btnSumar = e.target.closest(".btn-sumar");
            const btnRestar = e.target.closest(".btn-restar");
            const btnEliminar = e.target.closest(".eliminar-item");
            const btnDescuento = e.target.closest(".btn-descuento");

            if (btnDescuento) {
                const i = Number(btnDescuento.dataset.index);
                const it = v.productos[i];
                if (!it) return;
                const precioOriginal = calcularPrecioFinal(parseFloat(it.precio_unitario || 0));
                const cantidad = Math.max(1, parseInt(it.cantidad) || 1);
                const totalOriginal = precioOriginal * cantidad;
                const resultado = await Swal.fire({
                    title: "Aplicar descuento",
                    width: "min(440px, 94vw)",
                    buttonsStyling: false,
                    customClass: {
                        popup: "ds-discount-swal",
                        title: "ds-discount-swal-title",
                        htmlContainer: "ds-discount-swal-body",
                        actions: "ds-discount-swal-actions",
                        confirmButton: "ds-btn ds-btn-primary",
                        denyButton: "ds-btn ds-btn-danger",
                        cancelButton: "ds-btn ds-btn-outline"
                    },
                    html: `
                        <div class="ds-discount-shell text-start">
                            <div class="ds-discount-product-card">
                                <div class="ds-discount-product-name">${String(it.nombre || "").replace(/</g, "&lt;").replace(/>/g, "&gt;")}</div>
                                <div class="ds-discount-product-meta">
                                    <span>Unitario (${it.tipo_venta}): <strong>S/ ${formatPrecioDinamico(precioOriginal)}</strong></span>
                                    <span>${cantidad} × S/ ${formatPrecioDinamico(precioOriginal)} = <strong>S/ ${formatPrecioDinamico(totalOriginal)}</strong></span>
                                </div>
                            </div>
                            <div class="ds-discount-fields-grid">
                                <div>
                                    <label class="form-label small fw-bold mb-1" for="swal-descuento-tipo">Tipo de descuento</label>
                                    <select id="swal-descuento-tipo" class="form-select ds-select">
                                        <option value="monto" ${it.descuento_tipo !== 'porcentaje' ? 'selected' : ''}>Monto total (S/)</option>
                                        <option value="porcentaje" ${it.descuento_tipo === 'porcentaje' ? 'selected' : ''}>Porcentaje (%)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label small fw-bold mb-1" for="swal-descuento-valor">Valor</label>
                                    <input id="swal-descuento-valor" class="form-control ds-input ds-num" type="number" min="0" step="0.01" value="${Number(it.descuento_valor || 0) || ''}" placeholder="0.00">
                                </div>
                            </div>
                            <div class="mt-2">
                                <label class="form-label small fw-bold mb-1" for="swal-descuento-motivo">Motivo</label>
                                <input id="swal-descuento-motivo" class="form-control ds-input" maxlength="255" value="${String(it.descuento_motivo || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}" placeholder="Ej.: cliente frecuente">
                            </div>
                            <div class="ds-discount-total-card mt-3">
                                <span class="ds-discount-total-label">Total final</span>
                                <strong id="swal-descuento-preview" class="ds-discount-total-value ds-num">S/ ${formatPrecioDinamico(totalOriginal)}</strong>
                            </div>
                        </div>`,
                    showCancelButton: true,
                    showDenyButton: Number(it.descuento_valor || 0) > 0,
                    confirmButtonText: "Aplicar",
                    denyButtonText: "Quitar",
                    cancelButtonText: "Cancelar",
                    didOpen: () => {
                        const tipoEl = document.getElementById('swal-descuento-tipo');
                        const valorEl = document.getElementById('swal-descuento-valor');
                        const motivoEl = document.getElementById('swal-descuento-motivo');
                        const actualizar = () => {
                            const tipo = tipoEl.value;
                            const valor = Number(valorEl.value || 0);
                            const rebajaTotal = tipo === 'porcentaje' ? totalOriginal * valor / 100 : valor;
                            document.getElementById('swal-descuento-preview').textContent = `S/ ${formatPrecioDinamico(Math.max(0, totalOriginal - rebajaTotal))}`;
                        };
                        tipoEl.addEventListener('change', actualizar);
                        valorEl.addEventListener('input', actualizar);
                        [valorEl, motivoEl].forEach(inputEl => {
                            inputEl.addEventListener('keydown', ev => {
                                if (ev.key === 'Enter') {
                                    ev.preventDefault();
                                    Swal.clickConfirm();
                                }
                            });
                        });
                        actualizar();
                        window.setTimeout(() => {
                            valorEl.focus();
                            valorEl.select?.();
                        }, 40);
                    },
                    preConfirm: () => {
                        const tipo = document.getElementById('swal-descuento-tipo').value;
                        const valor = Number(document.getElementById('swal-descuento-valor').value || 0);
                        const motivo = document.getElementById('swal-descuento-motivo').value.trim();
                        const rebajaTotal = tipo === 'porcentaje' ? totalOriginal * valor / 100 : valor;
                        if (valor <= 0 || rebajaTotal >= totalOriginal) return Swal.showValidationMessage('El descuento debe ser mayor a cero y menor al total de la línea.');
                        if (!motivo) return Swal.showValidationMessage('Ingresa el motivo del descuento.');
                        return { tipo, valor, motivo };
                    }
                });

                if (resultado.isDenied) {
                    delete it.descuento_tipo;
                    delete it.descuento_valor;
                    delete it.descuento_motivo;
                } else if (resultado.isConfirmed) {
                    it.descuento_tipo = resultado.value.tipo;
                    it.descuento_valor = resultado.value.valor;
                    it.descuento_motivo = resultado.value.motivo;
                } else return;

                posSaveDebounced(snapshotPOS, 10);
                renderCarritoTreinta();
                return;
            }

            if (btnSumar) {
                const i = Number(btnSumar.dataset.index);
                const it = v.productos[i];
                if (!it) return;

                const grupo = recolectarGrupoFIFO(v.productos, i);
                if (!grupo) return;

                // 🔥 incremento real según presentación
                const factor = factorPresentacion(it);
                const totalDeseado = grupo.total + 1;

                // 🔥 validar contra STOCK TOTAL del producto (en UNIDADES)
                const pid = Number(it.producto_id || it.id);
                const prod = productosCache.get(pid);
                const stockTotal = prod ? parseInt(prod.stock) || 0 : 0;

                const unidadesTotalesDeseadas = totalDeseado * factor;

                if (unidadesTotalesDeseadas > stockTotal) {
                    try {
                        await recalcularYReemplazarGrupo(v.productos, i, 1, it.tipo_venta);
                    } catch (resetError) {
                        it.cantidad = 1;
                        posSaveDebounced(snapshotPOS, 10);
                    }
                    renderCarritoTreinta();
                    mostrarAlerta("Cantidad excede el stock disponible");
                    return;
                }

                try {
                    const baseProducto = {
                        id: grupo.pid,
                        nombre: it.nombre,
                        imagen: it.imagen,
                        descripcion: it.descripcion,
                        unidades_por_paquete: it.unidades_por_paquete,
                        paquetes_por_caja: it.paquetes_por_caja,
                        unidades_por_caja: it.unidades_por_caja
                    };

                    const ventaObjetivoId = v.id;
                    const nuevosItems = await descomponerFIFO(
                        baseProducto,
                        totalDeseado,
                        grupo.tipo
                    );
                    const vLive = (ventaObjetivoId && POS.ventas?.[ventaObjetivoId]) || ventaActiva();
                    const liveItems = vLive.productos || [];
                    const idxLive = liveItems.findIndex(
                        item => getProdId(item) === grupo.pid && item.tipo_venta === grupo.tipo
                    );
                    if (idxLive === -1) return;
                    const grupoLive = recolectarGrupoFIFO(liveItems, idxLive);
                    if (!grupoLive) return;
                    const itemLive = liveItems[idxLive] || it;

                    if (itemLive.descuento_tipo === 'monto' && Number(itemLive.descuento_valor || 0) >= calcularPrecioFinal(Number(nuevosItems[0]?.precio_unitario || 0)) * totalDeseado) {
                        throw new Error('El descuento supera el total actualizado. Edita o quita el descuento primero.');
                    }
                    nuevosItems.forEach(item => {
                        item.descuento_tipo = itemLive.descuento_tipo || null;
                        item.descuento_valor = Number(itemLive.descuento_valor || 0);
                        item.descuento_motivo = itemLive.descuento_motivo || "";
                    });

                    // borrar filas antiguas del grupo
                    grupoLive.idxs.sort((a, b) => b - a).forEach(idx =>
                        liveItems.splice(idx, 1)
                    );

                    // insertar el grupo recalculado
                    const insertAt = Math.min(...grupoLive.idxs);
                    liveItems.splice(insertAt, 0, ...nuevosItems);

                    window.marcarVentaModificada?.(vLive.id);
                    posSaveDebounced(snapshotPOS, 10);
                    actualizarContadorVentasEspera?.();
                    renderCarritoTreinta();
                    return;

                } catch (err) {
                    try {
                        await recalcularYReemplazarGrupo(v.productos, i, 1, it.tipo_venta);
                    } catch (resetError) {
                        it.cantidad = 1;
                        posSaveDebounced(snapshotPOS, 10);
                    }
                    renderCarritoTreinta();
                    mostrarAlerta(err.message || "Stock insuficiente");
                    return;
                }
            }

           if (btnRestar) {
            const i = Number(btnRestar.dataset.index);
            const it = v.productos[i];
            if (!it) return;

            const grupo = recolectarGrupoFIFO(v.productos, i);
            if (!grupo) return;

            const totalDeseado = Math.max(1, (grupo.total || 1) - 1);

            try {
                await recalcularYReemplazarGrupo(v.productos, i, totalDeseado, it.tipo_venta);
                renderCarritoTreinta();
            } catch (err) {
                mostrarAlerta(err.message || "No se pudo ajustar");
            }
            return;
            }


            if (btnEliminar) {
                const i = Number(btnEliminar.dataset.index);
                v.productos.splice(i, 1);

                if (v.productos.length === 0) {
                    window.reiniciarVentaAbandonada?.(v.id);
                    return;
                }

                posSaveDebounced(snapshotPOS, 10);
                actualizarContadorVentasEspera();
                renderCarritoTreinta();

                return;
            }
        });

        // 👇 AQUÍ MISMO PEGAS ESTO
        carritoLista.addEventListener("keydown", (e) => {
            if (!e.target.classList.contains("cambiar-cantidad")) return;

            const teclasPermitidas = [
                "Backspace",
                "Delete",
                "ArrowLeft",
                "ArrowRight",
                "Tab"
            ];

            // permitir control básico
            if (teclasPermitidas.includes(e.key)) return;

            // permitir solo números
            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault(); // 🔥 no cambia el valor actual
            }
        });

    }

    // Vaciar canasta (solo venta activa)
    const btnVaciarCanasta = document.getElementById("vaciar-canasta");
    if (btnVaciarCanasta) {
        btnVaciarCanasta.addEventListener("click", (e) => {
            e.preventDefault();

            const v = ventaActiva();
            if (!v.productos.length) return;

            Swal.fire({
                icon: "question",
                title: "Vaciar canasta",
                text: "¿Seguro que deseas eliminar todos los productos?",
                showCancelButton: true,
                confirmButtonText: "Sí, vaciar",
                cancelButtonText: "Cancelar"
            }).then(r => {
                if (!r.isConfirmed) return;
                window.reiniciarVentaAbandonada?.(v.id);
            });
        });
    }
    // ============================
    // EXPONER
    // ============================
    window.agregarProductoAVentaActiva = agregarProductoAVentaActiva;
    window.renderCarritoTreinta = renderCarritoTreinta;

});

function validarStockVentaActiva() {
    const v = ventaActiva();
    if (!v || !v.productos) return true;

    // agrupar por producto + tipo_venta
    const resumen = {};

    for (const it of v.productos) {
        const pid = Number(it.producto_id || it.id);
        const key = `${pid}_${it.tipo_venta}`;

        if (!resumen[key]) {
            resumen[key] = {
                nombre: it.nombre,
                totalSolicitado: 0
            };
        }

        resumen[key].totalSolicitado += (parseInt(it.cantidad) || 0) * factorPresentacion(it);
    }

    // validar contra stock TOTAL del producto (cache)
    for (const key in resumen) {
        const pid = Number(key.split("_")[0]);
        const prod = productosCache.get(pid);

        if (!prod) continue;

        const stockTotal = parseInt(prod.stock) || 0;
        const solicitado = resumen[key].totalSolicitado;

        if (solicitado > stockTotal) {
            mostrarAlerta(
                `El producto "${resumen[key].nombre}" no tiene stock suficiente.`
            );
            return false;
        }
    }

    return true;
}
