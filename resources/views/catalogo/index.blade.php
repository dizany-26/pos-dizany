@extends('layouts.catalogo')

@section('title', (($catalogFeatures['seo'] ?? true) && !empty($config?->seo_title) && !isset($detalleProducto))
    ? $config->seo_title
    : (isset($detalleProducto)
        ? $detalleProducto->nombre . ' | ' . ($config->nombre_empresa ?? 'DIZANY')
        : ($config->nombre_empresa ?? 'DIZANY') . ' | Catálogo'))

@if(($catalogFeatures['seo'] ?? true) && (!empty($config?->seo_description) || !empty($config?->seo_keywords)))
    @push('meta')
        @if(!empty($config?->seo_description))
            <meta name="description" content="{{ $config->seo_description }}">
        @endif
        @if(!empty($config?->seo_keywords))
            <meta name="keywords" content="{{ $config->seo_keywords }}">
        @endif
    @endpush
@endif

@push('styles')
    <link href="{{ asset('css/catalago/catalago.css') }}?v={{ filemtime(public_path('css/catalago/catalago.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/catalago/producto-detalle.css') }}?v={{ filemtime(public_path('css/catalago/producto-detalle.css')) }}" rel="stylesheet">
    @if(($catalogFeatures['colors'] ?? true) && !empty($config?->color_principal))
        <style>:root { --catalog-accent: {{ $config->color_principal }}; }</style>
    @endif
@endpush

@section('content')
@php
    $empresa = $config->nombre_empresa ?? 'Tienda Online';
    $brandInitials = collect(preg_split('/\s+/u', trim((string) $empresa), -1, PREG_SPLIT_NO_EMPTY) ?: [])
        ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->take(2)
        ->implode('') ?: 'TI';
    $telefono = preg_replace('/\D+/', '', $config->telefono ?? '973451688');
    $telefono = strlen($telefono) === 9 ? '51' . $telefono : $telefono;
    $telefonoVisible = strlen($telefono) === 11 && str_starts_with($telefono, '51')
        ? '+51 ' . substr($telefono, 2, 3) . ' ' . substr($telefono, 5, 3) . ' ' . substr($telefono, 8, 3)
        : '+' . $telefono;
    $direccionTienda = $config->direccion ?? 'Pacaipampa, Piura';
    $mensaje = $config->mensaje_bienvenida ?? 'Todo lo que necesitas, cerca de ti y a precios que te encantarán.';
    $redesSociales = collect($config->redes_sociales ?? [])->filter();
    $catalogoHomeUrl = route('catalogo');
    $orderEndpointUrl = route('catalogo.pedidos.store');
    $whatsappCheckoutLabel = trim((string) ($config->texto_boton_whatsapp ?? '')) ?: 'Enviar pedido por WhatsApp';
@endphp

<header class="site-header">
    <div class="site-header-inner">
        <a class="brand" href="{{ $catalogoHomeUrl }}" aria-label="Ir al inicio">
            @if(!empty($config?->logo) && ($catalogFeatures['logo'] ?? true))
                <img src="{{ $config->logoUrl() }}" alt="Logo de {{ $empresa }}">
            @else
                <span class="brand-mark">{{ $brandInitials }}</span>
            @endif
            <span class="brand-copy">
                <strong>{{ $empresa }}</strong>
                <small>{{ $config->rubro ?? 'Tienda online' }}</small>
            </span>
        </a>

        <div class="header-store-details" aria-label="Información de la tienda">
            <span class="store-chip">
                <span class="store-chip-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 21s7-5.2 7-12a7 7 0 1 0-14 0c0 6.8 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></svg>
                </span>
                <span><small>Tienda física</small><strong>{{ $direccionTienda }}</strong></span>
            </span>
            <span class="store-chip store-chip-wa">
                <span class="store-chip-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.4L3 20.4l1.3-4.7a8.5 8.5 0 1 1 16.2-4Z"/><path d="M8.2 7.8c.2-.4.4-.4.7-.4h.4c.1 0 .3 0 .4.4l.8 1.9c.1.2.1.4 0 .6l-.6.8c-.2.2-.1.4 0 .6.7 1.2 1.7 2.1 2.9 2.7"/></svg>
                </span>
                <span><small>Atención WhatsApp</small><strong>{{ $telefonoVisible }}</strong></span>
            </span>
        </div>

        <nav class="header-actions" aria-label="Acciones del catálogo">
            <button type="button" class="catalog-theme-toggle" data-catalog-theme-toggle
                    aria-label="Cambiar a modo oscuro" aria-pressed="false" title="Cambiar a modo oscuro">
                <span class="catalog-theme-track" aria-hidden="true">
                    <svg class="catalog-theme-icon catalog-theme-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3.5"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                    <svg class="catalog-theme-icon catalog-theme-moon" viewBox="0 0 24 24"><path d="M20 15.2A8.4 8.4 0 0 1 8.8 4a8.5 8.5 0 1 0 11.2 11.2Z"/></svg>
                    <span class="catalog-theme-thumb"></span>
                </span>
            </button>
            @if($catalogFeatures['cart_orders'] ?? true)
                <button class="header-cart" type="button" data-open-cart aria-label="Abrir carrito">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h2l2.4 11.3a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L21 7H6m4 13h.01M18 20h.01"/></svg>
                    <span class="cart-label">Mi pedido</span>
                    <b data-cart-count>0</b>
                </button>
            @endif
        </nav>
    </div>
