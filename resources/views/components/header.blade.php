<header id="header">

    <button id="btn-toggle-sidebar"
            type="button"
            aria-label="Alternar barra lateral"
            title="Alternar barra lateral">
        <x-ui.icon name="menu" size="18" />
    </button>

    @php
        use App\Models\Configuracion;
        $headerUser = Auth::user();
        $config = Configuracion::first();
        $companyLogoUrl = $config?->logoUrl();
        $headerBrandName = $config?->nombre_empresa ?: 'Dizany';
    @endphp

    <div class="brand-container">
        @if($companyLogoUrl)
            <img
                src="{{ $companyLogoUrl }}"
                alt="Logo de {{ $headerBrandName }}"
                class="brand-logo"
            >
        @else
            <span class="brand-avatar-initials" aria-hidden="true">{{ $config?->initials() ?? 'EM' }}</span>
        @endif

        <span class="brand-name" title="{{ $headerBrandName }}">
            {{ $headerBrandName }}
        </span>
    </div>

    @hasSection('header-title')
        @include('layouts.header-actions')
    @endif

    <div class="d-flex align-items-center ms-auto gap-2 flex-shrink-0 header-right-controls">
        @hasSection('header-buttons')
            <button class="btn-header-more"
                    id="btnHeaderMore"
                    type="button"
                    aria-label="Acciones de la página"
                    aria-controls="headerMobilePanel"
                    aria-haspopup="menu"
                    aria-expanded="false">
                <x-ui.icon name="more-vertical" size="18" />
            </button>
        @endif

        <div class="d-flex align-items-center gap-2">
            <div class="position-relative">
                <a class="header-icon-btn"
                   href="#"
                   id="notificacionesDropdown"
                   role="button"
                   data-bs-toggle="dropdown"
                   aria-label="Notificaciones"
                   aria-expanded="false">
                    <x-ui.icon name="bell" size="17" />

                    @if($totalAlertas > 0)
                        <span id="contadorTotal"
                              data-alertas-inventario="{{ $alertaStockBajo + $alertaPorVencer }}"
                              class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{ $totalAlertas }}
                        </span>
                    @else
                        <span id="contadorTotal"
                              data-alertas-inventario="{{ $alertaStockBajo + $alertaPorVencer }}"
                              class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">0</span>
                    @endif
                </a>

                <ul class="dropdown-menu dropdown-menu-end notification-menu"
                    aria-labelledby="notificacionesDropdown">
                    @if($notificacionesCaja->isNotEmpty())
                        <li><h6 class="dropdown-header">Alertas de caja</h6></li>
                        @foreach($notificacionesCaja as $notificacion)
                            <li>
                                <a class="dropdown-item d-flex gap-2 align-items-start py-2"
                                   href="{{ route('notificaciones.abrir', $notificacion->id) }}">
                                    <x-ui.icon name="wallet" size="16" class="mt-1 text-primary flex-shrink-0" />
                                    <span class="text-wrap">
                                        <strong class="d-block notification-title">{{ $notificacion->data['titulo'] ?? 'Alerta de caja' }}</strong>
                                        <small class="text-muted">{{ $notificacion->data['mensaje'] ?? '' }}</small>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                        <li><hr class="dropdown-divider"></li>
                    @endif
                    <li>
                        <a class="dropdown-item d-flex justify-content-between align-items-center"
                           href="{{ route('inventario.resumen') }}">
                            <span class="d-inline-flex align-items-center gap-2">
                                <x-ui.icon name="boxes" size="15" class="text-danger" /> Bajo stock
                            </span>
                            <x-ui.badge variant="danger">{{ $alertaStockBajo }}</x-ui.badge>
                        </a>
                    </li>

                    <li>
                        <a class="dropdown-item d-flex justify-content-between align-items-center"
                           href="{{ route('inventario.resumen') }}">
                            <span class="d-inline-flex align-items-center gap-2">
                                <x-ui.icon name="calendar" size="15" class="text-warning" /> Por vencer
                            </span>
                            <x-ui.badge variant="warning">{{ $alertaPorVencer }}</x-ui.badge>
                        </a>
                    </li>
                </ul>
            </div>

            <button
                type="button"
                id="themeToggle"
                class="theme-toggle-btn"
                aria-label="Cambiar tema"
                title="Cambiar tema">
                <span class="theme-toggle-track">
                    <span class="theme-track-icon theme-track-icon-sun" aria-hidden="true"><x-ui.icon name="sun" size="13" /></span>
                    <span class="theme-track-icon theme-track-icon-moon" aria-hidden="true"><x-ui.icon name="moon" size="13" /></span>
                    <span class="theme-toggle-thumb" aria-hidden="true"></span>
                </span>
            </button>

            <div class="dropdown user-menu-dropdown">
                <button class="user-menu-toggle dropdown-toggle"
                        type="button"
                        id="userMenuDropdown"
                        data-bs-toggle="dropdown"
                        data-bs-auto-close="outside"
                        aria-label="Menú de usuario"
                        aria-expanded="false">
                    <x-ui.icon name="circle-user" size="18" />
                </button>

                <ul class="dropdown-menu dropdown-menu-end user-menu-panel" aria-labelledby="userMenuDropdown">
                    <li class="dropdown-header user-menu-title">
                        <div class="d-flex align-items-center gap-2 text-reset text-capitalize">
                            <x-ui.icon name="user" size="14" />
                            <span>{{ $headerUser?->nombre ?? 'Usuario' }}</span>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalCambiarClaveHeader">
                            <x-ui.icon name="key-round" size="15" class="text-info" />
                            <span>Cambiar contraseña</span>
                        </button>
                    </li>
                    @if($headerUser && $headerUser->esAdmin())
                        <li>
                            <a class="dropdown-item" href="{{ route('configuracion.index') }}">
                                <x-ui.icon name="settings" size="15" class="text-primary" />
                                <span>Configuración</span>
                            </a>
                        </li>
                    @endif
                    <li>
                        <button type="button" class="dropdown-item user-menu-sound" id="btnToggleSound" aria-pressed="false">
                            <span id="headerSoundIconWrap" class="d-inline-flex align-items-center text-success" aria-hidden="true">
                                <x-ui.icon name="volume-2" size="15" />
                            </span>
                            <span id="headerSoundLabel">Silenciar sonidos</span>
                        </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li class="px-2 pt-1 pb-1">
                        <button type="button" class="ds-btn ds-btn-danger ds-btn-sm w-100 justify-content-center" id="btnHeaderLogout">
                            <x-ui.icon name="log-out" size="14" />
                            <span>Cerrar sesión</span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>

