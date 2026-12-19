@extends('layouts.app', ['title' => __('Overview')])

@section('content')
@if ($classic ?? false)
@include('classic.home')
@else
@php
    $online = (int) ($live['OnlinePlayers'] ?? count($onlinePlayers));
    $max = (int) ($live['sv_maxclients'] ?? 0);
    $leagues = config('xlrstats.leagues');
    $shownLeagues = collect($leagues)->filter(fn ($l, $id) => count($leagueTops[$id] ?? []) > 0)->take(4);
    $totalKills = max(1, (int) $totals['kills']);
    $medal = ['text-gold', 'text-silver', 'text-bronze'];
    $chip = ['border-gold/50 bg-gold/10 text-gold', 'border-silver/50 bg-silver/10 text-silver', 'border-bronze/50 bg-bronze/10 text-bronze'];
    $kd = fn ($p) => number_format($p->deaths ? $p->kills / $p->deaths : $p->kills, 2);
    $avatar = fn () => '<span class="grid size-full place-items-center rounded-full bg-panel-2 text-muted"><svg width="55%" height="55%" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="8" r="5"/><path d="M3 22a9 9 0 0 1 18 0z"/></svg></span>';
@endphp

{{-- Header images (img/carousel/{game}) --}}
@php $slides = Classic::carousel(strtolower((string) $server->gamename)); @endphp
@if ($slides)
    <div data-slider class="relative mb-5 aspect-[16/7] overflow-hidden rounded-card border border-line bg-panel sm:aspect-[1064/326]">
        @foreach ($slides as $i => $img)
            <img src="{{ asset($img) }}" alt="" data-slide @if ($i) loading="lazy" @endif
                 class="absolute inset-0 size-full object-cover transition-opacity duration-700 {{ $i === 0 ? 'opacity-100' : 'opacity-0' }}">
        @endforeach
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-page/70 via-transparent to-transparent"></div>
        @if (count($slides) > 1)
            <button type="button" data-prev class="absolute left-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full border border-white/20 bg-black/35 text-white backdrop-blur hover:bg-black/55" aria-label="{{ __('Previous') }}"><x-icon name="chevron-left" :size="20" /></button>
            <button type="button" data-next class="absolute right-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full border border-white/20 bg-black/35 text-white backdrop-blur hover:bg-black/55" aria-label="{{ __('Next') }}"><x-icon name="chevron-right" :size="20" /></button>
            <div class="absolute inset-x-0 bottom-3 flex justify-center gap-1.5">
                @foreach ($slides as $i => $img)
                    <button type="button" data-dot class="h-1.5 rounded-full bg-white transition-all {{ $i === 0 ? 'w-6 opacity-100' : 'w-1.5 opacity-50' }}" aria-label="{{ $i + 1 }}"></button>
                @endforeach
            </div>
        @endif
    </div>
@endif

