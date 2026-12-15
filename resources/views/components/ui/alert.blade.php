@props([
    'variant' => 'info',
    'title' => null,
    'icon' => null,
    'dismissible' => false,
])

@php
    $resolvedIcon = $icon ?? match ($variant) {
        'success' => 'check-circle-2',
        'warning' => 'triangle-alert',
        'danger', 'destructive' => 'alert-circle',
        default => 'info',
    };
@endphp

<div {{ $attributes->merge(['data-variant' => $variant, 'role' => 'alert'])->class(['ds-alert']) }}>
    <x-ui.icon :name="$resolvedIcon" size="18" class="mt-0.5 flex-shrink-0" />
    <div class="flex-grow-1 min-w-0">
        @if($title)
            <div class="fw-bold mb-1">{{ $title }}</div>
        @endif
        <div>{{ $slot }}</div>
    </div>
    @if($dismissible)
        <button type="button" class="btn-close btn-sm ms-auto" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    @endif
</div>