</header>

<main>
    @if(isset($detalleProducto))
        @include('catalogo.partials.producto-detalle')
    @else
    <nav class="catalog-category-bar" data-catalog-sidebar aria-label="Navegación del catálogo">
        <div class="catalog-category-bar-inner">
            <div class="catalog-toolbar-top">
                @if($categorias->isNotEmpty())
                    <div class="catalog-categories-dropdown" data-categories-dropdown>
                        <button type="button"
                                class="catalog-categories-trigger"
                                data-categories-trigger
                                aria-expanded="false"
                                aria-controls="catalogCategoriesMenu">
                            <svg class="catalog-categories-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3.5" y="3.5" width="7" height="7" rx="1.75"/>
                                <rect x="13.5" y="3.5" width="7" height="7" rx="1.75"/>
                                <rect x="3.5" y="13.5" width="7" height="7" rx="1.75"/>
                                <rect x="13.5" y="13.5" width="7" height="7" rx="1.75"/>
                            </svg>
                            <span class="catalog-categories-trigger-label" data-categories-trigger-label>Categorías</span>
                            <svg class="catalog-categories-chevron" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>

                        <div class="catalog-categories-panel"
                             id="catalogCategoriesMenu"
                             data-categories-panel
                             hidden
                             role="region"
                             aria-label="Todas las categorías">
                            <div class="catalog-categories-panel-head">
                                <div class="catalog-categories-panel-title">
                                    <strong>Explorar categorías</strong>
                                    <span>Selecciona un rubro para filtrar el catálogo</span>
                                </div>
                                <button type="button" class="catalog-categories-all-link active" data-category="all">
                                    Ver todos
                                </button>
                            </div>
                            <div class="catalog-categories-grid">
                                @foreach($categorias as $categoria)
                                    <button type="button"
                                            class="catalog-categories-item"
                                            data-category="{{ $categoria->id }}"
                                            data-category-label="{{ $categoria->nombre }}">
                                        <span class="catalog-categories-dot" aria-hidden="true"></span>
                                        <span class="catalog-categories-name">{{ $categoria->nombre }}</span>
                                        <svg class="catalog-categories-check" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M20 6 9 17l-5-5"/>
                                        </svg>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <label class="header-search catalog-search" for="searchInput">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21 21-4.35-4.35m2.35-5.15A7.5 7.5 0 1 1 4 11.5a7.5 7.5 0 0 1 15 0Z"/></svg>
                    <input id="searchInput" type="search" placeholder="Buscar productos, marcas o categorías..." autocomplete="off">
                    <button type="button" class="catalog-search-clear" data-clear-search hidden aria-label="Limpiar búsqueda" title="Limpiar búsqueda">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </label>
            </div>
        </div>
    </nav>

    @if(($slides ?? collect())->isNotEmpty())
        <section class="catalog-carousel" data-catalog-carousel role="region"
                 aria-roledescription="carrusel" aria-label="Promociones destacadas" tabindex="0">
            <div class="catalog-carousel-viewport" data-carousel-viewport>
                <div class="catalog-carousel-track" data-carousel-track>
                    @foreach($slides as $slide)
                        <article role="group" aria-roledescription="diapositiva"
                                 aria-label="{{ $loop->iteration }} de {{ $slides->count() }}"
                                 aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                                 style="--slide-image:url('{{ $config->carruselUrl($slide['imagen']) }}')">
                            @if(!empty($slide['enlace']))<a href="{{ $slide['enlace'] }}" class="catalog-carousel-link" @if(!$loop->first) tabindex="-1" @endif>@endif
                            <img src="{{ $config->carruselUrl($slide['imagen']) }}" alt="Promoción {{ $loop->iteration }}"
                                 draggable="false" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" fetchpriority="{{ $loop->first ? 'high' : 'low' }}">
                            @if(!empty($slide['enlace']))</a>@endif
                        </article>
                    @endforeach
                </div>
            </div>
            @if($slides->count() > 1)
                <div class="catalog-carousel-dots" data-carousel-dots aria-label="Elegir promoción">
                    @foreach($slides as $slide)
                        <button type="button" data-carousel-dot="{{ $loop->index }}"
                                aria-label="Mostrar promoción {{ $loop->iteration }}"
                                @if($loop->first) class="active" aria-current="true" @endif></button>
                    @endforeach
                </div>
                <div class="catalog-carousel-progress" aria-hidden="true"><span data-carousel-progress></span></div>
                <span class="catalog-carousel-status" data-carousel-status aria-live="polite">Promoción 1 de {{ $slides->count() }}</span>
            @endif
        </section>
    @endif

    <section class="catalog-shell" id="productos">
        <div class="catalog-content">
            <div class="section-heading">
                <div class="section-heading-copy">
                    <span class="section-kicker">Catálogo de {{ $empresa }}</span>
                    <h1>Productos disponibles</h1>
                    <p class="section-subtitle">{{ $mensaje }}</p>
                </div>
            </div>

            <div class="product-grid" id="productContainer">
                @forelse($productos as $producto)
                    @php
                        $stock = (int) ($producto->stock_total ?? 0);
                        $imagenesCatalogo = collect([$producto->imagen])
                            ->filter()
                            ->merge($producto->imagenesCatalogo->pluck('imagen'))
                            ->take(3)
                            ->map(fn ($imagen) => $producto->imagenUrl($imagen))
                            ->filter()
                            ->values();
                        $presentaciones = collect([
                            ['key' => 'unidad', 'name' => 'Unidad', 'factor' => 1, 'price' => (float) $producto->precio_venta],
                            ['key' => 'paquete', 'name' => 'Paquete', 'factor' => (int) $producto->unidades_por_paquete, 'price' => (float) $producto->precio_paquete],
                            ['key' => 'caja', 'name' => 'Caja', 'factor' => $producto->paquetes_por_caja
                                ? (int) $producto->unidades_por_paquete * (int) $producto->paquetes_por_caja
                                : (int) $producto->unidades_por_caja, 'price' => (float) $producto->precio_caja],
                        ])->filter(fn ($item) => $item['factor'] > 0 && $item['price'] > 0)->values();
                        $principal = $presentaciones->first();
                        $precioPrincipalFinal = $principal
                            ? round($principal['price'] * (1 + ((float) $igv / 100)), 2)
                            : null;
                        $detalleUrl = route('catalogo.producto', $producto);
                    @endphp
                    <article class="product-card {{ $imagenesCatalogo->count() > 1 ? 'has-hover-image' : '' }}"
                        data-product
                        data-name="{{ Illuminate\Support\Str::lower(implode(' ', array_filter([
                            $producto->nombre,
                            $producto->categoria->nombre ?? '',
                            $producto->marca->nombre ?? '',
                        ]))) }}"
                        data-category="{{ $producto->categoria_id }}"
                        data-id="{{ $producto->id }}"
                        data-stock="{{ $stock }}"
                        data-description="{{ $producto->descripcion ?: 'Disponible en nuestra tienda.' }}"
                        data-category-name="{{ $producto->categoria->nombre ?? 'Producto' }}"
                        data-images='@json($imagenesCatalogo)'
                        aria-disabled="{{ $stock <= 0 ? 'true' : 'false' }}">

                        <div class="product-visual">
                            @if($producto->imagen)
                                <img class="product-img-primary" src="{{ $producto->imagenUrl() }}" alt="{{ $producto->nombre }}" loading="lazy" decoding="async">
                                @if($imagenesCatalogo->count() > 1)
                                    <img class="product-img-hover" src="{{ $imagenesCatalogo->get(1) }}" alt="" loading="lazy" decoding="async" aria-hidden="true">
                                @endif
                            @else
                                <span class="image-placeholder">{{ mb_strtoupper(mb_substr($producto->nombre, 0, 1)) ?: 'D' }}</span>
                            @endif

                            @if($stock > 0)
                                <span class="stock-pill"><i aria-hidden="true"></i> Disponible</span>
                            @else
                                <span class="stock-pill sold-out">Agotado</span>
                            @endif
                        </div>

                        <div class="product-info">
                            <div class="product-meta-row">
                                <span class="product-category">{{ $producto->categoria->nombre ?? 'Producto' }}</span>
                                @if($producto->marca)
                                    <span class="product-brand">{{ $producto->marca->nombre }}</span>
                                @endif
                            </div>

                            <h3>
                                <a href="{{ $detalleUrl }}" class="product-title-link">{{ $producto->nombre }}</a>
                            </h3>

                            @if($presentaciones->isNotEmpty())
                                <div class="product-presentations" aria-label="Presentaciones disponibles">
                                    @foreach($presentaciones as $presentacion)
                                        <span>
                                            {{ $presentacion['name'] }}
                                            <b>{{ $presentacion['factor'] }} un.</b>
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if($principal)
                                <div class="product-buy">
                                    <div class="price-wrap">
                                        <small>Desde</small>
                                        <div class="price-line">
                                            <strong>S/ {{ number_format($precioPrincipalFinal, 2) }}</strong>
                                            @if($igv > 0)<span class="tax-included">Incl. IGV</span>@endif
                                        </div>
                                    </div>
                                    <div class="product-actions">
                                        <a href="{{ $detalleUrl }}" class="options-button">
                                            Detalles
                                        </a>
                                        @if($catalogFeatures['cart_orders'] ?? true)
                                            <button type="button" class="add-button" {{ $stock <= 0 ? 'disabled' : '' }}
                                                data-add-product
                                                data-id="{{ $producto->id }}"
                                                data-name="{{ $producto->nombre }}"
                                                data-detail-url="{{ $detalleUrl }}"
                                                data-image="{{ $producto->imagenUrl() ?? '' }}"
                                                data-stock="{{ $stock }}"
                                                data-presentations='@json($presentaciones)'>
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                                <b>{{ $stock > 0 ? 'Agregar' : 'Agotado' }}</b>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="unavailable-price">Precio por consultar</div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="empty-products">
                        <span class="empty-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                        </span>
                        <h3>Aún no hay productos publicados</h3>
                        <p>Esta tienda está preparando su catálogo. Vuelve pronto.</p>
                    </div>
                @endforelse
            </div>

            <div class="no-results" id="noResults" hidden>
                <span class="empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7.5"/><path d="m21 21-4.35-4.35"/></svg>
                </span>
                <h3>No encontramos coincidencias</h3>
                <p>Prueba con otra palabra clave o limpia los filtros activos.</p>
                <button type="button" class="clear-filters-btn" data-clear-filters>Mostrar todos los productos</button>
            </div>
        </div>
    </section>
    @endif
