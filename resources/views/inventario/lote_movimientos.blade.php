@extends('layouts.app')

{{-- BOTÓN ATRÁS --}}
@section('header-back')
<button class="btn-header-back" onclick="history.back()">
    <i data-lucide="arrow-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
</button>
@endsection

{{-- TÍTULO --}}
@section('header-title')
Movimientos del lote
@endsection

{{-- ACCIONES HEADER --}}
@section('header-buttons')
<a href="{{ route('inventario.lotes') }}" class="btn-gasto">
    <i data-lucide="layers" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
    <span class="btn-text">Volver a lotes</span>
</a>
@endsection

@section('content')
<div class="container-fluid px-3 my-4 d-flex flex-column gap-3">

    {{-- RESUMEN DEL LOTE HOMOLOGADO --}}
    <section class="ds-kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));">
        <div class="ds-kpi" data-tone="primary">
            <div class="ds-kpi-top">
                <span class="ds-kpi-label">Producto</span>
                <span class="ds-kpi-icon" aria-hidden="true"><x-ui.icon name="package" size="18" /></span>
            </div>
            <div class="ds-kpi-value" style="font-size: 1.08rem;">{{ $lote->producto->nombre ?? '—' }}</div>
            <div class="ds-kpi-meta">{{ \Illuminate\Support\Str::limit($lote->producto->descripcion ?? 'Sin descripción', 72) }}</div>
        </div>

        <div class="ds-kpi" data-tone="info">
            <div class="ds-kpi-top">
                <span class="ds-kpi-label">N.º Lote y Comprobante</span>
                <span class="ds-kpi-icon" aria-hidden="true"><x-ui.icon name="file-text" size="18" /></span>
            </div>
            <div class="ds-kpi-value ds-mono" style="font-size: 1.15rem;">LT-{{ str_pad($lote->numero_lote, 5, '0', STR_PAD_LEFT) }}</div>
            <div class="ds-kpi-meta">Comprobante: {{ $lote->codigo_comprobante ?: 'Sin comprobante' }}</div>
        </div>

        <div class="ds-kpi" data-tone="{{ $lote->stock_actual > 0 ? 'success' : 'danger' }}">
            <div class="ds-kpi-top">
                <span class="ds-kpi-label">Stock disponible</span>
                <span class="ds-kpi-icon" aria-hidden="true"><x-ui.icon name="layers" size="18" /></span>
            </div>
            <div class="ds-kpi-value ds-num">{{ $lote->stock_actual }} <span class="text-muted fw-semibold" style="font-size: 0.9rem;">/ {{ $lote->stock_inicial }} unds.</span></div>
            <div class="ds-kpi-meta">Unidades actuales vs. ingreso inicial</div>
        </div>
    </section>

    {{-- TABLA DE MOVIMIENTOS --}}
    <div class="card ui-card container-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0 fw-semibold d-inline-flex align-items-center gap-2">
                <x-ui.icon name="history" size="17" class="text-primary" />
                <span>Historial de movimientos del lote</span>
            </h5>
            <span class="ui-badge ui-badge-secondary">{{ $movimientos->total() }} {{ $movimientos->total() === 1 ? 'registro' : 'registros' }}</span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive ui-scroll lote-movimientos-scroll">
                <table class="table table-hover align-middle mb-0 ui-table lote-movimientos-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-center">Stock antes</th>
                            <th class="text-center">Stock después</th>
                            <th>Motivo</th>
                            <th>Usuario</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($movimientos as $m)

                            @php
                                $icon = match($m->tipo) {
                                    'ingreso' => 'arrow-down-right',
                                    'venta'   => 'shopping-cart',
                                    'ajuste'  => 'sliders-horizontal',
                                    'edicion' => 'pencil',
                                    default   => 'info'
                                };

                                $badge = match($m->tipo) {
                                    'ingreso' => 'success',
                                    'venta'   => 'primary',
                                    'ajuste'  => 'warning',
                                    'edicion' => 'secondary',
                                    default   => 'info'
                                };
                            @endphp

                            <tr class="lote-movimiento-card">
                                <td data-label="Fecha" class="ds-num">
                                    {{ \Carbon\Carbon::parse($m->creado_en)->format('d/m/Y H:i') }}
                                </td>

                                <td data-label="Tipo">
                                    <span class="ui-badge ui-badge-{{ $badge }}">
                                        <x-ui.icon :name="$icon" size="13" />
                                        <span>{{ ucfirst($m->tipo) }}</span>
                                    </span>
                                </td>

                                <td data-label="Cantidad" class="text-center fw-semibold ds-num">
                                    @if($m->cantidad > 0)
                                        <span class="text-success">+{{ $m->cantidad }}</span>
                                    @elseif($m->cantidad < 0)
                                        <span class="text-danger">{{ $m->cantidad }}</span>
                                    @else
                                        —
                                    @endif
                                </td>

                                <td data-label="Stock antes" class="text-center ds-num">
                                    {{ $m->stock_antes }}
                                </td>

                                <td data-label="Stock después" class="text-center fw-bold ds-num">
                                    {{ $m->stock_despues }}
                                </td>

                                <td data-label="Motivo">
                                    {{ $m->motivo ?: '—' }}
                                </td>

                                <td data-label="Usuario">
                                    {{ $m->usuario->nombre ?? 'Sistema' }}
                                </td>
                            </tr>

                        @empty
                            <tr class="lote-movimiento-empty">
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <x-ui.icon name="history" size="24" class="d-block mx-auto mb-2 text-subtle" />
                                    No hay movimientos registrados para este lote.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>
        </div>

        @if($movimientos->hasPages())
            <div class="card-footer d-flex justify-content-end">
                {{ $movimientos->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
