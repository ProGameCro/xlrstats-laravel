@extends('layouts.app', ['title' => isset($leagueInfo['name']) ? __($leagueInfo['name']) : __('Leaderboard')])

@section('content')
@php $leagues = config('xlrstats.leagues'); $offset = $players->firstItem() ?: 1; @endphp

<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="kicker">{{ __('Leagues') }}</div>
        <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ isset($leagueInfo['name']) ? __($leagueInfo['name']) : __('Leaderboard') }}</h1>
        <p class="mt-1 max-w-2xl text-sm text-muted">{{ isset($leagueInfo['description']) ? __($leagueInfo['description']) : __('All ranked players of the server, by skill.') }}</p>
    </div>
    <form method="get" class="relative w-full sm:w-72">
        <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="dir" value="{{ $dir }}">
        <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Filter by name') }}" class="h-10 w-full rounded-xl border border-line bg-panel pl-9 pr-3 text-sm text-head placeholder:text-muted focus:border-lime/60 focus:outline-none">
    </form>
</div>

<div class="scroll-x -mx-4 mt-5 px-4">
    <div class="flex w-max gap-2 lg:w-auto lg:flex-wrap">
        <a href="{{ route('leagues') }}" class="pill {{ $league === null ? 'on' : '' }}">{{ __('All') }}</a>
        @foreach ($leagues as $id => $l)
            <a href="{{ route('leagues', ['league' => $id]) }}" class="pill {{ $league === $id ? 'on' : '' }}">
                @if ($l['color'])<span class="size-2 rounded-full" style="background: {{ $l['color'] }}"></span>@endif
                {{ __($l['name']) }} <span class="tabular-nums opacity-60">{{ number_format($leagueSizes[$id] ?? 0) }}</span>
            </a>
        @endforeach
    </div>
</div>

<section class="card mt-5">
    <div class="scroll-x">
        <table class="table-x">
            <thead>
            <tr>
                <th class="w-12">#</th>
                <th><x-sort key="name" :sort="$sort" :dir="$dir">{{ __('Player') }}</x-sort></th>
                <th class="num"><x-sort key="skill" :sort="$sort" :dir="$dir">{{ __('Skill') }}</x-sort></th>
                <th class="num"><x-sort key="ratio" :sort="$sort" :dir="$dir">{{ __('K/D') }}</x-sort></th>
                <th class="num"><x-sort key="kills" :sort="$sort" :dir="$dir">{{ __('Kills') }}</x-sort></th>
                <th class="num hidden md:table-cell"><x-sort key="deaths" :sort="$sort" :dir="$dir">{{ __('Deaths') }}</x-sort></th>
                <th class="num hidden lg:table-cell"><x-sort key="assists" :sort="$sort" :dir="$dir">{{ __('Assists') }}</x-sort></th>
                <th class="num hidden lg:table-cell"><x-sort key="winstreak" :sort="$sort" :dir="$dir">{{ __('Best streak') }}</x-sort></th>
                <th class="num hidden xl:table-cell"><x-sort key="rounds" :sort="$sort" :dir="$dir">{{ __('Rounds') }}</x-sort></th>
                <th class="num hidden md:table-cell"><x-sort key="seen" :sort="$sort" :dir="$dir">{{ __('Last seen') }}</x-sort></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($players as $i => $p)
                <tr>
                    <td class="tabular-nums text-muted">{{ $sort === 'skill' && $dir === 'desc' && $search === '' ? $offset + $i : '·' }}</td>
                    <td class="max-w-[240px]"><div class="flex items-center gap-2"><x-rank :kills="$p->kills" :size="22" /><x-player :p="$p" /></div></td>
                    <td class="num font-semibold text-lime">{{ number_format($p->skill) }}</td>
                    <td class="num">{{ number_format($p->deaths ? $p->kills / $p->deaths : $p->kills, 2) }}</td>
                    <td class="num">{{ number_format($p->kills) }}</td>
                    <td class="num hidden md:table-cell">{{ number_format($p->deaths) }}</td>
                    <td class="num hidden lg:table-cell">{{ number_format($p->assists) }}</td>
                    <td class="num hidden lg:table-cell">{{ number_format($p->winstreak) }}</td>
                    <td class="num hidden xl:table-cell">{{ number_format($p->rounds) }}</td>
                    <td class="num hidden text-xs text-muted md:table-cell">{{ \Illuminate\Support\Carbon::createFromTimestamp($p->time_edit)->diffForHumans(short: true) }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-8 text-center text-muted">{{ $search !== '' ? __('No players match ":q".', ['q' => $search]) : __('Nobody in this league yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($players->hasPages())
        <div class="border-t border-line p-3 sm:p-4">{{ $players->links('partials.pagination') }}</div>
    @endif
</section>
@endsection
