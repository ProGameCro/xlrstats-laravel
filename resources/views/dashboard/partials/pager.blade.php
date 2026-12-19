<div class="mt-4 text-sm text-muted">
    @if ($items->hasPages()){{ $items->links('partials.pagination') }}@else{{ __('Showing :from to :to of :total entries', ['from' => $items->firstItem() ?? 0, 'to' => $items->lastItem() ?? 0, 'total' => $items->total()]) }}@endif
</div>
