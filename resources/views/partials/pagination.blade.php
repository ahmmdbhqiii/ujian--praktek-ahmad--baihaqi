@if ($paginator->hasPages())
    <div class="pagination-bar">
        <div>
            Halaman <b>{{ $paginator->currentPage() }}</b> dari <b>{{ $paginator->lastPage() }}</b>
            (Total: <b>{{ $paginator->total() }}</b> data)
        </div>

        <div class="action-group">
            @if ($paginator->onFirstPage())
                <span class="btn btn-sm" aria-disabled="true">&laquo; Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-sm">&laquo; Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-sm">Berikutnya &raquo;</a>
            @else
                <span class="btn btn-sm" aria-disabled="true">Berikutnya &raquo;</span>
            @endif
        </div>
    </div>
@endif