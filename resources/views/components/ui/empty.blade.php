@props([
    'icon' => 'inbox',
    'title' => 'Sin registros',
    'description' => null,
])

<div {{ $attributes->class(['ds-empty']) }}>
    <div class="ds-empty-icon">
        <x-ui.icon :name="$icon" size="22" />
    </div>
    <h6 class="ds-empty-title">{{ $title }}</h6>
    @if($description)
        <p class="ds-empty-desc">{{ $description }}</p>
    @endif
    @if(trim((string) $slot) !== '')
        <div class="mt-2">
            {{ $slot }}
        </div>
    @endif
</div>
