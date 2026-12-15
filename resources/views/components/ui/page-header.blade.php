@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'icon' => null,
])

<div {{ $attributes->class(['ds-page-header']) }}>
    <div class="min-w-0">
        @if($eyebrow)
            <div class="ds-page-eyebrow">
                @if($icon)
                    <x-ui.icon :name="$icon" size="14" />
                @endif
                <span>{{ $eyebrow }}</span>
            </div>
        @endif
        <h1 class="ds-page-title">{{ $title }}</h1>
        @if($subtitle)
            <p class="ds-page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="ds-page-actions">
            {{ $actions }}
        </div>
    @endisset
</div>