<form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
    @csrf
</form>

<div class="modal fade" id="modalCambiarClaveHeader" tabindex="-1" aria-labelledby="modalCambiarClaveHeaderLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content user-password-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCambiarClaveHeaderLabel">
                    <x-ui.icon name="key-round" size="17" class="text-primary" />
                    <span>Cambiar contraseña</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="{{ route('perfil.cambiar-clave') }}" method="POST" id="headerChangePasswordForm" autocomplete="off" data-form-type="other">
                @csrf
                <div class="modal-body">
                    <p class="mb-3 small text-muted">Usuario: <strong class="text-reset">{{ $headerUser?->nombre ?? 'Usuario' }}</strong></p>
                    <div class="mb-2">
                        <label for="headerNuevaClave" class="form-label">Nueva contraseña</label>
                        <input type="text"
                               class="form-control secure-credential-entry"
                               id="headerNuevaClave"
                               minlength="8"
                               required
                               autocomplete="one-time-code"
                               data-lpignore="true"
                               data-1p-ignore
                               data-bwignore>
                        <input type="hidden" name="nueva_clave" id="headerNuevaClavePayload" value="">
                        <div class="ds-alert mt-2 py-2" data-variant="info">
                            <x-ui.icon name="shield-check" size="15" />
                            <span class="small">Usa 8 caracteres o más, con mayúscula, minúscula, número y símbolo.</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="ds-btn ds-btn-primary px-4">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="header-mobile-overlay" id="headerMobileOverlay"></div>
<div class="header-mobile-panel" id="headerMobilePanel"></div>

@push('scripts')
<script>
function cargarNotificaciones() {
    @if(!$headerUser || !($headerUser->esAdmin() || $headerUser->tienePermiso('inventario.resumen')))
    return;
    @endif

    fetch("/notificaciones/inventario")
        .then(res => res.json())
        .then(data => {
            const total = data.stock_bajo + data.por_vencer;
            const contadorTotal = document.getElementById("contadorTotal");
            if (contadorTotal) {
                contadorTotal.textContent = total;
                contadorTotal.classList.toggle("d-none", total === 0);
            }
            const contadorStock = document.getElementById("contadorStock");
            if (contadorStock) contadorStock.textContent = data.stock_bajo;
            const contadorVencimiento = document.getElementById("contadorVencimiento");
            if (contadorVencimiento) contadorVencimiento.textContent = data.por_vencer;
        })
        .catch(err => console.error("Notificaciones:", err));
}

