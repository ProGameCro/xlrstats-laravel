@extends('layouts.dashboard', ['title' => $u->exists ? __('Edit user') : __('Add a New User'), 'subtitle' => $u->exists ? $u->username : __('Create an account by hand')])

@section('content')
@php $self = $u->exists && $u->id === auth()->id(); @endphp
<div class="grid gap-6 xl:grid-cols-12">
    <form method="post" action="{{ $u->exists ? route('dashboard.users.update', $u) : route('dashboard.users.store') }}" class="card card-pad sm:p-8 xl:col-span-8">
        @csrf
        @if ($u->exists) @method('put') @endif
        <div class="form-section">{{ __('Account') }}</div>
        @if ($u->exists)
            <div class="form-row"><span class="form-label">{{ __('Username') }}</span><div class="text-sm font-medium text-head sm:pt-2.5">{{ $u->username }}</div></div>
        @else
            @include('dashboard.partials.row', ['name' => 'username', 'label' => __('Username'), 'value' => '', 'attrs' => 'required minlength=3 maxlength=32'])
        @endif
        @include('dashboard.partials.row', ['name' => 'email', 'type' => 'email', 'label' => __('E-mail'), 'value' => $u->email, 'attrs' => 'required'])
        @include('dashboard.partials.row', ['name' => 'password', 'type' => 'password', 'label' => __('Password'), 'hint' => $u->exists ? __('Leave empty to keep the current password.') : __('At least 8 characters.'), 'attrs' => ($u->exists ? '' : 'required ') . 'autocomplete=new-password'])
        <div class="form-row">
            <label for="f-group">{{ __('Role') }}</label>
            <div>
                <select id="f-group" name="group_id" @disabled($self) class="input disabled:opacity-60">
                    @foreach ($groups as $id => $name)<option value="{{ $id }}" @selected((int) old('group_id', $u->group_id) === (int) $id)>{{ __($name) }}</option>@endforeach
                </select>
                @if ($self)<input type="hidden" name="group_id" value="{{ $u->group_id }}"><p class="hint">{{ __('You cannot change your own group.') }}</p>@endif
            </div>
        </div>
        <div class="form-row">
            <span class="form-label">{{ __('Status') }}</span>
            <div class="space-y-2.5 sm:pt-2.5">
                <label class="check {{ $self ? 'pointer-events-none opacity-60' : '' }}"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active', $u->active))> {{ __('Active') }} <span class="text-muted">— {{ __('Disabled users cannot log in.') }}</span></label>
                <label class="check"><input type="hidden" name="email_verified" value="0"><input type="checkbox" name="email_verified" value="1" @checked(old('email_verified', $u->email_verified))> {{ __('E-mail confirmed') }}</label>
            </div>
        </div>
        <div class="form-row"><span></span>
            <div class="flex flex-wrap gap-3"><button class="btn btn-lime">{{ __('Save') }}</button><a href="{{ route('dashboard.users.index') }}" class="btn btn-ghost">{{ __('Back') }}</a></div>
        </div>
    </form>

    @if ($u->exists)
    <div class="space-y-6 xl:col-span-4">
        <section class="card card-pad">
            <h2 class="card-title"><x-icon name="user" class="text-lime" /> {{ __('Details') }}</h2>
            <dl class="mt-3 divide-y divide-line text-sm">
                <div class="flex justify-between gap-3 py-2"><dt class="text-muted">ID</dt><dd class="text-head">{{ $u->id }}</dd></div>
                <div class="flex justify-between gap-3 py-2"><dt class="text-muted">{{ __('Registered') }}</dt><dd class="text-head">{{ $u->created ?? '–' }}</dd></div>
                <div class="flex justify-between gap-3 py-2"><dt class="text-muted">{{ __('Last login') }}</dt><dd class="text-head">{{ $u->last_login ?? '–' }}</dd></div>
                <div class="flex justify-between gap-3 py-2"><dt class="text-muted">{{ __('Player token') }}</dt><dd class="font-mono text-head">{{ $u->playerToken() }}</dd></div>
            </dl>
        </section>
        <section class="card card-pad">
            <h2 class="card-title"><x-icon name="gamepad" class="text-lime" /> {{ __('Player Soldiers') }}</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @forelse ($soldiers as $so)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <a href="{{ route('players.show', ['server' => $so->server_id, 'player' => $so->playerstats_id]) }}" class="text-cyan hover:underline">{{ __('Server :s, player #:p', ['s' => $so->server_id, 'p' => $so->playerstats_id]) }}</a>
                        <form method="post" action="{{ route('dashboard.users.soldiers.destroy', [$u, $so->id]) }}">@csrf @method('delete')<button class="act act-del size-7" title="{{ __('Unlink') }}"><x-icon name="x" :size="13" /></button></form>
                    </li>
                @empty
                    <li class="py-2 text-muted">{{ __('None') }}</li>
                @endforelse
            </ul>
        </section>
        @unless ($self)
            <form method="post" action="{{ route('dashboard.users.destroy', $u) }}" data-confirm="{{ __('Delete this account for good?') }}">@csrf @method('delete')
                <button class="btn btn-ghost w-full justify-center text-hot"><x-icon name="trash" :size="15" /> {{ __('Delete account') }}</button>
            </form>
        @endunless
    </div>
    @endif
</div>
@endsection
