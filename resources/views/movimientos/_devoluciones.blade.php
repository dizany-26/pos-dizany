<div class="return-summary-grid">
    <x-ui.kpi label="Devoluciones" icon="rotate-ccw" tone="primary" value="{{ $resumenDevoluciones['operaciones'] }}" class="h-100" />
    <x-ui.kpi label="Productos devueltos" icon="boxes" tone="info" value="{{ $resumenDevoluciones['productos'] }}" class="h-100" />
    <x-ui.kpi label="Importe devuelto" icon="receipt" tone="warning" value="S/ {{ number_format($resumenDevoluciones['importe'], 2) }}" class="h-100" />
    <x-ui.kpi label="Dinero reembolsado" icon="wallet" tone="danger" class="h-100">
        <x-slot:customValue><span class="text-danger">S/ {{ number_format($resumenDevoluciones['reembolsado'], 2) }}</span></x-slot:customValue>
    </x-ui.kpi>
</div>

<div class="return-toolbar">
    <div>
        <h4 class="h5 fw-bold mb-1">Historial de devoluciones</h4>
        <small class="text-muted">Operaciones vinculadas a su venta original.</small>
    </div>
    <button type="button" class="ds-btn ds-btn-primary js-open-return">
        <x-ui.icon name="rotate-ccw" size="15" /> Nueva devolución
    </button>
</div>

<x-ui.table>
    <x-slot:head>
        <tr>
            <th>Fecha</th>
            <th>Devolución</th>
            <th>Venta original</th>
            <th>Productos</th>
            <th>Responsable</th>
            <th class="text-end">Importe</th>
            <th class="text-end">Reembolso</th>
            <th>Estado fiscal</th>
        </tr>
    </x-slot:head>
    @forelse($devoluciones as $devolucion)
        <tr>
            <td>{{ $devolucion->fecha->format('d/m/Y') }}<small class="d-block text-muted">{{ $devolucion->fecha->format('h:i A') }}</small></td>
            <td><strong>{{ $devolucion->codigo }}</strong><small class="d-block text-muted">{{ $devolucion->motivo }}</small></td>
            <td class="ds-mono">{{ $devolucion->venta->serie }}-{{ str_pad((string)$devolucion->venta->correlativo, 6, '0', STR_PAD_LEFT) }}<small class="d-block text-muted font-sans">{{ $devolucion->venta->cliente?->nombre ?? 'Público general' }}</small></td>
            <td>@foreach($devolucion->detalles as $detalle)<span class="d-block small">{{ $detalle->cantidad }} × {{ $detalle->detalleVenta?->producto?->nombre ?? 'Producto' }}</span>@endforeach</td>
            <td>{{ $devolucion->usuario?->nombre ?? '—' }}</td>
            <td class="text-end fw-bold ds-num">S/ {{ number_format($devolucion->importe_total, 2) }}</td>
            <td class="text-end text-danger fw-bold ds-num">
                S/ {{ number_format($devolucion->monto_reembolsado, 2) }}
                @if($devolucion->metodo_reembolso)<small class="d-block text-muted fw-normal">{{ ucfirst($devolucion->metodo_reembolso) }}</small>@endif
                @if($devolucion->reduccion_saldo > 0)<small class="d-block text-warning fw-normal">Saldo reducido: S/ {{ number_format($devolucion->reduccion_saldo, 2) }}</small>@endif
            </td>
            <td>
                @if($devolucion->requiere_nota_credito)
                    <x-ui.badge variant="warning">Requiere nota de crédito</x-ui.badge>
                @else
                    <x-ui.badge variant="success">Registrada</x-ui.badge>
                @endif
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="8">
                <x-ui.empty icon="rotate-ccw" title="Sin devoluciones en este periodo" description="Todavía no hay devoluciones registradas para estas fechas." />
            </td>
        </tr>
    @endforelse
</x-ui.table>
@if($devoluciones instanceof \Illuminate\Pagination\LengthAwarePaginator)
    <x-ui.pagination :paginator="$devoluciones->appends(request()->query())" />
@endif
