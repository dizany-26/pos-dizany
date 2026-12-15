@extends('layouts.app')

@section('header-back')
<button type="button" class="btn-header-back" onclick="history.back()" aria-label="Volver">
    <x-ui.icon name="arrow-left" size="16" />
</button>
@endsection

@section('header-title')
Dashboard
@endsection

@section('header-buttons')
<x-ui.button :href="route('ventas.index')" variant="primary" size="sm">
    <x-ui.icon name="shopping-cart" size="15" />
    <span>Ir a Caja POS</span>
</x-ui.button>
@endsection

@section('content')
<div class="d-flex flex-column gap-3">
    <section class="ds-kpi-grid ds-anim-reveal" aria-label="Indicadores operativos del día">
        <x-ui.kpi label="Balance operativo" meta="Flujo acumulado registrado" icon="wallet" tone="primary">
            <x-slot:customValue>
                <span class="counter" data-value="{{ $balance }}">S/ {{ number_format($balance, 2) }}</span>
            </x-slot:customValue>
        </x-ui.kpi>

        <x-ui.kpi label="Ingresos hoy" meta="Ventas y cobros del día" icon="trending-up" tone="success">
            <x-slot:customValue>
                <span class="counter text-success" data-value="{{ $ingresosHoy }}">S/ {{ number_format($ingresosHoy, 2) }}</span>
            </x-slot:customValue>
        </x-ui.kpi>

        <x-ui.kpi label="Gastos hoy" meta="Egresos registrados hoy" icon="trending-down" tone="danger">
            <x-slot:customValue>
                <span class="counter text-danger" data-value="{{ $egresosHoy }}">S/ {{ number_format($egresosHoy, 2) }}</span>
            </x-slot:customValue>
        </x-ui.kpi>

        <x-ui.kpi label="Pendientes" icon="clock" tone="warning">
            <x-slot:customValue>
                <div class="d-flex flex-column gap-1" style="font-size: 0.96rem;">
                    <span>Cobrar: <strong class="ds-num">S/ {{ number_format($porCobrar, 2) }}</strong></span>
                    <span class="text-muted fw-semibold">Pagar: <strong class="ds-num">S/ {{ number_format($porPagar, 2) }}</strong></span>
                </div>
            </x-slot:customValue>
        </x-ui.kpi>
    </section>

    <section class="ds-dashboard-split">
        <x-ui.card title="Flujo de caja (7 días)" subtitle="Comparativa diaria entre ingresos y egresos.">
            <div class="ds-chart-wrap">
                <canvas id="flujoCajaChart"></canvas>
            </div>
        </x-ui.card>

        <x-ui.card title="Últimos movimientos" subtitle="Operaciones recientes registradas en caja.">
            @if($ultimosMovimientos->isEmpty())
                <x-ui.empty
                    icon="coins"
                    title="No hay movimientos recientes"
                    description="Las ventas, cobros y gastos aparecerán aquí conforme operes."
                />
            @else
                <div class="ds-movement-list">
                    @foreach($ultimosMovimientos as $m)
                        <div class="ds-movement-item">
                            <div class="ds-movement-item-left">
                                <span class="ds-movement-dot {{ $m->tipo === 'ingreso' ? 'is-in' : 'is-out' }}">
                                    <x-ui.icon :name="$m->tipo === 'ingreso' ? 'arrow-down-right' : 'arrow-up-right'" size="16" />
                                </span>
                                <div class="min-w-0">
                                    <div class="fw-semibold small text-truncate">{{ $m->concepto }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ \Carbon\Carbon::parse($m->fecha)->format('d/m/Y') }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="fw-bold small ds-num {{ $m->tipo === 'ingreso' ? 'text-success' : 'text-danger' }}">
                                    {{ $m->tipo === 'ingreso' ? '+' : '-' }} S/ {{ number_format($m->monto, 2) }}
                                </div>
                                <x-ui.badge :variant="$m->estado === 'pagado' ? 'success' : 'warning'" class="mt-1">
                                    {{ ucfirst($m->estado) }}
                                </x-ui.badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </section>

    @php
        $statusVariant = $balance > 0 ? 'success' : ($balance < 0 ? 'danger' : 'info');
        $statusIcon = $balance > 0 ? 'trending-up' : ($balance < 0 ? 'triangle-alert' : 'info');
    @endphp
    <x-ui.alert :variant="$statusVariant" title="Estado del negocio" :icon="$statusIcon">
        @if($balance > 0)
            El flujo operativo acumulado es positivo. Buen ritmo de ventas.
        @elseif($balance < 0)
            El flujo operativo acumulado es negativo. Revisa las ventas y gastos pequeños.
        @else
            No hay movimientos suficientes para analizar el flujo.
        @endif
    </x-ui.alert>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
window.dashboardLabels = @json($labels);
window.dashboardIngresos = @json($ingresosData);
window.dashboardEgresos = @json($egresosData);
</script>
<script src="{{ asset('js/dashboard.js') }}"></script>
@endpush
