@extends('layouts.app', ['title' => Xlr::playerName($p->name, $p->fixed_name)])

@section('content')
@php
    $name = Xlr::playerName($p->name, $p->fixed_name);
    [$cc, $country] = Xlr::flag($p->ip);
    $rankNr = Xlr::rank((int) $p->kills);
    $rank = Xlr::rankInfo($rankNr);
    $progress = Xlr::rankProgress((int) $p->kills);
    $level = Xlr::level((int) $p->group_bits);
    $league = $leagueId ? config("xlrstats.leagues.$leagueId") : null;
    $kd = $p->deaths ? $p->kills / $p->deaths : (float) $p->kills;
    $maxWeapon = max(1, (int) ($weapons[0]->kills ?? 1));
    $maxMap = max(1, (int) collect($maps)->max('kills'));

    // skill history sparkline
    $points = collect($history)->pluck('skill')->map(fn ($v) => (float) $v)->all();
    $spark = null;
    if (count($points) > 1) {
        $min = min($points); $max = max($points); $range = max(1, $max - $min);
        $w = 600; $h = 120; $n = count($points) - 1;
        $coords = [];
        foreach ($points as $i => $v) {
            $coords[] = round($i / $n * $w, 1) . ',' . round($h - 8 - ($v - $min) / $range * ($h - 16), 1);
        }
        $spark = ['line' => implode(' ', $coords), 'area' => '0,' . $h . ' ' . implode(' ', $coords) . ' ' . $w . ',' . $h, 'w' => $w, 'h' => $h, 'min' => $min, 'max' => $max];
    }
@endphp

{{-- Header --}}
<section class="card relative overflow-hidden">
    <div class="pointer-events-none absolute -left-24 -top-24 size-80 rounded-full blur-3xl" style="background: {{ ($league['color'] ?? '') ?: '#c4f03c' }}22"></div>
    <div class="card-pad relative flex flex-col gap-5 sm:flex-row sm:items-center">
        <div class="grid size-20 shrink-0 place-items-center rounded-2xl border border-line bg-panel-2 sm:size-24">
            <img src="{{ asset($rank['image']) }}" alt="{{ $rank['name'] }}" class="size-14 object-contain sm:size-16">
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="inline-flex items-center gap-1.5 rounded-md border border-line px-2 py-0.5 text-muted"><img src="{{ asset('img/flags/' . $cc . '.gif') }}" alt="" width="16" height="11" onerror="this.remove()"> {{ $country }}</span>
                <span class="rounded-md border border-line px-2 py-0.5 text-muted">{{ $level['name'] }}</span>
                @if ($league)
                    <a href="{{ route('leagues', ['league' => $leagueId]) }}" class="rounded-md px-2 py-0.5 font-semibold text-page" style="background: {{ $league['color'] ?: '#c4f03c' }}">{{ $league['name'] }}{{ $position ? ' · #' . $position : '' }}</a>
                @endif
            </div>
            <h1 class="mt-2 truncate text-3xl font-semibold sm:text-4xl">{{ $name }}</h1>
            <div class="mt-1 text-sm text-muted">{{ $rank['name'] }}
                @if ($owner)
                    · <span class="text-head">{{ $owner['clan_tag'] !== '' ? '[' . $owner['clan_tag'] . '] ' : '' }}{{ $owner['username'] }}</span>
                @endif
            </div>
            @if ($progress)
                <div class="mt-3 max-w-md">
                    <div class="flex justify-between text-xs text-muted"><span>{{ __('Next rank: :r', ['r' => Xlr::rankInfo($progress['next'])['name']]) }}</span><span class="tabular-nums">{{ __(':n kills to go', ['n' => number_format($progress['needed'])]) }}</span></div>
                    <div class="bar mt-1.5"><span style="width: {{ $progress['percent'] }}%"></span></div>
                </div>
            @else
                <div class="mt-3 text-xs font-semibold text-lime">{{ __('Highest rank reached') }}</div>
            @endif
        </div>
        <div class="flex shrink-0 gap-6 sm:flex-col sm:gap-1 sm:text-right">
            <div><div class="kicker">{{ __('Skill') }}</div><div class="font-display text-4xl font-semibold text-lime tabular-nums">{{ number_format($p->skill) }}</div></div>
            <div><div class="kicker">{{ __('K/D') }}</div><div class="font-display text-2xl font-semibold text-head tabular-nums">{{ number_format($kd, 2) }}</div></div>
        </div>
    </div>