</main>

<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="site-footer-brand">
            <strong>{{ $empresa }}</strong>
            <span>{{ $direccionTienda }} · {{ $telefonoVisible }}</span>
        </div>

        @if(($catalogFeatures['social_links'] ?? true) && $redesSociales->isNotEmpty())
            <nav class="catalog-social-links" aria-label="Redes sociales de {{ $empresa }}">
                @if($redesSociales->get('facebook'))
                    <a class="social-facebook" href="{{ $redesSociales->get('facebook') }}" target="_blank" rel="noopener noreferrer nofollow" aria-label="Facebook" title="Facebook">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 22v-9h3l.5-3h-3.5V8.1c0-.9.3-1.6 1.8-1.6H17V3.8c-.3 0-1.5-.1-2.8-.1-2.8 0-4.7 1.7-4.7 4.8V10H6.4v3h3.1v9h4Z"/></svg>
                    </a>
                @endif
                @if($redesSociales->get('instagram'))
                    <a class="social-instagram" href="{{ $redesSociales->get('instagram') }}" target="_blank" rel="noopener noreferrer nofollow" aria-label="Instagram" title="Instagram">
                        <svg class="social-outline" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.7" r="1" class="social-dot"/></svg>
                    </a>
                @endif
                @if($redesSociales->get('tiktok'))
                    <a class="social-tiktok" href="{{ $redesSociales->get('tiktok') }}" target="_blank" rel="noopener noreferrer nofollow" aria-label="TikTok" title="TikTok">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3c.4 2.3 1.8 3.7 4 4v4a9 9 0 0 1-4-1v6.2a6.2 6.2 0 1 1-5.4-6.1v4a2.3 2.3 0 1 0 1.4 2.1V3h4Z"/></svg>
                    </a>
                @endif
                @if($redesSociales->get('youtube'))
                    <a class="social-youtube" href="{{ $redesSociales->get('youtube') }}" target="_blank" rel="noopener noreferrer nofollow" aria-label="YouTube" title="YouTube">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12s0-4.1-.5-6c-.3-1.1-1.2-2-2.3-2.3C17.2 3.2 12 3.2 12 3.2s-5.2 0-7.2.5A3.3 3.3 0 0 0 2.5 6C2 7.9 2 12 2 12s0 4.1.5 6c.3 1.1 1.2 2 2.3 2.3 2 .5 7.2.5 7.2.5s5.2 0 7.2-.5a3.3 3.3 0 0 0 2.3-2.3c.5-1.9.5-6 .5-6Z"/><path d="m10 15.5 5-3.5-5-3.5v7Z" class="social-play"/></svg>
                    </a>
                @endif
                @if($redesSociales->get('x'))
                    <a class="social-x" href="{{ $redesSociales->get('x') }}" target="_blank" rel="noopener noreferrer nofollow" aria-label="X" title="X">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.2 2H22l-8.3 9.5L23.5 22h-7.7l-6-7.8L3 22H-.8l8.9-10.2L-1.3 2h7.9l5.4 7.1L18.2 2Zm-1.3 18h2.1L5.5 3.9H3.2L16.9 20Z"/></svg>
                    </a>
                @endif
            </nav>
        @endif

        <p class="site-footer-copy">© {{ date('Y') }} {{ $empresa }}. Todos los derechos reservados.</p>
    </div>
