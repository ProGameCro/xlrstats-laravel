@extends('layouts.dashboard', ['title' => __('Player Soldiers'), 'subtitle' => __('User accounts linked to players on :s', ['s' => $server->displayName()])])

@section('content')
<div class="callout">{{ __('Players link their own soldiers in My account. Here you can link or unlink them by hand.') }}</div>

<section class="card mt-6">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>ID</th><th>{{ __('User') }}</th><th>{{ __('Player') }}</th><th>{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse ($soldiers as $so)
                <tr>
                    <td>{{ $so->id }}</td>
                    <td>@if ($so->username)@can('admin')<a href="{{ route('dashboard.users.edit', $so->user_id) }}" class="text-cyan hover:underline">{{ $so->username }}</a>@else{{ $so->username }}@endcan @else<span class="text-muted">{{ __('deleted user #:id', ['id' => $so->user_id]) }}</span>@endif</td>
                    <td><a href="{{ route('dashboard.players.show', ['player' => $so->playerstats_id]) }}" class="text-cyan hover:underline">{{ isset($names[$so->playerstats_id]) ? Xlr::stripColors($names[$so->playerstats_id]) : '#' . $so->playerstats_id }}</a> <span class="text-xs text-muted">#{{ $so->playerstats_id }}</span></td>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('players.show', ['server' => $server->id, 'player' => $so->playerstats_id]) }}" class="act act-view" title="{{ __('Visit site') }}"><x-icon name="eye" :size="15" /></a>
                        <form method="post" action="{{ route('dashboard.soldiers.destroy', $so->id) }}" class="inline" data-confirm="{{ __('Remove this link?') }}">@csrf @method('delete')
                            <button class="act act-del" title="{{ __('Unlink') }}"><x-icon name="trash" :size="15" /></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-muted">{{ __('No linked players on this server yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@include('dashboard.partials.pager', ['items' => $soldiers])

<form method="post" action="{{ route('dashboard.soldiers.store') }}" class="card card-pad mt-6 sm:p-8">@csrf
    <div class="form-section">{{ __('New Player Soldier') }}</div>
    @include('dashboard.partials.row', ['name' => 'user', 'label' => __('User'), 'value' => '', 'placeholder' => __('username, e-mail or id'), 'attrs' => 'required'])
    @include('dashboard.partials.row', ['name' => 'player', 'label' => __('Player id'), 'value' => '', 'placeholder' => '123', 'hint' => __('The number in the player address: /:s/players/123', ['s' => $server->id]), 'attrs' => 'required inputmode=numeric'])
    <div class="form-row"><span></span><div><button class="btn btn-ok"><x-icon name="plus" :size="15" /> {{ __('Link player') }}</button></div></div>
</form>
@endsection
