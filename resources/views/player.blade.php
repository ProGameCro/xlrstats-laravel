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

    $days = array_map(fn ($i) => \Illuminate\Support\Carbon::create(2024, 1, 1)->addDays($i)->translatedFormat('D'), range(0, 6));
    $earned = collect($medals)->where('level', '>', 0)->count();
@endphp

{{-- Header --}}
<section class="card relative overflow-hidden">
    <div class="pointer-events-none absolute -left-24 -top-24 size-80 rounded-full blur-3xl" style="background: {{ ($league['color'] ?? '') ?: '#c4f03c' }}22"></div>
    <div class="card-pad relative flex flex-col gap-5 sm:flex-row sm:items-center">
        <div class="relative grid size-20 shrink-0 place-items-center rounded-2xl border border-line bg-panel-2 sm:size-24">
            <img src="{{ asset($rank['image']) }}" alt="{{ $rank['name'] }}" class="size-14 object-contain sm:size-16">
            @if ($owner)
                <img src="{{ $owner['avatar'] }}" alt="" class="absolute inset-0 size-full rounded-2xl object-cover" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
                <img src="{{ asset($rank['image']) }}" alt="" class="absolute -bottom-2 -right-2 size-8 rounded-lg border border-line bg-panel-2 object-contain p-0.5" onerror="this.remove()">
            @endif
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="inline-flex items-center gap-1.5 rounded-md border border-line px-2 py-0.5 text-muted"><img src="{{ asset('img/flags/' . $cc . '.gif') }}" alt="" width="16" height="11" onerror="this.remove()"> {{ $country }}</span>
                <span class="rounded-md border border-line px-2 py-0.5 text-muted">{{ __($level['name']) }}</span>
                @if ($league)
                    <a href="{{ route('leagues', ['league' => $leagueId]) }}" class="rounded-md px-2 py-0.5 font-semibold text-page" style="background: {{ $league['color'] ?: '#c4f03c' }}">{{ __($league['name']) }}{{ $position ? ' · #' . $position : '' }}</a>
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
    <x-kpi :label="__('Connections')" :value="number_format($p->connections)" :hint="__('since :d', ['d' => \Illuminate\Support\Carbon::createFromTimestamp((int) $p->time_add)->translatedFormat('M Y')])" />
</div>

{{-- Medals --}}
<section class="card card-pad mt-4">
    <h2 class="card-title"><x-icon name="trophy" class="text-lime" /> {{ __('Medals') }} <small>{{ __(':n of :t earned', ['n' => $earned, 't' => count($medals)]) }}</small></h2>
    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($medals as $m)
            <div class="rounded-xl border border-line bg-page p-3 text-center {{ $m['level'] ? '' : 'opacity-60' }}" title="{{ __($m['description']) }}">
                <img src="{{ asset('img/medals/' . ($m['level'] ? 'shinymedals' : 'silhouettes') . '/' . $m['image'] . '.png') }}" alt="" class="mx-auto h-16 w-auto object-contain" loading="lazy">
                <div class="mt-2 truncate text-sm font-semibold text-head">{{ __($m['name']) }}</div>
                <div class="text-[11px] text-muted">{{ $m['level'] ? __('Level :l', ['l' => Xlr::roman($m['level'])]) : __('Not yet') }} · {{ number_format($m['value']) }}</div>
                <div class="bar mt-2"><span style="width: {{ $m['percent'] }}%"></span></div>
                <div class="mt-1 text-[10px] text-muted">{{ $m['next'] ? __('next at :n', ['n' => number_format($m['next'])]) : __('max level') }}</div>
            </div>
        @endforeach
    </div>
</section>

