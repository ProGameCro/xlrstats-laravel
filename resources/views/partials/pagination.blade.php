@if ($paginator->hasPages())
<nav class="flex items-center justify-between gap-3 text-sm" aria-label="{{ __('Pagination') }}">
    <span class="text-muted">{{ __(':from–:to of :total', ['from' => number_format($paginator->firstItem()), 'to' => number_format($paginator->lastItem()), 'total' => number_format($paginator->total())]) }}</span>
    <div class="flex items-center gap-1">
        @if ($paginator->onFirstPage())
            <span class="grid size-9 place-items-center rounded-lg border border-line text-muted/40"><x-icon name="chevron-left" :size="16" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="grid size-9 place-items-center rounded-lg border border-line text-ink hover:border-muted/50" aria-label="{{ __('Previous') }}"><x-icon name="chevron-left" :size="16" /></a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="hidden px-1 text-muted sm:inline">…</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="grid h-9 min-w-9 place-items-center rounded-lg bg-lime px-2 font-semibold text-on-lime tabular-nums">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="hidden h-9 min-w-9 place-items-center rounded-lg border border-line px-2 tabular-nums hover:border-muted/50 sm:grid">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="grid size-9 place-items-center rounded-lg border border-line text-ink hover:border-muted/50" aria-label="{{ __('Next') }}"><x-icon name="chevron-right" :size="16" /></a>
        @else
            <span class="grid size-9 place-items-center rounded-lg border border-line text-muted/40"><x-icon name="chevron-right" :size="16" /></span>
        @endif
    </div>
</nav>
@endif
