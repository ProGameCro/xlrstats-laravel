@if (Xlr::CLASSIC[$xlr->theme()] ?? false)
@include('layouts.classic')
@else
@php
    $nav = [
        ['home', __('Overview'), 'grid'],
        ['leagues', __('Leagues'), 'trophy'],
        ['weapons', __('Weapons'), 'crosshair'],
        ['maps', __('Maps'), 'map'],
        ['online', __('Online'), 'users'],
    ];
    $extra = [['awards', __('Hall of fame'), 'medal'], ['countries', __('Countries'), 'globe']];
    $extra = array_merge($extra, $xlr->option('show_banlist') ? [['penalties', $xlr->option('show_bans_only') ? __('Banlist') : __('Penalties'), 'shield']] : []);
    $current = request()->route()?->getName() ?? '';
    $isOn = fn ($name) => $current === $name || str_starts_with($current, $name . '.');
    $online = (int) ($live['OnlinePlayers'] ?? 0);
    $max = (int) ($live['sv_maxclients'] ?? 0);
    $logoText = (string) config('app.name', 'XLRstats');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-site-theme="{{ $xlr->theme() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ $xlr->themeColor() }}">
    <title>{{ trim(($title ?? '') . ' · ' . $server->displayName(), ' ·') }} — {{ $logoText }}</title>
    <link rel="icon" href="{{ asset('img/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
    {{-- Rail (desktop) --}}
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-[72px] flex-col items-center border-r border-line bg-page py-4 lg:flex">
        <a href="{{ route('home') }}" class="grid size-10 place-items-center rounded-xl bg-lime font-display text-lg font-bold text-on-lime" title="{{ $logoText }}">{{ mb_substr($logoText, 0, 1) }}</a>
        <nav class="mt-8 flex flex-col gap-2">
            @foreach (array_merge($nav, $extra) as [$route, $label, $icon])
                <a href="{{ route($route) }}" data-label="{{ $label }}" aria-label="{{ $label }}"
                   class="rail-item relative grid size-11 place-items-center rounded-xl {{ $isOn($route) ? 'bg-lime/10 text-lime' : 'text-muted hover:bg-white/5 hover:text-head' }}">
                    <x-icon :name="$icon" :size="20" />
                </a>
            @endforeach
        </nav>
        <div class="mt-auto flex flex-col gap-2">
        @can('dashboard')
            <a href="{{ route('dashboard.index') }}" data-label="{{ __('Dashboard') }}" aria-label="{{ __('Dashboard') }}" class="rail-item relative grid size-11 place-items-center rounded-xl {{ $isOn('dashboard') ? 'bg-lime/10 text-lime' : 'text-muted hover:bg-white/5 hover:text-head' }}">
                <x-icon name="gauge" :size="20" />
            </a>
        @endcan
        @if ($xlr->option('homelink'))
            <a href="{{ $xlr->option('homelink') }}" data-label="{{ __('Home') }}" aria-label="{{ __('Home') }}" class="rail-item relative grid size-11 place-items-center rounded-xl text-muted hover:bg-white/5 hover:text-head" rel="noopener">
                <x-icon name="home" :size="20" />
            </a>
        @endif
        </div>
    </aside>

    <div class="lg:pl-[72px]">
        {{-- Top bar --}}
        <header class="sticky top-0 z-30 border-b border-line bg-page/85 backdrop-blur-xl">
            <div class="mx-auto flex h-16 max-w-[1400px] items-center gap-3 px-4 sm:px-6">
                <a href="{{ route('home') }}" class="grid size-9 shrink-0 place-items-center rounded-xl bg-lime font-display font-bold text-on-lime lg:hidden">{{ mb_substr($logoText, 0, 1) }}</a>

                {{-- Server switch --}}
                <details data-menu class="group relative min-w-0">
                    <summary class="flex min-w-0 cursor-pointer list-none items-center gap-2.5 rounded-xl border border-line px-3 py-2 hover:border-muted/50 [&::-webkit-details-marker]:hidden">
                        <span class="live-dot {{ $online > 0 ? 'on' : '' }}"></span>
                        <span class="truncate text-sm font-medium text-head max-w-[42vw] sm:max-w-[280px]">{{ $server->displayName() }}</span>
                        @if ($live)
                            <span class="hidden shrink-0 text-xs tabular-nums text-muted sm:inline">{{ $online }}/{{ $max }}</span>
                        @endif
                        @if ($servers->count() > 1)
                            <x-icon name="chevron-down" :size="14" class="text-muted transition group-open:rotate-180" />
                        @endif
                    </summary>
                    @if ($servers->count() > 1)
                        <div class="absolute left-0 top-full mt-2 w-72 overflow-hidden rounded-xl border border-line bg-panel-2 py-1 shadow-2xl">
                            @foreach ($servers as $s)
                                <a href="{{ route('home', ['server' => $s->id]) }}" class="flex items-center justify-between gap-2 px-3 py-2 text-sm hover:bg-white/5 {{ $s->id === $server->id ? 'text-lime' : 'text-ink' }}">
                                    <span class="truncate">{{ $s->displayName() }}</span>
                                    <span class="shrink-0 text-[11px] uppercase text-muted">{{ $s->gamename }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </details>

                {{-- Search --}}
                <form data-search data-empty="{{ __('No players found') }}" action="{{ route('players.search') }}" method="get" role="search" class="relative ml-auto hidden min-w-0 flex-1 sm:block sm:max-w-[340px]">
                    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                    <input type="search" name="q" autocomplete="off" placeholder="{{ __('Search player') }}" aria-label="{{ __('Search player') }}"
                           class="h-10 w-full rounded-xl border border-line bg-panel pl-9 pr-12 text-sm text-head placeholder:text-muted focus:border-lime/60 focus:outline-none">
                    <kbd class="pointer-events-none absolute right-2.5 top-1/2 hidden -translate-y-1/2 rounded-md border border-line px-1.5 text-[11px] text-muted sm:block">Ctrl K</kbd>
                    <div data-results hidden class="absolute inset-x-0 top-full mt-2 overflow-hidden rounded-xl border border-line bg-panel-2 py-1 shadow-2xl"></div>
                </form>

                <a href="{{ route('players.search') }}" class="ml-auto grid size-10 shrink-0 place-items-center rounded-xl border border-line bg-panel text-muted sm:hidden" aria-label="{{ __('Search player') }}"><x-icon name="search" :size="18" /></a>
                @if ($connect)
                    <a href="{{ $connect['url'] ?? '#' }}" data-connect="{{ $connect['command'] }}" class="btn btn-lime hidden shrink-0 md:inline-flex" title="{{ $connect['command'] }}">
                        <x-icon name="play" :size="14" /> <span data-label>{{ __('Connect') }}</span>
                    </a>
                @endif

                @php $otherLocale = app()->getLocale() === 'hr' ? 'en' : 'hr'; @endphp
                <a href="{{ route('locale', $otherLocale) }}" hreflang="{{ $otherLocale }}" rel="nofollow" class="grid h-10 shrink-0 place-items-center rounded-xl border border-line bg-panel px-2.5 text-xs font-semibold uppercase tracking-wide text-muted hover:text-head" title="{{ \App\Http\Middleware\SetLocale::LOCALES[$otherLocale] }}" aria-label="{{ __('Language') }}: {{ \App\Http\Middleware\SetLocale::LOCALES[$otherLocale] }}">{{ $otherLocale }}</a>

                @auth
                    <details data-menu class="relative shrink-0">
                        <summary class="grid size-10 cursor-pointer list-none place-items-center rounded-xl border border-line bg-panel font-display text-sm font-semibold uppercase text-head hover:border-muted/50 [&::-webkit-details-marker]:hidden" aria-label="{{ __('Account') }}">
                            {{ mb_substr(auth()->user()->username, 0, 2) }}
                        </summary>
                        <div class="absolute right-0 top-full mt-2 w-56 overflow-hidden rounded-xl border border-line bg-panel-2 py-1 shadow-2xl">
                            <div class="border-b border-line px-3 py-2 text-xs text-muted">{{ __('Signed in as') }} <span class="text-head">{{ auth()->user()->username }}</span></div>
                            <a href="{{ route('account') }}" class="block px-3 py-2 text-sm hover:bg-white/5">{{ __('My account') }}</a>
                            @can('dashboard')
                                <a href="{{ route('dashboard.index') }}" class="block px-3 py-2 text-sm hover:bg-white/5">{{ __('Dashboard') }}</a>
                            @endcan
                            <form method="post" action="{{ route('logout') }}">@csrf<button class="block w-full px-3 py-2 text-left text-sm text-hot hover:bg-white/5">{{ __('Log out') }}</button></form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost shrink-0 px-3" aria-label="{{ __('Log in') }}"><x-icon name="user" :size="16" /><span class="hidden sm:inline">{{ __('Log in') }}</span></a>
                    @if (config('xlrstats.registration', true))<a href="{{ route('register') }}" class="btn hidden shrink-0 border border-head bg-head px-3 text-page hover:brightness-110 md:inline-flex">{{ __('Register') }}</a>@endif
                @endauth
            </div>
        </header>

        <main class="mx-auto max-w-[1400px] px-4 pb-28 pt-6 sm:px-6 lg:pb-12">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="mx-auto hidden max-w-[1400px] px-6 pb-8 text-xs text-muted lg:block">
            XLRstats · {{ $xlr->game()['name'] ?? '' }} · <a href="{{ route('tos') }}" class="hover:text-head">{{ __('Terms') }}</a>
        </footer>
    </div>

    {{-- Tab bar (phones and tablets) --}}
    <nav class="pb-safe fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-line bg-page/90 pt-1.5 backdrop-blur-xl lg:hidden">
        @foreach ($nav as [$route, $label, $icon])
            <a href="{{ route($route) }}" class="flex flex-col items-center gap-1 py-1 text-[11px] {{ $isOn($route) ? 'text-lime' : 'text-muted' }}">
                <x-icon :name="$icon" :size="20" />
                {{ $label }}
            </a>
        @endforeach
    </nav>
</body>
</html>
@endif
