@props([
    'name' => 'search',
    'value' => '',
    'placeholder' => 'Buscar...',
])

<div {{ $attributes->class(['ds-search', 'ui-search']) }}>
    <x-ui.icon name="search" size="16" />
    <input
        type="search"
        name="{{ $name }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->only(['id', 'autocomplete', 'aria-label', 'autofocus']) }}
    >
</div>
