@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'size' => 'md',
    'iconOnly' => false,
    'loading' => false,
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'ds-btn-secondary ui-btn-secondary',
        'outline' => 'ds-btn-outline ui-btn-outline',
        'ghost' => 'ds-btn-ghost ui-btn-ghost',
        'danger', 'destructive' => 'ds-btn-danger ui-btn-danger',
        'danger-solid' => 'ds-btn-danger ui-btn-danger is-solid',
        'success' => 'ds-btn-success ui-btn-success',
        'warning' => 'ds-btn-warning ui-btn-warning',
        'info' => 'ds-btn-info ui-btn-info',
        default => 'ds-btn-primary ui-btn-primary',
    };
    $sizeClass = match ($size) {
        'sm', 'compact' => 'ds-btn-sm',
        'lg' => 'ds-btn-lg',
        default => '',
    };
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->class(['ds-btn ui-btn', $variantClass, $sizeClass, 'ds-btn-icon' => $iconOnly, 'is-loading' => $loading]) }}>
        @if($loading)
            <x-ui.icon name="loader-2" size="15" class="spin" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['ds-btn ui-btn', $variantClass, $sizeClass, 'ds-btn-icon' => $iconOnly, 'is-loading' => $loading]) }} @disabled($loading)>
        @if($loading)
            <x-ui.icon name="loader-2" size="15" class="spin" />
        @endif
        {{ $slot }}
    </button>
@endif
