@props(['items'])
@if($items->hasPages())
    <nav class="pager" aria-label="Navigasi halaman">
        @if($items->previousPageUrl())<a class="button secondary small" href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif
        <span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
        @if($items->nextPageUrl())<a class="button secondary small" href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif
    </nav>
@endif
