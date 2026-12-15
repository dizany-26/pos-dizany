<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="theme-color" content="#071a35">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    @php
        $companyName = $config?->nombre_empresa ?: 'Dizany';
        $companyLogoUrl = $config?->logoUrl();
        $loginFavicon = $companyLogoUrl ?: (asset('favicon.ico') . '?v=' . filemtime(public_path('favicon.ico')));
    @endphp
    <meta name="apple-mobile-web-app-title" content="{{ $companyName }}">
    <title>Iniciar Sesión | {{ $companyName }}</title>
    <link rel="icon" href="{{ $loginFavicon }}" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/pwa/icon-192.png') }}?v={{ filemtime(public_path('images/pwa/icon-192.png')) }}">
    <link rel="shortcut icon" href="{{ $loginFavicon }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/pwa/apple-touch-icon.png') }}?v={{ filemtime(public_path('images/pwa/apple-touch-icon.png')) }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v={{ filemtime(public_path('manifest.webmanifest')) }}">
    <script>
        window.__dizanyInstallPrompt = null;
        window.addEventListener('beforeinstallprompt', event => {
            event.preventDefault();
            window.__dizanyInstallPrompt = event;
            window.dispatchEvent(new CustomEvent('dizany-install-ready'));
        });
    </script>
    <link rel="stylesheet" href="{{ asset('css/pwa.css') }}?v={{ filemtime(public_path('css/pwa.css')) }}">
    <script src="{{ asset('js/pwa.js') }}?v={{ filemtime(public_path('js/pwa.js')) }}" defer></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('partials.dizany-theme-init')
    @vite(['resources/css/commercial-portal.css', 'resources/js/commercial-portal.js'])
