@extends('layouts.app', ['title' => __('My account')])

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <div class="kicker">{{ __('My account') }}</div>
        <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ $user->username }}</h1>
        <p class="mt-1 text-sm text-muted">{{ $user->email }} · {{ $user->groupName() }}</p>
    </div>
</div>

<div class="mt-6 grid gap-4 lg:grid-cols-12">
    {{-- Linked players --}}
    <section class="card card-pad lg:col-span-7">
        <h2 class="card-title"><x-icon name="crosshair" class="text-lime" /> {{ __('My players') }}</h2>

        <ul class="mt-4 divide-y divide-line/60">
            @forelse ($soldiers as $row)
                <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                    <div class="min-w-0">
                        @if ($row['player'] && $row['server'])
                            <a href="{{ route('players.show', ['server' => $row['server']->id, 'player' => $row['player']->id]) }}" class="text-head hover:text-lime">{{ Xlr::playerName($row['player']->name, $row['player']->fixed_name) }}</a>
                            <div class="truncate text-xs text-muted">{{ $row['server']->displayName() }} · {{ number_format($row['player']->skill) }} {{ __('skill') }}</div>
                        @else
                            <span class="text-muted">{{ __('Player #:id (not found)', ['id' => $row['soldier']->playerstats_id]) }}</span>
                        @endif
                    </div>
                    <form method="post" action="{{ route('account.unclaim', $row['soldier']) }}" onsubmit="return confirm(@js(__('Remove this player from your account?')))">
                        @csrf @method('delete')
                        <button class="text-xs text-muted hover:text-hot">{{ __('Remove') }}</button>
                    </form>
                </li>
            @empty
                <li class="py-2 text-sm text-muted">{{ __('No players linked yet.') }}</li>
            @endforelse
        </ul>

        <div class="mt-5 rounded-xl border border-line bg-page p-4">
            <div class="text-sm font-semibold text-head">{{ __('Link a player on :server', ['server' => $server->displayName()]) }}</div>
            <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-muted">
                <li>{{ __('Join the server and type in the chat:') }} <code class="rounded-md bg-panel-2 px-2 py-0.5 font-mono text-lime">!xlrid {{ $user->playerToken() }}</code></li>
                <li>{{ __('Reload this page: your player shows up below. Click "Link".') }}</li>
            </ol>
            <ul class="mt-3 space-y-2">
                @forelse ($candidates as $p)
                    <li class="flex items-center justify-between gap-3 rounded-lg border border-line px-3 py-2 text-sm">
                        <x-player :p="$p" />
                        <form method="post" action="{{ route('account.claim') }}">@csrf<input type="hidden" name="playerstats_id" value="{{ $p->id }}"><button class="btn btn-lime px-3 py-1.5 text-xs">{{ __('Link') }}</button></form>
                    </li>
                @empty
                    <li class="text-xs text-muted">{{ __('No player with your token yet. Switch the server at the top to link players on another server.') }}</li>
                @endforelse
            </ul>
        </div>
    </section>

    {{-- Profile --}}
    <section class="card card-pad lg:col-span-5">
        <h2 class="card-title"><x-icon name="users" class="text-cyan" /> {{ __('Profile') }}</h2>
        <form method="post" action="{{ route('account.profile') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
            @csrf @method('put')
            @foreach (\App\Http\Controllers\AccountController::FIELDS as $field => $label)
                <x-field :name="$field" :label="__($label)" :value="$details[$field] ?? ''" :type="$field === 'public_email' ? 'email' : 'text'" maxlength="100" />
            @endforeach
            <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2"><button class="btn btn-lime">{{ __('Save profile') }}</button></div>
        </form>
    </section>

    {{-- Password --}}
    <section class="card card-pad lg:col-span-7">
        <h2 class="card-title"><x-icon name="shield" class="text-lime" /> {{ __('Password') }}</h2>
        <form method="post" action="{{ route('account.password') }}" class="mt-4 grid gap-4 sm:grid-cols-3">
            @csrf @method('put')
            <x-field name="current_password" type="password" :label="__('Current password')" required autocomplete="current-password" />
            <x-field name="password" type="password" :label="__('New password')" required autocomplete="new-password" />
            <x-field name="password_confirmation" type="password" :label="__('Repeat new password')" required autocomplete="new-password" />
            <div class="sm:col-span-3"><button class="btn btn-ghost">{{ __('Change password') }}</button></div>
        </form>
    </section>
</div>
@endsection
