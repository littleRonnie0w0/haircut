@props(['items'])
@if($items->hasPages() || $items->currentPage() > 1)
    <nav class="booking-pager" aria-label="Páginas de resultados">
        @if($items->currentPage() > 1)
            <a class="btn btn-secondary" rel="prev" href="{{ $items->url(min($items->lastPage(), $items->currentPage() - 1)) }}">← Anterior</a>
        @endif
        @if($items->count())
            <span class="hint">Página {{ $items->currentPage() }} de {{ $items->lastPage() }} · {{ $items->total() }} resultados</span>
        @endif
        @if($items->hasMorePages())
            <a class="btn btn-secondary" rel="next" href="{{ $items->nextPageUrl() }}">Siguiente →</a>
        @endif
    </nav>
@endif
