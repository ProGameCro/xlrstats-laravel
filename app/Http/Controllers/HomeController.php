<?php

namespace App\Http\Controllers;

use App\Support\Stats;
use App\Support\Xlr;

class HomeController extends Controller
{
    /** The site root goes to the first active server. */
    public function root(Xlr $xlr)
    {
        $server = $xlr->servers()->first(fn ($s) => $s->active);
        abort_if($server === null, 503, 'No servers are configured.');

        return redirect()->route('home', ['server' => $server->id]);
    }

    public function index(Stats $stats, Xlr $xlr)
    {
        $fame = $stats->hallOfFame()['fame'];
        $classic = Xlr::CLASSIC[$xlr->theme()] ?? false;

        return view('home', [
            'classic' => $classic,
            'classicLeagues' => $classic ? $stats->leagueTops(10) : [],
            'efficiency' => $classic ? $stats->mostEfficient() : null,
            'totals' => $stats->totals(),
            'podium' => $stats->topPlayers(3),
            'leagueSizes' => $stats->leagueSizes(),
            'leagueTops' => $stats->leagueTops(5),
            'weapons' => array_slice($stats->weapons(), 0, 5),
            'favMap' => collect($stats->maps())->sortByDesc('rounds')->first(),
            'onlinePlayers' => array_values(array_filter($stats->onlinePlayers(), fn ($o) => empty($o['hide']))),
            'lastSeen' => $stats->lastSeen(5) ?: $stats->recentPlayers(5),
            'recent' => $stats->recentPlayers(8),
            'mia' => $xlr->option('showMIA') ? $stats->missingInAction(5) : [],
            'awards' => array_intersect_key($fame, array_flip(['skill', 'kills', 'ratio', 'winstreak', 'rounds', 'headshots', 'assists'])),
        ]);
    }
}
