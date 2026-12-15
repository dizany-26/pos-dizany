@props([
    'label' => 'Opciones',
    'icon' => 'more-vertical',
    'align' => 'end',
    'variant' => 'outline',
    'size' => 'sm',
])

<div {{ $attributes->class(['dropdown']) }}>
    <x-ui.button :variant="$variant" :size="$size" class="dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        @if($icon)
            <x-ui.icon :name="$icon" size="15" />
        @endif
        <span>{{ $label }}</span>
    </x-ui.button>
    <ul class="dropdown-menu {{ $align === 'end' ? 'dropdown-menu-end' : '' }}">
        {{ $slot }}
    </ul>
</div>
