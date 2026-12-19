<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AwardController;
use App\Http\Controllers\Dashboard;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\OnlineController;
use App\Http\Controllers\PenaltyController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\WeaponController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'root'])->name('root');

// Pages without a server in the address use the server visited last.
Route::middleware('server')->group(function () {
    Route::view('/tos', 'tos')->name('tos');

    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
        Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,10');
        Route::post('/verify/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:3,10')->name('verification.resend');
        Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
        Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:5,10');
        Route::get('/reset-password/{user}', [AuthController::class, 'showReset'])->name('password.reset');
        Route::post('/reset-password/{user}', [AuthController::class, 'reset'])->middleware('throttle:5,10');
    });
    Route::get('/verify/{user}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:10,1'])->name('verification.verify');

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/account', [AccountController::class, 'show'])->name('account');
        Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
        Route::put('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1')->name('account.password');
        Route::post('/account/soldiers', [AccountController::class, 'claim'])->name('account.claim');
        Route::delete('/account/soldiers/{soldier}', [AccountController::class, 'unclaim'])->name('account.unclaim');
    });

    Route::prefix('dashboard')->name('dashboard.')->middleware(['auth', 'can:dashboard'])->group(function () {
        Route::get('/', [Dashboard\DashboardController::class, 'index'])->name('index');
        Route::get('/server', [Dashboard\ServerPageController::class, 'home'])->name('server');
        Route::get('/players', [Dashboard\PlayerController::class, 'index'])->name('players');
        Route::get('/players/{player}', [Dashboard\PlayerController::class, 'show'])->whereNumber('player')->name('players.show');
        Route::put('/players/{player}', [Dashboard\PlayerController::class, 'update'])->whereNumber('player')->name('players.update');
        Route::get('/soldiers', [Dashboard\ServerPageController::class, 'soldiers'])->name('soldiers');
        Route::post('/soldiers', [Dashboard\ServerPageController::class, 'storeSoldier'])->name('soldiers.store');
        Route::delete('/soldiers/{id}', [Dashboard\ServerPageController::class, 'destroySoldier'])->whereNumber('id')->name('soldiers.destroy');

        Route::middleware('can:admin')->group(function () {
            Route::resource('servers', Dashboard\ServerController::class)->except('show')->parameters(['servers' => 'gameserver']);
            Route::post('/servers/{gameserver}/test', [Dashboard\ServerController::class, 'test'])->name('servers.test');
            Route::get('/server-options', [Dashboard\ServerPageController::class, 'options'])->name('server-options');
            Route::post('/server-options', [Dashboard\OptionController::class, 'storeServerOption'])->name('server-options.store');
            Route::delete('/server-options/{id}', [Dashboard\OptionController::class, 'destroyServerOption'])->whereNumber('id')->name('server-options.destroy');
            Route::resource('users', Dashboard\UserController::class)->except('show');
            Route::delete('/users/{user}/soldiers/{soldier}', [Dashboard\UserController::class, 'unlinkSoldier'])->whereNumber('soldier')->name('users.soldiers.destroy');
            Route::get('/groups', [Dashboard\ServerGroupController::class, 'index'])->name('groups.index');
            Route::post('/groups', [Dashboard\ServerGroupController::class, 'store'])->name('groups.store');
            Route::put('/groups/{id}', [Dashboard\ServerGroupController::class, 'update'])->whereNumber('id')->name('groups.update');
            Route::delete('/groups/{id}', [Dashboard\ServerGroupController::class, 'destroy'])->whereNumber('id')->name('groups.destroy');

            Route::get('/options', [Dashboard\OptionController::class, 'index'])->name('options');
            Route::put('/options', [Dashboard\OptionController::class, 'update'])->name('options.update');
            Route::get('/themes', [Dashboard\SettingsController::class, 'themes'])->name('themes');
            Route::put('/themes', [Dashboard\SettingsController::class, 'saveTheme'])->name('themes.update');
            Route::get('/mail', [Dashboard\SettingsController::class, 'mail'])->name('mail');
            Route::put('/mail', [Dashboard\SettingsController::class, 'saveMail'])->middleware('throttle:10,1')->name('mail.update');
            Route::get('/antibot', [Dashboard\SettingsController::class, 'antibot'])->name('antibot');
            Route::put('/antibot', [Dashboard\SettingsController::class, 'saveAntibot'])->name('antibot.update');
            Route::get('/maintenance', [Dashboard\SettingsController::class, 'maintenance'])->name('maintenance');
            Route::post('/maintenance/cache', [Dashboard\SettingsController::class, 'clearCache'])->name('cache.clear');
            Route::post('/maintenance/check', [Dashboard\SettingsController::class, 'check'])->middleware('throttle:4,1')->name('check');
        });
    });
});

Route::get('/lang/{locale}', function (Request $request, string $locale) {
    abort_unless(isset(\App\Http\Middleware\SetLocale::LOCALES[$locale]), 404);
    $back = url()->previous();

    return redirect()->to(str_starts_with($back, url('/')) ? $back : url('/'))
        ->withCookie(cookie()->forever('locale', $locale, httpOnly: true, sameSite: 'lax'));
})->name('locale');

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
    Route::get('/penalties', [PenaltyController::class, 'index'])->name('penalties');
    Route::get('/awards', [AwardController::class, 'index'])->name('awards');
    Route::get('/countries', [AwardController::class, 'countries'])->name('countries');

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
    Route::get('/penalties/index', fn () => redirect()->route('penalties', [], 301));
});
