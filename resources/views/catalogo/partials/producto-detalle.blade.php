@php
    $catalogoHomeUrl = route('catalogo');
    $stock = (int) ($detalleProducto->stock_total ?? 0);
    $imagenes = collect([$detalleProducto->imagen])
        ->filter()
        ->merge($detalleProducto->imagenesCatalogo->pluck('imagen'))
        ->unique()
        ->take(3)
        ->map(fn ($imagen) => $detalleProducto->imagenUrl($imagen))
        ->filter()
        ->values();
    $presentaciones = collect([
        ['key' => 'unidad', 'name' => 'Unidad', 'factor' => 1, 'price' => (float) $detalleProducto->precio_venta],
        ['key' => 'paquete', 'name' => 'Paquete', 'factor' => (int) $detalleProducto->unidades_por_paquete, 'price' => (float) $detalleProducto->precio_paquete],
        ['key' => 'caja', 'name' => 'Caja', 'factor' => $detalleProducto->paquetes_por_caja
            ? (int) $detalleProducto->unidades_por_paquete * (int) $detalleProducto->paquetes_por_caja
            : (int) $detalleProducto->unidades_por_caja, 'price' => (float) $detalleProducto->precio_caja],
    ])->filter(fn ($item) => $item['factor'] > 0 && $item['price'] > 0)->values();
@endphp

