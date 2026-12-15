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
    <title>Recuperar contraseña | {{ $recBrandName }}</title>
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
            <section class="auth-visual-panel magic-dot-grid" aria-label="Recuperación protegida de acceso">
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
                        <li class="is-active">
                            <span class="auth-step-badge">1</span>
                            <div>
                                <strong>Solicita el enlace</strong>
                                <small>Usa el correo de tu cuenta</small>
                            </div>
                        </li>
                        <li>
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
                        <span><x-ui.icon name="lock" size="13" /> Tus datos nunca se comparten por correo.</span>
                    </div>
                </div>
            </section>

            {{-- Panel derecho: Formulario --}}
            <section class="auth-form-panel" aria-label="Solicitar enlace de recuperación">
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
                        <div class="recovery-icon"><x-ui.icon name="key-round" size="20" /></div>
                        <div>
                            <span class="auth-area-kicker">RECUPERA TU ACCESO</span>
                            <h1 class="auth-context-title">Recupera tu acceso</h1>
                            <p class="auth-context-subtitle mb-0">
                                Escribe tu correo registrado y te enviaremos un enlace privado de restablecimiento.
                            </p>
                        </div>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success recovery-alert auth-anim-form">
                            <x-ui.icon name="check-circle-2" size="16" class="me-1" />{{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger recovery-alert auth-anim-form">
                            <x-ui.icon name="triangle-alert" size="16" class="me-1" />{{ $errors->first('email') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.email', [], false) }}" class="recovery-form auth-anim-form" autocomplete="off" data-form-type="other" data-auth-loading-form>
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                            <div class="auth-input-wrap">
                                <span class="auth-input-icon" aria-hidden="true"><x-ui.icon name="mail" size="16" /></span>
                                <input type="email" name="email" id="email" class="form-control cm-input auth-has-leading"
                                       value="{{ old('email') }}" placeholder="nombre@correo.com" required autofocus
                                       autocomplete="off" data-lpignore="true" data-1p-ignore>
                            </div>
                        </div>

                        <div class="recovery-info-banner mb-3">
                            <x-ui.icon name="info" size="15" />
                            <span>Recibirás un enlace que estará disponible por tiempo limitado.</span>
                        </div>

                        <button type="submit" class="dz-btn dz-btn-default magic-shimmer-btn auth-submit-btn" data-loading-text="Enviando enlace...">
                            <span>Enviar enlace seguro</span>
                            <x-ui.icon name="arrow-right" size="16" />
                        </button>
                    </form>
                </div>

                <div class="auth-panel-footer auth-anim-form">
                    <div class="auth-secondary-bar">
                        <x-ui.icon name="life-buoy" size="13" />
                        <span>Si necesitas ayuda, comunícate con el administrador de {{ $recBrandName }}.</span>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