</footer>

<button type="button" class="catalog-scroll-top" data-scroll-top
        aria-label="Volver al inicio del catálogo" title="Volver al inicio">
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="m6 14 6-6 6 6"/>
    </svg>
</button>

@if(($catalogFeatures['whatsapp_button'] ?? true) && !empty($config->telefono))
    <a class="catalog-whatsapp-float"
       href="https://wa.me/{{ $telefono }}"
       target="_blank" rel="noopener"
       aria-label="Contactar por WhatsApp"
       title="Contactar por WhatsApp">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.4L3 20.4l1.3-4.7a8.5 8.5 0 1 1 16.2-4Z"/>
            <path d="M8.2 7.8c.2-.4.4-.4.7-.4h.4c.1 0 .3 0 .4.4l.8 1.9c.1.2.1.4 0 .6l-.6.8c-.2.2-.1.4 0 .6.7 1.2 1.7 2.1 2.9 2.7 1 .5 1.3.5 1.6.1l.8-1c.2-.3.4-.3.7-.2l2 .9c.3.1.4.3.4.5 0 .3-.2 1.7-1.2 2.4-.9.7-2.1.9-3.5.5-1.5-.4-3.4-1.3-5.3-3.1-1.5-1.4-2.6-3.2-2.9-4.5-.3-1.2 0-2.2.6-2.8Z"/>
        </svg>
    </a>
