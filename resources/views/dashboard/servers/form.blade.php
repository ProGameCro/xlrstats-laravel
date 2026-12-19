@extends('layouts.app', ['title' => $s->exists ? __('Edit server') : __('Add server')])

@section('content')
@include('dashboard._nav', ['heading' => $s->exists ? $s->displayName() : __('Add server')])

<form method="post" action="{{ $s->exists ? route('dashboard.servers.update', $s) : route('dashboard.servers.store') }}" class="card card-pad space-y-6 sm:p-6">
    @csrf
    @if ($s->exists) @method('put') @endif

    <div class="grid gap-4 md:grid-cols-2">
        <x-field name="servername" :label="__('Name')" :value="$s->servername" required maxlength="100" />
        <x-field name="servername_a" :label="__('Name with colors')" :value="$s->servername_a" :hint="__('Optional, with game color codes like ^1Frag^7SRV.')" maxlength="255" />
        <x-field name="slogan" :label="__('Slogan')" :value="$s->slogan" maxlength="255" />
        <div>
            <label for="f-gamename" class="mb-1.5 block text-[13px] font-medium text-head">{{ __('Game') }}</label>
            <select id="f-gamename" name="gamename" class="h-11 w-full rounded-xl border border-line bg-page px-3 text-sm text-head focus:border-lime/60 focus:outline-none">
                @foreach (config('xlrstats.games') as $code => $game)
                    <option value="{{ $code }}" @selected(old('gamename', $s->gamename) === $code)>{{ $game }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-group" class="mb-1.5 block text-[13px] font-medium text-head">{{ __('Server group') }}</label>
            <select id="f-group" name="server_group_id" class="h-11 w-full rounded-xl border border-line bg-page px-3 text-sm text-head focus:border-lime/60 focus:outline-none">
                @foreach ($groups as $id => $name)
                    <option value="{{ $id }}" @selected((int) old('server_group_id', $s->server_group_id) === (int) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <x-field name="statusurl" :label="__('Status URL')" :value="$s->statusurl" :hint="__('Optional, not used for B3 status in the database.')" maxlength="255" />
    </div>

    <div>
        <h2 class="card-title">{{ __('B3 database') }}</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <x-field name="dbhost" :label="__('Host')" :value="$s->dbhost" required :hint="__('localhost, or host:port')" />
            <x-field name="dbname" :label="__('Database')" :value="$s->dbname" required />
            <x-field name="dbuser" :label="__('User')" :value="$s->dbuser" required autocomplete="off" />
            <x-field name="dbpass" type="password" :label="__('Password')" :required="!$s->exists" autocomplete="new-password" :hint="$s->exists ? __('Leave empty to keep the current password.') : null" />
        </div>
    </div>

    <x-toggle name="active" :label="__('Active')" :checked="(bool) $s->active" :hint="__('Inactive servers are hidden from the site.')" />

    <div class="flex flex-wrap items-center gap-3">
        <button class="btn btn-lime">{{ __('Save') }}</button>
        <a href="{{ route('dashboard.servers.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
    </div>
</form>

@if ($s->exists)
    <form method="post" action="{{ route('dashboard.servers.destroy', $s) }}" class="mt-4 text-right" onsubmit="return confirm(@js(__('Delete this server from XLRstats? The B3 database itself is not touched.')))">
        @csrf @method('delete')
        <button class="text-sm text-hot hover:underline">{{ __('Delete server') }}</button>
    </form>
@endif
@endsection
