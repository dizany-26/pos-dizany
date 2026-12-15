@extends('layouts.app')


{{-- BOTÓN ATRÁS --}}
@section('header-back')
<button class="btn-header-back" onclick="history.back()">
    <i data-lucide="arrow-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
</button>
@endsection

{{-- TÍTULO --}}
@section('header-title')
Resumen de Inventario
@endsection

@section('content')

<div class="container-fluid py-4 inventory-summary-page">

    <div class="summary-heading mb-4">
        <div>
            <span class="summary-kicker">CONTROL DE EXISTENCIAS</span>
            <h2>Estado general del inventario</h2>
            <p>Alertas de stock, vencimientos y valorización actual del almacén.</p>
        </div>
        <div class="summary-actions">
            <a href="{{ route('inventario.lotes') }}" class="btn-soft btn-soft-info"><i data-lucide="layers" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Lotes registrados</a>
            <a href="{{ route('inventario.lote') }}" class="btn-soft btn-soft-success"><i data-lucide="plus" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Nuevo ingreso</a>
        </div>
    </div>

    {{-- DASHBOARD CARDS HOMOLOGADAS --}}
    <div class="row g-3 mb-4 align-items-stretch">
        <div class="col-6 col-xl-2">
            <div class="ds-kpi h-100" data-tone="danger">
                <div class="ds-kpi-top">
                    <span class="ds-kpi-label">Productos sin stock</span>
                    <span class="ds-kpi-icon" aria-hidden="true"><x-ui.icon name="x-circle" size="18" /></span>
                </div>
                <div class="ds-kpi-value counter" data-target="{{ $productosSinStock }}">0</div>
                <div class="ds-kpi-meta">Requieren reposición</div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="ds-kpi h-100" data-tone="warning">
                <div class="ds-kpi-top">
                    <span class="ds-kpi-label">Stock bajo</span>
                    <span class="ds-kpi-icon" aria-hidden="true"><x-ui.icon name="triangle-alert" size="18" /></span>
                </div>
                <div class="ds-kpi-value counter" data-target="{{ $productosStockBajo->count() }}">0</div>
                <div class="ds-kpi-meta">En umbral mínimo</div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="ds-kpi h-100" data-tone="info">
                <div class="ds-kpi-top">
                    <span class="ds-kpi-label">Lotes por vencer</span>
                    <span class="ds-kpi-icon" aria-hidden="true"><x-ui.icon name="calendar" size="18" /></span>
                </div>
                <div class="ds-kpi-value counter" data-target="{{ $lotesPorVencer->count() }}">0</div>
                <div class="ds-kpi-meta">Próximos 30 días</div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="ds-kpi h-100" data-tone="success">
                <div class="ds-kpi-top">
                    <span class="ds-kpi-label">Total unidades</span>
                    <span class="ds-kpi-icon" aria-hidden="true"><x-ui.icon name="package" size="18" /></span>
                </div>
                <div class="ds-kpi-value counter" data-target="{{ $totalUnidades }}">0</div>
                <div class="ds-kpi-meta">Stock en almacén</div>
            </div>
        </div>

        {{-- Tarjeta financiera --}}
        <div class="col-12 col-xl-4">
            <div class="ds-kpi finance-summary-card h-100">
                <div class="finance-summary-top">
                    <div class="finance-summary-primary">
                        <span class="ds-kpi-label">Inversión total</span>
                        <div class="ds-kpi-value counter-money" data-target="{{ $inversion }}">S/ 0</div>
                    </div>
                    <div class="finance-mini-chart" aria-hidden="true">
                        <canvas id="miniFinanceChart"></canvas>
                    </div>
                </div>

                <div class="finance-summary-metrics">
                    <div class="finance-metric-item">
                        <small>Venta</small>
                        <strong>S/ {{ number_format($valorVenta, 2) }}</strong>
                    </div>
                    <div class="finance-metric-item">
                        <small>Margen</small>
                        <strong class="{{ $margenPotencial >= 0 ? 'text-success' : 'text-danger' }}">
                            S/ {{ number_format($margenPotencial, 2) }}
                        </strong>
                    </div>
                    <div class="finance-metric-item">
                        <small>Rentabilidad</small>
                        <strong class="{{ $porcentajeRentabilidad >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ number_format($porcentajeRentabilidad, 1) }}%
                        </strong>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- TABLAS LADO A LADO --}}
    <div class="row g-4">

        <div class="col-md-6">
            <div class="card shadow-sm rounded-4 border-0 h-100 summary-table-card">
                <div class="card-header fw-bold border-0 d-flex justify-content-between align-items-center">
                    <span><i data-lucide="triangle-alert" width="15" height="15" stroke-width="1.85" class="text-warning me-2 dz-icon"></i>Productos críticos</span>
                    <div class="summary-critical-controls" aria-label="Filtrar productos críticos">
                        <button type="button" class="summary-critical-filter is-danger" data-critical-filter="sin-stock" aria-pressed="false">
                            <i data-lucide="x-circle" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Sin stock
                        </button>
                        <button type="button" class="summary-critical-filter is-warning" data-critical-filter="stock-bajo" aria-pressed="false">
                            <i data-lucide="triangle-alert" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Stock bajo
                        </button>
                        <span class="summary-count" id="critical-products-count">{{ $productosCriticos->count() }}</span>
                    </div>
                </div>
                <div class="card-body p-0 table-responsive summary-table-scroll">
                    <table class="table table-hover align-middle mb-0 ui-table text-nowrap">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Stock</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($productosCriticos as $producto)
                                <tr data-critical-state="{{ ($producto->stock_total ?? 0) == 0 ? 'sin-stock' : 'stock-bajo' }}">
                                    <td data-label="Producto">
                                        {{ $producto->nombre }}
                                    </td>

                                    <td data-label="Stock" class="fw-bold">
                                        {{ $producto->stock_total ?? 0 }}
                                    </td>

                                    <td data-label="Estado">
                                        @if(($producto->stock_total ?? 0) == 0)
                                            <span class="ui-badge ui-badge-danger">Sin stock</span>
                                        @else
                                            <span class="ui-badge ui-badge-warning">Stock bajo</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="summary-empty"><i data-lucide="check-circle-2" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Todo el inventario tiene stock suficiente.</span></td></tr>
                            @endforelse
                            <tr id="critical-products-empty" class="d-none">
                                <td colspan="3" class="summary-empty"><i data-lucide="rotate-ccw" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>No hay productos para este filtro.</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm rounded-4 border-0 h-100 summary-table-card">
                <div class="card-header fw-bold border-0 d-flex justify-content-between align-items-center">
                    <span><i data-lucide="calendar" width="15" height="15" stroke-width="1.85" class="text-info me-2 dz-icon"></i>Lotes próximos a vencer</span>
                    <span class="summary-count">{{ $lotesPorVencer->count() }}</span>
                </div>
                <div class="card-body p-0 table-responsive summary-table-scroll">
                    <table class="table table-hover align-middle mb-0 ui-table text-nowrap">
                        <thead>
                            <tr>
                                <th>Lote</th>
                                <th>Producto</th>
                                <th>Stock</th>
                                <th>Vencimiento</th>
                                <th>Días</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lotesPorVencer as $lote)
                                @php
                                    $dias = (int) floor(\Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($lote->fecha_vencimiento)->startOfDay(), false));
                                @endphp
                                <tr>
                                    <td data-label="Lote">
                                        LT-{{ $lote->numero_lote }}
                                    </td>

                                    <td data-label="Producto">
                                        {{ $lote->producto->nombre }}
                                    </td>

                                    <td data-label="Stock">
                                        {{ $lote->stock_actual }}
                                    </td>

                                    <td data-label="Vencimiento" class="fw-bold text-danger">
                                        {{ \Carbon\Carbon::parse($lote->fecha_vencimiento)->format('d/m/Y') }}
                                    </td>

                                    <td data-label="Días">
                                        @if($dias < 0)
                                            <span class="ui-badge ui-badge-danger">Vencido</span>
                                        @elseif($dias === 0)
                                            <span class="ui-badge ui-badge-danger">Vence hoy</span>
                                        @elseif($dias === 1)
                                            <span class="ui-badge ui-badge-danger">1 día</span>
                                        @else
                                            <span class="ui-badge {{ $dias <= 10 ? 'ui-badge-danger' : 'ui-badge-warning' }}">
                                                {{ $dias }} días
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="summary-empty"><i data-lucide="shield-check" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>No hay lotes próximos a vencer.</span></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

