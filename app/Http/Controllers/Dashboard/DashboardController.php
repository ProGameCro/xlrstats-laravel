<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Server;
use App\Support\Settings;
use App\Support\Turnstile;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        return view('dashboard.index', [
            'counts' => [
                'servers' => Server::count(),
                'active' => Server::where('active', 1)->count(),
                'users' => DB::table('users')->count(),
                'unverified' => DB::table('users')->where('email_verified', 0)->count(),
                'soldiers' => DB::table('user_soldiers')->count(),
                'staff' => DB::table('users')->whereIn('group_id', [1, 2])->count(),
            ],
            'servers' => Server::orderBy('id')->get(),
            'latest' => DB::table('users')->orderByDesc('id')->limit(8)->get(['id', 'username', 'email', 'created', 'email_verified', 'last_login', 'group_id']),
            'status' => [
                __('Mail') => [config('mail.default'), in_array(config('mail.default'), ['brevo', 'smtp'], true)],
                __('Anti-bot') => [collect(['login', 'register', 'reset'])->filter(fn ($f) => Turnstile::enabled($f))->implode(', ') ?: __('off'), Turnstile::enabled('register')],
                __('E-mail rules') => [Settings::flag('antibot.email_block_disposable') ? __('on') : __('off'), Settings::flag('antibot.email_block_disposable')],
                __('VPN check') => [Settings::flag('antibot.vpn_enabled') ? __('on') : __('off'), Settings::flag('antibot.vpn_enabled')],
                __('Debug mode') => [config('app.debug') ? __('on') : __('off'), ! config('app.debug')],
            ],
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ]);
    }
}
