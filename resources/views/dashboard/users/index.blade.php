@extends('layouts.dashboard', ['title' => __('Users'), 'subtitle' => __('All registered users')])

@section('content')
<div class="callout">{{ __('Select a user below to edit, or') }} <a href="{{ route('dashboard.users.create') }}" class="btn btn-ok btn-sm ml-1 inline-flex align-middle"><x-icon name="plus" :size="14" /> {{ __('Add a New User') }}</a></div>

<div class="my-4 flex justify-end">@include('dashboard.partials.search', ['placeholder' => __('Name or e-mail')])</div>

<section class="card">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>ID</th><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th class="hidden lg:table-cell">{{ __('E-mail') }}</th><th title="{{ __('E-mail confirmed') }}">{{ __('Verified') }}</th><th>{{ __('Active') }}</th><th class="hidden md:table-cell">{{ __('Joined') }}</th><th class="hidden md:table-cell">{{ __('Last login') }}</th><th>{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>{{ $u->id }}</td>
                    <td class="font-medium"><a href="{{ route('dashboard.users.edit', $u) }}" class="text-cyan hover:underline">{{ $u->username }}</a></td>
                    <td>@include('dashboard.partials.role', ['group' => $u->group_id])</td>
                    <td class="hidden text-muted lg:table-cell">{{ $u->email }}</td>
                    <td><span class="dot {{ $u->email_verified ? 'bg-ok' : 'bg-hot' }}"></span></td>
                    <td><span class="dot {{ $u->active ? 'bg-ok' : 'bg-hot' }}"></span></td>
                    <td class="hidden whitespace-nowrap text-muted md:table-cell">{{ $u->created ? \Illuminate\Support\Carbon::parse($u->created)->format('d.m.Y') : '–' }}</td>
                    <td class="hidden whitespace-nowrap text-muted md:table-cell">{{ $u->last_login ? \Illuminate\Support\Carbon::parse($u->last_login)->diffForHumans() : '–' }}</td>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('dashboard.users.edit', $u) }}" class="act act-edit" title="{{ __('Edit') }}"><x-icon name="pencil" :size="15" /></a>
                        @if ($u->id !== auth()->id())
                            <form method="post" action="{{ route('dashboard.users.destroy', $u) }}" class="inline" data-confirm="{{ __('Delete this account for good?') }}">@csrf @method('delete')
                                <button class="act act-del" title="{{ __('Delete') }}"><x-icon name="trash" :size="15" /></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-8 text-center text-muted">{{ __('No users found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@include('dashboard.partials.pager', ['items' => $users])
@endsection
