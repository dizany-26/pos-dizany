@extends('layouts.app')

@section('header-back')
<button class="btn-header-back" type="button" onclick="history.back()"><i data-lucide="chevron-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></button>
@endsection

@section('header-title', 'Reportes')

@section('header-buttons')
<a class="report-header-action btn-movimientos-outline" href="{{ route('reportes.exportar', array_merge(['formato' => 'pdf'], request()->query())) }}"><i data-lucide="file-text" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Exportar PDF</span></a>
<a class="report-header-action btn-movimientos-outline" href="{{ route('reportes.exportar', array_merge(['formato' => 'csv'], request()->query())) }}"><i data-lucide="file-spreadsheet" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Exportar Excel</span></a>
@endsection


@section('content')
@php
    $money = fn ($value) => 'S/ '.number_format((float) $value, 2);
    $methodClass = fn ($value) => 'method-'.strtolower(str_replace([' ', 'é'], ['-', 'e'], (string) $value));
    $maxFlujo = max(1, (float) $flujo->max(fn ($d) => max($d['ventas'], $d['gastos'])));
@endphp

<div class="reports-page">
    <section class="reports-hero">
        <div>
            <span class="reports-eyebrow">INTELIGENCIA DEL NEGOCIO</span>
            <h1>Centro de reportes</h1>
            <p>{{ $filtros['es_admin'] ? 'Ventas, rentabilidad, caja e inventario en una sola vista.' : 'Consulta tus ventas y el resumen de tu caja en una sola vista.' }}</p>
        </div>
        <div class="reports-period"><i data-lucide="calendar" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span><small>Periodo analizado</small><strong>{{ \Carbon\Carbon::parse($filtros['desde'])->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($filtros['hasta'])->format('d/m/Y') }}</strong></span></div>
    </section>

    <form class="reports-filters" method="GET" action="{{ route('reportes.index') }}" id="reportFilters">
        <div class="report-filter-field"><label for="report-desde">Desde</label><input id="report-desde" type="text" name="desde" value="{{ $filtros['desde'] }}" data-report-date></div>
        <div class="report-filter-field"><label for="report-hasta">Hasta</label><input id="report-hasta" type="text" name="hasta" value="{{ $filtros['hasta'] }}" data-report-date></div>
        @if($filtros['es_admin'])
            <div class="report-filter-field"><label for="report-usuario">Responsable</label><select id="report-usuario" name="usuario_id"><option value="">Todos</option>@foreach($usuarios as $usuario)<option value="{{ $usuario->id }}" @selected($filtros['usuario_id'] === $usuario->id)>{{ $usuario->nombre }}</option>@endforeach</select></div>
        @endif
        <div class="report-filter-field"><label for="report-metodo">Método</label><select id="report-metodo" name="metodo"><option value="">Todos</option>@foreach($metodos as $key => $nombre)<option value="{{ $key }}" @selected($filtros['metodo'] === $key)>{{ $nombre }}</option>@endforeach</select></div>
        <div class="report-filter-field"><label for="report-estado">Estado</label><select id="report-estado" name="estado"><option value="">Vigentes</option><option value="pagado" @selected($filtros['estado'] === 'pagado')>Pagadas</option><option value="pendiente" @selected($filtros['estado'] === 'pendiente')>Pendientes</option><option value="anulada" @selected($filtros['estado'] === 'anulada')>Anuladas</option></select></div>
        <div class="report-filter-actions">
            <button type="submit" class="reports-filter-btn"><i data-lucide="filter" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Aplicar</button>
            <a href="{{ route('reportes.index') }}" class="reports-clear" title="Limpiar filtros"><i data-lucide="rotate-ccw" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></a>
        </div>
    </form>

    <section class="reports-kpis">
        <x-ui.kpi label="Ventas netas" icon="calculator" tone="primary" value="{{ $money($kpis['ventasTotal']) }}" meta="Brutas {{ $money($kpis['ventasBrutas']) }} · Dev. {{ $money($kpis['devolucionesTotal']) }}" class="h-100" />
        @if($filtros['es_admin'])
            <x-ui.kpi label="Costo vendido" icon="boxes" tone="info" value="{{ $money($kpis['costoVentas']) }}" meta="Mercadería despachada" class="h-100" />
            <x-ui.kpi label="Utilidad bruta" icon="trending-up" tone="success" value="{{ $money($kpis['utilidadBruta']) }}" meta="Antes de gastos" class="h-100" />
            <x-ui.kpi label="Gastos" icon="receipt" tone="danger" value="{{ $money($kpis['gastos']) }}" meta="Gastos operativos" class="h-100" />
            <x-ui.kpi label="Utilidad neta" icon="wallet" tone="success" value="{{ $money($kpis['utilidadNeta']) }}" meta="Bruta menos gastos" class="h-100" />
        @endif
        <x-ui.kpi label="Ticket promedio" icon="receipt" tone="warning" value="{{ $money($kpis['ticketPromedio']) }}" meta="Promedio por venta" class="h-100" />
    </section>

    <section class="reports-overview-grid">
        <article class="report-panel cashflow-panel">
            <div class="report-panel-heading"><div><span class="panel-kicker">TENDENCIA</span><h2>Flujo del periodo</h2></div><div class="chart-legend"><span><i class="legend-sales"></i>Ventas</span>@if($filtros['es_admin'])<span><i class="legend-expenses"></i>Gastos</span>@endif</div></div>
            <div class="flow-chart">
                @forelse($flujo as $day)
                    <div class="flow-day" title="{{ $day['dia'] }} · Ventas {{ $money($day['ventas']) }}{{ $filtros['es_admin'] ? ' · Gastos '.$money($day['gastos']) : '' }}">
                        <div class="flow-bars"><i class="flow-sale" style="height: {{ max(2, ($day['ventas'] / $maxFlujo) * 100) }}%"></i>@if($filtros['es_admin'])<i class="flow-expense" style="height: {{ max(2, ($day['gastos'] / $maxFlujo) * 100) }}%"></i>@endif</div><small>{{ $day['dia'] }}</small>
                    </div>
                @empty <div class="report-empty"><i data-lucide="pie-chart" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><p>Sin datos en el periodo.</p></div>@endforelse
            </div>
        </article>
        <article class="report-panel payment-panel">
            <div class="report-panel-heading"><div><span class="panel-kicker">COBROS</span><h2>Métodos de pago</h2></div></div>
            <div class="payment-list">
                @forelse($metodosPago as $metodo)
                    @php($percent = $kpis['ventasTotal'] > 0 ? ($metodo->total / $kpis['ventasTotal']) * 100 : 0)
                    <div class="payment-row"><div><span class="payment-name {{ $methodClass($metodo->metodo) }}">{{ ucfirst($metodo->metodo) }}</span><strong>{{ $money($metodo->total) }}</strong></div><div class="payment-track"><i style="width: {{ min(100, $percent) }}%"></i></div><small>{{ $metodo->operaciones }} operaciones · {{ number_format($percent, 1) }}%</small></div>
                @empty <div class="report-empty compact"><i data-lucide="wallet" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><p>Sin cobros registrados.</p></div>@endforelse
            </div>
        </article>
    </section>

    <nav class="reports-tabs" aria-label="Módulos del reporte">
        @php($reportTabs = $filtros['es_admin']
            ? ['ventas' => ['shopping-cart','Ventas'], 'productos' => ['package','Productos'], 'caja' => ['calculator','Caja'], 'creditos' => ['wallet','Créditos'], 'inventario' => ['warehouse','Inventario'], 'compras' => ['truck','Compras'], 'gastos' => ['receipt','Gastos'], 'clientes' => ['users','Clientes']]
            : ['ventas' => ['shopping-cart','Mis ventas'], 'caja' => ['calculator','Mi caja']])
        @foreach($reportTabs as $tab => [$icon, $label])
            <button type="button" data-report-tab="{{ $tab }}" @class(['active' => $loop->first])><x-ui.icon :name="$icon" size="15" /><span>{{ $label }}</span></button>
        @endforeach
    </nav>

    <section class="report-tab-pane active" data-report-pane="ventas">
        @include('reportes.partials.table', ['title' => 'Detalle de ventas', 'icon' => 'shopping-cart', 'headers' => ['Fecha','Comprobante','Cliente','Responsable','Método','Estado','Venta','Devuelto','Neto'], 'rows' => $ventasDetalle, 'type' => 'ventas'])
    </section>
    @if($filtros['es_admin'])
    <section class="report-tab-pane" data-report-pane="productos">
        @include('reportes.partials.table', ['title' => 'Rendimiento de productos', 'icon' => 'package', 'headers' => ['Producto','Categoría','Unidades','Ventas','Utilidad','Margen'], 'rows' => $productosVendidos, 'type' => 'productos'])
    </section>
    @endif
    <section class="report-tab-pane" data-report-pane="caja">
        @include('reportes.partials.table', ['title' => $filtros['es_admin'] ? 'Historial de cierres de caja' : 'Mis cierres de caja', 'icon' => 'calculator', 'headers' => ['Cajero','Apertura','Cierre','Inicial','Esperado','Contado','Diferencia','Estado'], 'rows' => $cajas, 'type' => 'caja'])
    </section>
    @if($filtros['es_admin'])
    <section class="report-tab-pane" data-report-pane="creditos">
        <div class="tab-summary"><div><small>Saldo por cobrar</small><strong>{{ $money($kpis['porCobrar']) }}</strong></div><p>Ventas pendientes dentro del periodo seleccionado.</p></div>
        @include('reportes.partials.table', ['title' => 'Cuentas por cobrar', 'icon' => 'wallet', 'headers' => ['Cliente','Compras','Consumo','Última compra','Deuda'], 'rows' => $clientes->where('deuda', '>', 0), 'type' => 'creditos'])
    </section>
    <section class="report-tab-pane" data-report-pane="inventario">
        <nav class="inventory-subtabs" aria-label="Secciones de inventario">
            <button type="button" class="active" data-inventory-tab="stock"><i data-lucide="triangle-alert" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Stock crítico <span>{{ count($stockBajo) }}</span></button>
            <button type="button" data-inventory-tab="vencimientos"><i data-lucide="calendar" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Próximos vencimientos <span>{{ count($vencimientos) }}</span></button>
        </nav>
        <div class="inventory-subpane active" data-inventory-pane="stock">
            @include('reportes.partials.table', ['title' => 'Stock crítico', 'icon' => 'triangle-alert', 'headers' => ['Producto','Categoría','Stock','Mínimo','Estado'], 'rows' => $stockBajo, 'type' => 'inventario'])
        </div>
        <div class="inventory-subpane" data-inventory-pane="vencimientos">
            @include('reportes.partials.table', ['title' => 'Próximos vencimientos (60 días)', 'icon' => 'calendar', 'headers' => ['Lote','Producto','Stock','Vencimiento','Días'], 'rows' => $vencimientos, 'type' => 'vencimientos'])
        </div>
    </section>
    <section class="report-tab-pane" data-report-pane="compras">
        <div class="tab-summary"><div><small>Compras registradas</small><strong>{{ $money($kpis['comprasTotal']) }}</strong></div><p>Ingreso de mercadería del periodo.</p></div>
        @include('reportes.partials.table', ['title' => 'Compras por comprobante', 'icon' => 'truck', 'headers' => ['Fecha','Comprobante','Proveedor','Productos','Total','Pagado','Saldo','Estado'], 'rows' => $compras, 'type' => 'compras'])
    </section>
    <section class="report-tab-pane" data-report-pane="gastos">
        @include('reportes.partials.table', ['title' => 'Gastos operativos', 'icon' => 'receipt', 'headers' => ['Fecha','Descripción','Método','Responsable','Monto'], 'rows' => $gastosDetalle, 'type' => 'gastos'])
    </section>
    <section class="report-tab-pane" data-report-pane="clientes">
        @include('reportes.partials.table', ['title' => 'Comportamiento de clientes', 'icon' => 'users', 'headers' => ['Cliente','Compras','Consumo','Última compra','Deuda'], 'rows' => $clientes, 'type' => 'clientes'])
    </section>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/reportes.js') }}?v={{ filemtime(public_path('js/reportes.js')) }}"></script>
@endpush
