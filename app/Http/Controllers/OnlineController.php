<?php

namespace App\Http\Controllers;

use App\Support\Stats;

class OnlineController extends Controller
{
    public function index(Stats $stats)
    {
        $players = $stats->onlinePlayers();
        $teams = [];
        foreach ($players as $player) {
            $teams[(string) ($player['Team'] ?? '')][] = $player;
        }
        ksort($teams);

        return view('online', ['players' => $players, 'teams' => $teams]);
    }
}
