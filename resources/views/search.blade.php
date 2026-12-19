@extends('layouts.app', ['title' => __('Search')])

@section('content')
<div class="kicker">{{ __('Search') }}</div>
<h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ $q !== '' ? __('Players matching ":q"', ['q' => $q]) : __('Search player') }}</h1>
<form method="get" action="{{ route('players.search') }}" class="relative mt-4 max-w-md">
    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
    <input type="search" name="q" value="{{ $q }}" autofocus placeholder="{{ __('Player name') }}" class="h-11 w-full rounded-xl border border-line bg-panel pl-9 pr-3 text-sm text-head placeholder:text-muted focus:border-lime/60 focus:outline-none">
</form>
@if ($q !== '' && mb_strlen($q) < 2)
    <p class="mt-2 text-sm text-muted">{{ __('Type at least 2 characters.') }}</p>
@endif
@if ($q !== '')
<section class="card mt-5">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>{{ __('Player') }}</th><th class="num">{{ __('Skill') }}</th><th class="num">{{ __('Kills') }}</th><th class="num hidden sm:table-cell">{{ __('Last seen') }}</th></tr></thead>
            <tbody>
            @forelse ($results as $p)
                <tr>
                    <td class="max-w-[260px]"><div class="flex items-center gap-2"><x-rank :kills="$p->kills" :size="22" /><x-player :p="$p" /></div></td>
                    <td class="num text-lime">{{ number_format($p->skill) }}</td>
                    <td class="num">{{ number_format($p->kills) }}</td>
                    <td class="num hidden text-xs text-muted sm:table-cell">{{ \Illuminate\Support\Carbon::createFromTimestamp($p->time_edit)->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-muted">{{ __('No players found') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif
@endsection
