<a href="{{ route('players.show', ['player' => $a['player']->id]) }}" class="card card-pad group flex items-center gap-4 hover:border-muted/40">
    <img src="{{ asset('img/medals/shinymedals/' . $a['image'] . '.png') }}" alt="" class="h-16 w-auto shrink-0 object-contain {{ $shame ? 'grayscale-[30%]' : '' }}" loading="lazy">
    <div class="min-w-0">
        <div class="kicker {{ $shame ? 'text-hot' : 'text-lime' }}">{{ __($a['name']) }}</div>
        <div class="truncate font-display text-lg font-semibold text-head {{ $shame ? 'group-hover:text-hot' : 'group-hover:text-lime' }}">{{ Xlr::playerName($a['player']->name, $a['player']->fixed_name) }}</div>
        <div class="text-xs text-muted">{{ __($a['description']) }}: <span class="tabular-nums text-head">{{ number_format(abs((float) $a['value']), $a['decimals'] ?? 0) }}</span></div>
    </div>
</a>
