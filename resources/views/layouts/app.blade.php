<!DOCTYPE html>
<html lang="es" translate="no">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">
    <meta name="theme-color" content="#071a35">
    @php
        $brandConfig = \App\Models\Configuracion::query()->first();
        $shellBrandName = $brandConfig?->nombre_empresa ?: 'DIZANY';
        $sectionTitle = trim($__env->yieldContent('title'));
    @endphp
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $shellBrandName }}">
    <meta name="pwa-app-name" content="{{ $shellBrandName }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/pwa/icon-192.png') }}?v={{ filemtime(public_path('images/pwa/icon-192.png')) }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v={{ filemtime(public_path('manifest.webmanifest')) }}">
    <script>
        window.__dizanyInstallPrompt = null;
        window.addEventListener('beforeinstallprompt', event => {
            event.preventDefault();
            window.__dizanyInstallPrompt = event;
            window.dispatchEvent(new CustomEvent('dizany-install-ready'));
        });
    </script>
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/pwa/apple-touch-icon.png') }}?v={{ filemtime(public_path('images/pwa/apple-touch-icon.png')) }}">
    <link rel="stylesheet" href="{{ asset('css/pwa.css') }}?v={{ filemtime(public_path('css/pwa.css')) }}">
    <script src="{{ asset('js/pwa.js') }}?v={{ filemtime(public_path('js/pwa.js')) }}" defer></script>
    @php
        if ($sectionTitle === '' || strcasecmp($sectionTitle, 'Vista - Panel') === 0) {
            $sectionTitle = match (true) {
                request()->is('admin/dashboard') => 'Dashboard',
                request()->is('usuarios*') => 'Usuarios',
                request()->is('clientes*') => 'Clientes',
                request()->is('proveedores*') => 'Proveedores',
                request()->is('productos/create') => 'Nuevo producto',
                request()->is('productos/*/edit') => 'Editar producto',
                request()->is('productos*') => 'Productos',
                request()->is('ventas*') => 'Nueva venta',
                request()->is('movimientos*') => 'Movimientos',
                request()->is('gastos*') => 'Gastos',
                request()->is('reportes*') => 'Reportes',
                request()->is('inventario/resumen*') => 'Resumen de inventario',
                request()->is('inventario/lote*') => 'Ingreso de inventario',
                request()->is('inventario/lotes*') => 'Lotes registrados',
                request()->is('inventario/compras*') => 'Historial de compras',
                request()->is('configuracion/facturacion-electronica*') => 'Facturación electrónica',
                request()->is('configuracion/copias-seguridad*') => 'Copias de seguridad',
                request()->is('configuracion*') => 'Configuración general',
                request()->is('catalogo/configuracion*') => 'Configurar catálogo',
                request()->is('catalogo*') => 'Catálogo',
                default => 'Panel',
            };
        }

        $sectionTitle = trim((string) preg_replace('/^(?:DIZANY\s*\|\s*|Vista\s*-\s*)/i', '', $sectionTitle));
        $browserTitle = $shellBrandName.' | '.($sectionTitle !== '' ? $sectionTitle : 'Panel');
    @endphp
    <title>{{ $browserTitle }}</title>
    <link id="dizany-favicon" rel="icon" type="image/png" href="{{ asset('favicon.ico') }}">
    <script>
        (() => {
            const expectedTitle = @json($browserTitle);
            document.title = expectedTitle;

            const titleElement = document.querySelector('title');
            if (titleElement) {
                new MutationObserver(() => {
                    if (document.title !== expectedTitle) {
                        document.title = expectedTitle;
                    }
                }).observe(titleElement, { childList: true });
            }

            document.addEventListener('DOMContentLoaded', () => {
                const favicon = document.getElementById('dizany-favicon');
                if (!favicon) return;

                const companyLogo = [...document.images].find((image) => {
                    const identity = `${image.alt || ''} ${image.className || ''} ${image.src || ''}`;
                    return /(?:logo|dizany)/i.test(identity) && !/(?:producto|product)/i.test(identity);
                }) || document.querySelector('header img');

                const applyLogoAsFavicon = () => {
                    const source = companyLogo?.currentSrc || companyLogo?.src;
                    if (source) favicon.href = source;
                };

                if (companyLogo) {
                    companyLogo.complete
                        ? applyLogoAsFavicon()
                        : companyLogo.addEventListener('load', applyLogoAsFavicon, { once: true });
                }
            });
        })();
    </script>

    <script>
        (function () {
            const storageKey = 'dizany-theme';
            window.__dizanyThemeContext = {
                context: 'pos',
                storageKey: storageKey,
            };
            const savedTheme = localStorage.getItem(storageKey);
            const theme = savedTheme === 'dark' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-theme-context', 'pos');
        })();
    </script>

    <!-- Tipografía + Plugins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://code.jquery.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <!-- Design System & Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- ✅ Cada vista inyecta su script o complemento --}}
    @stack('styles')

    @php
        $systemTheme = array_merge(
            \App\Models\Configuracion::lightThemeDefaults(),
            $brandConfig?->light_theme ?? []
        );
        $themeBackground = static fn (string $section) => !empty($systemTheme[$section.'_gradient'])
            ? 'linear-gradient(135deg, '.$systemTheme[$section.'_from'].', '.$systemTheme[$section.'_to'].')'
            : $systemTheme[$section.'_from'];
        $themeText = static function (string $hex): string {
            $hex = ltrim($hex, '#');
            $r = hexdec(substr($hex, 0, 2)); $g = hexdec(substr($hex, 2, 2)); $b = hexdec(substr($hex, 4, 2));
            return (($r * 299 + $g * 587 + $b * 114) / 1000) > 155 ? '#10213b' : '#ffffff';
        };
    @endphp
    @if(!empty($systemTheme['enabled']))
        <style id="dizany-light-theme">
            :root[data-theme='light'] {
                --brand-accent: {{ $systemTheme['accent'] }};
                --brand-accent-text: {{ $themeText($systemTheme['accent']) }};
                --brand-header-bg: {{ $themeBackground('header') }};
                --brand-header-text: {{ $themeText($systemTheme['header_from']) }};
                --brand-sidebar-bg: {{ $themeBackground('sidebar') }};
                --brand-sidebar-text: {{ $themeText($systemTheme['sidebar_from']) }};
                --brand-footer-bg: {{ $themeBackground('footer') }};
                --brand-footer-text: {{ $themeText($systemTheme['footer_from']) }};
                --brand-table-bg: {{ $themeBackground('table') }};
                --brand-table-text: {{ $themeText($systemTheme['table_from']) }};
                --brand-modal-bg: {{ $themeBackground('modal') }};
                --brand-modal-text: {{ $themeText($systemTheme['modal_from']) }};
            }
        </style>
    @endif
    <script src="{{ asset('js/sound-preferences.js') }}?v={{ filemtime(public_path('js/sound-preferences.js')) }}"></script>
