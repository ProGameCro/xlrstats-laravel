<?php

namespace App\Providers;

use App\Support\Stats;
use App\Support\Xlr;
use Illuminate\Foundation\AliasLoader;
use App\Support\Mail\BrevoTransport;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Xlr::class);
        $this->app->scoped(Stats::class);
    }

    public function boot(): void
    {
        // @num(1234) -> 1,234
        Blade::directive('num', fn ($e) => "<?php echo number_format((float) ($e)); ?>");
        AliasLoader::getInstance()->alias('Xlr', Xlr::class);
        AliasLoader::getInstance()->alias('Classic', \App\Support\Classic::class);
        Gate::define('dashboard', fn ($user) => $user->isStaff());
        Gate::define('admin', fn ($user) => $user->isSuperAdmin());
        // Mail and anti-bot settings from the dashboard override .env
        // (not in the console, so config:cache never stores them)
        if (! $this->app->runningInConsole()) {
            \App\Support\Settings::apply();
        }
        Mail::extend('brevo', fn () => new BrevoTransport((string) config('services.brevo.key')));

        // The layout shows the live server status and the server switch.
        View::composer(['layouts.app', 'home', 'online'], function ($view) {
            if (array_key_exists('live', $view->getData())) {
                return;
            }
            $xlr = $this->app->make(Xlr::class);
            $vars = $xlr->hasServer() ? $this->app->make(Stats::class)->serverVars() : null;
            $view->with([
                'servers' => $xlr->servers()->where('active', true)->values(),
                'live' => $vars,
                'connect' => $vars ? $this->connectLink($xlr, $vars) : null,
            ]);
        });
    }

    /** "/connect ip:port" and, for games with a URL scheme, a direct join link. */
    private function connectLink(Xlr $xlr, array $vars): ?array
    {
        $ip = preg_replace('/[^0-9a-zA-Z.\-]/', '', (string) ($vars['Ip'] ?? ''));
        $port = (int) ($vars['Port'] ?? 0);
        if ($ip === '' || $ip === '0.0.0.0' || $port <= 0) {
            return null;
        }
        $address = "$ip:$port";
        $schemes = ['cod4' => 'cod4://', 'cod2' => 'cod2://', 'iourt42' => 'urt://', 'iourt41' => 'urt://'];
        $scheme = $schemes[strtolower((string) $xlr->server()->gamename)] ?? null;

        return ['address' => $address, 'command' => "/connect $address", 'url' => $scheme ? $scheme . $address : null];
    }
}
