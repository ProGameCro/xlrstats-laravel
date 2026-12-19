@extends('layouts.dashboard', ['title' => $s->exists ? __('Server Settings') : __('Add a new server'), 'subtitle' => $s->exists ? '#' . $s->id . ' ' . $s->displayName() : __('Connect XLRstats to the B3 database of a game server')])

@section('actions')
    @if ($s->exists)
        <form method="post" action="{{ route('dashboard.servers.test', $s) }}">@csrf<button class="btn btn-ghost"><x-icon name="database" :size="16" /> {{ __('Test connection') }}</button></form>
    @endif
@endsection

@section('content')
<form method="post" action="{{ $s->exists ? route('dashboard.servers.update', $s) : route('dashboard.servers.store') }}" class="card card-pad sm:p-8">
    @csrf
    @if ($s->exists) @method('put') @endif

    <div class="form-section">{{ __('Server') }}</div>
    @include('dashboard.partials.row', ['name' => 'servername', 'label' => __('Name'), 'value' => $s->servername, 'attrs' => 'required maxlength=100'])
    @include('dashboard.partials.row', ['name' => 'servername_a', 'label' => __('Name with colors'), 'value' => $s->servername_a, 'hint' => __('Optional, with game color codes like ^1Frag^7SRV.')])
    @include('dashboard.partials.row', ['name' => 'slogan', 'label' => __('Slogan'), 'value' => $s->slogan])
    <div class="form-row">
        <label for="f-gamename">{{ __('Game') }}</label>
        <select id="f-gamename" name="gamename" class="input">
            @foreach (config('xlrstats.games') as $code => $game)<option value="{{ $code }}" @selected(old('gamename', $s->gamename) === $code)>{{ $game }}</option>@endforeach
        </select>
    </div>
    <div class="form-row">
        <label for="f-group">{{ __('Server group') }}</label>
        <select id="f-group" name="server_group_id" class="input">
            @foreach ($groups as $id => $name)<option value="{{ $id }}" @selected((int) old('server_group_id', $s->server_group_id) === (int) $id)>{{ $name }}</option>@endforeach
        </select>
    </div>
    @include('dashboard.partials.row', ['name' => 'statusurl', 'label' => __('Status URL'), 'value' => $s->statusurl, 'hint' => __('Optional, not used for B3 status in the database.')])
    <div class="form-row">
        <span class="form-label">{{ __('Active') }}</span>
        <div><label class="check sm:pt-2.5"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active', $s->active))> {{ __('Inactive servers are hidden from the site.') }}</label></div>
    </div>

    <div class="form-section">{{ __('B3 database') }}</div>
    @include('dashboard.partials.row', ['name' => 'dbhost', 'label' => __('Host'), 'value' => $s->dbhost, 'hint' => __('localhost, or host:port'), 'attrs' => 'required'])
    @include('dashboard.partials.row', ['name' => 'dbname', 'label' => __('Database'), 'value' => $s->dbname, 'attrs' => 'required'])
    @include('dashboard.partials.row', ['name' => 'dbuser', 'label' => __('User'), 'value' => $s->dbuser, 'attrs' => 'required autocomplete=off'])
    @include('dashboard.partials.row', ['name' => 'dbpass', 'type' => 'password', 'label' => __('Password'), 'hint' => $s->exists ? __('Leave empty to keep the current password.') : null, 'attrs' => ($s->exists ? '' : 'required ') . 'autocomplete=new-password'])

    <div class="form-row">
        <span></span>
        <div class="flex flex-wrap gap-3"><button class="btn btn-lime">{{ __('Save') }}</button><a href="{{ route('dashboard.servers.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a></div>
    </div>
</form>
@endsection
