@extends('layouts.dashboard', ['title' => __('Servers'), 'subtitle' => __('All available servers')])

@section('content')
<div class="callout">{{ __('Select a server below to manage, or') }} <a href="{{ route('dashboard.servers.create') }}" class="btn btn-ok btn-sm ml-1 inline-flex align-middle"><x-icon name="plus" :size="14" /> {{ __('Add a new server') }}</a></div>

<div class="my-4 flex justify-end">@include('dashboard.partials.search', ['placeholder' => __('Server name or id')])</div>

<section class="card">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>ID</th><th>{{ __('Active') }}</th><th>{{ __('Game') }}</th><th>{{ __('Server name') }}</th><th class="hidden md:table-cell">{{ __('Server group') }}</th><th>{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse ($servers as $s)
                <tr>
                    <td>{{ $s->id }}</td>
                    <td><span class="dot {{ $s->active ? 'bg-ok' : 'bg-hot' }}" title="{{ $s->active ? __('active') : __('inactive') }}"></span></td>
                    <td><img src="{{ asset('img/ico/icon_' . $s->gamename . '.gif') }}" alt="{{ $s->gamename }}" title="{{ config('xlrstats.games.' . $s->gamename, $s->gamename) }}" width="20" height="20" class="size-5 object-contain" onerror="this.replaceWith(document.createTextNode('{{ $s->gamename }}'))"></td>
                    <td><a href="{{ route('dashboard.server', ['server' => $s->id]) }}" class="text-cyan hover:underline">{{ $s->displayName() }}</a></td>
                    <td class="hidden md:table-cell">{{ $groups[$s->server_group_id] ?? '–' }}</td>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('dashboard.server', ['server' => $s->id]) }}" class="act act-view" title="{{ __('Server Home') }}"><x-icon name="eye" :size="15" /></a>
                        <a href="{{ route('dashboard.servers.edit', $s) }}" class="act act-more" title="{{ __('Server Settings') }}"><x-icon name="wrench" :size="15" /></a>
                        <a href="{{ route('dashboard.server-options', ['server' => $s->id]) }}" class="act act-more" title="{{ __('Server Options') }}"><x-icon name="cog" :size="15" /></a>
                        <form method="post" action="{{ route('dashboard.servers.destroy', $s) }}" class="inline" data-confirm="{{ __('Delete this server from XLRstats? The B3 database itself is not touched.') }}">@csrf @method('delete')
                            <button class="act act-del" title="{{ __('Delete') }}"><x-icon name="trash" :size="15" /></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-muted">{{ __('No servers found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="flex items-center gap-2 border-t border-line px-4 py-3 text-[13px] text-muted"><x-icon name="eye" :size="14" /> {{ __('Click server name to see details') }}</div>
</section>
@include('dashboard.partials.pager', ['items' => $servers])
@endsection