{{-- Heading --}}
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="min-w-0">
        <h1 class="truncate font-display text-2xl font-bold tracking-tight text-head sm:text-3xl">{{ $server->displayName() }}</h1>
        @if ($server->slogan)<p class="mt-1 text-sm text-muted">{{ Str::limit(Xlr::stripColors($server->slogan), 120) }}</p>@endif
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('leagues') }}" class="btn btn-ghost"><x-icon name="trophy" :size="15" /> {{ __('All leagues') }}</a>
        @if ($xlr->option('show_donate_button'))
            <a href="https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&amp;hosted_button_id=M7PRA47W8LZ66" class="btn bg-[#2fa84f] px-3 py-1.5 text-xs font-semibold text-[#fff] hover:brightness-110" rel="noopener" target="_blank">{{ __('Donate!') }}</a>
        @endif
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-12">
    {{-- Live server + on the server --}}
    <section class="card grid overflow-hidden md:grid-cols-2 lg:col-span-8">
        <div class="relative flex min-h-[280px] flex-col overflow-hidden bg-gradient-to-br from-lime/[0.07] via-transparent to-transparent p-5 sm:p-6">
            <svg class="pointer-events-none absolute inset-0 size-full text-lime/[0.07]" viewBox="0 0 600 320" preserveAspectRatio="none" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
                <path d="M-20 260C80 200 140 300 240 240S420 140 620 210"/><path d="M-20 230C90 170 150 270 250 210S430 110 620 180"/>
                <path d="M-20 200C100 140 160 240 260 180S440 80 620 150"/><path d="M-20 170C110 110 170 210 270 150S450 50 620 120"/>
                <path d="M-20 290C70 230 130 320 230 270S410 170 620 240"/><circle cx="470" cy="90" r="30"/><circle cx="470" cy="90" r="55"/><circle cx="470" cy="90" r="80"/>
            </svg>
            <div class="relative">
                <span class="inline-flex items-center gap-2 rounded-full border border-lime/40 bg-lime/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-lime">
                    <span class="live-dot {{ $online > 0 ? 'on' : '' }}"></span>{{ $live ? __('Live') . ' · ' . $online . '/' . $max . ' ' . __('players') : __('Offline') }}
                </span>
                @if ($live)
                    <div class="mt-4 truncate font-display text-4xl font-bold tracking-tight text-head sm:text-5xl">{{ $live['Map'] ?? '–' }}</div>
                    <div class="mt-2 text-sm text-muted">{{ collect([$xlr->gameTypeName($live['Type'] ?? ''), isset($live['Rounds']) ? __('round :n', ['n' => $live['Rounds']]) : null, $connect['address'] ?? null])->filter()->implode(' · ') }}</div>
                @else
                    <div class="mt-4 text-sm text-muted">{{ __('No live data from the server.') }}</div>
                @endif
            </div>
            <div class="relative mt-auto flex flex-wrap gap-2 pt-6">
                @if ($connect)
                    <a href="{{ $connect['url'] ?? '#' }}" data-connect="{{ $connect['command'] }}" class="btn btn-lime"><x-icon name="play" :size="14" /> <span data-label>{{ $connect['url'] ? __('Join server') : __('Copy connect') }}</span></a>
                @endif
                <a href="{{ route('online') }}" class="btn btn-ghost"><x-icon name="users" :size="15" /> {{ __('Players & world map') }}</a>
            </div>
        </div>
        <div class="border-t border-line p-5 sm:p-6 md:border-l md:border-t-0">
            @if (! count($onlinePlayers) && count($recent ?? []))
                <h2 class="card-title"><x-icon name="clock" class="text-lime" /> <span class="kicker !text-[12px] text-head">{{ __('Recently played') }}</span></h2>
                <p class="mt-1 text-xs text-muted">{{ __('Nobody is playing right now.') }}</p>
                <ul class="mt-3 max-h-[260px] space-y-0.5 overflow-y-auto text-sm">
                    @foreach ($recent as $p)
                        <li class="flex items-center justify-between gap-3 rounded-lg px-2 py-1.5 hover:bg-white/[0.03]">
                            <x-player :p="$p" />
                            <span class="shrink-0 text-xs tabular-nums text-muted" title="{{ date('Y-m-d H:i', $p->time_edit) }}">{{ \Illuminate\Support\Carbon::createFromTimestamp($p->time_edit)->diffForHumans(short: true) }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <h2 class="card-title"><x-icon name="users" class="text-lime" /> <span class="kicker !text-[12px] text-head">{{ __('On the server') }}</span></h2>
                <ul class="mt-4 max-h-[260px] space-y-1 overflow-y-auto text-sm">
                    @forelse ($onlinePlayers as $o)
                        <li class="flex items-center justify-between gap-3 rounded-lg px-2 py-1.5 hover:bg-white/[0.03]">
                            @if ($o['stats_id'])
                                <x-player :p="(object) ['id' => $o['stats_id'], 'name' => $o['Name'], 'fixed_name' => null, 'ip' => $o['IP'] ?? null]" />
                            @else
                                <span class="truncate text-head">{{ Xlr::playerName($o['Name']) }}</span>
                            @endif
                            <span class="shrink-0 text-xs tabular-nums text-muted">{{ isset($o['skill']) ? number_format($o['skill']) : '' }}</span>
                        </li>
                    @empty
                        <li class="px-2 text-muted">{{ __('Nobody is playing right now.') }}</li>
                    @endforelse
                </ul>
            @endif
        </div>
    </section>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:col-span-4">
        @php $favWeapon = $weapons[0] ?? null; @endphp
        @foreach ([
            [__('Players'), number_format($totals['ranked'] ?: $totals['players']), $totals['ranked'] ? __('competing on this server') : __('played on this server'), 'user', null, false],
            [__('Kills'), number_format($totals['kills']), __('all time'), 'crosshair', null, false],
            [__('Favourite weapon'), $favWeapon ? $xlr->weaponName($favWeapon->name) : '–', null, 'flame', $favWeapon ? route('weapons.show', ['weapon' => $favWeapon->id]) : null, false],
            [__('Favourite map'), $favMap ? $xlr->mapName($favMap->name) : '–', null, 'map', $favMap ? route('maps.show', ['map' => $favMap->id]) : null, true],
        ] as [$label, $value, $hint, $icon, $href, $hl])
            <a @if ($href) href="{{ $href }}" @endif class="card card-pad relative block {{ $hl ? 'border-lime/30 bg-gradient-to-br from-lime/[0.06] to-transparent' : '' }} {{ $href ? 'hover:border-muted/40' : '' }}">
                <x-icon :name="$icon" :size="17" class="absolute right-4 top-4 text-lime" />
                <div class="kicker pr-6">{{ $label }}</div>
                <div class="mt-2 truncate font-display {{ $hint ? 'text-3xl' : 'text-lg' }} font-bold tabular-nums text-head">{{ $value }}</div>
                @if ($hint)<div class="mt-1 text-xs text-muted">{{ $hint }}</div>@endif
            </a>
        @endforeach
    </div>

    {{-- Podium --}}
    @foreach ($podium as $i => $p)
        <div class="card card-pad group relative flex items-center gap-4 lg:col-span-4 {{ $i === 0 ? 'border-gold/40 bg-gradient-to-br from-gold/[0.08] to-transparent' : '' }} hover:border-muted/40">
            <span class="relative size-14 shrink-0">
                {!! $avatar() !!}
                <span class="absolute -bottom-1 -right-1 grid size-6 place-items-center rounded-full border-2 border-panel text-[11px] font-bold text-[#07090d] {{ ['bg-gold', 'bg-silver', 'bg-bronze'][$i] }}">{{ $i + 1 }}</span>
            </span>
            <div class="min-w-0 flex-1">
                @php [$cc, $country] = Xlr::flag($p->ip ?? null); @endphp
                <div class="flex min-w-0 items-center gap-2 text-base font-semibold text-head group-hover:text-lime"><span class="truncate">{{ Xlr::playerName($p->name, $p->fixed_name) }}</span><img src="{{ asset('img/flags/' . $cc . '.gif') }}" alt="" title="{{ $country }}" width="16" height="11" class="shrink-0 rounded-[2px]" onerror="this.style.visibility='hidden'"></div>
                <div class="mt-2 flex flex-wrap gap-1.5 text-[11px] text-muted">
                    <span class="rounded-md bg-white/[0.05] px-2 py-1">{{ __('K/D') }} <b class="text-head">{{ $kd($p) }}</b></span>
                    <span class="rounded-md bg-white/[0.05] px-2 py-1">{{ __('Kills') }} <b class="text-head">{{ number_format($p->kills) }}</b></span>
                    <span class="rounded-md bg-white/[0.05] px-2 py-1">{{ __('Streak') }} <b class="text-head">{{ number_format($p->winstreak ?? 0) }}</b></span>
                </div>
            </div>
            <div class="shrink-0 text-right">
                <div class="font-display text-3xl font-bold tabular-nums text-lime">{{ number_format($p->skill) }}</div>
                <div class="kicker">{{ __('Skill') }}</div>
            </div>
            <a href="{{ route('players.show', ['player' => $p->id]) }}" class="absolute inset-0 rounded-card" aria-label="{{ Xlr::playerName($p->name, $p->fixed_name) }}"></a>
        </div>
    @endforeach

    {{-- Leagues + awards (the right column takes the full width when both are empty) --}}
    @php $leftEmpty = $shownLeagues->isEmpty() && ! count($awards); @endphp
    @unless ($leftEmpty)
    <div class="grid content-start gap-4 md:grid-cols-2 lg:col-span-8">
        @foreach ($shownLeagues as $id => $league)
            <section @class(['card', 'md:col-span-2' => $loop->last && $shownLeagues->count() % 2 === 1])>
                <div class="card-pad flex items-center justify-between pb-2">
                    <h2 class="card-title"><svg width="14" height="14" viewBox="0 0 24 24" fill="{{ $league['color'] ?: '#7be0ff' }}" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg> <span class="kicker !text-[12px] text-head">{{ __($league['name']) }}</span></h2>
                    <a href="{{ route('leagues', ['league' => $id]) }}" class="text-xs text-muted hover:text-lime">{{ __('view') }} →</a>
                </div>
                <div class="scroll-x">
                    <table class="table-x">
                        <thead><tr><th class="w-10">#</th><th>{{ __('Player') }}</th><th class="num">{{ __('K/D') }}</th><th class="num">{{ __('Skill') }}</th></tr></thead>
                        <tbody>
                        @foreach ($leagueTops[$id] as $n => $p)
                            <tr>
                                <td><span class="grid size-6 place-items-center rounded-md border text-xs font-semibold tabular-nums {{ $chip[$n] ?? 'border-transparent text-muted' }}">{{ $n + 1 }}</span></td>
                                <td class="max-w-[160px]"><x-player :p="$p" /></td>
                                <td class="num text-muted">{{ $kd($p) }}</td>
                                <td class="num font-semibold text-head">{{ number_format($p->skill) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        @if (count($awards))
            <section class="card card-pad md:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="card-title"><x-icon name="trophy" class="text-lime" /> <span class="kicker !text-[12px] text-head">{{ __('Awards') }}</span></h2>
                    <a href="{{ route('awards') }}" class="text-xs text-muted hover:text-lime">{{ __('all awards') }} →</a>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                    @foreach ($awards as $a)
                        <a href="{{ route('players.show', ['player' => $a['player']->id]) }}" class="group rounded-xl border border-line border-t-2 border-t-lime/80 bg-page/60 p-4 text-center hover:border-muted/40">
                            <img src="{{ asset('img/medals/shinymedals/' . $a['image'] . '.png') }}" alt="" class="mx-auto h-16 w-auto object-contain" loading="lazy">
                            <div class="kicker mt-3">{{ __($a['name']) }}</div>
                            <div class="mt-1 truncate font-display font-semibold text-head group-hover:text-lime">{{ Xlr::playerName($a['player']->name, $a['player']->fixed_name) }}</div>
                            <div class="mt-0.5 text-xs text-muted">{{ __($a['description']) }}: {{ number_format(abs((float) $a['value']), $a['decimals'] ?? 0) }}</div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @endunless

    {{-- Right column --}}
    <div class="grid content-start gap-4 {{ $leftEmpty ? 'md:grid-cols-2 lg:col-span-12 lg:grid-cols-3' : 'lg:col-span-4' }}">
        <section class="card card-pad">
            <div class="flex items-center justify-between">
                <h2 class="card-title"><x-icon name="crosshair" class="text-lime" /> <span class="kicker !text-[12px] text-head">{{ __('Top weapons') }}</span></h2>
                <a href="{{ route('weapons') }}" class="text-xs text-muted hover:text-lime">{{ __('all') }} →</a>
            </div>
            <div class="mt-3 divide-y divide-line/60">
                @forelse ($weapons as $w)
                    @php $pct = round($w->kills / $totalKills * 100); @endphp
                    <a href="{{ route('weapons.show', ['weapon' => $w->id]) }}" class="group flex items-center gap-3 py-2.5">
                        <div class="min-w-0 flex-1"><div class="truncate text-sm font-semibold text-head group-hover:text-lime">{{ $xlr->weaponName($w->name) }}</div><div class="text-xs text-muted">{{ number_format($w->kills) }} {{ __('kills') }}</div></div>
                        <div class="bar w-20 shrink-0"><span class="!bg-gradient-to-r from-lime to-cyan" style="width: {{ min(100, $pct * 4) }}%"></span></div>
                        <span class="w-10 shrink-0 text-right text-sm font-semibold tabular-nums text-head">{{ $pct }}%</span>
                    </a>
                @empty
                    <p class="py-2 text-sm text-muted">{{ __('No data yet.') }}</p>
                @endforelse
            </div>
        </section>

        <section class="card card-pad">
            <div class="flex items-center justify-between">
                <h2 class="card-title"><x-icon name="clock" class="text-lime" /> <span class="kicker !text-[12px] text-head">{{ __('Last seen') }}</span></h2>
                <span class="rounded-full bg-white/[0.05] px-2 py-0.5 text-xs text-muted">{{ count($lastSeen) }}</span>
            </div>
            <ul class="mt-3 space-y-1">
                @forelse ($lastSeen as $p)
                    <li class="flex items-center justify-between gap-3 py-1.5 text-sm">
                        <span class="flex min-w-0 items-center gap-2.5"><span class="size-7 shrink-0">{!! $avatar() !!}</span><x-player :p="$p" :flag="false" /></span>
                        <span class="shrink-0 text-xs text-muted" title="{{ date('Y-m-d H:i', $p->time_edit) }}">{{ \Illuminate\Support\Carbon::createFromTimestamp($p->time_edit)->diffForHumans(short: true) }}</span>
                    </li>
                @empty
                    <li class="py-2 text-sm text-muted">{{ __('No data yet.') }}</li>
                @endforelse
            </ul>
        </section>

        @if (count($mia))
            <section class="card">
                <div class="card-pad pb-0"><h2 class="card-title"><x-icon name="ghost" class="text-hot" /> <span class="kicker !text-[12px] text-head">{{ __('M.I.A.') }}</span></h2></div>
                <ul class="card-pad space-y-1 pt-3">
                    @foreach ($mia as $p)
                        <li class="flex items-center justify-between gap-3 py-1.5 text-sm">
                            <span class="flex min-w-0 items-center gap-2.5"><span class="size-7 shrink-0">{!! $avatar() !!}</span><x-player :p="$p" :flag="false" /></span>
                            <span class="shrink-0 text-xs font-semibold text-hot">{{ trans_choice(':n day|:n days', $d = (int) floor((time() - $p->time_edit) / 86400), ['n' => $d]) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="border-t border-line px-5 py-3 text-xs text-muted">{{ __('Missing for more than :d days.', ['d' => $xlr->option('max_days')]) }}</div>
            </section>
        @endif
    </div>
</div>
@endif
@endsection