</div>

@endsection

@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {

        const ctx = document.getElementById('miniFinanceChart');

        if (ctx) {
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Inversión', 'Margen'],
                    datasets: [{
                        data: [
                            {{ $inversion }},
                            {{ max($margenPotencial, 0) }}
                        ],
                        backgroundColor: [
                            '#38bdf8',
                            '#22c55e'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    cutout: '72%',
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }

    });
</script>
<script>
document.addEventListener("DOMContentLoaded", () => {

    const criticalFilters = document.querySelectorAll('[data-critical-filter]');
    const criticalRows = document.querySelectorAll('[data-critical-state]');
    const criticalCount = document.getElementById('critical-products-count');
    const criticalEmpty = document.getElementById('critical-products-empty');
    let activeCriticalFilter = null;

    const applyCriticalFilter = () => {
        let visibleRows = 0;

        criticalRows.forEach(row => {
            const isVisible = !activeCriticalFilter || row.dataset.criticalState === activeCriticalFilter;
            row.classList.toggle('d-none', !isVisible);
            if (isVisible) visibleRows++;
        });

        criticalFilters.forEach(button => {
            const isActive = button.dataset.criticalFilter === activeCriticalFilter;
            button.classList.toggle('active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });

        if (criticalCount) criticalCount.textContent = visibleRows;
        if (criticalEmpty) criticalEmpty.classList.toggle('d-none', visibleRows !== 0);
    };

    criticalFilters.forEach(button => {
        button.addEventListener('click', () => {
            const selectedFilter = button.dataset.criticalFilter;
            activeCriticalFilter = activeCriticalFilter === selectedFilter ? null : selectedFilter;
            applyCriticalFilter();
        });
    });

    const counters = document.querySelectorAll('.counter');

    counters.forEach(counter => {
        const update = () => {
            const target = +counter.getAttribute('data-target');
            const current = +counter.innerText;
            const increment = target / 40;

            if (current < target) {
                counter.innerText = Math.ceil(current + increment);
                setTimeout(update, 20);
            } else {
                counter.innerText = target;
            }
        };
        update();
    });

    // Para dinero
    const moneyCounters = document.querySelectorAll('.counter-money');

    moneyCounters.forEach(counter => {
        const updateMoney = () => {
            const target = +counter.getAttribute('data-target');
            const current = parseFloat(counter.innerText.replace('S/','')) || 0;
            const increment = target / 40;

            if (current < target) {
                counter.innerText = "S/ " + (current + increment).toFixed(2);
                setTimeout(updateMoney, 20);
            } else {
                counter.innerText = "S/ " + target.toFixed(2);
            }
        };
        updateMoney();
    });

});
</script>
@endpush
