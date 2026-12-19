{{-- Home page of the classic themes: same markup as the old XLRstats home (Pages/home.ctp + Elements/server_info.ctp). --}}
@php
    $game = strtolower((string) $server->gamename);
    $maps = collect(app(\App\Support\Stats::class)->maps());
    $mapLink = function (?string $name) use ($maps, $xlr) {
        $label = $xlr->mapName($name);
        $row = $name !== null ? $maps->firstWhere('name', $name) : null;

        return $row ? '<a href="' . route('maps.show', ['map' => $row->id]) . '">' . e($label) . '</a>' : e($label);
    };
    $favWeapon = $weapons[0] ?? null;
    $online = (int) ($live['OnlinePlayers'] ?? 0);
    $max = (int) ($live['sv_maxclients'] ?? 0);
    $fmt = fn ($n) => number_format((float) $n, 0, ',', '.');

    // leagues 1-5 with players: the first one wide with more columns (as getPopulatedLeagueVars())
    $shown = [];
    foreach ([1, 2, 3, 4, 5] as $id) {
        if (config("xlrstats.leagues.$id") && count($classicLeagues[$id] ?? [])) {
            $shown[] = $id;
        }
    }
    $shown = array_slice($shown, 0, 4);
    $layout = match (count($shown)) {
        1 => [['span12', true]],
        2 => [['span6', false], ['span6', false]],
        3 => [['span12', true], ['span6', false], ['span6', false]],
        4 => [['span12', true], ['span4', false], ['span4', false], ['span4', false]],
        default => [],
    };

    $awardDefs = ['skill' => 'Best skill', 'kills' => 'Most kills', 'ratio' => 'Best Ratio', 'winstreak' => 'Highest winstreak', 'rounds' => 'Most rounds played'];
    $fame = app(\App\Support\Stats::class)->hallOfFame()['fame'];
@endphp

