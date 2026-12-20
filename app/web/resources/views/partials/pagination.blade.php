@if ($paginator->hasPages())
    <nav class="pagination-wrap small" aria-label="Pages" style="display:flex;gap:12px;align-items:center">
        @if ($paginator->onFirstPage())
            <span class="muted">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
        @endif
        <span class="muted">Page {{ $paginator->currentPage() }}@if(method_exists($paginator, 'lastPage')) of {{ $paginator->lastPage() }}@endif</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
        @else
            <span class="muted">Next</span>
        @endif
    </nav>
@endif