@endif

@if($catalogFeatures['cart_orders'] ?? true)
<div class="cart-overlay" data-cart-overlay></div>
<aside class="cart-drawer" data-cart-drawer aria-hidden="true" aria-label="Carrito de pedido">
    <div class="cart-head">
        <div>
            <span>Tu selección</span>
            <h2>Mi pedido <b data-cart-count>0</b></h2>
        </div>
        <button type="button" data-close-cart aria-label="Cerrar carrito">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="cart-items" data-cart-items></div>
    <div class="cart-empty" data-cart-empty>
        <span class="cart-empty-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        </span>
        <h3>Tu carrito está vacío</h3>
        <p>Agrega productos del catálogo para preparar tu pedido.</p>
        <button type="button" data-close-cart>Explorar productos</button>
    </div>
    <div class="cart-summary" data-cart-summary hidden>
        <details class="customer-details">
            <summary>
                <span class="customer-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.5-4 3.1-6.2 7-6.2s6.5 2.2 7 6.2"/></svg>
                </span>
                <span><b>Datos del pedido</b><small>Cliente y forma de entrega</small></span>
                <svg class="customer-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="customer-fields">
                <label>Nombre completo<input type="text" data-customer-name placeholder="Tu nombre" autocomplete="name"></label>
                <label>Teléfono<input type="tel" data-customer-phone placeholder="Ej. 958 196 510" autocomplete="tel"></label>
                <fieldset class="delivery-options">
                    <legend>Forma de entrega</legend>
                    <label>
                        <input type="radio" name="delivery_type" value="domicilio" data-delivery-type checked>
                        <span><b>Entrega a domicilio</b><small>Enviaremos el pedido a tu dirección</small></span>
                    </label>
                    <label>
                        <input type="radio" name="delivery_type" value="tienda" data-delivery-type>
                        <span><b>Recoger en tienda</b><small>Recoge el pedido en nuestro local</small></span>
                    </label>
                </fieldset>
                <label data-address-field>Dirección o referencia<textarea data-customer-address rows="2" placeholder="Indica dónde entregar el pedido"></textarea></label>
                <p class="form-error" data-form-error hidden>Completa los datos requeridos para continuar.</p>
            </div>
        </details>
        <div class="cart-summary-row"><span>Productos</span><b data-cart-units>0</b></div>
        <div class="cart-total">
            <span>Total estimado @if($igv > 0)<small class="tax-included">Incl. IGV</small>@endif</span>
            <strong>S/ <span data-cart-total>0.00</span></strong>
        </div>
        <button type="button" class="whatsapp-checkout" data-send-order>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.4L3 20.4l1.3-4.7a8.5 8.5 0 1 1 16.2-4Z"/><path d="M8.2 7.8c.2-.4.4-.4.7-.4h.4c.1 0 .3 0 .4.4l.8 1.9c.1.2.1.4 0 .6l-.6.8c-.2.2-.1.4 0 .6.7 1.2 1.7 2.1 2.9 2.7.2.1.4.1.6-.1l.8-1c.2-.2.4-.2.6-.1l2 .9c.2.1.4.2.4.4 0 .2-.1 1.3-.7 1.8-.5.5-1.3.8-2.1.7-1.1-.2-2.5-.7-4.2-2.2-2-1.8-3.3-4.1-3.4-4.3-.1-.2-.8-1.1-.8-2.1 0-1 .5-1.5.7-1.8Z"/></svg>
            {{ $whatsappCheckoutLabel }}
        </button>
        <small>Confirmaremos disponibilidad y entrega por WhatsApp.</small>
    </div>