</section>

{{-- KPIs --}}
<div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
    <x-kpi :label="__('Kills')" :value="number_format($p->kills)" :hint="__(':n assists', ['n' => number_format($p->assists)])" />
    <x-kpi :label="__('Deaths')" :value="number_format($p->deaths)" :hint="__(':n suicides', ['n' => number_format($p->suicides)])" />
    <x-kpi :label="__('Best streak')" :value="number_format($p->winstreak)" :hint="__('worst :n', ['n' => number_format(abs((int) $p->losestreak))])" />
    <x-kpi :label="__('Rounds')" :value="number_format($p->rounds)" />
    <x-kpi :label="__('Teamkills')" :value="number_format($p->teamkills)" :hint="__(':n teamdeaths', ['n' => number_format($p->teamdeaths)])" />
    <x-kpi :label="__('Connections')" :value="number_format($p->connections)" :hint="__('since :d', ['d' => date('M Y', (int) $p->time_add)])" />
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-12">
    {{-- Skill history --}}
    <section class="card card-pad lg:col-span-8">
        <h2 class="card-title"><x-icon name="activity" class="text-lime" /> {{ __('Skill history') }} <small>{{ __('last :n weeks', ['n' => count($points)]) }}</small></h2>
        @if ($spark)
            <svg viewBox="0 0 {{ $spark['w'] }} {{ $spark['h'] }}" preserveAspectRatio="none" class="mt-4 h-32 w-full" role="img" aria-label="{{ __('Skill history') }}">
                <defs><linearGradient id="sk" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#c4f03c" stop-opacity=".28"/><stop offset="1" stop-color="#c4f03c" stop-opacity="0"/></linearGradient></defs>
                <polygon points="{{ $spark['area'] }}" fill="url(#sk)"/>
                <polyline points="{{ $spark['line'] }}" fill="none" stroke="#c4f03c" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
            </svg>
            <div class="mt-2 flex justify-between text-xs text-muted tabular-nums"><span>{{ __('low :n', ['n' => number_format($spark['min'])]) }}</span><span>{{ __('high :n', ['n' => number_format($spark['max'])]) }}</span></div>
        @else
            <p class="mt-4 text-sm text-muted">{{ __('Not enough weekly history yet.') }}</p>
        @endif
    </section>

    {{-- Seen --}}
    <section class="card card-pad lg:col-span-4">
        <h2 class="card-title"><x-icon name="clock" class="text-lime" /> {{ __('Activity') }}</h2>
        <dl class="mt-4 space-y-3 text-sm">
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('First seen') }}</dt><dd class="text-head">{{ date('Y-m-d', (int) $p->time_add) }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Last seen') }}</dt><dd class="text-head">{{ \Illuminate\Support\Carbon::createFromTimestamp($p->time_edit)->diffForHumans() }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Current streak') }}</dt><dd class="text-head tabular-nums">{{ number_format($p->curstreak) }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Kills per round') }}</dt><dd class="text-head tabular-nums">{{ $p->rounds ? number_format($p->kills / $p->rounds, 1) : '–' }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Assist skill') }}</dt><dd class="text-head tabular-nums">{{ number_format($p->assistskill, 1) }}</dd></div>
        </dl>
    </section>
</div>

