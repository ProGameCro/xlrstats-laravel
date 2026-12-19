@extends('layouts.app', ['title' => __('Hall of fame')])

@section('content')
<div class="kicker">{{ __('Awards') }}</div>
<h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ __('Hall of fame') }}</h1>
<p class="mt-1 text-sm text-muted">{{ __('The best ranked player of every category. Updated every hour.') }}</p>

<div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @forelse ($fame as $a)
        @include('partials.award', ['a' => $a, 'shame' => false])
    @empty
        <div class="card card-pad text-sm text-muted sm:col-span-2 lg:col-span-4">{{ __('No ranked players yet.') }}</div>
    @endforelse
</div>

<div class="mt-6 grid gap-4 lg:grid-cols-2">
    @foreach (['week' => [$week, __('This week')], 'month' => [$month, __('This month')]] as $key => [$period, $label])
        <section class="card">
            <div class="card-pad pb-2"><h2 class="card-title"><x-icon name="flame" class="text-lime" /> {{ $label }} <small>{{ $period ? __('since :d', ['d' => $period['since']]) : '' }}</small></h2></div>
            @if ($period && count($period['players']))
                <div class="scroll-x">
                    <table class="table-x">
                        <thead><tr><th class="w-8">#</th><th>{{ __('Player') }}</th><th class="num">{{ __('Kills') }}</th><th class="num">{{ __('K/D') }}</th><th class="num">{{ __('Skill') }}</th></tr></thead>
                        <tbody>
                        @foreach ($period['players'] as $i => $p)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td class="max-w-[200px]"><x-player :p="$p" /></td>
                                <td class="num font-semibold text-lime">+{{ number_format($p->gain_kills) }}</td>
                                <td class="num">{{ number_format($p->gain_deaths > 0 ? $p->gain_kills / $p->gain_deaths : $p->gain_kills, 2) }}</td>
                                <td class="num {{ $p->gain_skill >= 0 ? 'text-lime' : 'text-hot' }}">{{ $p->gain_skill >= 0 ? '+' : '' }}{{ number_format($p->gain_skill, 1) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="card-pad pt-2 text-sm text-muted">{{ __('No history yet: the XLRstats history plugin of B3 writes it every week and month.') }}</p>
            @endif
        </section>
    @endforeach
</div>

@if (count($shame))
    <h2 class="mt-8 text-lg font-semibold">{{ __('Wall of shame') }}</h2>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($shame as $a)
            @include('partials.award', ['a' => $a, 'shame' => true])
        @endforeach
    </div>
@endif
@endsection