</aside>
@endif

<div class="product-modal" data-product-modal hidden>
    <div class="product-modal-backdrop" data-close-product></div>
    <section class="product-modal-card" role="dialog" aria-modal="true" aria-labelledby="modalProductName">
        <button type="button" class="modal-close" data-close-product aria-label="Cerrar">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
        <div class="modal-product-gallery">
            <div class="modal-product-image" data-modal-image></div>
            <div class="modal-product-thumbnails" data-modal-thumbnails hidden></div>
        </div>
        <div class="modal-product-copy">
            <div class="modal-product-meta">
                <span class="modal-field-title">Categoría</span>
                <strong data-modal-category></strong>
            </div>
            <h2 id="modalProductName" data-modal-name></h2>
            <div class="modal-product-description">
                <span class="modal-field-title">Descripción</span>
                <p data-modal-description></p>
            </div>
            <label class="modal-presentation">Presentación<select data-modal-presentation></select></label>
            <div class="modal-price">
                S/ <strong data-modal-price>0.00</strong>
                @if($igv > 0)<span class="tax-included">Incl. IGV</span>@endif
            </div>
            <div class="modal-actions">
                <div class="quantity-picker">
                    <button type="button" data-modal-minus aria-label="Disminuir cantidad">−</button>
                    <b data-modal-quantity>1</b>
                    <button type="button" data-modal-plus aria-label="Aumentar cantidad">+</button>
                </div>
                @if($catalogFeatures['cart_orders'] ?? true)
                    <button type="button" class="modal-add" data-modal-add>Añadir al carrito</button>
                @endif
            </div>
        </div>
    </section>
</div>

<div id="catalogData" data-phone="{{ $telefono }}" data-business="{{ $empresa }}" data-igv="{{ (float) $igv }}" data-order-url="{{ $orderEndpointUrl }}"></div>
@endsection

@push('scripts')
    <script src="{{ asset('js/catalogo.js') }}?v={{ filemtime(public_path('js/catalogo.js')) }}" charset="UTF-8" defer></script>
@endpush
