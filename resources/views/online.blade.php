@extends('layouts.app', ['title' => __('Online')])

@section('content')
@php $online = (int) ($live['OnlinePlayers'] ?? count($players)); $max = (int) ($live['sv_maxclients'] ?? 0); @endphp
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="flex items-center gap-2"><span class="live-dot {{ count($players) ? 'on' : '' }}"></span><span class="kicker">{{ __('Live') }}</span></div>
        <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ __('Who is online') }}</h1>
        <p class="mt-1 text-sm text-muted">
            {{ $live ? __(':n of :m players on :map', ['n' => $online, 'm' => $max, 'map' => $xlr->mapName($live['Map'] ?? '')]) : __('No live data from the server.') }}
        </p>
    </div>
    @if ($connect)
        <a href="{{ $connect['url'] ?? '#' }}" data-connect="{{ $connect['command'] }}" class="btn btn-lime"><x-icon name="play" :size="14" /> <span data-label>{{ __('Join server') }}</span></a>
    @endif
</div>

@if (count($players))
    <div class="mt-5 grid gap-4 {{ count($teams) > 1 ? 'lg:grid-cols-2' : '' }}">
        @foreach ($teams as $team => $members)
            <section class="card">
                <div class="card-pad pb-2"><h2 class="card-title">{{ $team !== '' ? $xlr->teamName($team) : __('Players') }} <small>{{ count($members) }}</small></h2></div>
                <div class="scroll-x">
                    <table class="table-x">
                        <thead><tr><th>{{ __('Player') }}</th><th class="num">{{ __('Score') }}</th><th class="num">{{ __('Skill') }}</th><th class="num hidden sm:table-cell">{{ __('K/D') }}</th></tr></thead>
                        <tbody>
                        @foreach ($members as $o)
                            <tr>
                                <td class="max-w-[240px]">
                                    @if ($o['stats_id'] && !$o['hide'])
                                        <x-player :p="(object) ['id' => $o['stats_id'], 'name' => $o['Name'], 'fixed_name' => null, 'ip' => $o['IP']]" />
                                    @else
                                        <span class="text-head">{{ Xlr::playerName($o['Name']) }}</span>
                                    @endif
                                </td>
                                <td class="num">{{ number_format((int) $o['Score']) }}</td>
                                <td class="num text-lime">{{ $o['skill'] !== null ? number_format($o['skill']) : '–' }}</td>
                                <td class="num hidden sm:table-cell">{{ $o['deaths'] ? number_format($o['kills'] / $o['deaths'], 2) : '–' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@else
    <div class="card card-pad mt-5 flex items-center gap-3 text-sm text-muted"><x-icon name="users" /> {{ __('Nobody is playing right now.') }}</div>
@endif
@endsection
