// ===============================
// PERSISTENCIA POS
// ===============================
const POS_STORE_KEY = "dizany_pos_store_v3";
const POS_DELETED_KEY = "dizany_pos_deleted_v1";
const POS_DRAFTS_URL = "/ventas/borradores";
let posServerTimer = null;
let posServerSyncInFlight = false;
let posServerSyncPending = false;
let posServerLoadInFlight = false;
const posKnownServerIds = new Set();
const posLocalMutationAt = new Map();
const posDeletedIds = new Set((() => {
    try {
        const raw = JSON.parse(localStorage.getItem(POS_DELETED_KEY) || "[]");
        return Array.isArray(raw) ? raw.map(String) : [];
    } catch {
        return [];
    }
})());

function marcarBorradorEliminadoLocalmente(id) {
    if (!id) return;
    const key = String(id);
    posDeletedIds.add(key);
    posKnownServerIds.delete(key);
    posLocalMutationAt.delete(key);
    try {
        const compact = Array.from(posDeletedIds).slice(-50);
        localStorage.setItem(POS_DELETED_KEY, JSON.stringify(compact));
    } catch {}
}

window.marcarBorradorEliminadoLocalmente = marcarBorradorEliminadoLocalmente;

function marcarVentaModificada(id = POS?.ventaActivaId) {
    if (!id) return;
    posLocalMutationAt.set(String(id), Date.now());
}

window.marcarVentaModificada = marcarVentaModificada;

function csrfTokenPOS() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function borradoresSincronizables() {
    return Object.values(POS.ventas || {})
        .filter(venta => venta && !posDeletedIds.has(String(venta.id)) && Array.isArray(venta.productos) && venta.productos.length > 0)
        .map(venta => ({ id: String(venta.id), datos: venta }));
}

async function sincronizarPOSConServidor() {
    if (posServerSyncInFlight) {
        posServerSyncPending = true;
        return;
    }

    posServerSyncInFlight = true;
    try {
        const borradores = borradoresSincronizables();
        const idsLocales = new Set(borradores.map(borrador => borrador.id));
        const idsEliminados = [...posKnownServerIds].filter(id => !idsLocales.has(id));

        const response = await fetch(POS_DRAFTS_URL, {
            method: 'PUT',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfTokenPOS()
            },
            body: JSON.stringify({ borradores })
        });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        borradores.forEach(borrador => posKnownServerIds.add(borrador.id));
        for (const id of idsEliminados) {
            await eliminarBorradorDelServidor(id);
        }
    } catch (error) {
        // localStorage continúa siendo respaldo si se pierde la conexión.
        console.warn('No se pudieron sincronizar las ventas en espera:', error);
    } finally {
        posServerSyncInFlight = false;
        if (posServerSyncPending) {
            posServerSyncPending = false;
            programarSincronizacionServidor(100);
        }
    }
}

function programarSincronizacionServidor(ms = 500) {
    clearTimeout(posServerTimer);
    posServerTimer = setTimeout(sincronizarPOSConServidor, ms);
}

