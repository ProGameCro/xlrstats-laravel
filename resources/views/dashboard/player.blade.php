@extends('layouts.app', ['title' => Xlr::playerName($player->name, $player->fixed_name)])

@section('content')
@include('dashboard._nav', ['heading' => Xlr::playerName($player->name, $player->fixed_name)])

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <a href="{{ route('dashboard.players', ['server' => $current->id]) }}" class="btn btn-ghost h-9 px-3 py-0 text-xs">{{ __('Back') }}</a>
    <a href="{{ route('players.show', ['server' => $current->id, 'player' => $player->id]) }}" class="btn btn-ghost h-9 px-3 py-0 text-xs">{{ __('Public profile') }}</a>
    <span class="text-muted">{{ $current->displayName() }}</span>
    @if ($player->hide)<span class="rounded-md bg-hot/15 px-2 py-0.5 text-xs font-semibold text-hot">{{ __('hidden') }}</span>@endif
</div>

<div class="grid gap-4 lg:grid-cols-12">
    <section class="card card-pad lg:col-span-5">
        <h2 class="card-title"><x-icon name="user" :size="16" class="text-lime" /> {{ __('Client') }}</h2>
        <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
            <dt class="text-muted">{{ __('Client id') }}</dt><dd class="text-head">{{ '@' . $player->client_id }}</dd>
            <dt class="text-muted">{{ __('Player id') }}</dt><dd class="text-head">{{ $player->id }}</dd>
            <dt class="text-muted">GUID</dt><dd class="break-all font-mono text-xs text-head">{{ $client->guid ?? '–' }}</dd>
            <dt class="text-muted">{{ __('Last IP') }}</dt><dd class="font-mono text-head">{{ $client->ip ?: '–' }}</dd>
            <dt class="text-muted">{{ __('Connections') }}</dt><dd class="text-head">{{ number_format($player->connections) }}</dd>
            <dt class="text-muted">{{ __('First seen') }}</dt><dd class="text-head">{{ date('Y-m-d H:i', (int) $player->time_add) }}</dd>
            <dt class="text-muted">{{ __('Last seen') }}</dt><dd class="text-head">{{ date('Y-m-d H:i', (int) $player->time_edit) }}</dd>
            <dt class="text-muted">{{ __('Skill') }}</dt><dd class="text-lime">{{ number_format($player->skill) }}</dd>
        </dl>

        <h3 class="mt-6 text-[13px] font-semibold text-head">{{ __('Linked accounts') }}</h3>
        <ul class="mt-2 space-y-1 text-sm">
            @forelse ($accounts as $u)
                <li>@can('admin')<a href="{{ route('dashboard.users.edit', $u) }}" class="text-head hover:text-lime">{{ $u->username }}</a>@else<span class="text-head">{{ $u->username }}</span>@endcan <span class="text-muted">· {{ $u->groupName() }}</span></li>
            @empty
                <li class="text-muted">{{ __('None') }}</li>
            @endforelse
        </ul>
    </section>

    <section class="card lg:col-span-7">
        <h2 class="card-title card-pad pb-0"><x-icon name="globe" :size="16" class="text-lime" /> {{ __('IP addresses') }} <span class="ml-auto text-xs font-normal text-muted">{{ count($ips) }}</span></h2>
        <div class="scroll-x mt-3">
            <table class="table-x">
                <thead><tr><th>IP</th><th class="num">{{ __('Used') }}</th><th class="hidden sm:table-cell">{{ __('First') }}</th><th>{{ __('Last') }}</th></tr></thead>
                <tbody>
                @forelse ($ips as $ip)
                    <tr><td class="font-mono text-head">{{ $ip->ip }}</td><td class="num">{{ $ip->num_used }}</td><td class="hidden text-muted sm:table-cell">{{ date('Y-m-d', (int) $ip->time_add) }}</td><td class="text-muted">{{ date('Y-m-d', (int) $ip->time_edit) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-muted">{{ __('No IP aliases recorded.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card lg:col-span-7">
        <h2 class="card-title card-pad pb-0"><x-icon name="users" :size="16" class="text-hot" /> {{ __('Same IP as other players') }} <span class="ml-auto text-xs font-normal text-muted">{{ count($shared) }}</span></h2>
        <div class="scroll-x mt-3">
            <table class="table-x">
                <thead><tr><th>{{ __('Player') }}</th><th>IP</th><th class="num">{{ __('Skill') }}</th><th class="hidden sm:table-cell">{{ __('Last seen') }}</th></tr></thead>
                <tbody>
                @forelse ($shared as $c)
                    <tr>
                        <td class="max-w-[200px] truncate">
                            @if ($c->id)<a href="{{ route('dashboard.players.show', ['player' => $c->id, 'server' => $current->id]) }}" class="text-head hover:text-lime">{{ Xlr::stripColors($c->name) }}</a>@else<span class="text-head">{{ Xlr::stripColors($c->name) }}</span>@endif
                            <span class="text-xs text-muted">{{ '@' . $c->client_id }}</span>
                        </td>
                        <td class="font-mono text-muted">{{ $c->ip ?: '–' }}</td>
                        <td class="num">{{ $c->skill !== null ? number_format($c->skill) : '–' }}</td>
                        <td class="hidden text-muted sm:table-cell">{{ date('Y-m-d', (int) $c->time_edit) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-muted">{{ __('No other players share these IPs.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card card-pad lg:col-span-5">
        <h2 class="card-title"><x-icon name="user" :size="16" class="text-lime" /> {{ __('Names') }} <span class="ml-auto text-xs font-normal text-muted">{{ count($aliases) }}</span></h2>
        <ul class="mt-3 divide-y divide-line/60 text-sm">
            <li class="flex justify-between gap-3 py-1.5"><span class="truncate text-head">{{ Xlr::stripColors($player->name) }}</span><span class="text-xs text-lime">{{ __('current') }}</span></li>
            @foreach ($aliases as $a)
                <li class="flex justify-between gap-3 py-1.5"><span class="truncate text-head">{{ Xlr::stripColors($a->alias) }}</span><span class="shrink-0 text-xs text-muted">{{ $a->num_used }}× · {{ date('Y-m-d', (int) $a->time_edit) }}</span></li>
            @endforeach
        </ul>
    </section>

    <section class="card lg:col-span-12">
        <h2 class="card-title card-pad pb-0"><x-icon name="shield" :size="16" class="text-hot" /> {{ __('Penalties') }} <span class="ml-auto text-xs font-normal text-muted">{{ count($penalties) }}</span></h2>
        <div class="scroll-x mt-3">
            <table class="table-x">
                <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Reason') }}</th><th class="hidden md:table-cell">{{ __('Admin') }}</th><th>{{ __('Added') }}</th><th class="hidden sm:table-cell">{{ __('Expires') }}</th></tr></thead>
                <tbody>
                @forelse ($penalties as $pen)
                    <tr class="{{ $pen->inactive ? 'opacity-50' : '' }}">
                        <td><span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ in_array($pen->type, ['Ban', 'TempBan']) ? 'bg-hot/15 text-hot' : 'bg-white/5 text-muted' }}">{{ $pen->type }}</span></td>
                        <td class="max-w-[320px] truncate">{{ Xlr::stripColors($pen->reason) ?: '–' }}</td>
                        <td class="hidden text-muted md:table-cell">{{ $pen->admin ? Xlr::stripColors($pen->admin) : '–' }}</td>
                        <td class="text-muted">{{ date('Y-m-d H:i', (int) $pen->time_add) }}</td>
                        <td class="hidden text-muted sm:table-cell">{{ (int) $pen->time_expire === -1 ? __('never') : ((int) $pen->time_expire > 0 ? date('Y-m-d H:i', (int) $pen->time_expire) : '–') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-muted">{{ __('No penalties.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
