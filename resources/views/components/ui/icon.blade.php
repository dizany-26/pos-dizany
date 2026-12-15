@props([
    'name',
    'size' => 18,
    'strokeWidth' => 1.85,
    'label' => null,
])

@php
    $a11yAttributes = $label
        ? ['role' => 'img', 'aria-label' => $label]
        : ['aria-hidden' => 'true'];
@endphp

<i
    data-lucide="{{ $name }}"
    width="{{ $size }}"
    height="{{ $size }}"
    stroke-width="{{ $strokeWidth }}"
    {{ $attributes->merge($a11yAttributes)->class(['dz-icon']) }}
></i>
