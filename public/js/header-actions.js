document.addEventListener("DOMContentLoaded", () => {
  const btnMore = document.getElementById("btnHeaderMore");
  const panel = document.getElementById("headerMobilePanel");
  const overlay = document.getElementById("headerMobileOverlay");

  if (!btnMore || !panel) return;

  let desktopActions = null;
  let placeholder = null;
  let moved = false;
  let detachedPanel = null;
  let detachedPlaceholder = null;

  function findDesktopNodes() {
    if (!moved) {
      desktopActions = document.querySelector("#header .header-right-actions");
    }
  }

  function hasActions() {
    findDesktopNodes();
    return Boolean(desktopActions?.children.length);
  }

  function addMobileLabels() {
    if (!desktopActions) return;

    desktopActions.querySelectorAll("button, a").forEach(action => {
      if (action.querySelector(".btn-text, .header-mobile-action-label")) return;

      const labels = {
        "btn-ordenar": "Ordenar productos",
        "btn-pos-espera": "Ventas en espera"
      };
      const text = labels[action.id]
        || action.getAttribute("aria-label")
        || action.getAttribute("title")
        || action.dataset.tooltip;

      if (!text) return;
      const label = document.createElement("span");
      label.className = "header-mobile-action-label";
      label.textContent = text;
      action.appendChild(label);
    });
  }

  function moveActionsToMobile() {
    findDesktopNodes();
    if (!desktopActions) return;

    if (!moved) {
      placeholder = document.createComment("header-actions-placeholder");
      desktopActions.parentNode.insertBefore(placeholder, desktopActions);
      panel.replaceChildren(desktopActions);
      moved = true;
    }
    desktopActions.querySelectorAll('[data-bs-toggle="dropdown"]').forEach(trigger => {
      window.bootstrap?.Dropdown?.getInstance(trigger)?.dispose();
      trigger.dataset.mobileDropdown = "1";
      trigger.removeAttribute("data-bs-toggle");
    });
    addMobileLabels();
  }

  function restoreActionsToDesktop() {
    if (!moved || !placeholder?.parentNode || !desktopActions) return;
    desktopActions.querySelectorAll(".header-mobile-action-label").forEach(el => el.remove());
    desktopActions.querySelectorAll('[data-mobile-dropdown="1"]').forEach(trigger => {
      trigger.setAttribute("data-bs-toggle", "dropdown");
      delete trigger.dataset.mobileDropdown;
    });
    desktopActions.querySelectorAll(".dropdown-menu").forEach(menu => {
      menu.classList.remove("show");
      menu.style.display = "";
    });
    placeholder.parentNode.insertBefore(desktopActions, placeholder);
    placeholder.remove();
    placeholder = null;
    moved = false;
  }

  function restoreDetachedPanel() {
    if (!detachedPanel || !detachedPlaceholder?.parentNode) return;
    detachedPanel.classList.remove("mobile-detached-action-panel", "show");
    detachedPanel.classList.add("d-none");
    detachedPlaceholder.parentNode.insertBefore(detachedPanel, detachedPlaceholder);
    detachedPlaceholder.remove();
    detachedPlaceholder = null;
    detachedPanel = null;
  }

  const mobileMediaQuery = window.matchMedia("(max-width: 991.98px)");

  function isMobile() {
    return mobileMediaQuery.matches;
  }

  function positionPanel() {
    const rect = btnMore.getBoundingClientRect();
    panel.style.top = `${Math.round(rect.bottom + 8)}px`;
    panel.style.right = "10px";
    panel.style.left = "auto";
  }

  function closeHeaderDropdowns() {
    ["notificacionesDropdown", "userMenuDropdown"].forEach(id => {
      const trigger = document.getElementById(id);
      if (!trigger || !window.bootstrap?.Dropdown) return;
      window.bootstrap.Dropdown.getInstance(trigger)?.hide();
    });
  }

  function openPanel() {
    if (!isMobile() || !hasActions()) return;
    restoreDetachedPanel();
    moveActionsToMobile();
    document.body.classList.remove("sidebar-visible");
    closeHeaderDropdowns();
    positionPanel();
    overlay?.classList.add("show");
    panel.classList.add("show");
    btnMore.setAttribute("aria-expanded", "true");
  }

  function closePanel() {
    panel.querySelectorAll(".dropdown-menu").forEach(menu => {
      menu.classList.remove("show");
      menu.style.display = "";
    });
    panel.querySelectorAll('[data-bs-toggle="dropdown"][aria-expanded="true"], [data-mobile-dropdown="1"][aria-expanded="true"]').forEach(toggle => {
      toggle.setAttribute("aria-expanded", "false");
    });
    overlay?.classList.remove("show");
    panel.classList.remove("show");
    btnMore.setAttribute("aria-expanded", "false");
  }

  function updateMoreButton() {
    const visible = isMobile() && hasActions();
    btnMore.hidden = !visible;
    btnMore.disabled = !visible;
    if (visible) {
      moveActionsToMobile();
    } else {
      closePanel();
      restoreDetachedPanel();
      restoreActionsToDesktop();
    }
  }

  function detachSecondaryPanel(action) {
    if (!action || action.id !== "btn-pos-espera") return;
    const waitingPanel = action.closest(".pos-espera-wrapper")?.querySelector(".pos-espera-panel");
    if (!waitingPanel || detachedPanel === waitingPanel) return;

    detachedPlaceholder = document.createComment("secondary-action-placeholder");
    waitingPanel.parentNode.insertBefore(detachedPlaceholder, waitingPanel);
    document.body.appendChild(waitingPanel);
    waitingPanel.classList.add("mobile-detached-action-panel");
    detachedPanel = waitingPanel;
  }

  window.headerMobileDetachWaitingPanel = (action) => {
    if (!isMobile()) return;
    detachSecondaryPanel(action);
    closePanel();
  };

  // Toggle ⋮
  btnMore.addEventListener("click", (e) => {
    e.preventDefault();
    e.stopPropagation();

    if (panel.classList.contains("show")) closePanel();
    else openPanel();
  });

  overlay?.addEventListener("click", closePanel);

  document.getElementById("btn-toggle-sidebar")?.addEventListener("click", closePanel);

  ["notificacionesDropdown", "userMenuDropdown"].forEach(id => {
    document.getElementById(id)?.addEventListener("show.bs.dropdown", closePanel);
  });

  document.addEventListener("click", (e) => {
    if (!panel.classList.contains("show")) return;
    if (panel.contains(e.target) || btnMore.contains(e.target)) return;
    closePanel();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key !== "Escape") return;
    closePanel();
    restoreDetachedPanel();
    btnMore.focus();
  });

  panel.addEventListener("click", (e) => {
    const action = e.target.closest("button, a");
    if (!action || action.disabled) return;

    if (action.matches('[data-bs-toggle="dropdown"], [data-mobile-dropdown="1"]')) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();
      const dropdown = action.closest(".dropdown");
      const menu = dropdown?.querySelector(".dropdown-menu");
      if (!menu) return;
      const willOpen = !menu.classList.contains("show");
      panel.querySelectorAll(".dropdown-menu.show").forEach(openMenu => {
        if (openMenu !== menu) {
          openMenu.classList.remove("show");
          openMenu.style.display = "none";
        }
      });
      menu.classList.toggle("show", willOpen);
      menu.style.display = willOpen ? "block" : "none";
      action.setAttribute("aria-expanded", String(willOpen));
      return;
    }

    if (action.id === "btn-pos-espera") {
      detachSecondaryPanel(action);
      closePanel();
      return;
    }

    window.setTimeout(() => {
      detachSecondaryPanel(action);
      closePanel();
    }, 120);
  }, true);

  function syncHeaderLayout() {
    if (!isMobile()) {
      closePanel();
      restoreDetachedPanel();
      restoreActionsToDesktop();
    } else if (panel.classList.contains("show")) {
      moveActionsToMobile();
      positionPanel();
    }
    updateMoreButton();
  }

  window.addEventListener("resize", syncHeaderLayout);
  window.addEventListener("orientationchange", () => {
    syncHeaderLayout();
    window.setTimeout(syncHeaderLayout, 80);
  });
  mobileMediaQuery.addEventListener("change", syncHeaderLayout);

  btnMore.setAttribute("aria-controls", "headerMobilePanel");
  btnMore.setAttribute("aria-haspopup", "menu");
  btnMore.setAttribute("aria-expanded", "false");
  panel.setAttribute("role", "menu");
  overlay?.classList.remove("show");
  updateMoreButton();
});


