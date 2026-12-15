@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'hint' => null,
    'error' => null,
    'searchable' => false,
    'native' => false,
])

@php
    $selectId = $id ?? $name;
    $errorMsg = $error ?: ($name && isset($errors) ? $errors->first($name) : null);
@endphp

<div class="mb-3">
    @if($label)
        <label @if($selectId) for="{{ $selectId }}" @endif class="form-label ds-label">{{ $label }}</label>
    @endif
    <select
        @if($name) name="{{ $name }}" @endif
        @if($selectId) id="{{ $selectId }}" @endif
        @if($searchable) data-select-search="true" @endif
        @if($native) data-native-select @endif
        {{ $attributes->class(['form-select ds-select', 'is-invalid' => (bool) $errorMsg]) }}
    >
        {{ $slot }}
    </select>
    @if($hint)
        <div class="form-text text-muted small mt-1">{{ $hint }}</div>
    @endif
    @if($errorMsg)
        <div class="invalid-feedback d-block">{{ $errorMsg }}</div>
    @endif
</div>
