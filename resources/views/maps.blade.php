@extends('layouts.app', ['title' => __('Maps')])

@section('content')
@php $maxRounds = max(1, (int) collect($maps)->max('rounds')); @endphp
<div class="kicker">{{ __('Battlegrounds') }}</div>
<h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ __('Maps') }}</h1>
<p class="mt-1 text-sm text-muted">{{ __(':n maps, :r rounds played.', ['n' => count($maps), 'r' => number_format(collect($maps)->sum('rounds'))]) }}</p>

<div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($maps as $m)
        <a href="{{ route('maps.show', ['map' => $m->id]) }}" class="card card-pad group hover:border-muted/40">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="truncate font-display text-lg font-semibold text-head group-hover:text-cyan">{{ $xlr->mapName($m->name) }}</div>
                    <div class="text-xs text-muted">{{ $m->name }}</div>
                </div>
                <div class="text-right">
                    <div class="font-display text-xl font-semibold tabular-nums text-head">{{ number_format($m->rounds) }}</div>
                    <div class="text-[11px] text-muted">{{ __('rounds') }}</div>
                </div>
            </div>
            <div class="bar mt-4"><span class="!bg-cyan" style="width: {{ round($m->rounds / $maxRounds * 100) }}%"></span></div>
            <div class="mt-3 flex gap-4 text-xs text-muted"><span>{{ __(':n kills', ['n' => number_format($m->kills)]) }}</span><span>{{ $m->rounds ? __(':n per round', ['n' => number_format($m->kills / $m->rounds, 1)]) : '' }}</span></div>
        </a>
    @empty
        <div class="card card-pad text-sm text-muted">{{ __('No data yet.') }}</div>
    @endforelse
</div>
@endsection
