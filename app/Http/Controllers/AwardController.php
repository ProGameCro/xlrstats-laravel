<?php

namespace App\Http\Controllers;

use App\Support\Stats;

class AwardController extends Controller
{
    public function index(Stats $stats)
    {
        return view('awards', $stats->hallOfFame() + [
            'week' => $stats->periodLeaders('week', 10),
            'month' => $stats->periodLeaders('month', 10),
        ]);
    }

    public function countries(Stats $stats)
    {
        $countries = $stats->countries();

        return view('countries', ['countries' => $countries, 'total' => array_sum(array_column($countries, 'players'))]);
    }
}
