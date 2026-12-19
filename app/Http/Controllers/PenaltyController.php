<?php

namespace App\Http\Controllers;

use App\Support\Stats;
use App\Support\Xlr;

class PenaltyController extends Controller
{
    public function index(Stats $stats, Xlr $xlr)
    {
        abort_unless((bool) $xlr->option('show_banlist'), 404);

        return view('penalties', ['penalties' => $stats->penalties(), 'bansOnly' => (bool) $xlr->option('show_bans_only')]);
    }
}
