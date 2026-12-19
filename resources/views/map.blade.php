@extends('layouts.app', ['title' => $xlr->mapName($m->name)])

@section('content')
<a href="{{ route('maps') }}" class="inline-flex items-center gap-1 text-sm link"><x-icon name="chevron-left" :size="14" /> {{ __('Maps') }}</a>
<h1 class="mt-2 text-3xl font-semibold">{{ $xlr->mapName($m->name) }}</h1>
<div class="mt-5 grid grid-cols-2 gap-4 md:grid-cols-4">
    <x-kpi :label="__('Rounds')" :value="number_format($m->rounds)" accent />
    <x-kpi :label="__('Kills')" :value="number_format($m->kills)" :hint="$m->rounds ? __(':n per round', ['n' => number_format($m->kills / $m->rounds, 1)]) : null" />
    <x-kpi :label="__('Teamkills')" :value="number_format($m->teamkills)" />
    <x-kpi :label="__('Suicides')" :value="number_format($m->suicides)" />
</div>
@include('partials.top-players', ['heading' => __('Best on this map'), 'kills' => 'm_kills', 'deaths' => 'm_deaths', 'extra' => 'm_rounds', 'extraLabel' => __('Rounds')])
@endsection
