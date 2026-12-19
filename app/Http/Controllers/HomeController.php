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
        $tops = $stats->topPlayers(10);

        return view('home', [
            'totals' => $stats->totals(),
            'podium' => array_slice($tops, 0, 3),
            'top' => $tops,
            'leagueSizes' => $stats->leagueSizes(),
            'leagueTops' => $stats->leagueTops(3),
            'weapons' => array_slice($stats->weapons(), 0, 6),
            'maps' => array_slice($stats->maps(), 0, 6),
            'lastSeen' => $stats->lastSeen(8),
            'mia' => $xlr->option('showMIA') ? $stats->missingInAction(8) : [],
            'week' => $stats->periodLeaders('week', 5),
        ]);
    }
}
