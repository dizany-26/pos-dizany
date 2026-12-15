@props([
    'variant' => 'secondary',
])

@php
    $variantClass = match ($variant) {
        'primary' => 'ds-badge-primary ui-badge-primary',
        'success' => 'ds-badge-success ui-badge-success',
        'danger', 'destructive' => 'ds-badge-danger ui-badge-danger',
        'warning' => 'ds-badge-warning ui-badge-warning',
        'info' => 'ds-badge-info ui-badge-info',
        default => 'ds-badge-secondary ui-badge-secondary',
    };
@endphp

<span {{ $attributes->class(['ds-badge ui-badge', $variantClass]) }}>
    {{ $slot }}
</span>
