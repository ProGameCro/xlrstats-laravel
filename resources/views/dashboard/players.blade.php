@extends('layouts.app', ['title' => __('Players')])

@section('content')
@include('dashboard._nav', ['heading' => __('Players')])

<form method="get" class="mb-4 flex flex-wrap gap-2">
    <select name="server" onchange="this.form.submit()" class="h-10 rounded-xl border border-line bg-panel px-3 text-sm text-head" aria-label="{{ __('Server') }}">
        @foreach ($servers as $s)<option value="{{ $s->id }}" @selected($s->id === $current->id)>{{ $s->displayName() }}</option>@endforeach
    </select>
    <div class="relative min-w-[220px] flex-1 sm:max-w-sm">
        <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
        <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Name or player id') }}" class="h-10 w-full rounded-xl border border-line bg-panel pl-9 pr-3 text-sm text-head placeholder:text-muted focus:border-lime/60 focus:outline-none">
    </div>
    <a href="{{ request()->fullUrlWithQuery(['hidden' => 1, 'q' => null, 'page' => null]) }}" class="pill {{ request('hidden') ? 'on' : '' }}">{{ __('Hidden only') }}</a>
</form>

<section class="card">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>#</th><th>{{ __('Player') }}</th><th class="num">{{ __('Skill') }}</th><th class="num hidden sm:table-cell">{{ __('Kills') }}</th><th>{{ __('Display name / hidden') }}</th></tr></thead>
            <tbody>
            @forelse ($players as $p)
                <tr class="{{ $p->hide ? 'opacity-60' : '' }}">
                    <td class="text-muted">{{ $p->id }}</td>
                    <td class="max-w-[200px]"><a href="{{ route('dashboard.players.show', ['player' => $p->id, 'server' => $current->id]) }}" class="block truncate text-head hover:text-lime">{{ Xlr::stripColors($p->name) }}</a><div class="text-xs text-muted">{{ $p->connections }} {{ __('connections') }}</div></td>
                    <td class="num text-lime">{{ number_format($p->skill) }}</td>
                    <td class="num hidden sm:table-cell">{{ number_format($p->kills) }}</td>
                    <td>
                        <form method="post" action="{{ route('dashboard.players.update', $p->id) }}" class="flex items-center gap-2">
                            @csrf @method('put')
                            <input type="hidden" name="server" value="{{ $current->id }}">
                            <input name="fixed_name" value="{{ $p->fixed_name }}" maxlength="64" placeholder="{{ __('fixed name') }}" class="h-9 w-40 rounded-lg border border-line bg-page px-2 text-sm text-head" aria-label="{{ __('Fixed name') }}">
                            <label class="flex items-center gap-1.5 text-xs text-muted"><input type="hidden" name="hide" value="0"><input type="checkbox" name="hide" value="1" @checked($p->hide) class="size-4 accent-[#ff5d5d]"> {{ __('hide') }}</label>
                            <button class="btn btn-ghost h-9 px-3 py-0 text-xs">{{ __('Save') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-muted">{{ __('No players found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($players->hasPages())<div class="border-t border-line p-3 sm:p-4">{{ $players->links('partials.pagination') }}</div>@endif
</section>
@endsection
