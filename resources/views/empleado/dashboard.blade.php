@extends('layouts.app')

@section('header-back')
<button type="button" class="btn-header-back" onclick="history.back()" aria-label="Volver">
    <x-ui.icon name="arrow-left" size="16" />
</button>
@endsection

@section('header-title', 'Dashboard')
@section('header-buttons')@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    <x-ui.page-header
        eyebrow="Panel de turno"
        :title="'Hola, ' . Auth::user()->nombre"
        :subtitle="now()->locale('es')->translatedFormat('l, d \d\e F \d\e Y')"
        icon="clock"
    >
        <x-slot:actions>
            @php
                $shiftVariant = $caja?->estado === 'abierta' ? 'success' : ($caja ? 'warning' : 'secondary');
                $shiftLabel = $caja?->estado === 'abierta' ? 'Caja abierta' : ($caja ? 'Cierre pendiente' : 'Sin caja asignada');
            @endphp
            <div class="d-flex flex-column align-items-end">
                <x-ui.badge :variant="$shiftVariant">
                    <x-ui.icon :name="$caja?->estado === 'abierta' ? 'check-circle-2' : 'clock'" size="13" />
                    <span>{{ $shiftLabel }}</span>
                </x-ui.badge>
                <small class="text-muted mt-1">
                    {{ $caja?->abierta_en ? 'Desde ' . $caja->abierta_en->format('H:i') : 'Solicita la apertura al administrador' }}
                </small>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    @if(Auth::user()->tienePermiso('ventas'))
    <section class="ds-kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
        <x-ui.kpi label="Ventas realizadas hoy" :value="$resumen['cantidad']" meta="Operaciones completadas en turno" icon="receipt" tone="primary" />
        <x-ui.kpi label="Total vendido por ti" :value="'S/ ' . number_format($resumen['total'], 2)" meta="Acumulado de tu turno" icon="coins" tone="success" />
        <x-ui.kpi label="Ventas pendientes" :value="$resumen['pendientes']" meta="Por cobrar o cerrar" icon="clock" tone="warning" />
    </section>
    @endif

    <x-ui.card title="¿Qué deseas hacer?" subtitle="Accesos rápidos de operación">
        <div class="ds-quick-actions-grid">
            @if(Auth::user()->tienePermiso('ventas'))
                <a href="{{ route('ventas.index') }}" class="ds-quick-tile">
                    <span class="ds-quick-tile-icon"><x-ui.icon name="shopping-cart" size="20" /></span>
                    <span class="flex-grow-1 min-w-0">
                        <strong class="d-block">Nueva venta</strong>
                        <small class="text-muted">Registrar una operación</small>
                    </span>
                    <x-ui.icon name="arrow-right" size="16" class="text-muted" />
                </a>
            @endif
            @if(Auth::user()->tienePermiso('clientes'))
                <a href="{{ route('clientes.index') }}" class="ds-quick-tile">
                    <span class="ds-quick-tile-icon"><x-ui.icon name="users" size="20" /></span>
                    <span class="flex-grow-1 min-w-0">
                        <strong class="d-block">Clientes</strong>
                        <small class="text-muted">Consultar y registrar</small>
                    </span>
                    <x-ui.icon name="arrow-right" size="16" class="text-muted" />
                </a>
            @endif
            @if(Auth::user()->tienePermiso('productos'))
                <a href="{{ route('productos.index') }}" class="ds-quick-tile">
                    <span class="ds-quick-tile-icon"><x-ui.icon name="package" size="20" /></span>
                    <span class="flex-grow-1 min-w-0">
                        <strong class="d-block">Productos</strong>
                        <small class="text-muted">Consultar stock y precios</small>
                    </span>
                    <x-ui.icon name="arrow-right" size="16" class="text-muted" />
                </a>
            @endif
            @if(Auth::user()->tienePermiso('movimientos'))
                <a href="{{ route('movimientos.index') }}" class="ds-quick-tile">
                    <span class="ds-quick-tile-icon"><x-ui.icon name="layers" size="20" /></span>
                    <span class="flex-grow-1 min-w-0">
                        <strong class="d-block">Mi turno</strong>
                        <small class="text-muted">Revisar mis movimientos</small>
                    </span>
                    <x-ui.icon name="arrow-right" size="16" class="text-muted" />
                </a>
            @endif
            @if(Auth::user()->tienePermiso('gastos'))
                <a href="{{ route('gastos.index') }}" class="ds-quick-tile">
                    <span class="ds-quick-tile-icon"><x-ui.icon name="wallet" size="20" /></span>
                    <span class="flex-grow-1 min-w-0">
                        <strong class="d-block">Registrar gasto</strong>
                        <small class="text-muted">Gastos autorizados del turno</small>
                    </span>
                    <x-ui.icon name="arrow-right" size="16" class="text-muted" />
                </a>
            @endif
        </div>
    </x-ui.card>

    @if(Auth::user()->tienePermiso('ventas'))
    <x-ui.card title="Tus últimas ventas de hoy" subtitle="Actividad reciente en tu caja">
        <x-slot:actions>
            <x-ui.badge variant="primary">{{ $ultimasVentas->count() }} registradas</x-ui.badge>
        </x-slot:actions>

        @if($ultimasVentas->isEmpty())
            <x-ui.empty icon="receipt" title="Aún no registraste ventas hoy" description="Abre Caja POS para registrar tu primera venta del turno." />
        @else
            <x-ui.table compact="true">
                <x-slot:head>
                    <tr>
                        <th>Cliente</th>
                        <th>Total</th>
                        <th class="text-end">Hora</th>
                    </tr>
                </x-slot:head>
                @foreach($ultimasVentas as $venta)
                    <tr>
                        <td>{{ $venta->cliente->nombre ?? 'Sin cliente' }}</td>
                        <td class="fw-bold ds-num">S/ {{ number_format($venta->total, 2) }}</td>
                        <td class="text-end text-muted ds-num">{{ $venta->fecha->format('H:i') }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    @endif
</div>
@endsection
