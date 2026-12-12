@if ($paginator->hasPages())
    <nav class="pages" aria-label="Pages">
        @if ($paginator->onFirstPage())
            <span></span>
        @else
            <a class="pill" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
        @endif

        <span class="muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="pill" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
        @else
            <span></span>
        @endif
    </nav>
@endif
