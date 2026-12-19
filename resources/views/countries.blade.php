@extends('layouts.app', ['title' => __('Countries')])

@section('content')
@php
    $max = max(1, $countries[0]['players'] ?? 1);
    $css = '';
    foreach ($countries as $c) {
        if (preg_match('/^[a-z]{2}$/', $c['code'])) {
            $css .= '.wm path[data-cc="' . $c['code'] . '"]{fill:#c4f03c;fill-opacity:' . round(0.25 + 0.75 * sqrt($c['players'] / $max), 2) . '}';
        }
    }
@endphp
<style>.wm path{fill:#1d2531;stroke:#07090d;stroke-width:.5;transition:fill-opacity .15s}.wm path:hover{fill-opacity:1!important;stroke:#eef1f5}{!! $css !!}</style>

<div class="kicker">{{ __('Community') }}</div>
<h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ __('Countries') }}</h1>
<p class="mt-1 text-sm text-muted">{{ __(':n ranked players from :c countries.', ['n' => number_format($total), 'c' => count(array_filter($countries, fn ($c) => $c['code'] !== '-'))]) }}</p>

<section class="card card-pad mt-5">
    <div class="wm">@include('partials.worldmap')</div>
</section>

<section class="card mt-4">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th class="w-10">#</th><th>{{ __('Country') }}</th><th class="hidden w-1/2 sm:table-cell"></th><th class="num">{{ __('Players') }}</th><th class="num">%</th></tr></thead>
            <tbody>
            @forelse ($countries as $i => $c)
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td><span class="inline-flex items-center gap-2 text-head"><img src="{{ asset('img/flags/' . $c['code'] . '.gif') }}" alt="" width="16" height="11" onerror="this.style.visibility='hidden'"> {{ Xlr::countryName($c['code'], $c['name']) }}</span></td>
                    <td class="hidden sm:table-cell"><div class="bar"><span style="width: {{ round($c['players'] / $max * 100) }}%"></span></div></td>
                    <td class="num">{{ number_format($c['players']) }}</td>
                    <td class="num text-muted">{{ number_format($c['players'] / max(1, $total) * 100, 1) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-muted">{{ __('No ranked players yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
