@php
    $recLogoUrl = $config?->logoUrl();
    $recBrandName = $config?->nombre_empresa ?: 'Dizany';
    $recFaviconUrl = $recLogoUrl ?: (asset('favicon.ico') . '?v=' . filemtime(public_path('favicon.ico')));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#071a35">
    <title>Nueva contraseña | {{ $recBrandName }}</title>
    <link rel="icon" href="{{ $recFaviconUrl }}" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('partials.dizany-theme-init')
    @vite(['resources/css/commercial-portal.css', 'resources/js/commercial-portal.js'])
    <link href="{{ asset('css/auth-recovery.css') }}?v={{ filemtime(public_path('css/auth-recovery.css')) }}" rel="stylesheet">
</head>
<body class="cm-body auth-split-body auth-recovery-split">
    <div class="auth-stage">
        <main class="auth-split-shell">
            {{-- Panel izquierdo: Guía de recuperación --}}
            <section class="auth-visual-panel magic-dot-grid" aria-label="Restablecimiento seguro de contraseña">
                <div class="auth-mobile-topbar d-flex d-lg-none auth-anim-left">
                    <a href="{{ route('login', [], false) }}" class="auth-mobile-pill">
                        <x-ui.icon name="arrow-left" size="14" />
                        <span>Volver al ingreso</span>
                    </a>
                    <button type="button" class="auth-mobile-pill" data-theme-toggle aria-label="Cambiar tema">
                        <span class="auth-theme-sun" aria-hidden="true"><x-ui.icon name="sun" size="14" /></span>
                        <span class="auth-theme-moon" aria-hidden="true"><x-ui.icon name="moon" size="14" /></span>
                        <span data-theme-label>Oscuro</span>
                    </button>
                </div>

                <div class="auth-visual-top auth-anim-left">
                    <a href="{{ route('login', [], false) }}" class="auth-visual-brand">
                        @if($recLogoUrl)
                            <img src="{{ $recLogoUrl }}" alt="Logo de {{ $recBrandName }}">
                        @else
                            <div class="recovery-brand-initials" aria-hidden="true">{{ $config?->initials() ?? 'EM' }}</div>
                        @endif
                        <span class="auth-visual-brand-copy">
                            <strong>{{ $recBrandName }}</strong>
                            <small>{{ $config?->lema ?: 'Acceso seguro' }}</small>
                        </span>
                    </a>
                </div>

                <div class="auth-visual-center">
                    <span class="auth-visual-kicker auth-anim-left">
                        <span class="auth-editorial-dot" aria-hidden="true"></span>
                        RECUPERACIÓN PROTEGIDA
                    </span>
                    <h2 class="auth-visual-title auth-anim-left">
                        Volver a tu cuenta es <em>simple y seguro.</em>
                    </h2>
                    <p class="auth-visual-desc auth-anim-left">
                        Te acompañamos paso a paso para proteger tu información y recuperar el acceso.
                    </p>
                </div>

                <div class="auth-visual-bottom auth-anim-left">
                    <ol class="auth-recovery-steps">
                        <li class="is-done">
                            <span class="auth-step-badge"><x-ui.icon name="check" size="13" /></span>
                            <div>
                                <strong>Solicita el enlace</strong>
                                <small>Usa el correo de tu cuenta</small>
                            </div>
                        </li>
                        <li class="is-active">
                            <span class="auth-step-badge">2</span>
                            <div>
                                <strong>Crea una contraseña</strong>
                                <small>Elige una clave segura</small>
                            </div>
                        </li>
                        <li>
                            <span class="auth-step-badge"><x-ui.icon name="check" size="13" /></span>
                            <div>
                                <strong>Acceso recuperado</strong>
                                <small>Vuelve a iniciar sesión</small>
                            </div>
                        </li>
                    </ol>

                    <div class="auth-visual-foot">
                        <span><x-ui.icon name="lock" size="13" /> Tu nueva contraseña se almacena cifrada.</span>
                    </div>
                </div>
            </section>

            {{-- Panel derecho: Formulario --}}
            <section class="auth-form-panel" aria-label="Crear nueva contraseña">
                <div class="auth-topbar d-none d-lg-flex auth-anim-form">
                    <a href="{{ route('login', [], false) }}" class="auth-topbar-btn auth-back-link">
                        <x-ui.icon name="arrow-left" size="14" />
                        <span>Volver al ingreso</span>
                    </a>

                    <div class="auth-topbar-actions">
                        <span class="auth-secure-note d-none d-sm-inline-flex">
                            <x-ui.icon name="lock" size="13" /> Proceso seguro
                        </span>
                        <button type="button" class="auth-topbar-btn auth-theme-toggle" data-theme-toggle aria-label="Cambiar tema" title="Cambiar tema">
                            <span class="auth-theme-sun" aria-hidden="true"><x-ui.icon name="sun" size="14" /></span>
                            <span class="auth-theme-moon" aria-hidden="true"><x-ui.icon name="moon" size="14" /></span>
                            <span data-theme-label>Oscuro</span>
                        </button>
                    </div>
                </div>

                <div class="auth-form-card">
                    <div class="auth-context-header auth-anim-form">
                        <div class="recovery-icon"><x-ui.icon name="shield-check" size="20" /></div>
                        <div>
                            <span class="auth-area-kicker">NUEVA CONTRASEÑA</span>
                            <h1 class="auth-context-title">Crea una nueva contraseña</h1>
                            <p class="auth-context-subtitle mb-0">
                                Elige una clave segura y diferente a las que utilizas en otros servicios.
                            </p>
                        </div>
                    </div>

                    @if($errors->any())
                        <div class="alert alert-danger recovery-alert auth-anim-form">
                            <x-ui.icon name="triangle-alert" size="16" class="me-1" />{{ $errors->first('email') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.update', [], false) }}" id="resetPasswordForm" class="recovery-form auth-anim-form" autocomplete="off" data-form-type="other">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <input type="hidden" name="password" id="resetPasswordPayload">
                        <input type="hidden" name="password_confirmation" id="resetPasswordConfirmationPayload">

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Cuenta</label>
                            <div class="auth-input-wrap">
                                <span class="auth-input-icon" aria-hidden="true"><x-ui.icon name="mail" size="16" /></span>
                                <input type="email" id="email" name="email" class="form-control cm-input auth-has-leading"
                                       value="{{ $email ?? old('email') }}" required readonly autocomplete="off">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="resetPasswordVisible" class="form-label small fw-semibold">Nueva contraseña</label>
                            <div class="usuario-password-group auth-input-wrap">
                                <span class="auth-input-icon" aria-hidden="true"><x-ui.icon name="lock" size="16" /></span>
                                <input type="text" id="resetPasswordVisible"
                                       class="form-control cm-input usuario-password-input recovery-sensitive-input auth-has-leading" minlength="8" required
                                       autocomplete="one-time-code" spellcheck="false" autocapitalize="none"
                                       data-lpignore="true" data-1p-ignore data-bwignore>
                                <button type="button" class="toggle-password-btn" data-password-target="resetPasswordVisible" aria-label="Mostrar contraseña" aria-pressed="false">
                                    <x-ui.icon name="eye" size="17" />
                                </button>
                            </div>
                            <div class="password-strength-meter" aria-live="polite">
                                <div class="password-strength-track">
                                    <div class="password-strength-fill" id="passwordStrengthFill"></div>
                                </div>
                                <div class="password-strength-label">
                                    <span>Seguridad de clave</span>
                                    <span id="passwordStrengthText">Sin ingresar</span>
                                </div>
                            </div>
                            <div class="password-security-help">
                                <x-ui.icon name="lock" size="14" class="me-1" />
                                Mínimo 8 caracteres, con mayúscula, minúscula, número y símbolo.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="resetPasswordConfirmationVisible" class="form-label small fw-semibold">Confirmar contraseña</label>
                            <div class="usuario-password-group auth-input-wrap">
                                <span class="auth-input-icon" aria-hidden="true"><x-ui.icon name="lock" size="16" /></span>
                                <input type="text" id="resetPasswordConfirmationVisible"
                                       class="form-control cm-input usuario-password-input recovery-sensitive-input auth-has-leading" minlength="8" required
                                       autocomplete="one-time-code" spellcheck="false" autocapitalize="none"
                                       data-lpignore="true" data-1p-ignore data-bwignore>
                                <button type="button" class="toggle-password-btn" data-password-target="resetPasswordConfirmationVisible" aria-label="Mostrar contraseña" aria-pressed="false">
                                    <x-ui.icon name="eye" size="17" />
                                </button>
                            </div>
                            <div id="passwordMatchHint" class="small mt-1 fw-semibold" style="min-height: 18px;"></div>
                        </div>

                        <button type="submit" id="resetSubmitBtn" class="dz-btn dz-btn-default magic-shimmer-btn auth-submit-btn">
                            <span>Guardar nueva contraseña</span>
                            <x-ui.icon name="arrow-right" size="16" />
                        </button>
                    </form>
                </div>

                <div class="auth-panel-footer auth-anim-form">
                    <div class="auth-secondary-bar">
                        <x-ui.icon name="shield-check" size="13" />
                        <span>Si necesitas ayuda, comunícate con el administrador de {{ $recBrandName }}.</span>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script>
        document.querySelectorAll('[data-password-target]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.passwordTarget);
                const show = !input.classList.contains('is-visible');
                input.classList.toggle('is-visible', show);
                button.setAttribute('aria-pressed', String(show));
                button.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
                button.innerHTML = `<i data-lucide="${show ? 'eye-off' : 'eye'}" width="17" height="17" stroke-width="1.85" class="dz-icon" aria-hidden="true"></i>`;
                window.DizanyIcons?.refresh(button);
            });
        });

        const passInput = document.getElementById('resetPasswordVisible');
        const confirmInput = document.getElementById('resetPasswordConfirmationVisible');
        const strengthFill = document.getElementById('passwordStrengthFill');
        const strengthText = document.getElementById('passwordStrengthText');
        const matchHint = document.getElementById('passwordMatchHint');

        function updatePasswordStrength() {
            const val = passInput.value || '';
            let score = 0;
            if (val.length >= 8) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[a-z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            const levels = [
                { pct: '0%', color: '#ef4444', text: 'Sin ingresar' },
                { pct: '25%', color: '#ef4444', text: 'Muy débil' },
                { pct: '50%', color: '#f59e0b', text: 'Regular' },
                { pct: '75%', color: '#3b82f6', text: 'Buena' },
                { pct: '100%', color: '#10b981', text: 'Segura' },
            ];
            const idx = val.length === 0 ? 0 : Math.min(4, Math.max(1, score - 1));
            strengthFill.style.width = levels[idx].pct;
            strengthFill.style.backgroundColor = levels[idx].color;
            strengthText.textContent = levels[idx].text;
            strengthText.style.color = val.length === 0 ? '' : levels[idx].color;
        }

        function updatePasswordMatch() {
            const p1 = passInput.value;
            const p2 = confirmInput.value;
            if (!p2) {
                matchHint.textContent = '';
                return;
            }
            if (p1 === p2) {
                matchHint.textContent = 'Las contraseñas coinciden';
                matchHint.style.color = '#10b981';
            } else {
                matchHint.textContent = 'Las contraseñas aún no coinciden';
                matchHint.style.color = '#ef4444';
            }
        }

        passInput.addEventListener('input', () => {
            updatePasswordStrength();
            updatePasswordMatch();
        });
        confirmInput.addEventListener('input', updatePasswordMatch);

        document.getElementById('resetPasswordForm').addEventListener('submit', () => {
            document.getElementById('resetPasswordPayload').value = passInput.value;
            document.getElementById('resetPasswordConfirmationPayload').value = confirmInput.value;
            const btn = document.getElementById('resetSubmitBtn');
            if (btn && !btn.classList.contains('is-loading')) {
                btn.classList.add('is-loading');
                btn.innerHTML = '<span class="auth-spinner" aria-hidden="true"></span><span>Guardando...</span>';
            }
        });
    </script>
</body>
</html>
