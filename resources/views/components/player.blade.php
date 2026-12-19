{{-- Player name with flag, linked to the profile. $p needs id, name, fixed_name, ip. --}}
@props(['p', 'flag' => true, 'id' => null])
@php
    [$cc, $country] = $flag ? Xlr::flag($p->ip ?? null) : [null, null];
    $name = Xlr::playerName($p->name ?? '', $p->fixed_name ?? null);
@endphp
<a href="{{ route('players.show', ['player' => $id ?? $p->id]) }}" {{ $attributes->merge(['class' => 'inline-flex min-w-0 items-center gap-2 text-head hover:text-lime']) }}>
    @if ($flag)
        <img src="{{ asset('img/flags/' . $cc . '.gif') }}" alt="" title="{{ $country }}" width="16" height="11" class="shrink-0 rounded-[2px]" loading="lazy" onerror="this.style.visibility='hidden'">
    @endif
    <span class="truncate">{{ $name }}</span>
</a>
