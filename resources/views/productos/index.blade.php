@extends('layouts.app')


{{-- Botón atrás (opcional) --}}
@section('header-back')
<button class="btn-header-back" onclick="history.back()">
    <i data-lucide="arrow-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
</button>
@endsection

{{-- TÍTULO --}}
@section('header-title')
Productos
@endsection

{{-- BOTONES DERECHA --}}
@section('header-buttons')
@if(auth()->user()->esAdmin() || auth()->user()->tienePermiso('productos.create'))
<a href="{{ route('productos.create') }}" class="btn-gasto">
    <i data-lucide="plus" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
    <span class="btn-text">Nuevo producto</span>
</a>
@endif
@endsection

@section('content')

<div class="card ui-card container-card my-4">

    {{-- HEADER --}}
    <div class="card-header text-center pt-4">
        <h4 class="mb-0 fw-semibold products-list-title">
            <i data-lucide="box" width="15" height="15" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>
            <span>Lista de Productos</span>
            <span class="products-total-badge" title="Total de productos registrados">
                <strong>{{ number_format($totalProductos) }}</strong>
                {{ $totalProductos === 1 ? 'producto' : 'productos' }}
            </span>
        </h4>
    </div>

    <div class="card-body pt-2 pb-4">

        <!-- Filtro y buscador -->
        <form method="GET"
            action="{{ route('productos.index') }}"
            id="productosFiltros"
            class="row g-3 align-items-end mb-4">

            <div class="col-12 col-sm-6 col-xl-3">
                <select name="categoria_id" class="form-select ui-input">
                    <option value="">- Todas las Categorías -</option>
                    @foreach($categorias as $categoria)
                        <option value="{{ $categoria->id }}"
                            {{ request('categoria_id') == $categoria->id ? 'selected' : '' }}>
                            {{ $categoria->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <select name="marca_id" class="form-select ui-input">
                    <option value="">- Todas las Marcas -</option>
                    @foreach($marcas as $marca)
                        <option value="{{ $marca->id }}"
                            {{ request('marca_id') == $marca->id ? 'selected' : '' }}>
                            {{ $marca->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-8 col-xl-4">
                <div class="ui-search-wrapper">
                    <i data-lucide="search" width="15" height="15" stroke-width="1.85" class="ui-search-icon dz-icon"></i>
                    <input type="search"
                        name="search"
                        class="form-control ui-input ui-search-input"
                        placeholder="Buscar código / nombre..."
                        value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-12 col-md-4 col-xl-2 d-flex justify-content-md-end">
                <a href="{{ route('productos.export') }}"
                class="btn-soft btn-soft-success d-inline-flex align-items-center justify-content-center gap-2 px-3 w-100">
                    <i data-lucide="file-spreadsheet" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                    <span>Exportar Excel</span>
                </a>
            </div>
        </form>

        <!-- Tabla de productos -->
        <div class="table-responsive productos-table-scroll">
            <table class="table table-hover align-middle mb-0 ui-table text-nowrap productos-table">
                <thead>
                    <tr>
                        <th class="text-center">Imagen</th>
                        <th class="text-center">Código de Barras</th>
                        <th class="text-start">Nombre</th>
                        <th class="text-start">Descripción</th>
                        <th class="text-end">Precio Venta</th>
                        <th class="text-center">Stock</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($productos as $producto)
                    <tr id="producto-{{ $producto->id }}"
                        class="{{ (int) session('producto_actualizado_id') === $producto->id ? 'producto-recien-actualizado' : '' }}"
                        data-nombre="{{ strtolower($producto->nombre) }}"
                        data-codigo="{{ strtolower($producto->codigo_barras) }}"
                        data-categoria="{{ $producto->categoria_id }}"
                        data-marca="{{ $producto->marca_id }}">

                        <td data-label="Imagen" class="text-center ui-card-image">
                            @if($producto->imagen)
                                <img src="{{ $producto->imagenUrl() }}" 
                                    alt="Imagen actual" 
                                    class="img-thumbnail producto-thumb-img"
                                    loading="lazy"
                                    decoding="async">
                            @endif
                        </td>

                        <td data-label="Código" class="text-center">
                            {{ $producto->codigo_barras }}
                        </td>

                        <td data-label="Nombre" class="text-start fw-semibold producto-name-cell">
                            <div class="producto-name-wrap" data-expandable-text>
                                <span class="producto-name-text">{{ $producto->nombre }}</span>
                                @if(mb_strlen((string) $producto->nombre) > 34)
                                    <button type="button"
                                            class="producto-description-toggle"
                                            data-product-text-toggle
                                            aria-expanded="false">
                                        Ver más
                                    </button>
                                @endif
                            </div>
                        </td>

                        <td data-label="Descripción" class="text-start producto-description-cell">
                            <div class="producto-description-wrap" data-expandable-text>
                                <span class="producto-description-text">{{ $producto->descripcion ?: 'Sin descripción' }}</span>
                                @if(mb_strlen((string) $producto->descripcion) > 90)
                                    <button type="button"
                                            class="producto-description-toggle"
                                            data-product-text-toggle
                                            aria-expanded="false">
                                        Ver más
                                    </button>
                                @endif
                            </div>
                        </td>

                        <td data-label="Precio" class="text-center">
                            {{ number_format($producto->precio_venta_actual, 2) }}
                        </td>

                        <td data-label="Stock" class="text-center">
                            <span class="fw-bold">{{ $producto->stock_total }}</span>

                            @if($producto->stock_total <= 0)
                                <span class="ui-badge ui-badge-danger ms-2">Sin stock</span>
                            @elseif($producto->stock_total <= ($producto->stock_minimo ?? 10))
                                <span class="ui-badge ui-badge-warning ms-2">Stock bajo</span>
                            @endif
                        </td>

                        <td data-label="Acciones" class="text-center">
                            <div class="d-flex justify-content-center gap-2 action-buttons">

                                <a href="{{ route('productos.edit', $producto->id) }}"
                                    class="btn-soft btn-soft-warning btn-soft-icon">
                                    <i data-lucide="pencil" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                </a>

                                <form action="{{ route('productos.toggleEstado', $producto->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    @if($producto->activo)
                                        <button type="submit"
                                            class="btn-soft btn-soft-success btn-soft-icon"
                                            title="Activo: clic para desactivar">
                                            <i data-lucide="check-circle-2" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                        </button>
                                    @else
                                        <button type="submit"
                                            class="btn-soft btn-soft-danger btn-soft-icon"
                                            title="Inactivo: clic para activar">
                                            <i data-lucide="pause" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                        </button>
                                    @endif
                                </form>

                                <a href="javascript:void(0);"
                                    class="btn-soft btn-soft-primary btn-soft-icon ver-detalles"
                                    title="Ver detalles"
                                    aria-label="Ver detalles del producto"
                                    data-id="{{ $producto->id }}">
                                    <i data-lucide="eye" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                </a>

                            </div>
                        </td>

                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">
                            No se encontraron productos.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <!-- Paginación -->
        <div class="d-flex justify-content-center mt-3">
            {{ $productos->links() }}
        </div>

    </div>
</div>


<!-- Modal para ver detalles del producto -->
<div class="modal fade" id="productoModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content">

           <div class="modal-header">
                <h5 class="modal-title">
                    <i data-lucide="box" width="15" height="15" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>
                    Detalles del Producto
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body product-detail-body">
                <div class="product-detail-hero">
                    <div class="product-detail-image-wrap">
                        <img id="modalImagen" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Imagen del producto">
                    </div>
                    <div class="product-detail-heading">
                        <div class="product-detail-kicker" id="modalCategoria"></div>
                        <h3 id="modalNombre"></h3>
                        <p id="modalDescripcion"></p>
                        <div class="product-detail-badges">
                            <span id="modalActivo" class="detail-badge"></span>
                            <span id="modalVisibleCatalogo" class="detail-badge"></span>
                            <span id="modalVencimiento" class="detail-badge"></span>
                        </div>
                    </div>
                    <div class="product-detail-code">
                        <span>Código de barras</span>
                        <strong id="modalCodigo"></strong>
                        <small>ID <b id="modalId"></b></small>
                    </div>
                </div>

                <div class="product-detail-grid">
                    <section class="detail-panel">
                        <div class="detail-panel-title">
                            <i data-lucide="info" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <h6>Información general</h6>
                        </div>
                        <dl class="detail-data-list">
                            <div><dt>Marca</dt><dd id="modalMarca"></dd></div>
                            <div><dt>Ubicación</dt><dd id="modalUbicacion"></dd></div>
                            <div><dt>Creado</dt><dd id="modalCreado"></dd></div>
                            <div><dt>Última actualización</dt><dd id="modalActualizado"></dd></div>
                        </dl>
                    </section>

                    <section class="detail-panel detail-panel-wide">
                        <div class="detail-panel-title">
                            <i data-lucide="layers" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            <h6>Presentaciones y precios de venta</h6>
                        </div>
                        <div id="modalPresentaciones" class="presentation-detail-grid"></div>
                    </section>
                </div>

                <section class="detail-panel">
                    <div class="detail-panel-title">
                        <i data-lucide="warehouse" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                        <h6>Resumen de inventario</h6>
                    </div>
                    <div class="inventory-summary-grid">
                        <div><span>Stock disponible</span><strong id="modalStockTotal">0</strong><small>unidades</small></div>
                        <div><span>Lotes con stock</span><strong id="modalCantidadLotes">0</strong><small id="modalLotesRegistrados"></small></div>
                        <div><span>Valor de compra</span><strong id="modalValorInventario">S/ 0.00</strong><small>stock actual</small></div>
                        <div><span>Próximo vencimiento</span><strong id="modalProximoVencimiento">—</strong><small>lote activo</small></div>
                    </div>
                </section>

                <section class="detail-panel">
                    <div class="detail-panel-title">
                        <i data-lucide="boxes" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                        <h6>Detalle de lotes</h6>
                    </div>
                    <div class="detail-scroll-hint">
                        <i data-lucide="arrow-up-down" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                        Desliza horizontalmente para ver todas las columnas
                    </div>
                    <div class="table-responsive detail-lots-scroll">
                        <table class="table align-middle detail-lots-table">
                            <thead>
                                <tr>
                                    <th>Lote</th>
                                    <th>Proveedor</th>
                                    <th>Comprobante</th>
                                    <th>Ingreso</th>
                                    <th>Vencimiento</th>
                                    <th>Stock inicial</th>
                                    <th>Stock actual</th>
                                    <th>Costo</th>
                                    <th>P. unidad</th>
                                    <th>P. paquete</th>
                                    <th>P. caja</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody id="modalLotesBody"></tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="modal-footer">
                <button class="btn-soft btn-soft-info" data-bs-dismiss="modal">
                    Cerrar
                </button>
            </div>

        </div>
    </div>
</div>

@endsection

@push('scripts')
@if(session('estado_actualizado'))
<script>
    Swal.fire({
        icon: 'success',
        title: '¡Producto {{ session('estado_actualizado') }}!',
        text: 'El estado del producto fue actualizado correctamente.',
        timer: 2000,
        showConfirmButton: false
    });
</script>
@endif

<script>
    
    function confirmarCambioEstado(id, activar) {
        Swal.fire({
            title: activar ? '¿Activar producto?' : '¿Desactivar producto?',
            text: activar
                ? 'Este producto estará disponible nuevamente para ventas.'
                : 'Este producto ya no se mostrará en el sistema.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: activar ? 'Sí, activar' : 'Sí, desactivar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('form-estado-' + id).submit();
            }
        });
    }
</script>

<script>
    function formatNumber(value) {
        if (!value || value <= 0) return "0";
        return new Intl.NumberFormat('es-PE').format(value);
    }

    $(document).on('click', '.ver-detalles-legacy', function () {

        const productoId = $(this).data('id');

        $.get(`/producto/detalles/${productoId}`, function (r) {

            if (!r.success) return;

            /* =====================
            INFO GENERAL
            ===================== */
            $('#modalId').val(r.id);
            $('#modalCodigo').val(r.codigo_barras ?? '-');
            $('#modalNombre').val(r.nombre);
            $('#modalDescripcion').val(r.descripcion ?? '-');
            $('#modalCategoria').val(r.categoria_nombre ?? '-');
            $('#modalMarca').val(r.marca_nombre ?? '-');
            $('#modalUbicacion').val(r.ubicacion ?? '-');

            $('#modalActivo').val(r.activo ? 'Sí' : 'No');
            $('#modalVisibleCatalogo').val(r.visible_en_catalogo ? 'Sí' : 'No');

            /* =====================
            PRESENTACIONES
            ===================== */
            $('#modalUnidadesPorPaquete').val(
                r.unidades_por_paquete ? formatNumber(r.unidades_por_paquete) : '-'
            );

            $('#modalPaquetesPorCaja').val(
                r.paquetes_por_caja ? formatNumber(r.paquetes_por_caja) : '-'
            );

            $('#modalUnidadesPorCaja').val(
                r.unidades_por_caja ? formatNumber(r.unidades_por_caja) : '-'
            );

            $('#modalManejaVencimiento').val(
                r.maneja_vencimiento ? 'Sí' : 'No'
            );

            /* =====================
            INVENTARIO (RESUMEN)
            ===================== */
            $('#modalStockTotal').val(formatNumber(r.stock_total));
            $('#modalCantidadLotes').val(formatNumber(r.lotes_activos));

            /* =====================
            IMAGEN
            ===================== */
            $('#modalImagen').attr(
                'src',
                r.imagen_url || (r.imagen ? `/uploads/productos/${r.imagen}` : '/img/sin-imagen.png')
            );

            /* =====================
            MOSTRAR MODAL
            ===================== */
            new bootstrap.Modal(document.getElementById('productoModal')).show();
        });
    });
</script>
<script>
    const productDetailNumber = value =>
        new Intl.NumberFormat('es-PE').format(Number(value || 0));

    const productDetailMoney = value => {
        if (value === null || value === undefined || value === '') return '—';
        return new Intl.NumberFormat('es-PE', {
            style: 'currency',
            currency: 'PEN'
        }).format(Number(value));
    };

    const productDetailDate = value => {
        if (!value) return '—';
        const parts = String(value).slice(0, 10).split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : value;
    };

    const productDetailEscape = value =>
        $('<div>').text(value ?? '—').html();

    $(document).on('click', '.ver-detalles', function () {
        const productoId = $(this).data('id');

        $.get(`/producto/detalles/${productoId}`, function (r) {
            if (!r.success) return;

            const p = r.producto;
            const inventario = r.inventario;

            $('#modalId').text(p.id);
            $('#modalCodigo').text(p.codigo_barras || 'Sin código');
            $('#modalNombre').text(p.nombre);
            $('#modalDescripcion').text(p.descripcion || 'Sin descripción registrada.');
            $('#modalCategoria').text(p.categoria || 'Sin categoría');
            $('#modalMarca').text(p.marca || 'Sin marca');
            $('#modalUbicacion').text(p.ubicacion || 'No registrada');
            $('#modalCreado').text(p.creado_en || '—');
            $('#modalActualizado').text(p.actualizado_en || '—');

            $('#modalActivo')
                .text(p.activo ? 'Producto activo' : 'Producto inactivo')
                .toggleClass('is-success', p.activo)
                .toggleClass('is-danger', !p.activo);
            $('#modalVisibleCatalogo')
                .text(p.visible_en_catalogo ? 'Visible en catálogo' : 'Oculto del catálogo')
                .toggleClass('is-success', p.visible_en_catalogo)
                .toggleClass('is-muted', !p.visible_en_catalogo);
            $('#modalVencimiento')
                .text(p.maneja_vencimiento ? 'Controla vencimiento' : 'Sin control de vencimiento')
                .toggleClass('is-warning', p.maneja_vencimiento)
                .toggleClass('is-muted', !p.maneja_vencimiento);

            $('#modalImagen')
                .attr('src', p.imagen_url || (p.imagen ? `/uploads/productos/${p.imagen}` : '/img/sin-imagen.png'))
                .attr('alt', p.nombre);

            const labels = {
                unidad: ['Unidad', '1 unidad'],
                paquete: ['Paquete', `${productDetailNumber(r.presentaciones.paquete.contenido)} unidades`],
                caja: [
                    'Caja',
                    r.presentaciones.caja.paquetes
                        ? `${productDetailNumber(r.presentaciones.caja.paquetes)} paquetes · ${productDetailNumber(r.presentaciones.caja.contenido)} unidades`
                        : `${productDetailNumber(r.presentaciones.caja.contenido)} unidades`
                ]
            };
            const presentaciones = Object.entries(r.presentaciones)
                .filter(([, item]) => item.habilitada)
                .map(([key, item]) => `
                    <article class="presentation-detail-card">
                        <span>${labels[key][0]}</span>
                        <strong>${productDetailMoney(item.precio)}</strong>
                        <small>${labels[key][1]}</small>
                    </article>
                `).join('');
            $('#modalPresentaciones').html(presentaciones);

            $('#modalStockTotal').text(productDetailNumber(inventario.stock_total));
            $('#modalCantidadLotes').text(productDetailNumber(inventario.lotes_con_stock));
            $('#modalLotesRegistrados').text(`${productDetailNumber(inventario.lotes_registrados)} registrados`);
            $('#modalValorInventario').text(productDetailMoney(inventario.valor_compra));
            $('#modalProximoVencimiento').text(productDetailDate(inventario.proximo_vencimiento));

            const lotes = r.lotes.length
                ? r.lotes.map(lote => `
                    <tr>
                        <td><strong>${productDetailEscape(lote.numero || `#${lote.id}`)}</strong></td>
                        <td>${productDetailEscape(lote.proveedor || 'Sin proveedor')}</td>
                        <td>${productDetailEscape(lote.comprobante || '—')}</td>
                        <td>${productDetailDate(lote.fecha_ingreso)}</td>
                        <td>${productDetailDate(lote.fecha_vencimiento)}</td>
                        <td>${productDetailNumber(lote.stock_inicial)}</td>
                        <td><strong>${productDetailNumber(lote.stock_actual)}</strong></td>
                        <td>${productDetailMoney(lote.precio_compra)}</td>
                        <td>${productDetailMoney(lote.precio_unidad)}</td>
                        <td>${productDetailMoney(lote.precio_paquete)}</td>
                        <td>${productDetailMoney(lote.precio_caja)}</td>
                        <td><span class="detail-lot-status ${lote.activo ? 'is-active' : 'is-inactive'}">${lote.activo ? 'Activo' : 'Inactivo'}</span></td>
                    </tr>
                `).join('')
                : '<tr><td colspan="12" class="text-center text-muted py-4">Este producto todavía no tiene lotes registrados.</td></tr>';
            $('#modalLotesBody').html(lotes);

            bootstrap.Modal.getOrCreateInstance(document.getElementById('productoModal')).show();
        }).fail(() => {
            Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudieron cargar los detalles del producto.' });
        });
    });
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {

        document.querySelectorAll('[data-product-text-toggle]').forEach(button => {
            button.addEventListener('click', function () {
                const wrapper = this.closest('[data-expandable-text]');
                const expanded = wrapper.classList.toggle('is-expanded');

                this.textContent = expanded ? 'Ver menos' : 'Ver más';
                this.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            });
        });

        const form = document.getElementById('productosFiltros');
        const inputSearch = form?.querySelector('input[name="search"]');
        const selects = form?.querySelectorAll('select[name="categoria_id"], select[name="marca_id"]') || [];
        const submitFilters = () => form?.requestSubmit();
        const initialSearch = inputSearch?.value ?? '';

        inputSearch?.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                submitFilters();
            }
        });
        inputSearch?.addEventListener('blur', () => {
            if (inputSearch.value !== initialSearch) submitFilters();
        });

        selects.forEach(select => select.addEventListener('change', submitFilters));

        const productoActualizado = document.querySelector('.producto-recien-actualizado');
        if (productoActualizado) {
            window.setTimeout(() => {
                productoActualizado.scrollIntoView({ behavior: 'smooth', block: 'center' });
                productoActualizado.classList.add('producto-resaltado-activo');
            }, 2100);
        }

    });
</script>
@endpush