async function cargarBorradoresDelServidor() {
    if (posServerLoadInFlight) return;
    posServerLoadInFlight = true;
    const fetchStartedAt = Date.now();
    const activeIdAntes = POS.ventaActivaId;
    let huboCambiosEnEstado = false;

    try {
        const response = await fetch(POS_DRAFTS_URL, {
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const data = await response.json();
        for (const borrador of data.borradores || []) {
            if (!borrador?.id) continue;
            if (borrador.eliminado) {
                const ventaLocal = POS.ventas[borrador.id];
                const editadaEnVuelo = (posLocalMutationAt.get(String(borrador.id)) || 0) >= fetchStartedAt;
                if (ventaLocal && Array.isArray(ventaLocal.productos) && ventaLocal.productos.length > 0 && editadaEnVuelo) {
                    const nuevoId = uidVenta();
                    POS.ventas[nuevoId] = { ...ventaLocal, id: nuevoId };
                    if (POS.ventaActivaId === borrador.id) {
                        POS.ventaActivaId = nuevoId;
                    }
                    delete POS.ventas[borrador.id];
                    marcarVentaModificada(nuevoId);
                    huboCambiosEnEstado = true;
                } else if (ventaLocal) {
                    delete POS.ventas[borrador.id];
                    huboCambiosEnEstado = true;
                }
                posKnownServerIds.delete(borrador.id);
                continue;
            }
            if (!borrador.datos) continue;
            if (posDeletedIds.has(String(borrador.id))) {
                posKnownServerIds.delete(String(borrador.id));
                continue;
            }
            posKnownServerIds.add(borrador.id);
            // Se conserva el carrito local si ya estaba siendo editado en este equipo.
            if (!POS.ventas[borrador.id]) {
                POS.ventas[borrador.id] = borrador.datos;
                huboCambiosEnEstado = true;
            }
        }

        const idAntesDeAsegurar = POS.ventaActivaId;
        asegurarVentaActiva();
        if (idAntesDeAsegurar !== POS.ventaActivaId) {
            huboCambiosEnEstado = true;
        }

        if (huboCambiosEnEstado || activeIdAntes !== POS.ventaActivaId) {
            localStorage.setItem(POS_STORE_KEY, JSON.stringify(snapshotPOS()));
            if (activeIdAntes !== POS.ventaActivaId) {
                window.restaurarVentaActivaEnUI?.();
            }
            window.renderCarritoTreinta?.();
            window.actualizarResumen?.();
            window.actualizarBotonCarrito?.();
            programarSincronizacionServidor(100);
        }

        window.actualizarContadorVentasEspera?.();
        window.renderVentasEsperaPanel?.();
    } catch (error) {
        console.warn('No se pudieron cargar las ventas en espera:', error);
    } finally {
        posServerLoadInFlight = false;
    }
}

async function eliminarBorradorDelServidor(id) {
    if (!id) return;
    marcarBorradorEliminadoLocalmente(id);
    try {
        const response = await fetch(`${POS_DRAFTS_URL}/${encodeURIComponent(id)}`, {
            method: 'DELETE',
            keepalive: true,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfTokenPOS()
            }
        });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        posKnownServerIds.delete(String(id));
    } catch (error) {
        console.warn('No se pudo eliminar la venta en espera sincronizada:', error);
    }
}

function posLoad() {
    try {
        return JSON.parse(localStorage.getItem(POS_STORE_KEY)) || null;
    } catch {
        return null;
    }
}

function posSave(data) {
    if (data?.ventaActivaId && Array.isArray(data?.ventas?.[data.ventaActivaId]?.productos) && data.ventas[data.ventaActivaId].productos.length > 0) {
        marcarVentaModificada(data.ventaActivaId);
    }
    localStorage.setItem(POS_STORE_KEY, JSON.stringify(data));
    programarSincronizacionServidor();
}

function posClear() {
    localStorage.removeItem(POS_STORE_KEY);
}

let posTimer = null;
function posSaveDebounced(getSnapshot, ms = 250) {
    const snapActual = typeof getSnapshot === "function" ? getSnapshot() : null;
    if (snapActual?.ventaActivaId && Array.isArray(snapActual?.ventas?.[snapActual.ventaActivaId]?.productos) && snapActual.ventas[snapActual.ventaActivaId].productos.length > 0) {
        marcarVentaModificada(snapActual.ventaActivaId);
    }
    clearTimeout(posTimer);
    posTimer = setTimeout(() => {
        try {
            posSave(getSnapshot());
        } catch {}
    }, ms);
}

// ===============================
// ESTADO POS (ÚNICA FUENTE DE VERDAD)
// ===============================
let POS = posLoad() || {
    version: 3,
    ventaActivaId: null,
    ventas: {}
};

// Rotar al inicio cualquier venta vacía heredada de localStorage para que
// nunca reutilice un UUID que pudo haber quedado eliminado en el servidor.
(function sanitizarBorradoresVaciosAlCargar() {
    if (!POS || typeof POS !== "object") {
        POS = { version: 3, ventaActivaId: null, ventas: {} };
    }
    if (!POS.ventas || typeof POS.ventas !== "object") {
        POS.ventas = {};
    }
    for (const [id, venta] of Object.entries(POS.ventas)) {
        if (posDeletedIds.has(String(id)) || !venta || !Array.isArray(venta.productos) || venta.productos.length === 0) {
            delete POS.ventas[id];
            if (POS.ventaActivaId === id) {
                POS.ventaActivaId = null;
            }
        }
    }
})();

// ===============================
// SNAPSHOT (ESTO FALTABA)
// ===============================
function snapshotPOS() {
    return POS;
}

window.snapshotPOS = snapshotPOS;

// ===============================
// GUARDADO INMEDIATO (CRÍTICO)
// ===============================
function guardarPOSAhora() {
    try {
        clearTimeout(posTimer);
        posSave(snapshotPOS());
        programarSincronizacionServidor(50);
    } catch (e) {
        console.error("Error guardando POS:", e);
    }
}

window.guardarPOSAhora = guardarPOSAhora;
window.cargarBorradoresDelServidor = cargarBorradoresDelServidor;
window.eliminarBorradorDelServidor = eliminarBorradorDelServidor;

// ===============================
// HELPERS POS
// ===============================
function crearVentaVacia(id) {
    return {
        id,
        fase: 1,
        tipo_comprobante: "boleta",
        cliente_modo: "sin_documento",
        tipo_documento: "dni",
        informacion_adicional: "",
        estado_pago: "pagado",
        cliente: {
            documento: "",
            razon: "Público General",
            direccion: "",
            no_guardado: false,
            sin_documento: true
        },
        metodo_pago: "",
        pagos: [],
        formato_pdf: "a4",
        efectivo_recibido: "",
        credit_due_date: "",
        productos: []
    };
}

// Cuando el carrito queda sin productos, la operación anterior terminó.
// Se reemplaza el borrador completo para que ningún dato de esa venta
// (cliente, comprobante, observaciones, pagos o fase) pase a la siguiente.
function reiniciarVentaAbandonada(id = POS.ventaActivaId) {
    if (!id || !POS.ventas?.[id]) return false;

    const eraActiva = POS.ventaActivaId === id;
    delete POS.ventas[id];
    posLocalMutationAt.delete(String(id));
    eliminarBorradorDelServidor(id);

    if (eraActiva || !POS.ventaActivaId || !POS.ventas[POS.ventaActivaId]) {
        const nuevoId = uidVenta();
        POS.ventas[nuevoId] = crearVentaVacia(nuevoId);
        POS.ventaActivaId = nuevoId;
    }

    localStorage.setItem(POS_STORE_KEY, JSON.stringify(snapshotPOS()));
    programarSincronizacionServidor(50);

    if (eraActiva) {
        window.limpiarFlujoVentaConfirmada?.();
        window.renderTodo?.();
    }

    return true;
}

function asegurarVentaActiva() {
    if (!POS.ventas || typeof POS.ventas !== "object") {
        POS.ventas = {};
    }
    const ids = Object.keys(POS.ventas);
    if (!ids.length) {
        const id = uidVenta();
        POS.ventas[id] = crearVentaVacia(id);
        POS.ventaActivaId = id;
        localStorage.setItem(POS_STORE_KEY, JSON.stringify(snapshotPOS()));
    }

    if (!POS.ventaActivaId || !POS.ventas[POS.ventaActivaId]) {
        POS.ventaActivaId = Object.keys(POS.ventas)[0];
        localStorage.setItem(POS_STORE_KEY, JSON.stringify(snapshotPOS()));
    }

    if (!Array.isArray(POS.ventas[POS.ventaActivaId].productos)) {
        POS.ventas[POS.ventaActivaId].productos = [];
    }
}

function ventaActiva() {
    asegurarVentaActiva();
    return POS.ventas[POS.ventaActivaId];
}

// ===============================
// ALIAS DE VENTA (CLIENTE)
// ===============================
function actualizarAliasVentaDesdeCliente() {
    const v = ventaActiva();
    if (!v || !v.cliente) return;

    const nombre = (v.cliente.razon || "").trim();
    if (!nombre) return;

    v.alias = nombre;

    posSaveDebounced(snapshotPOS, 50);
}

// ===============================
// EXPONER GLOBAL
// ===============================
window.POS = POS;
window.ventaActiva = ventaActiva;
window.asegurarVentaActiva = asegurarVentaActiva;
window.crearVentaVacia = crearVentaVacia;
window.reiniciarVentaAbandonada = reiniciarVentaAbandonada;
window.actualizarAliasVentaDesdeCliente = actualizarAliasVentaDesdeCliente;
