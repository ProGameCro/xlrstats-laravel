@php
    $user = auth()->user();
    $admin = $user->isSuperAdmin();
    $current = request()->route()?->getName() ?? '';
    $on = fn (string ...$names) => collect($names)->contains(fn ($n) => $current === $n || str_starts_with($current, $n . '.'));
    $allServers = $xlr->servers();
    $sections = [
        __('Manage') => array_values(array_filter([
            ['dashboard.index', __('Overview'), 'grid', true],
            ['dashboard.servers', __('Servers'), 'server', $admin, 'dashboard.servers.index'],
            ['dashboard.users', __('Users'), 'users', $admin, 'dashboard.users.index'],
            ['dashboard.groups', __('Server Groups'), 'layers', $admin, 'dashboard.groups.index'],
        ], fn ($i) => $i[3])),
        __('Settings') => $admin ? [
            ['dashboard.options', __('Options'), 'sliders', true],
            ['dashboard.themes', __('Themes'), 'layers', true],
            ['dashboard.mail', __('Mail'), 'mail', true],
            ['dashboard.antibot', __('Anti-bot'), 'shield', true],
            ['dashboard.maintenance', __('Maintenance'), 'wrench', true],
        ] : [],
        __('Current server') => array_values(array_filter([
            ['dashboard.server', __('Server Home'), 'gauge', true],
            ['dashboard.servers.edit', __('Server Settings'), 'database', $admin, 'dashboard.servers.edit', ['gameserver' => $server->id]],
            ['dashboard.server-options', __('Server Options'), 'list', $admin],
            ['dashboard.players', __('Players'), 'user', true],
            ['dashboard.soldiers', __('Player Soldiers'), 'gamepad', true],
        ], fn ($i) => $i[3])),
    ];
    $avatar = 'https://www.gravatar.com/avatar/' . md5(strtolower(trim((string) $user->email))) . '?s=80&d=mp';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2c2f35" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#090c11" media="(prefers-color-scheme: dark)">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? __('Dashboard') }} — {{ __('Dashboard') }} · {{ config('app.name', 'XLRstats') }}</title>
    <link rel="icon" href="{{ asset('img/logo.png') }}">
    <script>
        (() => {
            let t = null;
            try { t = localStorage.getItem('dash-theme'); } catch (e) {}
            if (!t) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.dataset.theme = t;
        })();
    </script>
    @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-page font-sans text-ink antialiased">
    {{-- Top bar --}}
    <header class="sticky top-0 z-40 flex h-16 items-center bg-shell text-white shadow-[0_2px_10px_rgba(0,0,0,.15)]">
        <div class="flex h-full w-[252px] shrink-0 items-center gap-3 px-4 lg:border-r lg:border-white/10 lg:px-5 max-lg:w-auto">
            <button type="button" class="grid size-9 place-items-center rounded-lg text-white/80 hover:bg-white/10 lg:hidden" data-side-toggle aria-label="{{ __('Menu') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <a href="{{ route('dashboard.index') }}" class="flex items-center"><img src="{{ asset('img/admin-logo.png') }}" alt="XLRstats" width="149" height="23" class="h-[23px] w-auto"></a>
        </div>
        <nav class="hidden min-w-0 items-center gap-2 px-6 text-[15px] md:flex" aria-label="breadcrumb">
            <a href="{{ route('dashboard.index') }}" class="text-white/60 hover:text-white">{{ __('Dashboard') }}</a>
            @if (($title ?? null) && $current !== 'dashboard.index')
                <x-icon name="chevron-right" :size="14" class="text-white/40" />
                <span class="truncate font-medium">{{ $title }}</span>
            @endif
        </nav>
        <div class="ml-auto flex items-center gap-3 pr-4 sm:pr-6">
            <button type="button" data-theme-toggle class="grid size-10 place-items-center rounded-lg border border-white/15 text-white/85 hover:bg-white/10" aria-label="{{ __('Dark / light theme') }}" title="{{ __('Dark / light theme') }}">
                <svg class="hidden dark:block" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="dark:hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            </button>
            <a href="{{ route('home', ['server' => $server->id]) }}" class="hidden items-center gap-2 rounded-lg border border-white/15 px-3.5 py-2 text-sm font-medium hover:bg-white/10 sm:flex">
                <x-icon name="external" :size="15" /> {{ __('Visit site') }}
            </a>
            <details data-menu class="relative">
                <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-lg px-1.5 py-1 hover:bg-white/10 [&::-webkit-details-marker]:hidden">
                    <img src="{{ $avatar }}" alt="" class="size-10 rounded-full border-2 border-lime object-cover" width="40" height="40">
                    <span class="hidden text-left leading-tight sm:block">
                        <span class="block text-sm font-semibold">{{ $user->username }}</span>
                        <span class="block text-xs text-white/55">{{ $user->groupName() }}</span>
                    </span>
                    <x-icon name="chevron-down" :size="14" class="hidden text-white/60 sm:block" />
                </summary>
                <div class="absolute right-0 top-full mt-2 w-52 overflow-hidden rounded-xl border border-line bg-panel py-1 text-sm text-head shadow-xl">
                    <a href="{{ route('account') }}" class="flex items-center gap-2.5 px-3.5 py-2 hover:bg-panel-2"><x-icon name="user" :size="16" class="text-muted" /> {{ __('My account') }}</a>
                    <a href="{{ route('home', ['server' => $server->id]) }}" class="flex items-center gap-2.5 px-3.5 py-2 hover:bg-panel-2"><x-icon name="external" :size="16" class="text-muted" /> {{ __('Visit site') }}</a>
                    <form method="post" action="{{ route('logout') }}">@csrf
                        <button class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-hot hover:bg-panel-2"><x-icon name="logout" :size="16" /> {{ __('Logout') }}</button>
                    </form>
                </div>
            </details>
        </div>
    </header>

    {{-- Sidebar --}}
    <div class="fixed inset-0 top-16 z-30 hidden bg-black/30 lg:hidden" data-side-backdrop></div>
    <aside data-side class="fixed bottom-0 left-0 top-16 z-30 flex w-[252px] -translate-x-full flex-col border-r border-line bg-panel transition-transform lg:translate-x-0">
        <nav class="flex-1 overflow-y-auto px-3.5 pb-4">
            @foreach ($sections as $heading => $items)
                @continue(! $items)
                <div class="side-head">{{ $heading }}</div>
                @if ($heading === __('Current server') && $allServers->count() > 1)
                    <form method="get" action="{{ url()->current() }}" class="mb-2 px-1">
                        <select name="server" onchange="this.form.submit()" class="input h-9 max-w-none text-[13px]" aria-label="{{ __('Current server') }}">
                            @foreach ($allServers as $s)
                                <option value="{{ $s->id }}" @selected($s->id === $server->id)>#{{ $s->id }} {{ $s->displayName() }}{{ $s->active ? '' : ' (' . __('inactive') . ')' }}</option>
                            @endforeach
                        </select>
                    </form>
                @elseif ($heading === __('Current server'))
                    <div class="mb-2 truncate px-3 text-[13px] text-muted">#{{ $server->id }} {{ $server->displayName() }}</div>
                @endif
                <div class="flex flex-col gap-1">
                    @foreach ($items as $item)
                        @php [$name, $label, $icon] = $item; $route = $item[4] ?? $name; $params = $item[5] ?? []; @endphp
                        <a href="{{ route($route, $params) }}" class="side-link {{ ($name === 'dashboard.index' ? $current === $name : ($name === 'dashboard.servers.edit' ? $current === $name && (int) request()->route('gameserver')?->id === $server->id : ($on($name) && ! ($name === 'dashboard.servers' && $current === 'dashboard.servers.edit' && (int) request()->route('gameserver')?->id === $server->id)))) ? 'on' : '' }}">
                            <x-icon :name="$icon" :size="19" /> {{ $label }}
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="grid grid-cols-2 gap-2 border-t border-line p-3.5">
            <a href="{{ route('home', ['server' => $server->id]) }}" class="btn btn-ghost btn-sm justify-center whitespace-nowrap px-2"><x-icon name="external" :size="14" /> {{ __('Site') }}</a>
            <form method="post" action="{{ route('logout') }}">@csrf
                <button class="btn btn-ghost btn-sm w-full justify-center"><x-icon name="logout" :size="14" /> {{ __('Logout') }}</button>
            </form>
        </div>
    </aside>

    <main class="lg:pl-[252px]">
        <div class="relative mx-auto max-w-[1220px] px-4 py-8 sm:px-8 sm:py-10">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="page-title">{{ $title ?? __('Dashboard') }}</h1>
                    @isset($subtitle)<p class="mt-2 text-[15px] text-muted">{{ $subtitle }}</p>@endisset
                    <div class="page-rule"></div>
                </div>
                @yield('actions')
            </div>
            <div class="mt-6">
                @include('partials.flash')
                @yield('content')
            </div>
            <footer class="mt-12 border-t border-line pt-6 text-center text-[13px] text-muted">© XLRstats 2005-{{ date('Y') + 1 }}</footer>
        </div>
    </main>

    <script>
        (() => {
            const side = document.querySelector('[data-side]'), back = document.querySelector('[data-side-backdrop]');
            const toggle = (open) => { side.classList.toggle('-translate-x-full', !open); back.classList.toggle('hidden', !open); };
            document.querySelector('[data-side-toggle]')?.addEventListener('click', () => toggle(side.classList.contains('-translate-x-full')));
            back.addEventListener('click', () => toggle(false));
            document.querySelector('[data-theme-toggle]').addEventListener('click', () => {
                const t = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
                document.documentElement.dataset.theme = t;
                try { localStorage.setItem('dash-theme', t); } catch (e) {}
            });
            // column names for the phone layout of tables
            document.querySelectorAll('main .table-x').forEach((t) => {
                const heads = [...t.querySelectorAll('thead th')].map((th) => th.textContent.trim());
                t.querySelectorAll('tbody tr').forEach((tr) => {
                    let i = 0;
                    [...tr.children].forEach((td) => { if (!td.hasAttribute('data-label')) td.dataset.label = heads[i] ?? ''; i += td.colSpan || 1; });
                });
            });
            document.querySelectorAll('[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
        })();
    </script>
</body>
</html>
