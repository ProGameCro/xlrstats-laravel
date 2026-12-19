<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\OnlineController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\WeaponController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'root'])->name('root');

Route::prefix('{server}')->whereNumber('server')->middleware('server')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');

    Route::get('/leagues/{league?}', [LeagueController::class, 'show'])->whereNumber('league')->name('leagues');

    Route::get('/players/search', [PlayerController::class, 'search'])->name('players.search');
    Route::get('/players/{player}', [PlayerController::class, 'show'])->whereNumber('player')->name('players.show');
    Route::get('/players/{player}/vs/{other}', [PlayerController::class, 'versus'])->whereNumber(['player', 'other'])->name('players.versus');

    Route::get('/weapons', [WeaponController::class, 'index'])->name('weapons');
    Route::get('/weapons/{weapon}', [WeaponController::class, 'show'])->whereNumber('weapon')->name('weapons.show');

    Route::get('/maps', [MapController::class, 'index'])->name('maps');
    Route::get('/maps/{map}', [MapController::class, 'show'])->whereNumber('map')->name('maps.show');

    Route::get('/online', [OnlineController::class, 'index'])->name('online');

    // Old XLRstats (CakePHP) addresses keep working.
    Route::get('/pages/home', fn () => redirect()->route('home', [], 301));
    Route::get('/player_stats/view/{player}', fn ($player) => redirect()->route('players.show', ['player' => (int) $player], 301))->whereNumber('player');
    Route::get('/leagues/view/{league}', fn ($league) => redirect()->route('leagues', ['league' => (int) $league], 301))->whereNumber('league');
    Route::get('/leagues/index', fn () => redirect()->route('leagues', [], 301));
    Route::get('/weapon_stats/view/{weapon}', fn ($weapon) => redirect()->route('weapons.show', ['weapon' => (int) $weapon], 301))->whereNumber('weapon');
    Route::get('/weapon_stats/{any?}', fn () => redirect()->route('weapons', [], 301));
    Route::get('/map_stats/view/{map}', fn ($map) => redirect()->route('maps.show', ['map' => (int) $map], 301))->whereNumber('map');
    Route::get('/map_stats/{any?}', fn () => redirect()->route('maps', [], 301));
    Route::get('/server_players/{any?}', fn () => redirect()->route('online', [], 301));
});
