@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<div {{ $attributes->class(['ds-card', 'ui-card', 'p-0' => ! $padding]) }}>
    @if($title || isset($actions))
        <div class="ds-card-header {{ ! $padding ? 'px-3 pt-3' : '' }}">
            <div>
                @if($title)
                    <h5 class="ds-card-title">{{ $title }}</h5>
                @endif
                @if($subtitle)
                    <p class="ds-card-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="d-flex flex-wrap align-items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    {{ $slot }}

    @isset($footer)
        <div class="pt-3 mt-3 border-top">
            {{ $footer }}
        </div>
    @endisset
</div>
