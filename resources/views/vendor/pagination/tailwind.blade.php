@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted tabular-nums">
            Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}
        </p>

        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn cursor-not-allowed opacity-50 hover:bg-surface" aria-disabled="true"><x-icon name="chevron-left" />Sebelumnya</span>
            @else
                <a class="btn" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="chevron-left" />Sebelumnya</a>
            @endif

            <span class="px-1 text-sm font-medium tabular-nums" aria-current="page">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a class="btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya<x-icon name="chevron-right" /></a>
            @else
                <span class="btn cursor-not-allowed opacity-50 hover:bg-surface" aria-disabled="true">Berikutnya<x-icon name="chevron-right" /></span>
            @endif
        </div>
    </nav>
@endif
