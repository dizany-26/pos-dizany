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
// ===============================
// VENTAS EN ESPERA / MULTI-VENTA
// ===============================

document.addEventListener("DOMContentLoaded", () => {

    const btnPosEspera   = document.getElementById("btn-pos-espera");
    const posEsperaCount = document.getElementById("pos-espera-count");
    const posEsperaPanel = document.getElementById("pos-espera-panel");

    (function injectStyles() {
        if (document.getElementById("pos-espera-style")) return;
        const st = document.createElement("style");
        st.id = "pos-espera-style";
        st.innerHTML = `
            .pos-espera-wrapper{ position:relative; }
            .pos-espera-panel{
                position:absolute; top: calc(100% + 8px); right: 0;
                width: 340px; max-height: 420px; overflow:auto;
                border-radius: 14px; background: #fff;
                box-shadow: 0 18px 40px rgba(0,0,0,.18);
                transform: translateY(-6px); opacity: 0;
                transition: transform .16s ease, opacity .16s ease;
                z-index: 9999; padding: 10px;
                box-sizing: border-box;
            }
            .pos-espera-panel.show{ transform: translateY(0); opacity: 1; }
            .pos-espera-item{
                display:flex; align-items:center; justify-content:space-between;
                gap:10px; padding:10px; border-radius:12px;
                border:1px solid rgba(0,0,0,.06); margin-bottom:8px;
            }
            .pos-espera-item.active{
                border-color: rgba(0,123,255,.35);
                background: rgba(0,123,255,.06);
            }
            .pos-espera-item .info{ cursor:pointer; flex:1; }
            .pos-espera-item .info strong{ display:block; font-size:13px; }
            .pos-espera-item .info span{ color:#666; font-size:12px; }
            .pos-espera-origin{
                display:inline-flex; margin-top:5px; padding:2px 7px;
                border-radius:999px; background:#e8f2ff; color:#1469c9 !important;
                font-size:10px !important; font-weight:800; letter-spacing:.06em;
            }
            .pos-espera-attending{
                display:inline-flex; margin-top:5px; margin-left:4px; padding:2px 7px;
                border-radius:999px; background:#fff3cd; color:#8a5b00 !important;
                font-size:10px !important; font-weight:800; letter-spacing:.03em;
            }
            .pos-espera-item .delete{
                border:none; background: rgba(220,53,69,.1);
                color:#dc3545; width:34px; height:34px;
                border-radius:10px; cursor:pointer;
            }
            .pos-espera-empty{
                padding:14px; text-align:center;
                color:#777; font-size:13px;
            }
            .pos-espera-add-btn{
                display:inline-flex; align-items:center; justify-content:center;
                min-width: 152px; margin: 10px auto 2px;
                padding: 8px 14px; font-size: 13px;
            }
            :root[data-theme='dark'] .pos-espera-panel{
                background: linear-gradient(180deg, #0f223f 0%, #0b1c35 100%);
                border: 1px solid #2d4e7a;
                color:#eaf2ff;
                box-shadow: 0 20px 38px rgba(2,8,22,.58);
            }
            :root[data-theme='dark'] .pos-espera-item{
                border-color: #355a8a;
                background: #122a4c;
            }
            :root[data-theme='dark'] .pos-espera-item.active{
                border-color: #5ea0ff;
                background: rgba(53,118,232,.26);
            }
            :root[data-theme='dark'] .pos-espera-item .info strong{ color:#f1f6ff; }
            :root[data-theme='dark'] .pos-espera-item .info span{ color:#adc7ea; }
            :root[data-theme='dark'] .pos-espera-origin{
                background:rgba(37,99,235,.25); color:#8fc2ff !important;
            }
            :root[data-theme='dark'] .pos-espera-attending{
                background:rgba(245,158,11,.2); color:#ffd37a !important;
            }
            :root[data-theme='dark'] .pos-espera-item .delete{
                background: rgba(239,68,68,.2);
                color:#ff8e9b;
            }
            :root[data-theme='dark'] .pos-espera-empty{ color:#b7cae7; }
            :root[data-theme='dark'] .pos-espera-add-btn{
                background: rgba(37,99,235,.22) !important;
                color:#bfdbfe !important;
            }
        `;
        document.head.appendChild(st);
    })();

    let pedidosCatalogo = [];
    let consultandoPedidosCatalogo = false;

    function escaparHtml(valor) {
        return String(valor ?? '').replace(/[&<>"']/g, caracter => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[caracter]);
    }

    function idsCatalogoImportados() {
        return new Set(Object.values(POS.ventas || {})
            .map(venta => Number(venta.pedido_catalogo_id || 0))
            .filter(Boolean));
    }

    function pedidosCatalogoDisponibles() {
        const importados = idsCatalogoImportados();
        return pedidosCatalogo.filter(pedido => !importados.has(Number(pedido.id)));
    }

    async function limpiarPedidosCatalogoFinalizados() {
        const idsPendientes = new Set(pedidosCatalogo.map(pedido => Number(pedido.id)));
        const ventasFinalizadas = Object.values(POS.ventas || {}).filter(venta => {
            const pedidoId = Number(venta.pedido_catalogo_id || 0);
            return pedidoId > 0 && !idsPendientes.has(pedidoId);
        });

        if (ventasFinalizadas.length === 0) return;

        for (const venta of ventasFinalizadas) {
            delete POS.ventas[venta.id];
            await window.eliminarBorradorDelServidor?.(venta.id);
        }

        asegurarVentaActiva();
        guardarPOSAhora();
        window.restaurarVentaActivaEnUI?.();
        window.renderTodo?.();
    }

    async function reconocerPedidosCatalogoLocales() {
        const importados = idsCatalogoImportados();
        let datosRecuperados = false;

        pedidosCatalogo.forEach(pedido => {
            const venta = Object.values(POS.ventas || {}).find(
                item => Number(item.pedido_catalogo_id || 0) === Number(pedido.id)
            );
            if (!venta) return;

            const informacionOriginal = [
                `Pedido del catálogo ${pedido.codigo}`,
                `Teléfono: ${pedido.cliente_telefono}`,
                pedido.tipo_entrega === 'domicilio'
                    ? `Entrega a domicilio: ${pedido.direccion || ''}`
                    : 'Recoger en tienda'
            ].join(' | ');

            if (!(venta.informacion_adicional || '').trim()) {
                venta.informacion_adicional = informacionOriginal;
                datosRecuperados = true;
            }
            if (!venta.alias || venta.alias === 'Público General') {
                venta.alias = `${pedido.cliente_nombre} · ${pedido.codigo}`;
                datosRecuperados = true;
            }
            venta.pedido_catalogo_codigo = pedido.codigo;
            venta.pedido_catalogo_telefono = pedido.cliente_telefono;
        });

        if (datosRecuperados) {
            guardarPOSAhora();
            window.restaurarVentaActivaEnUI?.();
        }

        const sinAsignar = pedidosCatalogo.filter(pedido =>
            importados.has(Number(pedido.id)) && !pedido.en_atencion
        );

        await Promise.all(sinAsignar.map(async pedido => {
            try {
                const response = await fetch(`/ventas/pedidos-catalogo/${pedido.id}/atender`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ forzar: false })
                });
                if (!response.ok) return;
                const data = await response.json();
                pedido.en_atencion = true;
                pedido.atendido_por_mi = true;
                pedido.atendido_por = data.atendido_por;
            } catch (error) {
                console.warn('No se pudo reconocer el pedido local en atención:', error);
            }
        }));
    }

    async function cargarPedidosCatalogo(renderizar = false) {
        if (consultandoPedidosCatalogo) return;
        consultandoPedidosCatalogo = true;

        try {
            const firmaPrevia = JSON.stringify(pedidosCatalogo.map(p => [p.id, p.estado, p.en_atencion, p.atendido_por, p.updated_at]));
            const response = await fetch('/ventas/pedidos-catalogo', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('No se pudieron consultar los pedidos del catálogo.');
            pedidosCatalogo = await response.json();
            await limpiarPedidosCatalogoFinalizados();
            await reconocerPedidosCatalogoLocales();
            actualizarContadorVentasEspera();
            const firmaNueva = JSON.stringify(pedidosCatalogo.map(p => [p.id, p.estado, p.en_atencion, p.atendido_por, p.updated_at]));
            if (renderizar && !posEsperaPanel?.classList.contains('d-none') && firmaNueva !== firmaPrevia) {
                renderVentasEsperaPanel();
            }
        } catch (error) {
            console.error('Pedidos del catálogo:', error);
        } finally {
            consultandoPedidosCatalogo = false;
        }
    }

    async function importarPedidoCatalogo(pedido) {
        let claimResponse = await fetch(`/ventas/pedidos-catalogo/${pedido.id}/atender`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ forzar: false })
        });

        if (claimResponse.status === 409) {
            const conflicto = await claimResponse.json();
            const confirmacion = await Swal.fire({
                icon: 'warning',
                title: 'Pedido en atención',
                text: `${conflicto.error} ¿Deseas tomarlo de todas formas?`,
                showCancelButton: true,
                confirmButtonText: 'Sí, tomar pedido',
                cancelButtonText: 'Cancelar'
            });
            if (!confirmacion.isConfirmed) return;

            claimResponse = await fetch(`/ventas/pedidos-catalogo/${pedido.id}/atender`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({ forzar: true })
            });
        }

        if (!claimResponse.ok) {
            const error = await claimResponse.json().catch(() => ({}));
            throw new Error(error.error || error.message || 'No se pudo tomar el pedido.');
        }

        const existente = Object.values(POS.ventas || {})
            .find(venta => Number(venta.pedido_catalogo_id) === Number(pedido.id));
        if (existente) {
            existente.fase = 1;
            POS.ventaActivaId = existente.id;
        } else {
            const response = await fetch('/productos/iniciales', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('No se pudo cargar el catálogo del POS.');
            const productos = await response.json();
            const mapa = new Map(productos.map(producto => [Number(producto.id), producto]));
            const lineas = [];

            for (const item of pedido.items || []) {
                const producto = mapa.get(Number(item.producto_id));
                if (!producto) throw new Error(`El producto ${item.nombre || item.producto_id} ya no está disponible.`);
                const partes = await window.descomponerFIFO(
                    producto,
                    Number(item.cantidad),
                    item.presentacion
                );
                lineas.push(...partes);
            }

            const id = uidVenta();
            const venta = crearVentaVacia(id);
            venta.productos = lineas;
            venta.alias = `${pedido.cliente_nombre} · ${pedido.codigo}`;
            venta.cliente.razon = pedido.cliente_nombre;
            venta.metodo_pago = 'efectivo';
            venta.origen = 'catalogo';
            venta.pedido_catalogo_id = Number(pedido.id);
            venta.pedido_catalogo_codigo = pedido.codigo;
            venta.pedido_catalogo_telefono = pedido.cliente_telefono;
            venta.informacion_adicional = [
                `Pedido del catálogo ${pedido.codigo}`,
                `Teléfono: ${pedido.cliente_telefono}`,
                pedido.tipo_entrega === 'domicilio'
                    ? `Entrega a domicilio: ${pedido.direccion || ''}`
                    : 'Recoger en tienda'
            ].join(' | ');
            POS.ventas[id] = venta;
            POS.ventaActivaId = id;
        }

        guardarPOSAhora();
        window.restaurarVentaActivaEnUI?.();
        window.showStep?.(1);
        window.renderTodo?.();
        renderVentasEsperaPanel();
        cerrarPanelEspera();
        if (window.esPanelMovilFullscreen?.()) {
            window.abrirCarritoMovil?.();
        }
    }

    function totalVentaRapido(v) {
        return (v.productos || []).reduce(
            (s, it) => s + (precioBaseConDescuento(it) * (parseInt(it.cantidad) || 0)),
            0
        );
    }

    function nombreVenta(v) {
        if (v.alias) return v.alias;
        if (v.cliente?.razon && v.cliente.razon.trim() !== "") {
            return v.cliente.razon.trim();
        }
        return `Venta ${v.id.slice(-4)}`;
    }

    async function cancelarPedidoCatalogo(id) {
        const response = await fetch(`/ventas/pedidos-catalogo/${id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        });
        const data = await response.json();
        if (response.status === 422 && /atendido|cancelado/i.test(data.message || '')) {
            pedidosCatalogo = pedidosCatalogo.filter(pedido => Number(pedido.id) !== Number(id));
            return { yaFinalizado: true };
        }
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'No se pudo cancelar el pedido.');
        }
        pedidosCatalogo = pedidosCatalogo.filter(pedido => Number(pedido.id) !== Number(id));
        return { yaFinalizado: false };
    }

    async function eliminarVenta(id) {
        if (!POS.ventas[id]) return;
        const venta = POS.ventas[id];
        if (venta.pedido_catalogo_id) {
            await cancelarPedidoCatalogo(venta.pedido_catalogo_id);
        }
        delete POS.ventas[id];
        window.eliminarBorradorDelServidor?.(id);

        guardarPOSAhora();   // 🔥 CLAVE
        asegurarVentaActiva();
        renderTodo();


        if (typeof window.restaurarVentaActivaEnUI === "function") {
            window.restaurarVentaActivaEnUI();
        }
        if (typeof window.renderTodo === "function") {
            window.renderTodo();
        }
    }

    function actualizarContadorVentasEspera() {
        if (!posEsperaCount) return;

        const ventasConItems = Object.values(POS.ventas || {})
            .filter(v => (v.productos || []).length > 0);

        const totalEspera = ventasConItems.length + pedidosCatalogoDisponibles().length;

        document.querySelectorAll("#pos-espera-count").forEach(el => {
            el.innerText = totalEspera;
        });
    }


    function renderVentasEsperaPanel() {
        if (!posEsperaPanel || !posEsperaCount) return;

        const ventasConItems = Object.values(POS.ventas || {})
            .filter(v => (v.productos || []).length > 0);
        const pedidosDisponibles = pedidosCatalogoDisponibles();

        document.querySelectorAll("#pos-espera-count").forEach(el => {
            el.innerText = ventasConItems.length + pedidosDisponibles.length;
        });

        if (ventasConItems.length === 0 && pedidosDisponibles.length === 0) {
            posEsperaPanel.innerHTML = `<div class="pos-espera-empty">No hay ventas en espera</div>`;
            return;
        }

        posEsperaPanel.innerHTML = "";

        pedidosDisponibles.forEach(pedido => {
            const cantidad = (pedido.items || []).length;
            const item = document.createElement('div');
            item.className = 'pos-espera-item';
            item.innerHTML = `
                <div class="info">
                    <strong>${escaparHtml(pedido.cliente_nombre)} · ${escaparHtml(pedido.codigo)}</strong>
                    <span>S/ ${formatPrecioDinamico(Number(pedido.total || 0))} • ${cantidad} ${cantidad === 1 ? 'producto' : 'productos'}</span>
                    <span class="pos-espera-origin"><i data-lucide="shopping-cart" width="12" height="12" class="dz-icon"></i>&nbsp; CATÁLOGO</span>
                    ${pedido.en_atencion
                        ? `<span class="pos-espera-attending"><i data-lucide="clock" width="12" height="12" class="dz-icon"></i>&nbsp; ${pedido.atendido_por_mi ? 'EN ATENCIÓN POR TI' : `EN ATENCIÓN: ${escaparHtml(pedido.atendido_por || 'OTRO USUARIO')}`}</span>`
                        : ''}
                </div>
                <button class="delete" type="button" title="Cancelar pedido">
                    <i data-lucide="trash-2" width="14" height="14" class="dz-icon"></i>
                </button>`;
            item.querySelector('.info').addEventListener('click', async () => {
                item.style.pointerEvents = 'none';
                try {
                    await importarPedidoCatalogo(pedido);
                } catch (error) {
                    item.style.pointerEvents = '';
                    Swal.fire({
                        icon: 'warning',
                        title: 'No se pudo cargar el pedido',
                        text: error.message || 'Actualiza el stock e inténtalo nuevamente.'
                    });
                }
            });
            item.querySelector('.delete').addEventListener('click', event => {
                event.stopPropagation();
                Swal.fire({
                    title: 'Cancelar pedido del catálogo',
                    text: 'El pedido desaparecerá de Ventas en espera.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, cancelar pedido',
                    cancelButtonText: 'Volver'
                }).then(async result => {
                    if (!result.isConfirmed) return;
                    try {
                        await cancelarPedidoCatalogo(pedido.id);
                        renderVentasEsperaPanel();
                    } catch (error) {
                        Swal.fire('No se pudo cancelar', error.message, 'error');
                    }
                });
            });
            posEsperaPanel.appendChild(item);
        });

        ventasConItems.forEach(v => {
            const total = totalVentaRapido(v);
            const cantidad = (v.productos || []).length;
            const label = cantidad === 1 ? "producto" : "productos";
            
            // 👇 DEFINIMOS la variable totalFormateado usando tu función
            const totalFormateado = formatPrecioDinamico(total);

            const item = document.createElement("div");
            // 👇 Eliminamos esta línea que no usaba variables definidas
            // const precioFormateado = formatPrecioDinamico(precioFinal); 
            item.className = "pos-espera-item" + (v.id === POS.ventaActivaId ? " active" : "");

            item.innerHTML = `
                <div class="info">
                    <strong>${escaparHtml(nombreVenta(v))}</strong>
                    <span>S/ ${totalFormateado} • ${cantidad} ${label}</span>
                    ${v.origen === 'catalogo'
                        ? `<span class="pos-espera-origin"><i data-lucide="shopping-cart" width="12" height="12" class="dz-icon"></i>&nbsp; CATÁLOGO</span>`
                        : ''}
                </div>
                <button class="delete" type="button" title="Eliminar venta">
                    <i data-lucide="trash-2" width="14" height="14" class="dz-icon"></i>
                </button>
            `;

            item.querySelector(".info").addEventListener("click", () => {
                v.fase = 1;
                POS.ventaActivaId = v.id;

                if (typeof window.guardarPOSAhora === "function") {
                    window.guardarPOSAhora();
                }
                if (typeof window.restaurarVentaActivaEnUI === "function") {
                    window.restaurarVentaActivaEnUI();
                }
                if (typeof window.showStep === "function") {
                    window.showStep(1);
                }
                if (typeof window.renderTodo === "function") {
                    window.renderTodo();
                }
                cerrarPanelEspera();
                if (window.esPanelMovilFullscreen?.()) {
                    window.abrirCarritoMovil?.();
                }
            });

            item.querySelector(".delete").addEventListener("click", (e) => {
                e.stopPropagation();

                const esCatalogo = Boolean(v.pedido_catalogo_id);
                Swal.fire({
                    title: esCatalogo ? 'Cancelar pedido del catálogo' : "Eliminar venta",
                    text: esCatalogo
                        ? 'El pedido desaparecerá de Ventas en espera.'
                        : "Se perderán los productos reservados",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: esCatalogo ? 'Sí, cancelar pedido' : "Eliminar",
                    cancelButtonText: "Cancelar"
                }).then(async r => {
                    if (!r.isConfirmed) return;
                    try {
                        await eliminarVenta(v.id);
                        renderVentasEsperaPanel();
                    } catch (error) {
                        Swal.fire('No se pudo cancelar', error.message, 'error');
                    }
                });
            });

            posEsperaPanel.appendChild(item);
        });

        const add = document.createElement("button");
        add.type = "button";
        add.className = "ds-btn ds-btn-primary ds-btn-sm pos-espera-add-btn w-100 mt-2";
        add.innerHTML = `<i data-lucide="plus" width="14" height="14" class="dz-icon"></i> Nueva venta`;
        add.addEventListener("click", () => {

        const id = uidVenta();
        POS.ventas[id] = crearVentaVacia(id);
        POS.ventaActivaId = id;
        POS.ventas[id].metodo_pago = "efectivo";

        // 🔥 GUARDAR ESTADO REAL DEL POS (CLAVE)
        if (typeof window.guardarPOSAhora === "function") {
            window.guardarPOSAhora();
        }

        if (typeof window.restaurarVentaActivaEnUI === "function") {
            window.restaurarVentaActivaEnUI();
        }
        if (typeof window.renderTodo === "function") {
            window.renderTodo();
        }

        cerrarPanelEspera();
    });

        posEsperaPanel.appendChild(add);
        window.DizanyUI?.refreshIcons?.(posEsperaPanel);
    }

    let closeEsperaTimer = null;

    function abrirPanelEspera() {
        if (!posEsperaPanel) return;
        clearTimeout(closeEsperaTimer);
        closeEsperaTimer = null;
        posEsperaPanel.classList.remove("d-none");
        // Forzar el cálculo de dimensiones finales antes de mostrar el estado activo.
        void posEsperaPanel.offsetWidth;
        posEsperaPanel.classList.add("show");
    }
    function cerrarPanelEspera() {
        if (!posEsperaPanel) return;
        clearTimeout(closeEsperaTimer);
        posEsperaPanel.classList.remove("show");
        closeEsperaTimer = setTimeout(() => posEsperaPanel.classList.add("d-none"), 180);
    }

    btnPosEspera?.addEventListener("click", (e) => {
        e.preventDefault();
        e.stopPropagation();

        const estabaCerrado = posEsperaPanel.classList.contains("d-none") || !posEsperaPanel.classList.contains("show");
        if (!estabaCerrado) {
            cerrarPanelEspera();
            return;
        }

        window.headerMobileDetachWaitingPanel?.(btnPosEspera);
        renderVentasEsperaPanel();
        abrirPanelEspera();
        cargarPedidosCatalogo(true);
    });

    document.addEventListener("click", () => cerrarPanelEspera());
    posEsperaPanel?.addEventListener("click", e => e.stopPropagation());

    function guardarVentaActualEnEspera() {
        const v = ventaActiva();
        if (!v || !Array.isArray(v.productos) || v.productos.length === 0) {
            window.mostrarAlerta?.("Agrega al menos un producto antes de guardar la venta en espera.");
            return false;
        }

        window.volcarUIaVentaActiva?.();

        const documento = (v.cliente?.documento || "").trim();
        const razon = (v.cliente?.razon || "").trim();
        const comprobante = v.tipo_comprobante || "boleta";
        const modoCliente = v.cliente_modo || (documento ? "con_documento" : "sin_documento");
        const tipoDoc = v.tipo_documento || (documento.length === 11 ? "ruc" : "dni");
        const noGuardado = !!v.cliente?.no_guardado;
        const disclosure = document.getElementById("step2-cliente-disclosure");

        if (comprobante === "factura" && (tipoDoc !== "ruc" || documento.length !== 11 || !razon || !v.cliente?.id)) {
            if (disclosure) disclosure.open = true;
            Swal.fire("RUC requerido", "La factura requiere identificar un cliente con RUC de 11 dígitos antes de guardar en espera.", "warning");
            document.getElementById("documento")?.focus();
            return false;
        }

        if (modoCliente === "con_documento" && (!documento || !razon || !v.cliente?.id)) {
            if (disclosure) disclosure.open = true;
            Swal.fire("Cliente requerido", "Identifica o selecciona al cliente antes de guardar la venta en espera.", "warning");
            document.getElementById("documento")?.focus();
            return false;
        }

        if (noGuardado) {
            if (disclosure) disclosure.open = true;
            Swal.fire("Cliente no guardado", "Guarda el cliente antes de dejar la venta en espera.", "warning");
            document.getElementById("btn-cliente-accion")?.focus();
            return false;
        }

        const nombreGuardado = razon || "Público General";
        v.alias = nombreGuardado;
        v.fase = 1;
        window.marcarVentaModificada?.(v.id);

        const nuevoId = uidVenta();
        POS.ventas[nuevoId] = crearVentaVacia(nuevoId);
        POS.ventaActivaId = nuevoId;
        POS.ventas[nuevoId].metodo_pago = "efectivo";

        window.guardarPOSAhora?.();
        window.limpiarFlujoVentaConfirmada?.();
        window.showStep?.(1);
        window.renderTodo?.();

        if (window.Swal) {
            Swal.fire({
                icon: "success",
                title: "Venta guardada en espera",
                text: `Cliente: ${nombreGuardado}`,
                timer: 1450,
                showConfirmButton: false
            }).then(() => {
                document.getElementById("buscar_producto")?.focus();
            });
        }

        return true;
    }

    // EXPONER
    window.renderVentasEsperaPanel = renderVentasEsperaPanel;
    window.actualizarContadorVentasEspera = actualizarContadorVentasEspera;
    window.guardarVentaActualEnEspera = guardarVentaActualEnEspera;

    document.addEventListener('venta:catalogo-atendida', event => {
        const pedidoId = Number(event.detail?.pedidoId || 0);
        if (!pedidoId) return;
        pedidosCatalogo = pedidosCatalogo.filter(
            pedido => Number(pedido.id) !== pedidoId
        );
        actualizarContadorVentasEspera();
        if (!posEsperaPanel?.classList.contains('d-none')) {
            renderVentasEsperaPanel();
        }
    });

    cargarPedidosCatalogo();
    // Sincronización periódica entre dispositivos sin saturar el servidor ni el hilo principal.
    window.setInterval(() => {
        if (!document.hidden) cargarPedidosCatalogo(true);
    }, 8000);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) cargarPedidosCatalogo(true);
    });

    window.addEventListener('focus', () => cargarPedidosCatalogo(true));

});
