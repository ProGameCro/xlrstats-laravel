<?php

namespace App\Http\Controllers;

use App\Support\Stats;
use App\Support\Xlr;
use Illuminate\Http\Request;

class PlayerController extends Controller
{
    public function show(Stats $stats, Xlr $xlr, int $player)
    {
        $p = $stats->player($player);
        abort_if($p === null || ! empty($p->hide), 404);

        $leagueId = Xlr::skillLeague((float) $p->skill);

        return view('player', [
            'p' => $p,
            'leagueId' => $leagueId,
            'position' => $stats->leaguePosition($p, $leagueId),
            'weapons' => $stats->playerWeapons($p->id),
            'maps' => $stats->playerMaps($p->id),
            'opponents' => $stats->opponents($p->id),
            'history' => $stats->playerHistory($p->client_id),
            'penalties' => $xlr->option('show_banlist') ? $stats->playerPenalties($p->client_id) : [],
            'owner' => $stats->owner($p->id),
            'medals' => $stats->playerMedals($p),
            'hitZones' => $stats->hitZones($p->id),
            'activity' => $stats->activity((int) $p->client_id),
            'aliases' => $stats->aliases((int) $p->client_id),
            'historyMonthly' => $stats->playerHistoryMonthly((int) $p->client_id),
        ]);
    }

    public function versus(Stats $stats, int $player, int $other)
    {
        $a = $stats->player($player);
        $b = $stats->player($other);
        abort_if($a === null || $b === null || $player === $other, 404);
        $row = collect($stats->opponents($a->id, 1000))->firstWhere('id', $b->id);

        return view('versus', ['a' => $a, 'b' => $b, 'kills' => $row->kills ?? 0, 'deaths' => $row->deaths ?? 0]);
    }

    public function search(Request $request, Stats $stats)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 32);
        $results = $stats->search($q);
        if ($request->wantsJson()) {
            return response()->json(array_map(fn ($p) => [
                'id' => $p->id,
                'name' => Xlr::playerName($p->name, $p->fixed_name),
                'skill' => round((float) $p->skill),
                'url' => route('players.show', ['player' => $p->id]),
            ], array_slice($results, 0, 8)));
        }
        if (count($results) === 1) {
            return redirect()->route('players.show', ['player' => $results[0]->id]);
        }

        return view('search', ['q' => $q, 'results' => $results]);
    }
}
