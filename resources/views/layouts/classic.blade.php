{{-- Classic frame: the old XLRstats layout and markup, styled by the old compiled theme CSS (public/theme/{theme}/css). --}}
@php
    $theme = $xlr->theme();
    $routeName = request()->route()?->getName() ?? '';
    $isHome = $routeName === 'home';
    $on = fn ($name) => $routeName === $name || str_starts_with($routeName, $name . '.');
    $logoText = trim((string) $xlr->option('logo_text', ''));
    $cut = strpos($logoText, '|');
    $game = strtolower((string) $server->gamename);
    $serverName = Xlr::stripColors($server->displayName());
    $leagueMenu = config('xlrstats.leagues');
    $v = '?v=' . (@filemtime(public_path("theme/$theme/css/xlrstats.generic.css")) ?: 1);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js" data-site-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ $xlr->themeColor() }}">
    <title>{{ trim(($title ?? '') . ' · ' . $serverName, ' ·') }} — XLRstats</title>
    <link rel="icon" href="{{ asset('img/logo.png') }}">
    <style>@layer theme, base, components, legacy, utilities;</style>
    <style>
        @import url("{{ asset("theme/$theme/css/xlrstats.generic.css") . $v }}") layer(legacy);
        @import url("{{ asset("theme/$theme/css/xlrstats.responsive.css") . $v }}") layer(legacy);
    </style>
    @vite(['resources/css/classic.css'])
    <script src="{{ asset('js/classic/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('js/classic/bootstrap.min.js') }}"></script>
    <script src="{{ asset('js/classic/touch-tooltips.js') }}"></script>
    <script>
        $(function () {
            $('table.table').not('.table-responsive-wrap table.table').wrap('<div class="table-responsive-wrap"></div>');
            $('.nav-collapse').on('show.bs.collapse hide.bs.collapse', function (e) {
                if (e.target === this) { $('.btn-navbar').toggleClass('is-open', e.type === 'show'); }
            });
            $('[rel=tooltip]').tooltip();
            $('[rel=popover]').popover();
            $('.carousel').carousel();
            // Connect: the link joins the server (cod4://ip:port), "/connect ip:port" is copied too
            $(document).on('click', '.server-connect', function (e) {
                var $btn = $(this), text = $btn.attr('data-connect'), direct = $btn.attr('data-direct') === '1';
                var done = function () {
                    var label = $btn.find('.server-connect-label'), old = label.text();
                    label.text(direct ? @json(__('Joining...')) : @json(__('Copied!')));
                    setTimeout(function () { label.text(old); }, 3000);
                };
                if (!direct) { e.preventDefault(); }
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(done, function () { if (!direct) { window.prompt('Copy:', text); } });
                } else if (!direct) {
                    window.prompt('Copy:', text);
                } else {
                    done();
                }
            });
        });
    </script>
