@extends('layouts.app', ['title' => $u->username])

@section('content')
@include('dashboard._nav', ['heading' => $u->username])
@php $self = $u->id === auth()->id(); @endphp

<div class="grid gap-4 lg:grid-cols-12">
    <form method="post" action="{{ route('dashboard.users.update', $u) }}" class="card card-pad space-y-5 lg:col-span-7">
        @csrf @method('put')
        <x-field name="email" type="email" :label="__('E-mail')" :value="$u->email" required />
        <div>
            <label for="f-group" class="mb-1.5 block text-[13px] font-medium text-head">{{ __('Group') }}</label>
            <select id="f-group" name="group_id" @disabled($self) class="h-11 w-full rounded-xl border border-line bg-page px-3 text-sm text-head disabled:opacity-50">
                @foreach ($groups as $id => $name)<option value="{{ $id }}" @selected((int) $u->group_id === (int) $id)>{{ $name }}</option>@endforeach
            </select>
            @if ($self)<input type="hidden" name="group_id" value="{{ $u->group_id }}"><p class="mt-1.5 text-xs text-muted">{{ __('You cannot change your own group.') }}</p>@endif
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-toggle name="active" :label="__('Active')" :checked="(bool) $u->active" :hint="__('Disabled users cannot log in.')" @class(['opacity-50 pointer-events-none' => $self]) />
            <x-toggle name="email_verified" :label="__('E-mail confirmed')" :checked="(bool) $u->email_verified" />
        </div>
        <dl class="grid grid-cols-2 gap-2 text-sm">
            <dt class="text-muted">{{ __('Registered') }}</dt><dd class="text-head">{{ $u->created ?? '–' }}</dd>
            <dt class="text-muted">{{ __('Last login') }}</dt><dd class="text-head">{{ $u->last_login ?? '–' }}</dd>
            <dt class="text-muted">{{ __('Player token') }}</dt><dd class="font-mono text-head">{{ $u->playerToken() }}</dd>
        </dl>
        <div class="flex gap-3"><button class="btn btn-lime">{{ __('Save') }}</button><a href="{{ route('dashboard.users.index') }}" class="btn btn-ghost">{{ __('Back') }}</a></div>
    </form>

    <section class="card card-pad lg:col-span-5">
        <h2 class="card-title"><x-icon name="crosshair" class="text-lime" /> {{ __('Linked players') }}</h2>
        <ul class="mt-3 divide-y divide-line/60 text-sm">
            @forelse ($soldiers as $so)
                <li class="flex items-center justify-between py-2">
                    <a href="{{ route('players.show', ['server' => $so->server_id, 'player' => $so->playerstats_id]) }}" class="link">{{ __('Server :s, player #:p', ['s' => $so->server_id, 'p' => $so->playerstats_id]) }}</a>
                    <form method="post" action="{{ route('dashboard.users.soldiers.destroy', [$u, $so->id]) }}">@csrf @method('delete')<button class="text-xs text-muted hover:text-hot">{{ __('Unlink') }}</button></form>
                </li>
            @empty
                <li class="py-2 text-muted">{{ __('None') }}</li>
            @endforelse
        </ul>
        @unless ($self)
            <form method="post" action="{{ route('dashboard.users.destroy', $u) }}" class="mt-6" onsubmit="return confirm(@js(__('Delete this account for good?')))">
                @csrf @method('delete')
                <button class="text-sm text-hot hover:underline">{{ __('Delete account') }}</button>
            </form>
        @endunless
    </section>
</div>
@endsection
