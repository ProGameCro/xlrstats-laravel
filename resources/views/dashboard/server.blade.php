@extends('layouts.dashboard', ['title' => __('Server Home'), 'subtitle' => '#' . $s->id . ' ' . $s->displayName()])

@section('actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('home', ['server' => $s->id]) }}" class="btn btn-ghost"><x-icon name="external" :size="15" /> {{ __('Visit site') }}</a>
        @can('admin')<a href="{{ route('dashboard.servers.edit', $s) }}" class="btn btn-ghost"><x-icon name="wrench" :size="15" /> {{ __('Server Settings') }}</a>@endcan
    </div>
@endsection

@section('content')
@if ($error)
    <div class="mb-6 rounded-xl border border-hot/40 bg-hot/5 px-4 py-3 text-sm text-head">{{ __('The B3 database of this server does not answer: :e', ['e' => $error]) }}</div>
@endif
<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ([
        [__('Players'), number_format($players), __(':n hidden', ['n' => number_format($hidden)]), 'users'],
        [__('Kills'), number_format($totals['kills'] ?? 0), __(':n rounds', ['n' => number_format($totals['rounds'] ?? 0)]), 'crosshair'],
        [__('Online now'), ($vars['OnlinePlayers'] ?? $online) . ($vars ? ' / ' . ($vars['sv_maxclients'] ?? '?') : ''), $vars ? $xlr->mapName($vars['Map'] ?? '') : '–', 'activity'],
        [__('Player Soldiers'), number_format($soldiers), __('Server group') . ': ' . ($group ?? '–'), 'gamepad'],
    ] as [$label, $value, $hint, $icon])
        <div class="card card-pad flex min-w-0 items-start gap-4">
            <span class="hidden size-11 shrink-0 place-items-center rounded-xl bg-lime/10 text-lime sm:grid"><x-icon :name="$icon" :size="20" /></span>
            <div class="min-w-0">
                <div class="text-[13px] font-medium text-muted">{{ $label }}</div>
                <div class="font-display text-2xl font-bold text-head">{{ $value }}</div>
                <div class="truncate text-xs text-muted">{{ $hint }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-12">
    <section class="card lg:col-span-7">
        <div class="card-pad pb-3"><h2 class="card-title"><x-icon name="server" class="text-lime" /> {{ __('Server status') }}</h2>
            <p class="mt-1 text-[13px] text-muted">{{ __('Variables written by the B3 status plugin.') }}</p></div>
        <div class="scroll-x">
            <table class="table-x keep">
                <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Value') }}</th></tr></thead>
                <tbody>
                @forelse (collect($vars)->sortKeys(SORT_NATURAL | SORT_FLAG_CASE) as $k => $v)
                    <tr><td class="font-mono text-[13px] text-muted">{{ $k }}</td><td class="whitespace-normal break-all text-head">{{ Xlr::stripColors((string) $v) }}</td></tr>
                @empty
                    <tr><td colspan="2" class="py-8 text-center text-muted">{{ __('No status data. Is the B3 status plugin writing to the database?') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="card card-pad lg:col-span-5">
        <h2 class="card-title"><x-icon name="database" class="text-lime" /> {{ __('Configuration') }}</h2>
        <dl class="mt-3 divide-y divide-line text-sm">
            @foreach ([
                __('Game') => config('xlrstats.games.' . $s->gamename, $s->gamename),
                __('Active') => $s->active ? __('yes') : __('no'),
                __('Database') => $s->dbname . ' @ ' . $s->dbhost,
                __('User') => $s->dbuser,
                __('Ranked players') => number_format($totals['ranked'] ?? 0),
                __('Clients') => number_format($totals['clients'] ?? 0),
                __('Maps') => number_format($totals['maps'] ?? 0),
                __('Deaths') => number_format($totals['deaths'] ?? 0),
                __('Team kills') => number_format($totals['teamkills'] ?? 0),
            ] as $k => $v)
                <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ $k }}</dt><dd class="text-right font-medium text-head">{{ $v }}</dd></div>
            @endforeach
        </dl>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('dashboard.players') }}" class="btn btn-ghost btn-sm"><x-icon name="user" :size="14" /> {{ __('Players') }}</a>
            <a href="{{ route('dashboard.soldiers') }}" class="btn btn-ghost btn-sm"><x-icon name="gamepad" :size="14" /> {{ __('Player Soldiers') }}</a>
            @can('admin')
                <a href="{{ route('dashboard.server-options') }}" class="btn btn-ghost btn-sm"><x-icon name="list" :size="14" /> {{ __('Server Options') }}</a>
                <form method="post" action="{{ route('dashboard.servers.test', $s) }}">@csrf<button class="btn btn-ghost btn-sm"><x-icon name="database" :size="14" /> {{ __('Test connection') }}</button></form>
            @endcan
        </div>
    </section>
</div>
@endsection