</head>
<body>
<div class="container boxed">
    <div class="row">
        <div class="span4">
            <span class="logo">
                @if ($logoText !== '')
                    <a href="{{ $xlr->option('homelink') ?: route('home') }}" class="logo-link" title="{{ $logoText }}"><span class="logo-text">{{ $cut === false ? $logoText : substr($logoText, 0, $cut) }}@if ($cut !== false)<span class="logo-text-accent">{{ substr($logoText, $cut) }}</span>@endif</span><span class="logo-sub">Real Time Game Stats</span></a>
                @else
                    <a href="{{ $xlr->option('homelink') ?: route('home') }}"><img src="{{ asset('img/logo.png') }}" alt="XLRstats"></a>
                @endif
            </span>
        </div>
        <div class="span8">
            <div class="login-block pull-right">
                @auth
                    <div class="btn-group login-block pull-right">
                        <button class="btn btn-link dropdown-toggle" data-toggle="dropdown">
                            <img src="https://www.gravatar.com/avatar/{{ md5(strtolower(trim(auth()->user()->email))) }}?s=40&r=g&d=mm" width="20" height="20" alt="" class="menu-avatar">
                            {{ __('Howdy :name', ['name' => auth()->user()->username]) }}
                            <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                @can('dashboard')<a href="{{ route('dashboard.index') }}">Dashboard</a>@endcan
                                <a href="{{ route('account') }}">{{ __('Profile') }}</a>
                                <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">{{ __('Logout') }}</a>
                            </li>
                        </ul>
                        <form id="logout-form" method="post" action="{{ route('logout') }}" style="display:none">@csrf</form>
                    </div>
                @else
                    <div class="auth-buttons">
                        <a class="btn-auth btn-auth-ghost" href="{{ route('login') }}"><i class="icon-signin"></i> {{ __('Login') }}</a>
                        @if (config('xlrstats.registration', true))
                            <a class="btn-auth btn-auth-primary" href="{{ route('register') }}"><i class="icon-user"></i> {{ __('Register') }}</a>
                        @endif
                    </div>
                @endauth
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <div class="navigation">
        <div class="navbar navbar-inverse stretch">
            <div class="navbar-inner">
                <div>
                    <a class="btn btn-navbar" data-toggle="collapse" data-target=".nav-collapse">
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                    </a>
                    <div class="nav-collapse collapse">
                        <ul class="nav">
                            @if ($xlr->option('homelink'))
                                <li><a href="{{ $xlr->option('homelink') }}"><i class="icon-home"></i> {{ __('HOME') }}</a></li>
                            @endif
                            <li @class(['active' => $isHome || $on('awards') || $on('countries')])><a href="{{ route('home') }}"><i class="icon-bar-chart"></i> XLRSTATS</a></li>
                            <li @class(['dropdown', 'active' => $on('leagues')])>
                                <a href="#" class="dropdown-toggle" data-toggle="dropdown"><i class="icon-trophy"></i> {{ __('LEAGUES') }} <b class="caret"></b></a>
                                <ul class="dropdown-menu">
                                    <li class="nav-header">{{ __('Available Leagues') }}</li>
                                    @foreach ($leagueMenu as $id => $league)
                                        @if ($league['field'] === 'League.skill')
                                            <li><a href="{{ route('leagues', ['league' => $id]) }}"><i class="icon-star" style="color:{{ $league['color'] ?: '#999999' }}; margin-right: 10px"></i>{{ __($league['name']) }}</a></li>
                                        @endif
                                    @endforeach
                                    <li><a href="{{ route('leagues', ['league' => 0]) }}"><i class="icon-star" style="color:#999999; margin-right: 10px"></i>{{ __('All stats') }}</a></li>
                                    <li class="divider"></li>
                                    <li class="nav-header">{{ __('Available Leaderboards') }}</li>
                                    @foreach ($leagueMenu as $id => $league)
                                        @if ($league['field'] !== 'League.skill')
                                            <li><a href="{{ route('leagues', ['league' => $id]) }}"><i class="icon-calendar" style="color:{{ $league['color'] ?: '#999999' }}; margin-right: 10px"></i>{{ __($league['name']) }}</a></li>
                                        @endif
                                    @endforeach
                                </ul>
                            </li>
                            <li @class(['active' => $on('weapons')])><a href="{{ route('weapons') }}"><i class="icon-screenshot"></i> {{ __('WEAPONS') }}</a></li>
                            <li @class(['active' => $on('maps')])><a href="{{ route('maps') }}"><i class="icon-map-marker"></i> {{ __('MAPS') }}</a></li>
                            @if ($xlr->option('show_banlist'))
                                <li @class(['active' => $on('penalties')])><a href="{{ route('penalties') }}"><i class="icon-legal"></i> {{ $xlr->option('show_bans_only') ? __('BANLIST') : __('PENALTIES') }}</a></li>
                            @endif
                        </ul>
                        @php $locales = \App\Http\Middleware\SetLocale::LOCALES; $loc = app()->getLocale(); @endphp
                        <ul class="nav pull-right">
                            <li class="divider-vertical"></li>
                            <li class="dropdown">
                                <a href="#" class="dropdown-toggle" data-toggle="dropdown"><i class="icon-globe"></i> {{ strtoupper($loc) }} <b class="caret"></b></a>
                                <ul class="dropdown-menu">
                                    <li class="nav-header">{{ __('Language') }}</li>
                                    @foreach ($locales as $code => $label)
                                        <li @class(['active' => $code === $loc])><a href="{{ route('locale', $code) }}" hreflang="{{ $code }}" rel="nofollow">{{ $label }}</a></li>
                                    @endforeach
                                </ul>
                            </li>
                        @if ($servers->count() > 1)
                                <li class="divider-vertical"></li>
                                <li class="dropdown">
                                    <a href="#" class="dropdown-toggle" data-toggle="dropdown"><i class="icon-hdd"></i> {{ __('SERVERS') }} <b class="caret"></b></a>
                                    <ul class="dropdown-menu">
                                        <li class="nav-header">{{ __('Available Servers') }}</li>
                                        @foreach ($servers as $s)
                                            <li><a href="{{ route('home', ['server' => $s->id]) }}"><img src="{{ asset('img/ico/icon_' . strtolower((string) $s->gamename) . '.gif') }}" alt="">{{ Xlr::stripColors($s->displayName()) }} </a></li>
                                        @endforeach
                                    </ul>
                                </li>
                        @endif
                        </ul>
                        <form action="{{ route('players.search') }}" method="get" class="navbar-search pull-right" role="search">
                            <i class="icon-search navbar-search-icon"></i><input name="q" value="{{ request('q') }}" class="search-query span2" placeholder="{{ __('Search player...') }}" autocomplete="off" type="text">
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- /Navigation End -->

    @if ($isHome)
        @php $slides = Classic::carousel($game); @endphp
        @if ($slides)
            <div class="row">
                <div class="span12 game-image">
                    <div class="stretch">
                        <div id="myCarousel" class="carousel slide">
                            <div class="carousel-inner">
                                @foreach ($slides as $i => $img)
                                    <div class="{{ $i === 0 ? 'active ' : '' }}item"><img src="{{ asset($img) }}" alt=""></div>
                                @endforeach
                            </div>
                            @if (count($slides) > 1)
                                <a class="carousel-control left" href="#myCarousel" data-slide="prev">&lsaquo;</a>
                                <a class="carousel-control right" href="#myCarousel" data-slide="next">&rsaquo;</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @else
        <div class="row server-info">
            <div class="span12">
                <div class="stretch">
                    <div class="server-name-compact">
                        <div class="span12">
                            <h1>
                                <span class="game-icon"><img src="{{ asset('img/ico/icon_' . $game . '.gif') }}" class="img-polaroid" rel="tooltip" data-original-title="{{ $xlr->game()['name'] ?? $game }}" alt=""></span>
                                {{ isset($leagueTitle) ? $leagueTitle . ' • ' : '' }}{{ $serverName }}
                            </h1>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($isHome)
        @yield('content')
    @else
        <div class="classic-content">
            @include('partials.flash')
            @yield('content')
        </div>
    @endif

    <!-- Footer -->
    <footer class="footer footer-slim stretch">
        <div class="container">
            <p class="text-center">
                <small>&copy; 2005-{{ max(2027, (int) date('Y')) }}
                    <a href="http://www.xlrstats.com" target="_blank" rel="noopener">XLRstats</a>
                    &middot; <a rel="license noopener" href="http://creativecommons.org/licenses/by-nc-sa/3.0/" target="_blank">CC BY-NC-SA 3.0</a>
                    &middot; <a href="{{ route('tos') }}">{{ __('Terms') }}</a>
                    @php $otherLocale = app()->getLocale() === 'hr' ? 'en' : 'hr'; @endphp
                    &middot; <a href="{{ route('locale', $otherLocale) }}" hreflang="{{ $otherLocale }}" rel="nofollow">{{ strtoupper($otherLocale) }}</a></small>
            </p>
        </div>
    </footer>
</div>
@vite(['resources/js/app.js'])
</body>
</html>
