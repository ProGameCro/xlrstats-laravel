@extends('layouts.app', ['title' => __('Users')])

@section('content')
@include('dashboard._nav', ['heading' => __('Users')])

<form method="get" class="relative mb-4 max-w-sm">
    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
    <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Username or e-mail') }}" class="h-10 w-full rounded-xl border border-line bg-panel pl-9 pr-3 text-sm text-head placeholder:text-muted focus:border-lime/60 focus:outline-none">
</form>

<section class="card">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>#</th><th>{{ __('User') }}</th><th>{{ __('Group') }}</th><th>{{ __('Status') }}</th><th class="hidden md:table-cell">{{ __('Last login') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td class="text-muted">{{ $u->id }}</td>
                    <td><div class="text-head">{{ $u->username }}</div><div class="text-xs text-muted">{{ $u->email }}</div></td>
                    <td class="text-muted">{{ $groups[$u->group_id] ?? '–' }}</td>
                    <td class="space-x-1 text-xs">
                        @if (!$u->active)<span class="rounded-md bg-hot/15 px-2 py-0.5 text-hot">{{ __('disabled') }}</span>@endif
                        <span class="rounded-md px-2 py-0.5 {{ $u->email_verified ? 'bg-lime/10 text-lime' : 'bg-white/5 text-muted' }}">{{ $u->email_verified ? __('confirmed') : __('unconfirmed') }}</span>
                    </td>
                    <td class="hidden text-muted md:table-cell">{{ $u->last_login ? \Illuminate\Support\Carbon::parse($u->last_login)->diffForHumans() : '–' }}</td>
                    <td class="num"><a href="{{ route('dashboard.users.edit', $u) }}" class="text-xs link">{{ __('Edit') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center text-muted">{{ __('No users found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())<div class="border-t border-line p-3 sm:p-4">{{ $users->links('partials.pagination') }}</div>@endif
</section>
@endsection
