@props([
    'label',
    'value' => null,
    'meta' => null,
    'icon' => 'activity',
    'tone' => 'primary',
    'valueId' => null,
])

<div {{ $attributes->merge(['data-tone' => $tone])->class(['ds-kpi']) }}>
    <div class="ds-kpi-top">
        <span class="ds-kpi-label">{{ $label }}</span>
        <span class="ds-kpi-icon" aria-hidden="true">
            <x-ui.icon :name="$icon" size="18" />
        </span>
    </div>
    @if(isset($customValue))
        <div class="ds-kpi-value" @if($valueId) id="{{ $valueId }}" @endif>{{ $customValue }}</div>
    @else
        <div class="ds-kpi-value" @if($valueId) id="{{ $valueId }}" @endif>{{ $value }}</div>
    @endif
    @if($meta || trim((string) $slot) !== '')
        <div class="ds-kpi-meta">
            {{ $meta }}{{ $slot }}
        </div>
    @endif
</div>