<section class="catalog-detail-page" data-detail-product>
    <nav class="catalog-detail-breadcrumb" aria-label="Ruta del producto">
        <a href="{{ $catalogoHomeUrl }}">Catálogo</a>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        <span>{{ $detalleProducto->categoria->nombre ?? 'Productos' }}</span>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        <strong>{{ $detalleProducto->nombre }}</strong>
    </nav>

    <article class="catalog-detail-card">
        <div class="catalog-detail-gallery">
            <div class="catalog-detail-main-image {{ $imagenes->isNotEmpty() ? 'has-product-image' : '' }}"
                 @if($imagenes->isNotEmpty()) style="--product-image: url('{{ $imagenes->first() }}')" @endif>
                @if($imagenes->isNotEmpty())
                    <img src="{{ $imagenes->first() }}" alt="{{ $detalleProducto->nombre }}" data-detail-main-image>
                @else
                    <span class="detail-placeholder">{{ mb_strtoupper(mb_substr($detalleProducto->nombre, 0, 1)) ?: 'D' }}</span>
                @endif
                <span class="catalog-detail-stock {{ $stock > 0 ? 'available' : 'sold-out' }}">
                    <i aria-hidden="true"></i>
                    {{ $stock > 0 ? 'Disponible' : 'Agotado' }}
                </span>
            </div>
            @if($imagenes->count() > 1)
                <div class="catalog-detail-thumbnails" aria-label="Imágenes del producto">
                    @foreach($imagenes as $imagen)
                        <button type="button" class="{{ $loop->first ? 'active' : '' }}"
                                data-detail-thumbnail="{{ $imagen }}">
                            <img src="{{ $imagen }}" alt="Vista {{ $loop->iteration }} de {{ $detalleProducto->nombre }}">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="catalog-detail-copy">
            <div class="catalog-detail-tags">
                <span class="catalog-detail-category">{{ $detalleProducto->categoria->nombre ?? 'Producto' }}</span>
                @if($detalleProducto->marca)
                    <span class="catalog-detail-brand">{{ $detalleProducto->marca->nombre }}</span>
                @endif
            </div>

            <h1>{{ $detalleProducto->nombre }}</h1>
            <p class="catalog-detail-desc">{{ $detalleProducto->descripcion ?: 'Producto disponible en nuestra tienda.' }}</p>

            @if($presentaciones->isNotEmpty())
                @php
                    $presentacionInicial = $presentaciones->first(fn ($item) => $item['factor'] <= $stock) ?? $presentaciones->first();
                    $precioDetalleInicial = $presentacionInicial['price'] * (1 + ((float) $igv / 100));
                @endphp
                <div class="catalog-detail-price">
                    <small>Precio de referencia</small>
                    <div class="catalog-detail-price-row">
                        <strong>S/ <span data-detail-price>{{ number_format($precioDetalleInicial, 2) }}</span></strong>
                        @if($igv > 0)<em>Incluye IGV</em>@endif
                    </div>
                </div>
                <div class="catalog-detail-purchase" data-detail-purchase>
                    @if($stock > 0)
                        <div class="catalog-detail-controls">
                            <div class="catalog-detail-presentation-group">
                                <label for="detailPresentationTrigger">Presentación</label>
                                <div class="catalog-select2" data-detail-select>
                                    <select id="detailPresentation" data-detail-presentation class="catalog-select2-native" tabindex="-1" aria-hidden="true">
                                        @foreach($presentaciones as $presentacion)
                                            <option value="{{ $presentacion['key'] }}"
                                                    @selected($presentacion['key'] === $presentacionInicial['key'])
                                                    {{ $presentacion['factor'] > $stock ? 'disabled' : '' }}>
                                                {{ $presentacion['name'] }} · {{ $presentacion['factor'] }} un.
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button"
                                            id="detailPresentationTrigger"
                                            class="catalog-select2-trigger"
                                            data-detail-select-trigger
                                            aria-haspopup="listbox"
                                            aria-expanded="false"
                                            aria-controls="detailPresentationMenu">
                                        <span class="catalog-select2-label" data-detail-select-label>{{ $presentacionInicial['name'] }} · {{ $presentacionInicial['factor'] }} un.</span>
                                        <svg class="catalog-select2-chevron" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="m6 9 6 6 6-6"/>
                                        </svg>
                                    </button>
                                    <div class="catalog-select2-menu"
                                         id="detailPresentationMenu"
                                         data-detail-select-menu
                                         role="listbox"
                                         aria-label="Presentación"
                                         hidden>
                                        @foreach($presentaciones as $presentacion)
                                            @php
                                                $isSelected = $presentacion['key'] === $presentacionInicial['key'];
                                            @endphp
                                            <button type="button"
                                                    role="option"
                                                    class="catalog-select2-option {{ $isSelected ? 'is-selected' : '' }}"
                                                    data-detail-select-option="{{ $presentacion['key'] }}"
                                                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                                                    {{ $presentacion['factor'] > $stock ? 'disabled' : '' }}>
                                                <span class="catalog-select2-option-text">{{ $presentacion['name'] }} · {{ $presentacion['factor'] }} un.</span>
                                                <svg class="catalog-select2-check" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="M20 6 9 17l-5-5"/>
                                                </svg>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="catalog-detail-quantity-group">
                                <span class="catalog-detail-control-label" aria-hidden="true">Cantidad</span>
                                <div class="catalog-detail-quantity" aria-label="Cantidad">
                                    <button type="button" data-detail-minus aria-label="Disminuir cantidad">−</button>
                                    <b data-detail-quantity>1</b>
                                    <button type="button" data-detail-plus aria-label="Aumentar cantidad">+</button>
                                </div>
                            </div>
                        </div>
                    @endif
                    <div class="catalog-detail-actions">
                        <a href="{{ $catalogoHomeUrl }}" class="catalog-detail-back">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                            <span>Volver al catálogo</span>
                        </a>
                        @if($catalogFeatures['cart_orders'] ?? true)
                            <button type="button" class="catalog-detail-add"
                                    data-add-product
                                    data-id="{{ $detalleProducto->id }}"
                                    data-name="{{ $detalleProducto->nombre }}"
                                    data-image="{{ $imagenes->first() ?? '' }}"
                                    data-stock="{{ $stock }}"
                                    data-presentations='@json($presentaciones)'
                                    {{ $stock <= 0 ? 'disabled' : '' }}>
                                @if($stock > 0)
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                @endif
                                <span>{{ $stock > 0 ? 'Agregar al pedido' : 'Sin stock' }}</span>
                            </button>
                        @endif
                    </div>
                </div>
            @else
                <div class="catalog-detail-unavailable">Precio por consultar</div>
                <div class="catalog-detail-actions catalog-detail-actions-single">
                    <a href="{{ $catalogoHomeUrl }}" class="catalog-detail-back">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        <span>Volver al catálogo</span>
                    </a>
                </div>
            @endif
        </div>
    </article>

    @if($productosRelacionados->isNotEmpty())
        <section class="catalog-related">
            <div class="catalog-related-heading">
                <span>También podrían interesarte</span>
                <h2>Productos relacionados</h2>
            </div>
            <div class="catalog-related-grid">
                @foreach($productosRelacionados as $relacionado)
                    @php
                        $stockRelacionado = (int) ($relacionado->stock_total ?? 0);
                        $relacionadoUrl = route('catalogo.producto', $relacionado);
                        $precioRelacionado = (float) ($relacionado->precio_venta ?? 0) > 0
                            ? round((float) $relacionado->precio_venta * (1 + ((float) $igv / 100)), 2)
                            : null;
                    @endphp
                    <a href="{{ $relacionadoUrl }}"
                       class="catalog-related-card {{ $stockRelacionado <= 0 ? 'is-sold-out' : '' }}">
                        <div class="catalog-related-visual {{ $relacionado->imagen ? 'has-product-image' : '' }}"
                             @if($relacionado->imagen) style="--product-image: url('{{ $relacionado->imagenUrl() }}')" @endif>
                            @if($relacionado->imagen)
                                <img src="{{ $relacionado->imagenUrl() }}" alt="{{ $relacionado->nombre }}" loading="lazy" decoding="async">
                            @else
                                <span>{{ mb_strtoupper(mb_substr($relacionado->nombre, 0, 1)) ?: 'D' }}</span>
                            @endif
                            @if($stockRelacionado <= 0)
                                <span class="catalog-related-sold-out">Agotado</span>
                            @endif
                        </div>
                        <small>{{ $relacionado->categoria->nombre ?? 'Producto' }}</small>
                        <h3>{{ $relacionado->nombre }}</h3>
                        <p>{{ $relacionado->descripcion ?: 'Disponible en nuestra tienda.' }}</p>
                        <div class="catalog-related-footer">
                            @if($precioRelacionado !== null)
                                <span class="catalog-related-price">S/ {{ number_format($precioRelacionado, 2) }}</span>
                            @endif
                            <strong>Ver detalles →</strong>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</section>
