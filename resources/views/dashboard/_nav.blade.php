@php
    $items = [['dashboard.index', __('Overview'), 'gauge'], ['dashboard.players', __('Players'), 'crosshair']];
    if (auth()->user()->isSuperAdmin()) {
        $items = array_merge($items, [['dashboard.servers.index', __('Servers'), 'activity'], ['dashboard.options', __('Options'), 'grid'], ['dashboard.users.index', __('Users'), 'users']]);
    }
    $current = request()->route()->getName();
@endphp
<div class="kicker">{{ __('Dashboard') }}</div>
<div class="flex flex-wrap items-end justify-between gap-3">
    <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ $heading }}</h1>
    {{ $actions ?? '' }}
</div>
<div class="scroll-x -mx-4 mt-4 px-4">
    <nav class="flex w-max gap-2">
        @foreach ($items as [$route, $label, $icon])
            @php $base = $route === 'dashboard.index' ? $route : preg_replace('/\.(index|edit|create)$/', '', $route); @endphp
            <a href="{{ route($route) }}" class="pill {{ $current === $route || str_starts_with($current, $base . '.') ? 'on' : '' }}"><x-icon :name="$icon" :size="14" /> {{ $label }}</a>
        @endforeach
    </nav>
</div>
<div class="mt-5"></div>
