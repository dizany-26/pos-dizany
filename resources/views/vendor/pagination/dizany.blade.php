@if ($paginator->hasPages())
    @php
        $hasLastPage = method_exists($paginator, 'lastPage');
        $currentPage = $paginator->currentPage();
        $lastPage = $hasLastPage ? $paginator->lastPage() : $currentPage;

        $compactItems = [];
        if ($hasLastPage) {
            if ($lastPage <= 6) {
                $compactItems = range(1, $lastPage);
            } elseif ($currentPage <= 3) {
                $compactItems = [1, 2, 3, '...', $lastPage - 1, $lastPage];
            } elseif ($currentPage >= $lastPage - 2) {
                $compactItems = [1, 2, '...', $lastPage - 2, $lastPage - 1, $lastPage];
            } else {
                $compactItems = [1, '...', $currentPage, '...', $lastPage];
            }
        }
    @endphp

    <nav class="ds-pagination-nav" aria-label="Paginación">
        {{-- PC, tablet y móvil horizontal: numeración expandida --}}
        <ul class="pagination ds-pagination-list ds-pagination-list--full">
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true" aria-label="Anterior">
                    <span class="page-link ds-page-arrow" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                    </span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link ds-page-arrow" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Anterior" title="Anterior">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="page-item disabled ds-page-ellipsis" aria-disabled="true">
                        <span class="page-link" aria-hidden="true">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $currentPage)
                            <li class="page-item active" aria-current="page">
                                <span class="page-link">{{ $page }}</span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $url }}" aria-label="Página {{ $page }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link ds-page-arrow" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Siguiente" title="Siguiente">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true" aria-label="Siguiente">
                    <span class="page-link ds-page-arrow" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                </li>
            @endif
        </ul>

        {{-- Móvil vertical: una sola fila compacta (< 1 2 3 ... 20 21 >) --}}
        <ul class="pagination ds-pagination-list ds-pagination-list--compact">
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true" aria-label="Anterior">
                    <span class="page-link ds-page-arrow" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                    </span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link ds-page-arrow" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Anterior" title="Anterior">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                </li>
            @endif

            @if ($hasLastPage)
                @foreach ($compactItems as $item)
                    @if ($item === '...')
                        <li class="page-item disabled ds-page-ellipsis" aria-disabled="true">
                            <span class="page-link" aria-hidden="true">…</span>
                        </li>
                    @elseif ($item === $currentPage)
                        <li class="page-item active" aria-current="page">
                            <span class="page-link">{{ $item }}</span>
                        </li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="{{ $paginator->url($item) }}" aria-label="Página {{ $item }}">{{ $item }}</a>
                        </li>
                    @endif
                @endforeach
            @else
                <li class="page-item active" aria-current="page">
                    <span class="page-link">{{ $currentPage }}</span>
                </li>
            @endif

            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link ds-page-arrow" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Siguiente" title="Siguiente">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true" aria-label="Siguiente">
                    <span class="page-link ds-page-arrow" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
