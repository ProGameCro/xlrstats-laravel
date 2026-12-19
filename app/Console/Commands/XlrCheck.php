<?php

namespace App\Console\Commands;

use App\Support\Xlr;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Health check after an install or update: configuration, the config database, every active
 * server's B3 database and its XLRstats tables, and the main pages rendered in-process.
 */
class XlrCheck extends Command
{
    protected $signature = 'xlr:check {--no-http : Skip rendering the pages}';

    protected $description = 'Check the XLRstats configuration, databases and pages';

    private int $failures = 0;

    public function handle(Xlr $xlr): int
    {
        $this->components->info('Configuration');
        $this->check('APP_KEY is set', filled(config('app.key')));
        $this->check('APP_DEBUG is off in production', ! (app()->isProduction() && config('app.debug')), 'turn APP_DEBUG off');
        $this->check('storage/ is writable', is_writable(storage_path('framework')) && is_writable(storage_path('logs')));
        $this->check('Built assets exist (public/build)', is_file(public_path('build/manifest.json')), 'run npm run build');
        $this->line('  Mailer: ' . config('mail.default') . ', from ' . (config('mail.from.address') ?: '–'));

        $this->components->info('Config database');
        try {
            DB::connection()->getPdo();
            $this->check('Connected to ' . DB::connection()->getDatabaseName(), true);
            $missing = 0;
            foreach (['servers', 'options', 'users'] as $table) {
                $exists = DB::getSchemaBuilder()->hasTable($table);
                $missing += $exists ? 0 : 1;
                $this->check("Table {$table}", $exists, 'run php artisan xlr:install');
            }
            if ($missing) {
                $this->newLine();
                $this->components->error('The XLRstats tables are missing. Install them with: php artisan xlr:install');

                return self::FAILURE;
            }
        } catch (\Throwable $e) {
            $this->check('Connected', false, $e->getMessage());

            return self::FAILURE;
        }

        $servers = $xlr->servers()->filter(fn ($s) => $s->active);
        $this->check('At least one active server', $servers->isNotEmpty(), 'add one in the dashboard');

        foreach ($servers as $server) {
            $this->components->info('Server ' . $server->id . ': ' . $server->displayName());
            $xlr->setServer($server);
            try {
                $b3 = $xlr->b3();
                $b3->getPdo();
                $this->check('B3 database ' . $b3->getDatabaseName() . ' reachable', true);
            } catch (\Throwable $e) {
                $this->check('B3 database reachable', false, $e->getMessage());
                continue;
            }
            foreach (['clients', 'penalties', 'playerstats', 'weaponstats', 'mapstats', 'playerbody', 'history_weekly', 'ctime'] as $key) {
                $table = $xlr->table($key);
                $exists = $b3->getSchemaBuilder()->hasTable($table);
                $optional = in_array($key, ['history_weekly', 'ctime'], true);
                $exists || ! $optional
                    ? $this->check("Table {$table}", $exists)
                    : $this->components->twoColumnDetail("Table {$table}", '<fg=yellow>missing (optional plugin)</>');
            }
            $players = rescue(fn () => $b3->table($xlr->table('playerstats'))->count(), null, false);
            $this->line('  Players in stats: ' . ($players ?? '–'));

            if (! $this->option('no-http')) {
                $player = rescue(fn () => $b3->table($xlr->table('playerstats'))->orderByDesc('skill')->value('id'), null, false);
                $paths = ['', '/leagues', '/weapons', '/maps', '/online', '/penalties', '/awards', '/countries'];
                if ($player) {
                    $paths[] = '/players/' . $player;
                }
                foreach ($paths as $path) {
                    $this->page('/' . $server->id . $path);
                }
            }
        }

        if (! $this->option('no-http')) {
            $this->components->info('Other pages');
            foreach (['/login', '/register', '/tos'] as $path) {
                $this->page($path);
            }
        }

        $this->newLine();
        if ($this->failures) {
            $this->components->error($this->failures . ' check(s) failed.');

            return self::FAILURE;
        }
        $this->components->info('All checks passed.');

        return self::SUCCESS;
    }

    private function check(string $label, bool $ok, string $hint = ''): void
    {
        $this->failures += $ok ? 0 : 1;
        $this->components->twoColumnDetail($label, $ok ? '<fg=green>OK</>' : '<fg=red>FAIL</>' . ($hint !== '' ? ' <fg=gray>' . $hint . '</>' : ''));
    }

    private function page(string $path): void
    {
        $started = microtime(true);
        try {
            $kernel = app(Kernel::class);
            $request = Request::create($path, 'GET', server: ['HTTP_ACCEPT' => 'text/html', 'HTTP_ACCEPT_LANGUAGE' => 'en']);
            $response = $kernel->handle($request);
            $kernel->terminate($request, $response);
            $status = $response->getStatusCode();
            $error = $response->exception?->getMessage() ?? '';
        } catch (\Throwable $e) {
            $status = 0;
            $error = $e->getMessage();
        }
        $ms = (int) round((microtime(true) - $started) * 1000);
        $this->check("GET {$path} ({$status}, {$ms} ms)", $status === 200, mb_substr($error, 0, 120));
    }
}
