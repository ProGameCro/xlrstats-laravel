<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Mail\LinkMail;
use App\Models\Server;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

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
            ],
            'latest' => DB::table('users')->orderByDesc('id')->limit(8)->get(['id', 'username', 'email', 'created', 'email_verified', 'last_login']),
            'mail' => ['mailer' => config('mail.default'), 'from' => config('mail.from.address'), 'brevo' => (bool) config('services.brevo.key')],
            'turnstile' => collect(['login', 'register', 'reset'])->mapWithKeys(fn ($f) => [$f => Turnstile::enabled($f)])->all(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ]);
    }

    public function clearCache()
    {
        Cache::flush();
        Artisan::call('view:clear');

        return back()->with('status', __('Cache cleared.'));
    }

    public function testMail(Request $request)
    {
        try {
            Mail::to($request->user()->email)->send(new LinkMail(
                __('Test mail'),
                __('If you can read this, sending mail from :app works.', ['app' => config('app.name')]),
            ));
        } catch (\Throwable $e) {
            return back()->withErrors(['mail' => __('Sending failed: :e', ['e' => mb_substr($e->getMessage(), 0, 300)])]);
        }

        return back()->with('status', __('Test mail sent to :email.', ['email' => $request->user()->email]));
    }
}
