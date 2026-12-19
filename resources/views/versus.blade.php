@extends('layouts.app', ['title' => Xlr::playerName($a->name, $a->fixed_name) . ' vs ' . Xlr::playerName($b->name, $b->fixed_name)])

@section('content')
@php $total = max(1, $kills + $deaths); @endphp
<a href="{{ route('players.show', ['player' => $a->id]) }}" class="inline-flex items-center gap-1 text-sm link"><x-icon name="chevron-left" :size="14" /> {{ Xlr::playerName($a->name, $a->fixed_name) }}</a>
<section class="card card-pad mt-3">
    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-4 text-center">
        @foreach ([[$a, $kills, 'text-lime'], null, [$b, $deaths, 'text-hot']] as $side)
            @if ($side === null)
                <div class="font-display text-xl font-bold text-muted">VS</div>
            @else
                <div class="min-w-0">
                    <x-rank :kills="$side[0]->kills" :size="48" class="mx-auto" />
                    <x-player :p="$side[0]" class="mt-2 justify-center font-display text-lg font-semibold" />
                    <div class="mt-3 font-display text-4xl font-bold tabular-nums {{ $side[2] }}">{{ number_format($side[1]) }}</div>
                    <div class="text-xs text-muted">{{ __('kills') }}</div>
                </div>
            @endif
        @endforeach
    </div>
    <div class="mt-6 flex h-2 overflow-hidden rounded-full bg-hot/70"><span class="bg-lime" style="width: {{ round($kills / $total * 100) }}%"></span></div>
    <div class="mt-6 grid grid-cols-3 gap-3 text-center text-sm">
        @foreach ([[__('Skill'), 'skill'], [__('Kills'), 'kills'], [__('Deaths'), 'deaths']] as [$label, $f])
            <div class="tabular-nums text-head">{{ number_format($a->$f) }}</div>
            <div class="text-muted">{{ $label }}</div>
            <div class="tabular-nums text-head">{{ number_format($b->$f) }}</div>
        @endforeach
    </div>
</section>
@endsection
