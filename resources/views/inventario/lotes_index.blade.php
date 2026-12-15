@extends('layouts.app')
{{-- ===================== STYLES ===================== --}}
{{-- BOTÓN ATRÁS --}}
@section('header-back')
<button class="btn-header-back" onclick="history.back()">
    <i data-lucide="arrow-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
</button>
@endsection
@section('header-title', 'Lotes de Productos')

@section('content')
<div class="card ui-card container-card my-4">

        <div class="card-header text-center pt-4">
            <h4 class="mb-0 fw-semibold">
                <i data-lucide="layers" width="15" height="15" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>
                Lotes registrados
            </h4>
        </div>

        <div class="card-body pt-2 pb-4">
                {{-- FILTROS (van arriba de la tabla) --}}
                <form method="GET" action="{{ route('inventario.lotes') }}" id="formFiltrosLotes" class="mb-4 filtros-lotes">
                    <div class="row g-2 align-items-center">
                        <div class="col-6 col-md-4 col-xl-2">
                            <select name="estado" id="filtroEstado" class="form-select ui-input">
                                <option value="">Estado</option>
                                <option value="vencido" @selected(request('estado') === 'vencido')>Vencidos</option>
                                <option value="10" @selected(request('estado') === '10')>Vence ≤ 10 días</option>
                                <option value="30" @selected(request('estado') === '30')>Vence entre 11 y 30 días</option>
                                <option value="ok" @selected(request('estado') === 'ok')>Vigentes</option>
                                <option value="sin" @selected(request('estado') === 'sin')>Sin vencimiento</option>
                            </select>
                        </div>

                        <div class="col-6 col-md-4 col-xl-2">
                            <select name="producto_id" id="filtroProducto" class="form-select ui-input">
                                <option value="">Producto</option>
                                @foreach ($productos as $producto)
                                    <option value="{{ $producto->id }}" @selected((string) request('producto_id') === (string) $producto->id)>
                                        {{ $producto->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6 col-md-4 col-xl-2">
                            <select name="stock" id="filtroStock" class="form-select ui-input">
                                <option value="">Stock</option>
                                <option value="con" @selected(request('stock') === 'con')>Con stock</option>
                                <option value="sin" @selected(request('stock') === 'sin')>Sin stock</option>
                            </select>
                        </div>

                        <div class="col-6 col-md-4 col-xl-2">
                            <select name="fefo" id="filtroFefo" class="form-select ui-input">
                                <option value="">FEFO</option>
                                <option value="1" @selected(request('fefo') === '1')>Prioridad FEFO</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-8 col-xl-4">
                            <div class="d-flex align-items-center gap-2">
                                <div class="dropdown">
                                    <button
                                        id="filtroMovimientosBtn"
                                        class="btn-soft btn-soft-primary btn-soft-icon {{ request()->filled('movimientos') ? 'activo' : '' }}"
                                        type="button"
                                        data-bs-toggle="dropdown"
                                        aria-expanded="false"
                                        title="Filtrar por movimientos"
                                    >
                                        <i data-lucide="list" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                    </button>

                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="#" data-mov="">
                                                Todos
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="#" data-mov="1">
                                                Con movimientos
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="#" data-mov="0">
                                                Sin movimientos
                                            </a>
                                        </li>
                                    </ul>
                                    <input type="hidden" name="movimientos" id="filtroMovimientos" value="{{ request('movimientos') }}">
                                </div>

                                <input type="search" name="buscar" id="filtroBuscar" class="form-control ui-input"
                                    value="{{ request('buscar') }}" placeholder="Buscar lote, producto o proveedor…">

                                <button type="submit" class="btn-soft btn-soft-primary btn-soft-icon flex-shrink-0" title="Buscar en todos los lotes">
                                    <i data-lucide="search" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                </button>

                                <a href="{{ route('inventario.lotes') }}"
                                        class="btn-soft btn-soft-info btn-soft-icon flex-shrink-0"
                                        title="Limpiar filtros">
                                    <i data-lucide="x" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>

            <div class="table-responsive ui-scroll">
                <table class="table ui-table align-middle mb-0 lotes-registered-table">
                    <thead>
                        <tr>
                            <th>Cód. Comprobante</th>
                            <th class="text-center" style="width:60px;">FEFO</th>
                            <th class="text-center" style="width:105px;">N° Lote</th>
                            <th class="lot-product">Producto</th>
                            <th class="lot-provider">Proveedor</th>
                            <th class="text-center">Stock</th>
                            <th>Ingreso</th>
                            <th>Vencimiento</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center" style="width:120px;">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($lotes as $lote)
                            @php
                                // =========================
                                // FEFO POR PRODUCTO
                                // =========================
                                if ($lote->stock_actual <= 0) {
                                    $fefoIcon = '<span class="fefo-empty-box" title="Lote agotado" aria-label="Lote agotado"><i data-lucide="package" width="14" height="14" class="dz-icon"></i></span>';
                                    $prioridadFefo = null;
                                } else {
                                    $prioridadFefo = $prioridadesFefo->get($lote->id);
                                }

                                if ($lote->stock_actual <= 0) {
                                    // Un lote agotado ya no participa en la prioridad FEFO.
                                } elseif ($lote->fecha_vencimiento && \Carbon\Carbon::parse($lote->fecha_vencimiento)->isPast()) {
                                    $fefoIcon = '<i data-lucide="x-circle" width="15" height="15" class="dz-icon text-danger" title="Lote vencido"></i>';
                                } elseif ($prioridadFefo === 1) {
                                    $fefoIcon = '<i data-lucide="check-circle-2" width="15" height="15" class="dz-icon text-success" title="Primer lote en salir (FEFO)"></i>';
                                } elseif ($prioridadFefo === 2) {
                                    $fefoIcon = '<i data-lucide="clock" width="15" height="15" class="dz-icon text-warning" title="Segundo en prioridad FEFO"></i>';
                                } else {
                                    $fefoIcon = '<i data-lucide="layers" width="15" height="15" class="dz-icon text-muted" title="Lote posterior"></i>';
                                }

                                // =========================
                                // ESTADO DE VENCIMIENTO (PARA FILTROS)
                                // =========================
                                $hoy = \Carbon\Carbon::today();
                                $dias = $lote->fecha_vencimiento
                                    ? (int) floor($hoy->diffInDays(\Carbon\Carbon::parse($lote->fecha_vencimiento)->startOfDay(), false))
                                    : null;

                                if (is_null($dias)) {
                                    $estadoVenc = 'sin';
                                } elseif ($dias < 0) {
                                    $estadoVenc = 'vencido';
                                } elseif ($dias <= 10) {
                                    $estadoVenc = '10';
                                } elseif ($dias <= 30) {
                                    $estadoVenc = '30';
                                } else {
                                    $estadoVenc = 'ok';
                                }
                            @endphp

                            <tr>
                                {{-- CODIGO COMPROBANTE --}}
                                <td data-label="Cód. Comprobante">
                                    <strong>{{ blank($lote->codigo_comprobante) ? '—' : $lote->codigo_comprobante }}</strong>

                                   @if ($lote->stock_actual > 0)

                                        @if (is_null($dias))
                                            <div>
                                                <span class="ui-badge ui-badge-secondary mt-1">Sin vencimiento</span>
                                            </div>
                                        @elseif ($dias < 0)
                                            <div>
                                                <span class="ui-badge ui-badge-danger mt-1">Vencido</span>
                                            </div>
                                        @elseif ($dias === 0)
                                            <div>
                                                <span class="ui-badge ui-badge-danger mt-1">Vence hoy</span>
                                            </div>
                                        @elseif ($dias <= 10)
                                            <div>
                                                <span class="ui-badge ui-badge-danger mt-1">
                                                    Vence en {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}
                                                </span>
                                            </div>
                                        @elseif ($dias <= 30)
                                            <div class="mt-1">
                                                <span class="ui-badge ui-badge-warning">
                                                    Vence en {{ $dias }} días
                                                </span>
                                            </div>
                                        @endif

                                    @endif
                                </td>

                                {{-- FEFO --}}
                                <td data-label="FEFO" class="text-center">
                                    <span class="fefo-dot fefo-success">
                                    {!! $fefoIcon !!}
                                    </span>
                                </td>

                                {{-- N° LOTE --}}
                                <td data-label="N° Lote" class="text-center fw-bold">
                                    LT-{{ str_pad($lote->numero_lote, 5, '0', STR_PAD_LEFT) }}
                                </td>

                                {{-- PRODUCTO --}}
                                <td data-label="Producto" class="lot-product">
                                    @php
                                        $descripcionProducto = trim((string) ($lote->producto->descripcion ?? ''));
                                        $descripcionEsLarga = mb_strlen($descripcionProducto) > 50;
                                    @endphp
                                    <div class="lot-product-content">
                                        <strong>{{ $lote->producto->nombre ?? '—' }}</strong>
                                        @if($descripcionProducto !== '')
                                            <small class="text-muted lot-product-description lot-product-short">
                                                {{ $descripcionEsLarga ? \Illuminate\Support\Str::limit($descripcionProducto, 50) : $descripcionProducto }}
                                            </small>
                                            @if($descripcionEsLarga)
                                                <small class="text-muted lot-product-description lot-product-full d-none">
                                                    {{ $descripcionProducto }}
                                                </small>
                                                <button type="button" class="lot-product-toggle" aria-expanded="false">
                                                    Ver más
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>

                                {{-- PROVEEDOR --}}
                                <td data-label="Proveedor" class="lot-provider">
                                    @php
                                        $nombreProveedor = $lote->proveedor->nombre ?? '—';
                                        $proveedorEsLargo = mb_strlen($nombreProveedor) > 28;
                                    @endphp
                                    <div class="lot-provider-content">
                                        <span class="lot-provider-name lot-provider-short">
                                            {{ $proveedorEsLargo ? \Illuminate\Support\Str::limit($nombreProveedor, 28) : $nombreProveedor }}
                                        </span>
                                        @if ($proveedorEsLargo)
                                            <span class="lot-provider-name lot-provider-full d-none">
                                                {{ $nombreProveedor }}
                                            </span>
                                            <button type="button"
                                                class="lot-provider-toggle"
                                                aria-expanded="false">
                                                Ver más
                                            </button>
                                        @endif
                                    </div>
                                </td>

                                {{-- STOCK --}}
                                <td data-label="Stock" class="text-center fw-bold">
                                    {{ $lote->stock_actual }}
                                    <small class="text-muted d-block">
                                        / {{ $lote->stock_inicial }}
                                    </small>
                                </td>

                                {{-- INGRESO --}}
                                <td data-label="Ingreso">
                                    {{ \Carbon\Carbon::parse($lote->fecha_ingreso)->format('d/m/Y') }}
                                </td>

                                {{-- VENCIMIENTO --}}
                                <td data-label="Vencimiento">
                                    @if ($lote->fecha_vencimiento)
                                        {{ \Carbon\Carbon::parse($lote->fecha_vencimiento)->format('d/m/Y') }}
                                    @else
                                        <span class="text-muted">No aplica</span>
                                    @endif
                                </td>

                                {{-- ESTADO --}}
                                <td data-label="Estado" class="text-center">
                                    @if ($lote->stock_actual == 0)
                                        <span class="ui-badge ui-badge-secondary">Agotado</span>
                                    @elseif ($lote->fecha_vencimiento && \Carbon\Carbon::parse($lote->fecha_vencimiento)->isPast())
                                        <span class="ui-badge ui-badge-danger">Vencido</span>
                                    @else
                                        <span class="ui-badge ui-badge-success">Activo</span>
                                    @endif
                                </td>

                                {{-- ACCIONES --}}
                                <td data-label="Acciones">
                                    <div class="acciones-lote">
                                        <a href="{{ route('lotes.edit', $lote->id) }}"
                                        class="btn-soft btn-soft-warning btn-soft-icon btn-sm"
                                        title="Editar lote">
                                            <i data-lucide="pencil" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                        </a>

                                        @if (($lote->movimientos_count ?? 0) > 0)
                                            <a href="{{ route('lotes.movimientos', $lote->id) }}"
                                            class="btn-soft btn-soft-primary btn-soft-icon btn-sm"
                                            title="Ver movimientos">
                                                <i data-lucide="list" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">
                                    No hay lotes registrados
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            </div>

            @if($lotes->hasPages() || $lotes->total() > 0)
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 px-2 pt-3">
                    <small class="text-muted">
                        Mostrando {{ $lotes->firstItem() ?? 0 }}–{{ $lotes->lastItem() ?? 0 }} de {{ $lotes->total() }} lotes
                    </small>
                    {{ $lotes->links('pagination::simple-bootstrap-4') }}
                </div>
            @endif

        </div>

</div>
@endsection

{{-- ===================== SCRIPTS ===================== --}}
@push('scripts')

<script>
    document.addEventListener('click', function (event) {
        const productButton = event.target.closest('.lot-product-toggle');
        if (productButton) {
            event.preventDefault();
            event.stopPropagation();

            const cell = productButton.closest('.lot-product');
            const shortDescription = cell?.querySelector('.lot-product-short');
            const fullDescription = cell?.querySelector('.lot-product-full');
            if (!shortDescription || !fullDescription) return;

            const expanded = productButton.getAttribute('aria-expanded') === 'true';

            shortDescription.classList.toggle('d-none', !expanded);
            fullDescription.classList.toggle('d-none', expanded);
            productButton.setAttribute('aria-expanded', String(!expanded));
            productButton.textContent = expanded ? 'Ver más' : 'Ver menos';
            return;
        }

        const button = event.target.closest('.lot-provider-toggle');
        if (!button) return;

        event.preventDefault();
        event.stopPropagation();

        const cell = button.closest('.lot-provider');
        const shortName = cell?.querySelector('.lot-provider-short');
        const fullName = cell?.querySelector('.lot-provider-full');
        if (!shortName || !fullName) return;

        const expanded = button.getAttribute('aria-expanded') === 'true';

        shortName.classList.toggle('d-none', !expanded);
        fullName.classList.toggle('d-none', expanded);
        button.setAttribute('aria-expanded', String(!expanded));
        button.textContent = expanded ? 'Ver más' : 'Ver menos';
    }, true);
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('formFiltrosLotes');
        form.querySelectorAll('select').forEach(select => {
            select.addEventListener('change', () => form.submit());
            select.classList.toggle('filtro-activo', select.value !== '');
        });
    });
</script>
<script>
    document.querySelectorAll('#filtroMovimientosBtn + .dropdown-menu a')
        .forEach(item => {
            item.addEventListener('click', e => {
                e.preventDefault();

                document.getElementById('filtroMovimientos').value = item.dataset.mov || '';
                document.getElementById('formFiltrosLotes').submit();
            });
        });
</script>

@endpush
