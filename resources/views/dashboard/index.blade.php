@extends('layouts.app', ['title' => __('Dashboard')])

@section('content')
@include('dashboard._nav', ['heading' => __('Overview')])

<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-kpi :label="__('Servers')" :value="$counts['active'] . ' / ' . $counts['servers']" :hint="__('active / total')" accent />
    <x-kpi :label="__('Users')" :value="number_format($counts['users'])" :hint="__(':n not confirmed', ['n' => $counts['unverified']])" />
    <x-kpi :label="__('Linked players')" :value="number_format($counts['soldiers'])" />
    <x-kpi :label="__('Version')" :value="'PHP ' . $php" :hint="'Laravel ' . $laravel" />
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-12">
    <section class="card lg:col-span-7">
        <div class="card-pad pb-2"><h2 class="card-title"><x-icon name="users" class="text-lime" /> {{ __('Newest users') }}</h2></div>
        <div class="scroll-x">
            <table class="table-x">
                <thead><tr><th>{{ __('User') }}</th><th>{{ __('Registered') }}</th><th>{{ __('Last login') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($latest as $u)
                    <tr>
                        <td><div class="text-head">{{ $u->username }}</div><div class="text-xs text-muted">{{ $u->email }}</div></td>
                        <td class="text-muted">{{ $u->created ? \Illuminate\Support\Carbon::parse($u->created)->diffForHumans() : '–' }}</td>
                        <td class="text-muted">{{ $u->last_login ? \Illuminate\Support\Carbon::parse($u->last_login)->diffForHumans() : '–' }}</td>
                        <td class="num">
                            @if (!$u->email_verified)<span class="rounded-md bg-hot/15 px-2 py-0.5 text-xs text-hot">{{ __('unconfirmed') }}</span>@endif
                            @if (auth()->user()->isSuperAdmin())<a href="{{ route('dashboard.users.edit', $u->id) }}" class="ml-2 text-xs link">{{ __('Edit') }}</a>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card card-pad space-y-5 lg:col-span-5">
        <div>
            <h2 class="card-title"><x-icon name="activity" class="text-cyan" /> {{ __('Mail') }}</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-muted">{{ __('Mailer') }}</dt><dd class="text-head">{{ $mail['mailer'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">{{ __('From') }}</dt><dd class="text-head">{{ $mail['from'] }}</dd></div>
                @if ($mail['mailer'] === 'brevo')
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Brevo API key') }}</dt><dd class="{{ $mail['brevo'] ? 'text-lime' : 'text-hot' }}">{{ $mail['brevo'] ? __('set') : __('missing') }}</dd></div>
                @endif
            </dl>
            @can('admin')
                <form method="post" action="{{ route('dashboard.mail.test') }}" class="mt-3">@csrf<button class="btn btn-ghost">{{ __('Send test mail to me') }}</button></form>
            @endcan
            <p class="mt-2 text-xs text-muted">{{ __('Mail settings live in the .env file (MAIL_MAILER, BREVO_API_KEY, MAIL_FROM_ADDRESS).') }}</p>
        </div>
        <div>
            <h2 class="card-title"><x-icon name="shield" class="text-lime" /> {{ __('Anti-bot (Turnstile)') }}</h2>
            <div class="mt-3 flex flex-wrap gap-2 text-xs">
                @foreach ($turnstile as $form => $on)
                    <span class="rounded-md px-2 py-1 {{ $on ? 'bg-lime/10 text-lime' : 'bg-white/5 text-muted' }}">{{ $form }}: {{ $on ? __('on') : __('off') }}</span>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-muted">{{ __('Keys live in the .env file (TURNSTILE_SITE_KEY, TURNSTILE_SECRET_KEY, TURNSTILE_FORMS).') }}</p>
        </div>
        @can('admin')
            <div>
                <h2 class="card-title"><x-icon name="flame" class="text-hot" /> {{ __('Maintenance') }}</h2>
                <form method="post" action="{{ route('dashboard.cache.clear') }}" class="mt-3">@csrf<button class="btn btn-ghost">{{ __('Clear cache') }}</button></form>
            </div>
        @endcan
    </section>
</div>
@endsection
