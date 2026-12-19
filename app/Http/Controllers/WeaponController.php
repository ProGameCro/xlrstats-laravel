<?php

namespace App\Http\Controllers;

use App\Support\Stats;

class WeaponController extends Controller
{
    public function index(Stats $stats)
    {
        return view('weapons', ['weapons' => $stats->weapons()]);
    }

    public function show(Stats $stats, int $weapon)
    {
        $w = $stats->weapon($weapon);
        abort_if($w === null, 404);

        return view('weapon', ['w' => $w, 'players' => $stats->weaponPlayers($w->id)]);
    }
}