document.addEventListener("DOMContentLoaded", () => {
  const root = document.documentElement;
  const toggle = document.getElementById("themeToggle");
  const themeCtx = window.__dizanyThemeContext || {
    context: "platform",
    storageKey: "dizany-platform-theme",
  };

  function applyTheme(theme) {
    const normalized = theme === "dark" ? "dark" : "light";
    root.setAttribute("data-theme", normalized);
    root.setAttribute("data-theme-context", themeCtx.context);
    document.body.classList.remove("theme-light", "theme-dark");
    document.body.classList.add(normalized === "dark" ? "theme-dark" : "theme-light");
    localStorage.setItem(themeCtx.storageKey, normalized);
    const themeMeta = document.querySelector('meta[name="theme-color"]');
    if (themeMeta) {
      themeMeta.setAttribute("content", normalized === "dark" ? "#0b1220" : "#071a35");
    }
    if (toggle) {
      const isDark = normalized === "dark";
      toggle.setAttribute("aria-pressed", String(isDark));
      toggle.setAttribute("title", isDark ? "Cambiar a modo claro" : "Cambiar a modo oscuro");
    }
    document.dispatchEvent(new CustomEvent("dizany:theme-changed", {
      detail: {
        theme: normalized,
        context: themeCtx.context,
        storageKey: themeCtx.storageKey,
      },
    }));
  }

  const savedTheme = localStorage.getItem(themeCtx.storageKey);
  const initialTheme = savedTheme === "dark" ? "dark" : "light";
  applyTheme(initialTheme);

  if (toggle) {
    toggle.addEventListener("click", () => {
      const current = root.getAttribute("data-theme") === "dark" ? "dark" : "light";
      applyTheme(current === "dark" ? "light" : "dark");
    });
  }
});
