<?php

namespace App\Http\Controllers;

use App\Support\Stats;

class MapController extends Controller
{
    public function index(Stats $stats)
    {
        return view('maps', ['maps' => $stats->maps()]);
    }

    public function show(Stats $stats, int $map)
    {
        $m = $stats->map($map);
        abort_if($m === null, 404);

        return view('map', ['m' => $m, 'players' => $stats->mapPlayers($m->id)]);
    }
}
