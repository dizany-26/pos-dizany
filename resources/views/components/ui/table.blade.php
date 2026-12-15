@props([
    'scroll' => false,
    'compact' => false,
])

<div {{ $attributes->class(['ds-table-card', 'ui-table-card']) }}>
    <div class="{{ $scroll ? 'ds-table-scroll' : 'table-responsive' }}">
        <table class="table ds-table ui-table align-middle mb-0 {{ $compact ? 'table-sm' : '' }}">
            @isset($head)
                <thead>
                    {{ $head }}
                </thead>
            @endisset
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>
