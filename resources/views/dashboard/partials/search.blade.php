<form method="get" class="relative w-full sm:w-72">
    @foreach (($keep ?? []) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted" />
    <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="{{ $placeholder ?? __('Search') }}" class="input max-w-none pl-10" aria-label="{{ __('Search') }}">
</form>