{{-- Weapons / maps / opponents --}}
<section class="card mt-4" data-tabs>
    <div class="scroll-x flex gap-2 border-b border-line p-3 sm:p-4">
        <button type="button" data-tab="weapons" class="pill on"><x-icon name="crosshair" :size="14" /> {{ __('Weapons') }} <span class="opacity-60">{{ count($weapons) }}</span></button>
        <button type="button" data-tab="maps" class="pill"><x-icon name="map" :size="14" /> {{ __('Maps') }} <span class="opacity-60">{{ count($maps) }}</span></button>
        <button type="button" data-tab="opponents" class="pill"><x-icon name="swords" :size="14" /> {{ __('Opponents') }} <span class="opacity-60">{{ count($opponents) }}</span></button>
        @if (count($penalties))
            <button type="button" data-tab="penalties" class="pill"><x-icon name="shield" :size="14" /> {{ __('Penalties') }} <span class="opacity-60">{{ count($penalties) }}</span></button>
        @endif
    </div>

    <div data-panel="weapons" class="scroll-x">
        <table class="table-x">
            <thead><tr><th>{{ __('Weapon') }}</th><th class="hidden w-1/3 sm:table-cell"></th><th class="num">{{ __('Kills') }}</th><th class="num">{{ __('Deaths') }}</th><th class="num hidden sm:table-cell">{{ __('Share') }}</th></tr></thead>
            <tbody>
            @forelse ($weapons as $w)
                <tr>
                    <td><a href="{{ route('weapons.show', ['weapon' => $w->id]) }}" class="text-head hover:text-lime">{{ $xlr->weaponName($w->name) }}</a></td>
                    <td class="hidden sm:table-cell"><div class="bar"><span style="width: {{ round($w->kills / $maxWeapon * 100) }}%"></span></div></td>
                    <td class="num">{{ number_format($w->kills) }}</td>
                    <td class="num text-muted">{{ number_format($w->deaths) }}</td>
                    <td class="num hidden text-muted sm:table-cell">{{ $p->kills ? number_format($w->kills / $p->kills * 100, 1) : 0 }}%</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-muted">{{ __('No data yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div data-panel="maps" class="scroll-x" hidden>
        <table class="table-x">
            <thead><tr><th>{{ __('Map') }}</th><th class="hidden w-1/3 sm:table-cell"></th><th class="num">{{ __('Kills') }}</th><th class="num">{{ __('Deaths') }}</th><th class="num">{{ __('Rounds') }}</th></tr></thead>
            <tbody>
            @forelse ($maps as $m)
                <tr>
                    <td><a href="{{ route('maps.show', ['map' => $m->id]) }}" class="text-head hover:text-cyan">{{ $xlr->mapName($m->name) }}</a></td>
                    <td class="hidden sm:table-cell"><div class="bar"><span class="!bg-cyan" style="width: {{ round($m->kills / $maxMap * 100) }}%"></span></div></td>
                    <td class="num">{{ number_format($m->kills) }}</td>
                    <td class="num text-muted">{{ number_format($m->deaths) }}</td>
                    <td class="num text-muted">{{ number_format($m->rounds) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-muted">{{ __('No data yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div data-panel="opponents" class="scroll-x" hidden>
        <table class="table-x">
            <thead><tr><th>{{ __('Opponent') }}</th><th class="num">{{ __('Killed') }}</th><th class="num">{{ __('Killed by') }}</th><th class="hidden w-1/4 sm:table-cell">{{ __('Balance') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($opponents as $o)
                @php $total = max(1, $o->kills + $o->deaths); @endphp
                <tr>
                    <td class="max-w-[200px]"><x-player :p="$o" /></td>
                    <td class="num text-lime">{{ number_format($o->kills) }}</td>
                    <td class="num text-hot">{{ number_format($o->deaths) }}</td>
                    <td class="hidden sm:table-cell"><div class="flex h-1.5 overflow-hidden rounded-full bg-hot/70"><span class="bg-lime" style="width: {{ round($o->kills / $total * 100) }}%"></span></div></td>
                    <td class="num"><a href="{{ route('players.versus', ['player' => $p->id, 'other' => $o->id]) }}" class="text-xs link">{{ __('vs') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-muted">{{ __('No data yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if (count($penalties))
        <div data-panel="penalties" class="scroll-x" hidden>
            <table class="table-x">
                <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Date') }}</th><th>{{ __('Expires') }}</th></tr></thead>
                <tbody>
                @foreach ($penalties as $pen)
                    <tr>
                        <td><span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ in_array($pen->type, ['Ban', 'TempBan']) ? 'bg-hot/15 text-hot' : 'bg-white/5 text-muted' }}">{{ $pen->type }}</span></td>
                        <td class="max-w-[320px] truncate">{{ Xlr::stripColors($pen->reason) }}</td>
                        <td class="text-muted">{{ date('Y-m-d', (int) $pen->time_add) }}</td>
                        <td class="text-muted">{{ (int) $pen->time_expire === -1 ? __('never') : ((int) $pen->time_expire > 0 ? date('Y-m-d', (int) $pen->time_expire) : '–') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
