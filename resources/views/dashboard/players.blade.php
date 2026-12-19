@extends('layouts.dashboard', ['title' => __('Players'), 'subtitle' => __('Moderate players on :s: fixed display name, hide from the stats', ['s' => $current->displayName()])])

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex gap-2">
        <a href="{{ route('dashboard.players') }}" class="pill {{ request('hidden') ? '' : 'on' }}">{{ __('All') }}</a>
        <a href="{{ route('dashboard.players', ['hidden' => 1]) }}" class="pill {{ request('hidden') ? 'on' : '' }}">{{ __('Hidden only') }}</a>
    </div>
    @include('dashboard.partials.search', ['placeholder' => __('Name or player id')])
</div>

<section class="card">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>#</th><th>{{ __('Player') }}</th><th class="num">{{ __('Skill') }}</th><th class="num hidden sm:table-cell">{{ __('Kills') }}</th><th>{{ __('Display name / hidden') }}</th></tr></thead>
            <tbody>
            @forelse ($players as $p)
                <tr class="{{ $p->hide ? 'opacity-60' : '' }}">
                    <td class="text-muted">{{ $p->id }}</td>
                    <td class="max-w-[200px]" data-stack="full"><a href="{{ route('dashboard.players.show', ['player' => $p->id]) }}" class="block truncate text-cyan hover:underline">{{ Xlr::stripColors($p->name) }}</a><div class="text-xs text-muted">{{ $p->connections }} {{ __('connections') }}</div></td>
                    <td class="num font-semibold text-head">{{ number_format($p->skill) }}</td>
                    <td class="num hidden sm:table-cell">{{ number_format($p->kills) }}</td>
                    <td data-stack="full">
                        <form method="post" action="{{ route('dashboard.players.update', $p->id) }}" class="flex flex-wrap items-center gap-2">
                            @csrf @method('put')
                            <input name="fixed_name" value="{{ $p->fixed_name }}" maxlength="64" placeholder="{{ __('fixed name') }}" class="input h-9 w-40" aria-label="{{ __('Fixed name') }}">
                            <label class="flex items-center gap-1.5 text-xs text-muted"><input type="hidden" name="hide" value="0"><input type="checkbox" name="hide" value="1" @checked($p->hide) class="size-4 accent-[#e5484d]"> {{ __('hide') }}</label>
                            <button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-muted">{{ __('No players found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@include('dashboard.partials.pager', ['items' => $players])
@endsection
