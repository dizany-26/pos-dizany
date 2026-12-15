@props([
    'paginator' => null,
])

@if($paginator && method_exists($paginator, 'hasPages') && $paginator->hasPages())
    <div {{ $attributes->class(['ds-pagination', 'd-flex', 'justify-content-end', 'mt-3']) }}>
        {{ $paginator->links() }}
    </div>
@endif
