@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'hint' => null,
    'error' => null,
])

@php
    $inputId = $id ?? $name;
    $errorMsg = $error ?: ($name && isset($errors) ? $errors->first($name) : null);
@endphp

<div class="mb-3">
    @if($label)
        <label @if($inputId) for="{{ $inputId }}" @endif class="form-label ds-label">{{ $label }}</label>
    @endif
    <input
        type="{{ $type }}"
        @if($name) name="{{ $name }}" @endif
        @if($inputId) id="{{ $inputId }}" @endif
        {{ $attributes->class(['form-control ds-input', 'is-invalid' => (bool) $errorMsg]) }}
    >
    @if($hint)
        <div class="form-text text-muted small mt-1">{{ $hint }}</div>
    @endif
    @if($errorMsg)
        <div class="invalid-feedback d-block">{{ $errorMsg }}</div>
    @endif
</div>