document.addEventListener("DOMContentLoaded", function () {
    cargarNotificaciones();

    const btnToggleSound = document.getElementById('btnToggleSound');
    const headerSoundIconWrap = document.getElementById('headerSoundIconWrap');
    const headerSoundLabel = document.getElementById('headerSoundLabel');
    const renderSoundPreference = () => {
        const muted = window.DizanySound?.isMuted() || false;
        btnToggleSound?.classList.toggle('is-muted', muted);
        btnToggleSound?.setAttribute('aria-pressed', muted ? 'true' : 'false');
        if (headerSoundIconWrap) {
            headerSoundIconWrap.innerHTML = window.DizanyUI
                ? window.DizanyUI.icon(muted ? 'volume-x' : 'volume-2', 15)
                : `<i data-lucide="${muted ? 'volume-x' : 'volume-2'}" width="15" height="15" class="dz-icon"></i>`;
            window.DizanyUI?.refreshIcons(headerSoundIconWrap);
        }
        if (headerSoundLabel) {
            headerSoundLabel.textContent = muted ? 'Activar sonidos' : 'Silenciar sonidos';
        }
    };

    renderSoundPreference();
    btnToggleSound?.addEventListener('click', () => {
        window.DizanySound?.setMuted(!window.DizanySound.isMuted());
        renderSoundPreference();
    });
    document.addEventListener('dizany:sound-changed', renderSoundPreference);

    const headerChangePasswordForm = document.getElementById('headerChangePasswordForm');
    if (headerChangePasswordForm) {
        headerChangePasswordForm.addEventListener('submit', () => {
            document.getElementById('headerNuevaClavePayload').value =
                document.getElementById('headerNuevaClave').value;
        });

        document.getElementById('modalCambiarClaveHeader')?.addEventListener('show.bs.modal', () => {
            document.getElementById('headerNuevaClave').value = '';
            document.getElementById('headerNuevaClavePayload').value = '';
        });
    }

    let consultandoAlertasCaja = false;
    const revisarAlertasCaja = () => {
        if (document.hidden || consultandoAlertasCaja) return;
        consultandoAlertasCaja = true;

        fetch("{{ route('notificaciones.caja') }}", {
            headers: { 'Accept': 'application/json' }
        })
            .then(res => res.ok ? res.json() : Promise.reject(res))
            .then(data => {
                const contador = document.getElementById('contadorTotal');
                if (contador) {
                    const inventario = Number(contador.dataset.alertasInventario || 0);
                    const total = inventario + Number(data.total || 0);
                    contador.textContent = total;
                    contador.classList.toggle('d-none', total === 0);
                }

                const avisadas = JSON.parse(localStorage.getItem('dizany_alertas_caja') || '[]');
                const nueva = data.notificaciones.find(item => !avisadas.includes(item.id));
                if (!nueva || typeof Swal === 'undefined') return;

                avisadas.push(nueva.id);
                localStorage.setItem('dizany_alertas_caja', JSON.stringify(avisadas.slice(-50)));

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: nueva.tipo,
                    title: nueva.titulo,
                    text: nueva.mensaje,
                    showConfirmButton: true,
                    confirmButtonText: 'Ver',
                    timer: 9000,
                    timerProgressBar: true,
                    customClass: {
                        popup: 'dizany-notification-toast',
                        title: 'dizany-notification-toast-title',
                        htmlContainer: 'dizany-notification-toast-message'
                    }
                }).then(result => {
                    if (result.isConfirmed) window.location.href = nueva.url;
                });
            })
            .catch(err => console.error('Alertas de caja:', err))
            .finally(() => { consultandoAlertasCaja = false; });
    };

    revisarAlertasCaja();
    window.setInterval(revisarAlertasCaja, 60000);

    const hash = window.location.hash;
    if (hash) {
        const tabTrigger = document.querySelector(`button[data-bs-target="${hash}"]`);
        if (tabTrigger) new bootstrap.Tab(tabTrigger).show();
    }

    const btnHeaderLogout = document.getElementById('btnHeaderLogout');
    if (btnHeaderLogout) {
        btnHeaderLogout.addEventListener('click', function () {
            Swal.fire({
                title: '¿Cerrar sesión?',
                text: 'Tu sesión se cerrará.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, cerrar sesión',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('logout-form').submit();
                }
            });
        });
    }
});
</script>
@endpush
