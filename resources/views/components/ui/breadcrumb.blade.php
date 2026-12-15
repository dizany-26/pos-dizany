@props([
    'items' => [],
])

@if(count($items))
<nav aria-label="Ruta de navegación">
    <ol {{ $attributes->class(['ds-breadcrumb']) }}>
        @foreach($items as $index => $item)
            @php
                $isLast = $index === count($items) - 1;
                $label = is_array($item) ? ($item['label'] ?? '') : (string) $item;
                $url = is_array($item) ? ($item['url'] ?? null) : null;
            @endphp
            @if($index > 0)
                <li aria-hidden="true"><x-ui.icon name="chevron-right" size="13" /></li>
            @endif
            <li @class(['is-current' => $isLast])>
                @if(!$isLast && $url)
                    <a href="{{ $url }}">{{ $label }}</a>
                @else
                    <span>{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@endif
