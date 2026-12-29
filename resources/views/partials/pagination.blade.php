
@if($paginator->hasPages())

    <nav class="pagination-nav" aria-label="Paginanavigatie">

        <span class="record-count">
            Pagina {{ $paginator->currentPage() }}
            van {{ $paginator->lastPage() }}
        </span>

        <div class="pagination-buttons">

            @if($paginator->previousPageUrl())
                <a class="btn btn-secondary"
                   href="{{ $paginator->previousPageUrl() }}">
                    ← Vorige
                </a>
            @endif

            @if($paginator->nextPageUrl())
                <a class="btn btn-secondary"
                   href="{{ $paginator->nextPageUrl() }}">
                    Volgende →
                </a>
            @endif

        </div>

    </nav>

@endif
