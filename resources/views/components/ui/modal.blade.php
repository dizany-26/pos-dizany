@props([
    'id',
    'title',
    'size' => null,
    'centered' => true,
    'icon' => null,
])

@php
    $dialogClass = trim(implode(' ', array_filter([
        'modal-dialog',
        $centered ? 'modal-dialog-centered' : null,
        $size ? 'modal-' . $size : null,
    ])));
@endphp

<div class="modal fade ds-modal" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
    <div class="{{ $dialogClass }}">
        <div {{ $attributes->class(['modal-content']) }}>
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $id }}Label">
                    @if($icon)
                        <x-ui.icon :name="$icon" size="18" class="text-primary" />
                    @endif
                    <span>{{ $title }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="modal-footer">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
