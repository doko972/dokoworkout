{{-- Pagination Précédent / Suivant, en SCSS (Laravel 13 ne fournit plus de vue sans Tailwind).
     Utilisée par : $paginator->links('partials.pagination') --}}
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="disabled">« Précédent</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">« Précédent</a>
        @endif

        <span class="text-muted">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant »</a>
        @else
            <span class="disabled">Suivant »</span>
        @endif
    </nav>
@endif
