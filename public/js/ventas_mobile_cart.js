document.addEventListener("DOMContentLoaded", () => {
    const launcher = document.getElementById("btn-carrito-movil");
    const panel = document.querySelector(".treinta-col.derecha");
    const closeButton = document.getElementById("btn-cerrar-carrito-movil");
    const headerTitle = document.getElementById("mobile-cart-header-title");
    const headerSubtitle = document.getElementById("mobile-cart-header-subtitle");
    const panelCountBadge = document.getElementById("mobile-cart-panel-count");
    const fullscreenQuery = window.matchMedia("(max-width: 1199.98px), (hover: none) and (pointer: coarse) and (max-width: 1366px)");

    if (!launcher || !panel || !closeButton) return;

    let lastFocusedElement = null;

    function syncHeaderForStep(step) {
        const esFinalizar = Number(step) >= 2;
        if (headerSubtitle) {
            headerSubtitle.textContent = esFinalizar ? "Paso 2 de 2" : "Venta actual";
        }
        if (headerTitle) {
            headerTitle.textContent = esFinalizar ? "Finalizar venta" : "Mi carrito";
        }
        if (panelCountBadge) {
            panelCountBadge.classList.toggle("d-none", esFinalizar);
        }
    }

    function openCart() {
        if (!fullscreenQuery.matches) return;

        lastFocusedElement = document.activeElement;
        if (typeof window.showStep === "function") {
            window.showStep(1);
        } else {
            syncHeaderForStep(1);
        }
        panel.classList.add("is-mobile-cart-open");
        document.body.classList.add("mobile-cart-open");
        launcher.setAttribute("aria-expanded", "true");

        window.setTimeout(() => closeButton.focus(), 200);
    }

    function closeCart({ restoreFocus = true } = {}) {
        panel.classList.remove("is-mobile-cart-open");
        document.body.classList.remove("mobile-cart-open");
        launcher.setAttribute("aria-expanded", "false");

        if (restoreFocus && fullscreenQuery.matches) {
            window.setTimeout(() => {
                (lastFocusedElement instanceof HTMLElement ? lastFocusedElement : launcher).focus();
            }, 200);
        }
    }

    launcher.addEventListener("click", openCart);
    closeButton.addEventListener("click", () => closeCart());

    document.addEventListener("keydown", event => {
        if (event.key !== "Escape" || !panel.classList.contains("is-mobile-cart-open")) return;
        if (document.querySelector(".modal.show") || window.Swal?.isVisible?.()) return;

        if (document.getElementById("step-2")?.classList.contains("is-active")) {
            window.showStep?.(1);
            return;
        }
        closeCart();
    });

    fullscreenQuery.addEventListener("change", event => {
        if (!event.matches) {
            closeCart({ restoreFocus: false });
            return;
        }
        if (document.getElementById("step-2")?.classList.contains("is-active")) {
            panel.classList.add("is-mobile-cart-open");
            document.body.classList.add("mobile-cart-open");
            launcher.setAttribute("aria-expanded", "true");
            syncHeaderForStep(2);
        }
    });

    syncHeaderForStep(document.getElementById("step-2")?.classList.contains("is-active") ? 2 : 1);

    window.abrirCarritoMovil = openCart;
    window.cerrarCarritoMovil = () => closeCart({ restoreFocus: false });
    window.sincronizarEncabezadoPanelMovil = syncHeaderForStep;
    window.esPanelMovilFullscreen = () => fullscreenQuery.matches;
});