<!-- Server Info -->
<div class="row server-info">
    <div class="span12">
        <div class="stretch">
            <div class="server-name">
                <div class="span12">
                    <div class="pull-left server-info-game-icon">
                        <img src="{{ asset('img/ico/icon_' . $game . '_64x64.png') }}" class="game-icon img-polaroid" rel="tooltip" data-original-title="{{ $xlr->game()['name'] ?? $game }}" alt="">
                    </div>
                    @if ($connect)
                        <div class="pull-right server-info-buttons">
                            <span class="btn-group">
                                <a href="{{ route('online') }}" rel="tooltip" data-original-title="{{ __('Online Players & World Map') }}" class="btn"><i class="icon-group"></i> <i class="icon-globe"></i> </a>
                            </span>
                            <span class="btn-group">
                                <a class="btn btn-warning server-connect" href="{{ $connect['url'] ?? '#' }}" data-direct="{{ $connect['url'] ? '1' : '0' }}" data-connect="{{ $connect['command'] }}"
                                   rel="tooltip" data-original-title="{{ $connect['url'] ? __('Join :address. The /connect command is copied too: paste it in the console (~) if the game does not start.', ['address' => $connect['address']]) : __('Copy ":command" and paste it in the game console', ['command' => $connect['command']]) }}">
                                    <img src="{{ asset('img/ico/icon_' . $game . '_64x64.png') }}" alt="" class="server-connect-icon">
                                    <span class="server-connect-label">{{ __('Connect') }}</span>
                                </a>
                            </span>
                            @if ($xlr->option('show_donate_button'))
                                <span class="btn-group"><a class="btn btn-success" href="https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&amp;hosted_button_id=M7PRA47W8LZ66" target="_blank" rel="noopener">{{ __('Donate!') }}</a></span>
                            @endif
                        </div>
                    @endif
                    <h1>{{ Xlr::stripColors($server->displayName()) }}</h1>
                    <div class="slogan">{{ Str::limit(Xlr::stripColors($server->slogan), 100) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="span3">
        <div class="server-info-box">
            <h5>{{ __('SERVER IP') }}</h5>
            <div class="server-info-value">{{ $connect['address'] ?? (($live['Ip'] ?? '–') . (isset($live['Port']) ? ':' . $live['Port'] : '')) }}</div>
            <i class="icon-2x icon-globe"></i>
        </div>
    </div>
    <div class="span3">
        <div class="server-info-box">
            <h5>{{ __('CURRENT MAP') }}</h5>
            <div class="server-info-value">{!! isset($live['Map']) ? $mapLink($live['Map']) : '–' !!}</div>
            <i class="icon-2x icon-map-marker"></i>
        </div>
    </div>
    <div class="span3">
        <div class="server-info-box">
            <h5>{{ __('PLAYERS') }}</h5>
            <div class="server-info-value">
                @if ($online > 0)
                    @php
                        $names = collect($onlinePlayers)->map(fn ($o) => e(Xlr::playerName($o['Name'] ?? '')))->implode('<br>');
                    @endphp
                    <a href="{{ route('online') }}" rel="popover" data-original-title="{{ __('Online Players') }}" data-content="{{ $names }}" data-html="true" data-placement="left" data-trigger="hover"><span class="live-count {{ $max && $online >= $max ? 'live-full' : 'live-on' }}"><b class="live-dot"></b>{{ $online }}</span></a>
                @else
                    <span class="live-count"><b class="live-dot"></b>{{ $online }}</span>
                @endif
                / {{ $max }}
            </div>
            <i class="icon-2x icon-group"></i>
        </div>
    </div>
    <div class="span3">
        <div class="server-info-box">
            <h5>{{ __('ROUND') }}</h5>
            <div class="server-info-value">{{ $live['Rounds'] ?? '–' }}</div>
            <i class="icon-2x icon-gamepad"></i>
        </div>
    </div>
    <div class="span3">
        <div class="server-info-box">
            <h5>{{ __('TOTAL COMPETING PLAYERS') }}</h5>
            <div class="server-info-value">{{ $fmt($totals['players']) }}</div>
            <i class="icon-2x icon-user"></i>
        </div>
    </div>
    <div class="span3">
        <div class="server-info-box">
            <h5>{{ __('KILLED') }}</h5>
            <div class="server-info-value">{{ $fmt($totals['kills']) }}</div>
            <i class="icon-2x icon-bullseye"></i>
        </div>
    </div>
    <div class="span3">
        <div class="server-info-box">
            <h5>{{ __('FAVORITE WEAPON') }}</h5>
            <div class="server-info-value">@if ($favWeapon)<a href="{{ route('weapons.show', ['weapon' => $favWeapon->id]) }}">{{ $xlr->weaponName($favWeapon->name) }}</a>@else – @endif</div>
            <i class="icon-2x icon-trophy"></i>
        </div>
    </div>
    <div class="span3">
        <div class="server-info-box">
            <h5>{{ __('FAVORITE MAP') }}</h5>
            <div class="server-info-value">@if ($favMap)<a href="{{ route('maps.show', ['map' => $favMap->id]) }}">{{ $xlr->mapName($favMap->name) }}</a>@else – @endif</div>
            <i class="icon-2x icon-trophy"></i>
        </div>
    </div>
</div>
<!-- /Server Info End -->

<!-- Leagues -->
<div class="row leagues">
    @if (! $shown)
        <div class="span12"><div class="alert alert-info">{{ __('No data to display!') }}</div></div>
    @endif
    @foreach ($shown as $i => $id)
        @php
            $league = config("xlrstats.leagues.$id");
            [$span, $detailed] = $layout[$i];
            $color = $league['color'] ?: '#999999';
        @endphp
        <div class="{{ $span }} league">
            <div class="subleague" @if ($span === 'span12') style="height: auto;" @endif>
                <div class="league-title">
                    <span class="view-league-btn pull-right" rel="popover" data-trigger="hover" data-placement="left" data-title="{{ __($league['name']) }}" data-content="{{ __($league['description']) }}">
                        <a href="{{ route('leagues', ['league' => $id]) }}"><i class="icon-play-circle icon-white"></i></a>
                    </span>
                    <h4>
                        <i class="{{ $league['field'] === 'League.skill' ? 'icon-star' : 'icon-calendar' }}" style="color:{{ $color }}; margin-right: 10px"></i><a href="{{ route('leagues', ['league' => $id]) }}">{{ __($league['name']) }}</a>
                    </h4>
                </div>
                <div>
                    <table class="table table-hover">
                        <thead>
                        <tr>
                            <th style="padding-left:15px;">#</th>
                            <th>{{ __('Player') }}</th>
                            <th>&nbsp;</th>
                            <th style="text-align:right; padding-right:15px;">{{ __('Skill') }}</th>
                            @if ($detailed)
                                <th>{{ __('Kills') }}</th>
                                <th>{{ __('Deaths') }}</th>
                                <th>{{ __('Rounds') }}</th>
                                <th>{{ __('Win Streak') }}</th>
                                <th>{{ __('Lose Streak') }}</th>
                            @endif
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($classicLeagues[$id] as $n => $p)
                            <tr>
                                <td class="pos-cell">{!! Classic::posChip($n + 1) !!}</td>
                                <td>{!! Classic::playerLink($p, $detailed ? 33 : 15) !!}</td>
                                <td>{!! Classic::rankChip((int) $p->kills) !!}&nbsp;{!! Classic::flagChip($p->ip) !!}</td>
                                <td style="text-align:right; padding-right:15px; font-weight:bold; ">{{ $fmt($p->skill) }}</td>
                                @if ($detailed)
                                    <td>{{ $fmt($p->kills) }}</td>
                                    <td>{{ $fmt($p->deaths) }}</td>
                                    <td>{{ $fmt($p->rounds) }}</td>
                                    <td>{{ $p->winstreak }}</td>
                                    <td>{{ $p->losestreak }}</td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
</div>
<!-- /Leagues End -->

<div class="row">
    <div class="span12">
        <button type="button" class="btn" data-toggle="collapse" data-target="#awards"><i class="icon-trophy"></i> {{ __('Awards') }}</button>
        <div id="awards" class="collapse">
            <br />
            @php
                $tiles = [];
                foreach ($awardDefs as $key => $desc) {
                    if (isset($fame[$key])) {
                        $tiles[] = [ucfirst($key), $fame[$key]['player'], $desc, $fame[$key]['value']];
                    }
                }
                if ($efficiency) {
                    $tiles[] = ['Efficiency', $efficiency, 'Most kills per round', $efficiency->efficiency];
                }
            @endphp
            @if (! $tiles)
                <div class="empty-state"><i class="icon-trophy"></i><strong>{{ __('No awards yet') }}</strong><span>{{ __('Awards appear as soon as players are in this league.') }}</span></div>
            @else
                <div class="award-grid">
                    @foreach ($tiles as [$key, $p, $desc, $value])
                        <div class="award-tile">
                            <div class="award-medal"><img src="{{ asset('img/medals/silhouettes/xlr_pro_default.png') }}" alt=""></div>
                            <div class="award-title">{{ __(':name Award', ['name' => __($key)]) }}</div>
                            <div class="award-winner">{!! Classic::playerLink($p) !!}</div>
                            <div class="award-value">{{ __($desc) }}: {{ number_format((float) $value, 0) }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="pull-right">
                <a href="{{ route('awards') }}" title="{{ __('View all awards on one page') }}" class="btn btn-success"><i class="icon-trophy"></i> {{ __('All awards') }}</a>
            </div>
        </div>
    </div>
</div>
