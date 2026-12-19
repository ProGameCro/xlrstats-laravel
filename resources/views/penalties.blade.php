@extends('layouts.app', ['title' => $bansOnly ? __('Banlist') : __('Penalties')])

@section('content')
<div class="kicker">{{ __('Server rules') }}</div>
<h1 class="mt-1 text-2xl font-semibold sm:text-3xl">{{ $bansOnly ? __('Banlist') : __('Penalties') }}</h1>
<p class="mt-1 text-sm text-muted">{{ $bansOnly ? __('Players that are banned right now.') : __('Latest bans, kicks and warnings.') }}</p>

<section class="card mt-5">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>{{ __('Player') }}</th><th>{{ __('Type') }}</th><th>{{ __('Reason') }}</th><th class="hidden sm:table-cell">{{ __('Date') }}</th><th class="hidden md:table-cell">{{ __('Expires') }}</th></tr></thead>
            <tbody>
            @forelse ($penalties as $pen)
                <tr>
                    <td class="max-w-[220px]">
                        @if ($pen->id && ! $pen->hide)<x-player :p="$pen" />@else<span class="text-head">{{ Xlr::playerName($pen->name, $pen->fixed_name) }}</span>@endif
                    </td>
                    <td><span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ in_array($pen->type, ['Ban', 'TempBan']) ? 'bg-hot/15 text-hot' : 'bg-white/5 text-muted' }}">{{ $pen->type }}</span></td>
                    <td class="max-w-[360px] truncate" title="{{ Xlr::stripColors($pen->reason) }}">{{ Xlr::stripColors($pen->reason) ?: '–' }}</td>
                    <td class="hidden text-muted sm:table-cell">{{ date('Y-m-d', (int) $pen->time_add) }}</td>
                    <td class="hidden text-muted md:table-cell">{{ (int) $pen->time_expire === -1 ? __('never') : ((int) $pen->time_expire > 0 ? date('Y-m-d H:i', (int) $pen->time_expire) : '–') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">{{ __('Nothing here. Everybody behaves!') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($penalties->hasPages())<div class="border-t border-line p-3 sm:p-4">{{ $penalties->links('partials.pagination') }}</div>@endif
</section>
@endsection
