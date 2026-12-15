@props([
    'variant' => 'info',
    'title' => null,
])

@php
    $icon = match ($variant) {
        'success' => 'check-circle-2',
        'warning' => 'triangle-alert',
        'danger' => 'alert-circle',
        default => 'info',
    };
@endphp

<div {{ $attributes->merge(['data-variant' => $variant, 'role' => 'status'])->class(['ds-toast']) }}>
    <x-ui.icon :name="$icon" size="18" class="flex-shrink-0" />
    <div class="flex-grow-1 small">
        @if($title)
            <div class="fw-bold mb-1">{{ $title }}</div>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
