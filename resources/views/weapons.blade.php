@extends('layouts.app', ['title' => __('Weapons')])

@section('content')
@php $total = max(1, collect($weapons)->sum('kills')); $max = max(1, (int) ($weapons[0]->kills ?? 1)); @endphp
<div class="kicker">{{ __('Arsenal') }}</div>
<h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ __('Weapons') }}</h1>
<p class="mt-1 text-sm text-muted">{{ __(':n weapons, :k kills in total.', ['n' => count($weapons), 'k' => number_format($total)]) }}</p>

<div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($weapons as $i => $w)
        <a href="{{ route('weapons.show', ['weapon' => $w->id]) }}" class="card card-pad group hover:border-muted/40">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs tabular-nums text-muted">#{{ $i + 1 }}</div>
                    <div class="truncate font-display text-lg font-semibold text-head group-hover:text-lime">{{ $xlr->weaponName($w->name) }}</div>
                </div>
                <div class="text-right">
                    <div class="font-display text-xl font-semibold tabular-nums text-head">{{ number_format($w->kills) }}</div>
                    <div class="text-[11px] text-muted">{{ number_format($w->kills / $total * 100, 1) }}% {{ __('of kills') }}</div>
                </div>
            </div>
            <div class="bar mt-4"><span style="width: {{ round($w->kills / $max * 100) }}%"></span></div>
            <div class="mt-3 flex gap-4 text-xs text-muted"><span>{{ __(':n teamkills', ['n' => number_format($w->teamkills)]) }}</span><span>{{ __(':n suicides', ['n' => number_format($w->suicides)]) }}</span></div>
        </a>
    @empty
        <div class="card card-pad text-sm text-muted">{{ __('No data yet.') }}</div>
    @endforelse
</div>
@endsection