<div class="mt-4 grid gap-4 lg:grid-cols-12">
    {{-- Skill history --}}
    <section class="card card-pad lg:col-span-8" data-tabs>
        <h2 class="card-title"><x-icon name="activity" class="text-lime" /> {{ __('Skill history') }}
            <span class="ml-auto flex gap-1.5">
                <button type="button" data-tab="weekly" class="pill on px-2.5 py-1 text-xs">{{ __('Weekly') }}</button>
                <button type="button" data-tab="monthly" class="pill px-2.5 py-1 text-xs">{{ __('Monthly') }}</button>
            </span>
        </h2>
        <div data-panel="weekly"><x-spark id="skw" :values="collect($history)->pluck('skill')->all()" /></div>
        <div data-panel="monthly" hidden><x-spark id="skm" :values="collect($historyMonthly)->pluck('skill')->all()" /></div>
    </section>

    {{-- Facts --}}
    <section class="card card-pad lg:col-span-4">
        <h2 class="card-title"><x-icon name="clock" class="text-lime" /> {{ __('Activity') }}</h2>
        <dl class="mt-4 space-y-3 text-sm">
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('First seen') }}</dt><dd class="text-head">{{ date('Y-m-d', (int) $p->time_add) }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Last seen') }}</dt><dd class="text-head">{{ \Illuminate\Support\Carbon::createFromTimestamp($p->time_edit)->diffForHumans() }}</dd></div>
            @if ($activity)
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Play time') }}</dt><dd class="text-head tabular-nums">{{ Xlr::duration($activity['total']) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Sessions') }}</dt><dd class="text-head tabular-nums">{{ number_format($activity['sessions']) }} · Ø {{ Xlr::duration($activity['average']) }}</dd></div>
            @endif
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Current streak') }}</dt><dd class="text-head tabular-nums">{{ number_format($p->curstreak) }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Kills per round') }}</dt><dd class="text-head tabular-nums">{{ $p->rounds ? number_format($p->kills / $p->rounds, 1) : '–' }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Assist skill') }}</dt><dd class="text-head tabular-nums">{{ number_format($p->assistskill, 1) }}</dd></div>
        </dl>
    </section>

    {{-- When does the player play --}}
    @if ($activity)
        <section class="card card-pad lg:col-span-7">
            <h2 class="card-title"><x-icon name="flame" class="text-lime" /> {{ __('When :name plays', ['name' => $name]) }} <small>{{ __('last 180 days') }}</small></h2>
            <div class="scroll-x mt-4">
                <div class="min-w-[520px]">
                    @foreach ($activity['heat'] as $d => $hours)
                        <div class="flex items-center gap-1 py-0.5">
                            <span class="w-9 shrink-0 text-[11px] text-muted">{{ __($days[$d]) }}</span>
                            @foreach ($hours as $h => $minutes)
                                <span class="h-4 flex-1 rounded-[3px] {{ $minutes > 0 ? 'bg-lime' : 'bg-line/70' }}" @if ($minutes > 0) style="opacity: {{ round(0.2 + 0.8 * $minutes / $activity['max'], 2) }}" @endif title="{{ __($days[$d]) }} {{ sprintf('%02d:00', $h) }} · {{ round($minutes) }} min"></span>
                            @endforeach
                        </div>
                    @endforeach
                    <div class="flex gap-1 pl-10 text-[10px] text-muted">
                        @for ($h = 0; $h < 24; $h++)<span class="flex-1">{{ $h % 6 === 0 ? sprintf('%02d', $h) : '' }}</span>@endfor
                    </div>
                </div>
            </div>
            <h3 class="mt-5 text-[13px] font-semibold text-head">{{ __('Last sessions') }}</h3>
            <ul class="mt-2 divide-y divide-line/60 text-sm">
                @foreach ($activity['last'] as $session)
                    <li class="flex justify-between gap-3 py-1.5">
                        <span class="text-muted">{{ \Illuminate\Support\Carbon::createFromTimestamp($session->came)->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</span>
                        <span class="tabular-nums text-head">{{ Xlr::duration(max(0, (int) $session->gone - (int) $session->came)) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Hit zones --}}
    @if (count($hitZones))
        <section class="card card-pad {{ $activity ? 'lg:col-span-5' : 'lg:col-span-12' }}">
            <h2 class="card-title"><x-icon name="target" class="text-hot" /> {{ __('Hit zones') }}</h2>
            <div class="mt-4 flex items-center justify-around gap-4">
                <figure class="text-center"><x-body :zones="$hitZones" field="kills" class="h-52 w-auto sm:h-60" /><figcaption class="mt-1 text-xs text-muted">{{ __('Where :name hits', ['name' => $name]) }}</figcaption></figure>
                <figure class="text-center"><x-body :zones="$hitZones" field="deaths" color="#ff5d5d" class="h-52 w-auto sm:h-60" /><figcaption class="mt-1 text-xs text-muted">{{ __('Where :name gets hit', ['name' => $name]) }}</figcaption></figure>
            </div>
            @php $hzKills = max(1, collect($hitZones)->sum('kills')); @endphp
            <ul class="mt-4 grid grid-cols-2 gap-x-4 gap-y-2 text-xs" data-hz-list>
                @foreach (array_slice($hitZones, 0, 8) as $i => $z)
                    @php $pct = $z->kills / $hzKills * 100; @endphp
                    <li>
                        <div class="flex justify-between gap-2"><span class="truncate text-muted">{{ __(ucwords(str_replace('_', ' ', strtolower($z->name)))) }}</span><span class="tabular-nums text-head">{{ number_format($pct, 1) }}%</span></div>
                        <div class="hz-bar mt-1"><span style="--w: {{ round(min(100, $pct), 1) }}%; --d: {{ 300 + $i * 70 }}ms"></span></div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>

{{-- Weapons / maps / opponents --}}
<section class="card mt-4" data-tabs>
    <div class="scroll-x flex gap-2 [&>*]:shrink-0 border-b border-line p-3 sm:p-4">
        <button type="button" data-tab="weapons" class="pill on"><x-icon name="crosshair" :size="14" /> {{ __('Weapons') }} <span class="opacity-60">{{ count($weapons) }}</span></button>
        <button type="button" data-tab="maps" class="pill"><x-icon name="map" :size="14" /> {{ __('Maps') }} <span class="opacity-60">{{ count($maps) }}</span></button>
        <button type="button" data-tab="opponents" class="pill"><x-icon name="swords" :size="14" /> {{ __('Opponents') }} <span class="opacity-60">{{ count($opponents) }}</span></button>
        @if (count($aliases))
            <button type="button" data-tab="names" class="pill"><x-icon name="user" :size="14" /> {{ __('Names') }} <span class="opacity-60">{{ count($aliases) }}</span></button>
        @endif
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

    @if (count($aliases))
        <div data-panel="names" class="scroll-x" hidden>
            <table class="table-x">
                <thead><tr><th>{{ __('Name') }}</th><th class="num">{{ __('Used') }}</th><th class="num hidden sm:table-cell">{{ __('First used') }}</th><th class="num">{{ __('Last used') }}</th></tr></thead>
                <tbody>
                @foreach ($aliases as $a)
                    <tr>
                        <td class="text-head">{{ Xlr::stripColors($a->alias) }}</td>
                        <td class="num">{{ number_format($a->num_used) }}×</td>
                        <td class="num hidden text-muted sm:table-cell">{{ date('Y-m-d', (int) $a->time_add) }}</td>
                        <td class="num text-muted">{{ date('Y-m-d', (int) $a->time_edit) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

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
