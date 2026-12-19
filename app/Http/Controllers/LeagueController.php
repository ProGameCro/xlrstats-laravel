<?php

namespace App\Http\Controllers;

use App\Support\Stats;
use Illuminate\Http\Request;

class LeagueController extends Controller
{
    public function show(Request $request, Stats $stats, ?int $league = null)
    {
        if ($league !== null && config("xlrstats.leagues.$league") === null) {
            abort(404);
        }
        $sort = array_key_exists($request->query('sort'), Stats::SORTS) ? $request->query('sort') : 'skill';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 32);

        return view('leagues', [
            'league' => $league,
            'leagueInfo' => $league ? config("xlrstats.leagues.$league") : null,
            'leagueSizes' => $stats->leagueSizes(),
            'players' => $stats->leaderboard($league, $sort, $dir, $search),
            'sort' => $sort,
            'dir' => $dir,
            'search' => $search,
        ]);
    }
}