</head>

<body class="theme-shell {{ !empty($systemTheme['enabled']) ? 'custom-light-theme' : '' }}">

    {{-- HEADER --}}
    @include('components.header')

    {{-- SIDEBAR --}}
    @include('components.sidebar')

    {{-- contenido --}}
    <div id="layout-wrapper">

        <main id="content">
            @yield('content')
        </main>

        {{-- FOOTER --}}
        @include('components.footer')

    </div>

    <!-- Bootstrap (una sola vez) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert + jQuery -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (() => {
            if (typeof window.Swal === 'undefined') return;
            const originalFire = window.Swal.fire.bind(window.Swal);
            window.Swal.fire = function (arg1, arg2, arg3) {
                if (arg1 && typeof arg1 === 'object' && !Array.isArray(arg1)) {
                    const opts = { ...arg1 };
                    const isQuickNotice = opts.toast === undefined
                        && opts.showConfirmButton === false
                        && typeof opts.timer === 'number'
                        && opts.timer > 0
                        && !opts.input
                        && !opts.html;

                    if (isQuickNotice) {
                        opts.toast = true;
                        opts.backdrop = false;
                        opts.position = opts.position || 'top-end';
                        opts.timerProgressBar = opts.timerProgressBar ?? true;
                        opts.showCloseButton = opts.showCloseButton ?? true;
                    }
                    return originalFire(opts);
                }
                return originalFire(arg1, arg2, arg3);
            };
        })();
    </script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- JS HEADER ACTIONS (NUEVO SISTEMA) -->
    <script src="{{ asset('js/header-actions.js') }}?v={{ filemtime(public_path('js/header-actions.js')) }}"></script>

    <!-- Script: Toggle Sidebar -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnToggleSidebar = document.getElementById('btn-toggle-sidebar');
            if (!btnToggleSidebar) return;

            btnToggleSidebar.addEventListener('click', () => {
                const mobile = window.innerWidth <= 768;

                if (mobile) document.body.classList.toggle('sidebar-visible');
                else document.body.classList.toggle('sidebar-collapsed');
            });

            document.querySelectorAll('#sidebar a').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 768) document.body.classList.remove('sidebar-visible');
                });
            });

            document.addEventListener('click', (event) => {
                if (window.innerWidth > 768 || !document.body.classList.contains('sidebar-visible')) return;
                const sidebar = document.getElementById('sidebar');
                if (sidebar?.contains(event.target) || btnToggleSidebar.contains(event.target)) return;
                document.body.classList.remove('sidebar-visible');
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && document.body.classList.contains('sidebar-visible')) {
                    document.body.classList.remove('sidebar-visible');
                }
            });

            if (window.innerWidth > 768) document.body.classList.remove('sidebar-visible');
            window.addEventListener('resize', () => {
                if (window.innerWidth > 768) document.body.classList.remove('sidebar-visible');
            });
        });
    </script>

    <!-- Script: Submenús -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.submenu-toggle').forEach(btn => {
                btn.addEventListener('click', () => {
                    const submenu = btn.nextElementSibling;
                    const icon = btn.querySelector('.toggle-icon');
                    if (!submenu) return;

                    const willOpen = !submenu.classList.contains('show');

                    document.querySelectorAll('#sidebar .submenu-items.show').forEach(openSubmenu => {
                        if (openSubmenu === submenu) return;
                        openSubmenu.classList.remove('show');
                        const openButton = openSubmenu.previousElementSibling;
                        openButton?.querySelector('.toggle-icon')?.classList.remove('rotated');
                        openButton?.setAttribute('aria-expanded', 'false');
                    });

                    submenu.classList.toggle('show', willOpen);
                    if (icon) icon.classList.toggle('rotated', willOpen);
                    btn.setAttribute('aria-expanded', String(willOpen));
                });
            });

            document.querySelectorAll('.submenu-items.show').forEach(sub => {
                const button = sub.previousElementSibling;
                const icon = button?.querySelector('.toggle-icon');
                if (icon) icon.classList.add('rotated');
                button?.setAttribute('aria-expanded', 'true');
            });
        });
    </script>

    @if(session('success'))
    <script>
        Swal.fire({
            toast: true,
            backdrop: false,
            position: 'top-end',
            icon: 'success',
            title: '¡Éxito!',
            text: @json(session('success')),
            timer: 3000,
            timerProgressBar: true,
            showConfirmButton: false,
            showCloseButton: true
        });
    </script>
    @endif

    @if($errors->any())
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Error',
            html: `{!! implode('<br>', $errors->all()) !!}`,
        });
    </script>
    @endif

    {{-- Dependencias compartidas: se cargan antes de los scripts de cada vista. --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>

    {{-- ✅ Cada vista inyecta sus scripts --}}
    @stack('scripts')
    <script src="{{ asset('js/modern-controls.js') }}?v={{ filemtime(public_path('js/modern-controls.js')) }}"></script>

</body>
</html>
