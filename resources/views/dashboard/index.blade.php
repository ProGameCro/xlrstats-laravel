@extends('layouts.dashboard', ['title' => __('Overview'), 'subtitle' => __('Everything about your XLRstats at a glance')])

@section('content')
@php $admin = auth()->user()->isSuperAdmin(); $groupNames = [1 => __('Super Admin'), 2 => __('Admin'), 3 => __('User')]; @endphp
<div class="callout mb-6">{{ __('Welcome back, :name!', ['name' => auth()->user()->username]) }} {{ __('Pick a section on the left, or start here:') }}
    @if ($admin)<a href="{{ route('dashboard.servers.create') }}" class="btn btn-ok btn-sm ml-1 inline-flex align-middle">{{ __('Add a new server') }}</a>@endif
    <a href="{{ route('dashboard.server') }}" class="btn btn-ghost btn-sm ml-1 inline-flex align-middle">{{ __('Server Home') }}</a>
</div>

<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ([
        [__('Servers'), $counts['active'] . ' / ' . $counts['servers'], __('active / total'), 'server'],
        [__('Users'), number_format($counts['users']), __(':n not confirmed', ['n' => $counts['unverified']]), 'users'],
        [__('Player Soldiers'), number_format($counts['soldiers']), __('accounts linked to players'), 'gamepad'],
        [__('Staff'), number_format($counts['staff']), 'PHP ' . $php . ' · Laravel ' . $laravel, 'shield'],
    ] as [$label, $value, $hint, $icon])
        <div class="card card-pad flex min-w-0 items-start gap-4">
            <span class="hidden size-11 shrink-0 place-items-center rounded-xl bg-lime/10 text-lime sm:grid"><x-icon :name="$icon" :size="20" /></span>
            <div class="min-w-0">
                <div class="text-[13px] font-medium text-muted">{{ $label }}</div>
                <div class="font-display text-2xl font-bold text-head">{{ $value }}</div>
                <div class="truncate text-xs text-muted">{{ $hint }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-12">
    <section class="card lg:col-span-7">
        <div class="card-pad flex items-center justify-between pb-3"><h2 class="card-title"><x-icon name="server" class="text-lime" /> {{ __('Servers') }}</h2>
            @if ($admin)<a href="{{ route('dashboard.servers.index') }}" class="text-sm link">{{ __('Manage') }} →</a>@endif</div>
        <div class="scroll-x">
            <table class="table-x">
                <thead><tr><th>ID</th><th>{{ __('Active') }}</th><th>{{ __('Server name') }}</th><th class="num">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                @foreach ($servers as $s)
                    <tr>
                        <td>{{ $s->id }}</td>
                        <td><span class="dot {{ $s->active ? 'bg-ok' : 'bg-hot' }}"></span></td>
                        <td><a href="{{ route('dashboard.server', ['server' => $s->id]) }}" class="text-cyan hover:underline">{{ $s->displayName() }}</a></td>
                        <td class="num whitespace-nowrap">
                            <a href="{{ route('dashboard.server', ['server' => $s->id]) }}" class="act act-view" title="{{ __('Server Home') }}"><x-icon name="eye" :size="15" /></a>
                            @if ($admin)<a href="{{ route('dashboard.servers.edit', $s) }}" class="act act-more" title="{{ __('Server Settings') }}"><x-icon name="wrench" :size="15" /></a>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card card-pad lg:col-span-5">
        <h2 class="card-title"><x-icon name="activity" class="text-lime" /> {{ __('Status') }}</h2>
        <dl class="mt-3 divide-y divide-line text-sm">
            @foreach ($status as $label => [$value, $good])
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-muted">{{ $label }}</dt>
                    <dd class="flex items-center gap-2 font-medium text-head"><span class="dot {{ $good ? 'bg-ok' : 'bg-lime' }}"></span>{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        @if ($admin)
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('dashboard.mail') }}" class="btn btn-ghost btn-sm"><x-icon name="mail" :size="14" /> {{ __('Mail') }}</a>
                <a href="{{ route('dashboard.antibot') }}" class="btn btn-ghost btn-sm"><x-icon name="shield" :size="14" /> {{ __('Anti-bot') }}</a>
                <a href="{{ route('dashboard.maintenance') }}" class="btn btn-ghost btn-sm"><x-icon name="wrench" :size="14" /> {{ __('Maintenance') }}</a>
            </div>
        @endif
    </section>

    <section class="card lg:col-span-12">
        <div class="card-pad flex items-center justify-between pb-3"><h2 class="card-title"><x-icon name="users" class="text-lime" /> {{ __('Newest users') }}</h2>
            @if ($admin)<a href="{{ route('dashboard.users.index') }}" class="text-sm link">{{ __('All users') }} →</a>@endif</div>
        <div class="scroll-x">
            <table class="table-x">
                <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th class="hidden md:table-cell">{{ __('E-mail') }}</th><th>{{ __('Verified') }}</th><th class="hidden sm:table-cell">{{ __('Joined') }}</th><th class="hidden sm:table-cell">{{ __('Last login') }}</th></tr></thead>
                <tbody>
                @foreach ($latest as $u)
                    <tr>
                        <td class="font-medium text-head">@if ($admin)<a href="{{ route('dashboard.users.edit', $u->id) }}" class="text-cyan hover:underline">{{ $u->username }}</a>@else{{ $u->username }}@endif</td>
                        <td>@include('dashboard.partials.role', ['group' => $u->group_id])</td>
                        <td class="hidden text-muted md:table-cell">{{ $u->email }}</td>
                        <td><span class="dot {{ $u->email_verified ? 'bg-ok' : 'bg-hot' }}"></span></td>
                        <td class="hidden text-muted sm:table-cell">{{ $u->created ? \Illuminate\Support\Carbon::parse($u->created)->diffForHumans() : '–' }}</td>
                        <td class="hidden text-muted sm:table-cell">{{ $u->last_login ? \Illuminate\Support\Carbon::parse($u->last_login)->diffForHumans() : '–' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