</head>
<body class="cm-body auth-split-body auth-centered-body">
    <div class="auth-stage auth-centered-stage magic-dot-grid">
        <main class="auth-centered-card" id="loginCard">
            <div class="auth-centered-topbar auth-anim-form">
                <span class="auth-secure-note">
                    <x-ui.icon name="lock" size="13" /> Conexión segura
                </span>
                <button type="button" class="auth-topbar-btn auth-theme-toggle" data-theme-toggle aria-label="Cambiar tema" title="Cambiar tema">
                    <span class="auth-theme-sun" aria-hidden="true"><x-ui.icon name="sun" size="14" /></span>
                    <span class="auth-theme-moon" aria-hidden="true"><x-ui.icon name="moon" size="14" /></span>
                    <span data-theme-label>Oscuro</span>
                </button>
            </div>

            <div class="auth-form-card">
                <div class="auth-context-header auth-anim-form">
                    @if($companyLogoUrl)
                        <img src="{{ $companyLogoUrl }}" alt="Logo de {{ $companyName }}" class="auth-context-logo">
                    @else
                        <div class="auth-centered-brand-initials" aria-hidden="true">{{ $config?->initials() ?? 'EM' }}</div>
                    @endif
                    <div>
                        <span class="auth-area-kicker">ÁREA PRIVADA · v{{ config('app.version') }}</span>
                        <h1 class="auth-context-title">{{ $companyName }}</h1>
                        <p class="auth-context-subtitle mb-0">
                            {{ $config?->lema ?: 'Ingresa con tus credenciales para administrar tu negocio.' }}
                        </p>
                    </div>
                </div>

                @if(request('restored') === '1')
                    <div class="alert alert-success py-2 small mb-3 auth-anim-form" role="status">
                        <x-ui.icon name="check-circle-2" size="15" class="me-1" />
                        Base de datos restaurada correctamente. Inicia sesión nuevamente.
                    </div>
                @endif

                <div id="error-message" class="auth-error-banner" role="alert"></div>

                <form id="loginForm" method="POST" action="{{ route('login', [], false) }}" autocomplete="off" data-form-type="other" class="auth-anim-form">
                    @csrf

                    <div class="mb-3">
                        <label for="loginEmail" class="form-label small fw-semibold">Correo Electrónico</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon" aria-hidden="true"><x-ui.icon name="mail" size="16" /></span>
                            <input type="text" inputmode="email" id="loginEmail" name="email" class="form-control cm-input auth-has-leading"
                                   placeholder="nombre@tuempresa.com"
                                   autocomplete="one-time-code" autocapitalize="none" autocorrect="off" spellcheck="false"
                                   readonly data-clean-auth-input data-lpignore="true" data-1p-ignore data-bwignore data-form-type="other"
                                   required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="loginPassword" class="form-label small fw-semibold">Contraseña</label>
                        <div class="usuario-password-group auth-input-wrap">
                            <span class="auth-input-icon" aria-hidden="true"><x-ui.icon name="lock" size="16" /></span>
                            <input type="text" id="loginPassword" name="password"
                                   class="form-control cm-input usuario-password-input auth-has-leading auth-masked-password"
                                   placeholder="Ingresa tu contraseña"
                                   autocomplete="one-time-code" autocapitalize="none" autocorrect="off" spellcheck="false"
                                   readonly data-clean-auth-input data-caps-target="loginCapsHint" data-lpignore="true" data-1p-ignore data-bwignore data-form-type="other"
                                   required>
                            <button type="button" class="toggle-password-btn" data-auth-password-toggle="loginPassword"
                                    aria-label="Mostrar contraseña" aria-pressed="false">
                                <x-ui.icon name="eye" size="17" />
                            </button>
                        </div>
                        <div id="loginCapsHint" class="auth-capslock-hint" role="status">
                            <x-ui.icon name="triangle-alert" size="13" />
                            <span>Bloq Mayús activado</span>
                        </div>
                    </div>

                    <div class="auth-links-row justify-content-end mb-3">
                        <a href="{{ route('password.request', [], false) }}" class="fw-semibold" style="color: var(--cm-accent-ink);">
                            ¿Olvidaste tu contraseña?
                        </a>
                    </div>

                    <button type="submit" id="loginSubmitBtn" class="dz-btn dz-btn-default magic-shimmer-btn auth-submit-btn">
                        <span>Iniciar Sesión</span>
                        <x-ui.icon name="arrow-right" size="16" />
                    </button>
                </form>
            </div>

            <div class="auth-panel-footer auth-anim-form text-center pt-2 border-top" style="border-color: var(--cm-border) !important;">
                <footer class="auth-footer-note">
                    &copy; {{ date('Y') }} {{ $companyName }} · Sistema Comercial POS
                </footer>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const form = document.getElementById("loginForm");
            const errorDiv = document.getElementById("error-message");
            const loginCard = document.getElementById("loginCard");
            const submitBtn = document.getElementById("loginSubmitBtn");
            const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';

            function setLoading(loading) {
                if (!submitBtn) return;
                submitBtn.classList.toggle("is-loading", loading);
                submitBtn.disabled = loading;
                if (loading) {
                    submitBtn.innerHTML = '<span class="auth-spinner" aria-hidden="true"></span><span>Ingresando...</span>';
                } else {
                    submitBtn.innerHTML = originalBtnHtml;
                    window.DizanyIcons?.refresh(submitBtn);
                }
            }

            form.addEventListener("submit", function (e) {
                e.preventDefault();
                setLoading(true);

                const formData = new FormData(form);

                fetch("{{ route('login.ajax', [], false) }}", {
                    method: "POST",
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                    },
                    body: formData
                })
                .then(async res => {
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.success) {
                        window.location.href = data.redirect_to;
                    } else {
                        setLoading(false);
                        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                        showError(firstError || data.message || 'Credenciales incorrectas');
                    }
                })
                .catch(() => {
                    setLoading(false);
                    showError("Error de servidor o conexión");
                });
            });

            function showError(msg) {
                errorDiv.textContent = msg;
                errorDiv.style.display = "block";
                loginCard.classList.add("auth-shake");

                setTimeout(() => {
                    errorDiv.style.display = "none";
                    loginCard.classList.remove("auth-shake");
                }, 3200);
            }
        });
    </script>
</body>
</html>
