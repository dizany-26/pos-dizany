@props([
    'type' => 'skeleton',
    'rows' => 3,
    'label' => 'Cargando...',
])

@if($type === 'spinner')
    <div {{ $attributes->class(['d-inline-flex', 'align-items-center', 'gap-2', 'text-muted', 'small']) }} role="status">
        <x-ui.icon name="loader-2" size="16" class="spin" />
        <span>{{ $label }}</span>
    </div>
@else
    <div {{ $attributes->class(['d-flex', 'flex-column', 'gap-2']) }} role="status" aria-label="{{ $label }}">
        @for($i = 0; $i < (int) $rows; $i++)
            <span class="ds-skeleton" style="height: 16px; width: {{ $i % 2 === 0 ? '100%' : '76%' }};"></span>
        @endfor
    </div>
@endif
