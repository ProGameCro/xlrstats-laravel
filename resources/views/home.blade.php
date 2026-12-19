@extends('layouts.app', ['title' => __('Overview')])

@section('content')
@php
    $online = (int) ($live['OnlinePlayers'] ?? 0);
    $max = (int) ($live['sv_maxclients'] ?? 0);
    $leagues = config('xlrstats.leagues');
    $skillLeagues = array_filter($leagues, fn ($l) => $l['field'] === 'League.skill');
    $maxWeaponKills = max(1, (int) ($weapons[0]->kills ?? 1));
    $maxMapRounds = max(1, (int) collect($maps)->max('rounds'));
    $medal = ['text-gold', 'text-silver', 'text-bronze'];
@endphp

<div class="grid gap-4 lg:grid-cols-12">
    {{-- Live server --}}
    <section class="card relative overflow-hidden lg:col-span-6">
        <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-lime/10 blur-3xl"></div>
        <div class="card-pad relative flex h-full flex-col">
            <div class="flex items-center gap-2">
                <span class="live-dot {{ $online > 0 ? 'on' : '' }}"></span>
                <span class="kicker">{{ $live ? __('Live server') : __('Server') }}</span>
                @if (!empty($live['Type']))
                    <span class="ml-auto rounded-md border border-line px-2 py-0.5 text-[11px] uppercase text-muted">{{ $live['Type'] }}</span>
                @endif
            </div>
            <h1 class="mt-3 text-2xl font-semibold leading-tight sm:text-3xl">{{ $server->displayName() }}</h1>
            @if ($server->slogan)
                <p class="mt-1 text-sm text-muted">{{ Xlr::stripColors($server->slogan) }}</p>
            @endif

            @if ($live)
                <div class="mt-5 grid grid-cols-3 gap-3">
                    <div>
                        <div class="kicker">{{ __('Players') }}</div>
                        <div class="mt-1 font-display text-2xl font-semibold text-head tabular-nums">{{ $online }}<span class="text-base text-muted">/{{ $max }}</span></div>
                    </div>
                    <div class="min-w-0">
                        <div class="kicker">{{ __('Map') }}</div>
                        <div class="mt-1 truncate font-display text-2xl font-semibold text-head">{{ $xlr->mapName($live['Map'] ?? '') }}</div>
                    </div>
                    <div>
                        <div class="kicker">{{ __('Round') }}</div>
                        <div class="mt-1 font-display text-2xl font-semibold text-head tabular-nums">{{ $live['Rounds'] ?? '–' }}</div>
                    </div>
                </div>
                <div class="bar mt-4"><span style="width: {{ $max ? min(100, round($online / $max * 100)) : 0 }}%"></span></div>
            @endif

            <div class="mt-auto flex flex-wrap gap-2 pt-5">
                @if ($connect)
                    <a href="{{ $connect['url'] ?? '#' }}" data-connect="{{ $connect['command'] }}" class="btn btn-lime">
                        <x-icon name="play" :size="14" /> <span data-label>{{ $connect['url'] ? __('Join server') : __('Copy connect') }}</span>
                    </a>
                    <button type="button" data-connect="{{ $connect['command'] }}" class="btn btn-ghost font-mono text-xs">
                        <x-icon name="copy" :size="14" /> <span data-label>{{ $connect['address'] }}</span>
                    </button>
                @endif
                <a href="{{ route('online') }}" class="btn btn-ghost">{{ __('Who is online') }} <x-icon name="chevron-right" :size="14" /></a>
                @if ($xlr->option('show_banlist'))
                    <a href="{{ route('penalties') }}" class="btn btn-ghost lg:hidden">{{ $xlr->option('show_bans_only') ? __('Banlist') : __('Penalties') }}</a>
                @endif
            </div>
        </div>
    </section>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:col-span-6">
        <x-kpi :label="__('Ranked players')" :value="number_format($totals['ranked'])" :hint="__(':n players in total', ['n' => number_format($totals['players'])])" accent />
        <x-kpi :label="__('Kills')" :value="number_format($totals['kills'])" :hint="__(':n assists', ['n' => number_format($totals['assists'])])" />
        <x-kpi :label="__('Rounds played')" :value="number_format($totals['rounds'])" :hint="__(':n maps', ['n' => $totals['maps']])" />
        <x-kpi :label="__('Suicides & teamkills')" :value="number_format($totals['suicides'] + $totals['teamkills'])" :hint="__(':s suicides · :t teamkills', ['s' => number_format($totals['suicides']), 't' => number_format($totals['teamkills'])])" />
    </div>

    {{-- Podium --}}
    <section class="lg:col-span-12">
        <div class="mb-3 flex items-end justify-between">
            <h2 class="text-lg font-semibold">{{ __('Top of the server') }}</h2>
            <a href="{{ route('leagues') }}" class="text-sm link">{{ __('Full ranking') }}</a>
        </div>
        @if (count($podium))
            <div class="grid gap-4 md:grid-cols-3">
                @foreach ($podium as $i => $p)
                    @php $kd = $p->deaths ? $p->kills / $p->deaths : $p->kills; @endphp
                    <a href="{{ route('players.show', ['player' => $p->id]) }}" class="card card-pad group relative overflow-hidden hover:border-muted/40">
                        <div class="absolute right-4 top-3 font-display text-6xl font-bold opacity-10 {{ $medal[$i] }}">#{{ $i + 1 }}</div>
                        <div class="flex items-center gap-3">
                            <x-rank :kills="$p->kills" :size="44" />
                            <div class="min-w-0">
                                <div class="kicker {{ $medal[$i] }}">#{{ $i + 1 }}</div>
                                <div class="truncate font-display text-lg font-semibold text-head group-hover:text-lime">{{ Xlr::playerName($p->name, $p->fixed_name) }}</div>
                            </div>
                        </div>
                        <div class="mt-4 grid grid-cols-3 gap-2 text-sm">
                            <div><div class="text-[11px] text-muted">{{ __('Skill') }}</div><div class="font-semibold text-lime tabular-nums">{{ number_format($p->skill) }}</div></div>
                            <div><div class="text-[11px] text-muted">{{ __('K/D') }}</div><div class="font-semibold text-head tabular-nums">{{ number_format($kd, 2) }}</div></div>
                            <div><div class="text-[11px] text-muted">{{ __('Kills') }}</div><div class="font-semibold text-head tabular-nums">{{ number_format($p->kills) }}</div></div>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="card card-pad text-sm text-muted">{{ __('No ranked players yet.') }}</div>
        @endif
    </section>

    {{-- Top 10 --}}
    <section class="card lg:col-span-7">
        <div class="card-pad pb-2"><h2 class="card-title"><x-icon name="trophy" class="text-lime" /> {{ __('Leaderboard') }} <small>{{ __('by skill') }}</small></h2></div>
        <div class="scroll-x">
            <table class="table-x">
                <thead><tr><th class="w-10">#</th><th>{{ __('Player') }}</th><th class="num">{{ __('Skill') }}</th><th class="num">{{ __('K/D') }}</th><th class="num hidden sm:table-cell">{{ __('Kills') }}</th></tr></thead>
                <tbody>
                @forelse ($top as $i => $p)
                    <tr>
                        <td class="text-muted tabular-nums">{{ $i + 1 }}</td>
                        <td class="max-w-[220px]"><div class="flex items-center gap-2"><x-rank :kills="$p->kills" :size="22" /><x-player :p="$p" /></div></td>
                        <td class="num font-semibold text-lime">{{ number_format($p->skill) }}</td>
                        <td class="num">{{ number_format($p->deaths ? $p->kills / $p->deaths : $p->kills, 2) }}</td>
                        <td class="num hidden sm:table-cell">{{ number_format($p->kills) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">{{ __('No ranked players yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Leagues --}}
    <section class="grid content-start gap-4 sm:grid-cols-2 lg:col-span-5">
        @foreach ($skillLeagues as $id => $league)
            <a href="{{ route('leagues', ['league' => $id]) }}" class="card card-pad group relative overflow-hidden hover:border-muted/40">
                <span class="absolute inset-y-0 left-0 w-1" style="background: {{ $league['color'] ?: '#c4f03c' }}"></span>
                <div class="flex items-center justify-between">
                    <div class="font-display font-semibold text-head group-hover:text-lime">{{ __($league['name']) }}</div>
                    <span class="text-xs tabular-nums text-muted">{{ number_format($leagueSizes[$id] ?? 0) }}</span>
                </div>
                <div class="mt-0.5 text-[11px] text-muted">{{ number_format($league['min']) }}{{ $league['max'] < 1000000 ? '–' . number_format($league['max']) : '+' }} {{ __('skill') }}</div>
                <ol class="mt-3 space-y-1 text-sm">
                    @forelse ($leagueTops[$id] ?? [] as $n => $p)
                        <li class="flex items-center justify-between gap-2"><span class="truncate"><span class="text-muted">{{ $n + 1 }}.</span> {{ Xlr::playerName($p->name, $p->fixed_name) }}</span><span class="tabular-nums text-muted">{{ number_format($p->skill) }}</span></li>
                    @empty
                        <li class="text-muted">{{ __('Nobody here yet') }}</li>
                    @endforelse
                </ol>
            </a>
        @endforeach
    </section>

    {{-- Weapons --}}
    <section class="card card-pad lg:col-span-6">
        <h2 class="card-title"><x-icon name="crosshair" class="text-lime" /> {{ __('Top weapons') }} <small><a href="{{ route('weapons') }}" class="link">{{ __('All') }}</a></small></h2>
        <div class="mt-4 space-y-3">
            @forelse ($weapons as $w)
                <a href="{{ route('weapons.show', ['weapon' => $w->id]) }}" class="block group">
                    <div class="flex justify-between text-sm"><span class="text-head group-hover:text-lime">{{ $xlr->weaponName($w->name) }}</span><span class="tabular-nums text-muted">{{ number_format($w->kills) }}</span></div>
                    <div class="bar mt-1.5"><span style="width: {{ round($w->kills / $maxWeaponKills * 100) }}%"></span></div>
                </a>
            @empty
                <p class="text-sm text-muted">{{ __('No data yet.') }}</p>
            @endforelse
        </div>
    </section>

    {{-- Maps --}}
    <section class="card card-pad lg:col-span-6">
        <h2 class="card-title"><x-icon name="map" class="text-cyan" /> {{ __('Most played maps') }} <small><a href="{{ route('maps') }}" class="link">{{ __('All') }}</a></small></h2>
        <div class="mt-4 space-y-3">
            @forelse ($maps as $m)
                <a href="{{ route('maps.show', ['map' => $m->id]) }}" class="block group">
                    <div class="flex justify-between text-sm"><span class="text-head group-hover:text-cyan">{{ $xlr->mapName($m->name) }}</span><span class="tabular-nums text-muted">{{ number_format($m->rounds) }} {{ __('rounds') }}</span></div>
                    <div class="bar mt-1.5"><span class="!bg-cyan" style="width: {{ round($m->rounds / $maxMapRounds * 100) }}%"></span></div>
                </a>
            @empty
                <p class="text-sm text-muted">{{ __('No data yet.') }}</p>
            @endforelse
        </div>
    </section>

    {{-- This week --}}
    @if ($week && count($week['players']))
        <section class="card card-pad lg:col-span-12">
            <h2 class="card-title"><x-icon name="flame" class="text-lime" /> {{ __('Best this week') }} <small><a href="{{ route('awards') }}" class="link">{{ __('Hall of fame') }}</a></small></h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($week['players'] as $i => $p)
                    <a href="{{ route('players.show', ['player' => $p->id]) }}" class="group rounded-xl border border-line bg-page p-3 hover:border-muted/40">
                        <div class="flex items-center justify-between text-xs text-muted"><span>#{{ $i + 1 }}</span><span class="{{ $p->gain_skill >= 0 ? 'text-lime' : 'text-hot' }}">{{ $p->gain_skill >= 0 ? '+' : '' }}{{ number_format($p->gain_skill, 1) }} {{ __('skill') }}</span></div>
                        <div class="mt-1 truncate font-semibold text-head group-hover:text-lime">{{ Xlr::playerName($p->name, $p->fixed_name) }}</div>
                        <div class="text-xs text-muted">+{{ number_format($p->gain_kills) }} {{ __('kills') }}</div>
                    </a>
                @endforeach
            </div>
        </section>
    @else
        <a href="{{ route('awards') }}" class="card card-pad group flex items-center gap-4 hover:border-muted/40 lg:col-span-12">
            <img src="{{ asset('img/medals/shinymedals/xlr_pro_killstreak.png') }}" alt="" class="h-12 w-auto">
            <div><div class="font-display font-semibold text-head group-hover:text-lime">{{ __('Hall of fame') }}</div><div class="text-sm text-muted">{{ __('The best of every category: headshots, knives, snipers, streaks and more.') }}</div></div>
            <x-icon name="chevron-right" class="ml-auto text-muted" />
        </a>
    @endif

    {{-- Last seen --}}
    <section class="card card-pad {{ count($mia) ? 'lg:col-span-6' : 'lg:col-span-12' }}">
        <h2 class="card-title"><x-icon name="clock" class="text-lime" /> {{ __('Last seen') }}</h2>
        <ul class="mt-3 divide-y divide-line/60">
            @forelse ($lastSeen as $p)
                <li class="flex items-center justify-between gap-3 py-2 text-sm">
                    <x-player :p="$p" />
                    <span class="shrink-0 text-xs text-muted" title="{{ date('Y-m-d H:i', $p->time_edit) }}">{{ \Illuminate\Support\Carbon::createFromTimestamp($p->time_edit)->diffForHumans() }}</span>
                </li>
            @empty
                <li class="py-2 text-sm text-muted">{{ __('No data yet.') }}</li>
            @endforelse
        </ul>
    </section>

    @if (count($mia))
        <section class="card card-pad lg:col-span-6">
            <h2 class="card-title"><x-icon name="ghost" class="text-hot" /> {{ __('Missing in action') }} <small>{{ __('not seen for :d days', ['d' => $xlr->option('max_days')]) }}</small></h2>
            <ul class="mt-3 divide-y divide-line/60">
                @foreach ($mia as $p)
                    <li class="flex items-center justify-between gap-3 py-2 text-sm">
                        <x-player :p="$p" />
                        <span class="shrink-0 text-xs text-muted">{{ number_format($p->skill) }} · {{ \Illuminate\Support\Carbon::createFromTimestamp($p->time_edit)->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
@endsection
