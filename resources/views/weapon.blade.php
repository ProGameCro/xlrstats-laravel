@extends('layouts.app', ['title' => $xlr->weaponName($w->name)])

@section('content')
<a href="{{ route('weapons') }}" class="inline-flex items-center gap-1 text-sm link"><x-icon name="chevron-left" :size="14" /> {{ __('Weapons') }}</a>
<h1 class="mt-2 text-3xl font-semibold">{{ $xlr->weaponName($w->name) }}</h1>
<div class="mt-5 grid grid-cols-2 gap-4 md:grid-cols-4">
    <x-kpi :label="__('Kills')" :value="number_format($w->kills)" accent />
    <x-kpi :label="__('Teamkills')" :value="number_format($w->teamkills)" />
    <x-kpi :label="__('Suicides')" :value="number_format($w->suicides)" />
    <x-kpi :label="__('Users')" :value="number_format(count($players))" :hint="__('top players shown')" />
</div>
@include('partials.top-players', ['heading' => __('Best with this weapon'), 'kills' => 'w_kills', 'deaths' => 'w_deaths', 'extra' => 'w_teamkills', 'extraLabel' => __('Teamkills')])
@endsection
