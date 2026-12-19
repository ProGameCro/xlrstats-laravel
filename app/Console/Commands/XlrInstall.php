<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fresh install on an empty database: creates the XLRstats tables, the default options and
 * groups, the first Super Admin and (optionally) the first game server with its B3 database.
 * Safe to run again: existing tables, options and users are left alone.
 */
class XlrInstall extends Command
{
    protected $signature = 'xlr:install
        {--username= : Super Admin username}
        {--email= : Super Admin e-mail}
        {--password= : Super Admin password (asked when left out)}
        {--skip-server : Do not ask for a game server}';

    protected $description = 'Install XLRstats on an empty database (tables, options, first admin and server)';

    public function handle(): int
    {
        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $this->components->error('Cannot connect to the database from .env (DB_*): ' . $e->getMessage());
            $this->line('  After changing .env run: php artisan config:clear');

            return self::FAILURE;
        }
        $this->components->info('Database ' . DB::connection()->getDatabaseName());

        $this->createTables();
        $this->seed();
        if (! $this->createAdmin()) {
            return self::FAILURE;
        }
        if (! $this->option('skip-server')) {
            $this->addServer();
        }
        Cache::flush();

        $this->newLine();
        $this->components->info('Done. Log in at ' . rtrim((string) config('app.url'), '/') . '/login and open the dashboard.');
        $this->line('  Servers and options can be changed there at any time. Health check: php artisan xlr:check');

        return self::SUCCESS;
    }

    private function createTables(): void
    {
        $engine = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $tables = [
            'groups' => "(
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(100) NOT NULL,
                `level` tinyint(3) NOT NULL,
                `created` datetime DEFAULT NULL,
                `modified` datetime DEFAULT NULL,
                PRIMARY KEY (`id`))",
            'options' => "(
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `group` varchar(10) NOT NULL,
                `name` varchar(50) NOT NULL,
                `value` text NOT NULL,
                `locked` tinyint(1) DEFAULT NULL,
                `description` text,
                PRIMARY KEY (`id`),
                UNIQUE KEY `name` (`name`))",
            'servers' => "(
                `id` smallint(6) NOT NULL AUTO_INCREMENT,
                `active` tinyint(1) NOT NULL DEFAULT 1,
                `gamename` varchar(15) NOT NULL,
                `servername` varchar(100) NOT NULL,
                `servername_a` varchar(255) NOT NULL DEFAULT '',
                `dbhost` varchar(255) NOT NULL,
                `dbuser` varchar(64) NOT NULL,
                `dbpass` varchar(255) NOT NULL,
                `dbname` varchar(64) NOT NULL,
                `server_group_id` smallint(6) DEFAULT NULL,
                `statusurl` varchar(255) NOT NULL DEFAULT '',
                `slogan` varchar(255) NOT NULL DEFAULT '',
                `time_add` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`))",
            'server_groups' => "(
                `id` int(6) NOT NULL AUTO_INCREMENT,
                `name` varchar(16) NOT NULL,
                `description` varchar(255) NOT NULL,
                `active_group` tinyint(1) DEFAULT NULL,
                PRIMARY KEY (`id`))",
            'server_groups_users' => "(
                `id` int(6) NOT NULL AUTO_INCREMENT,
                `server_group_id` int(10) NOT NULL,
                `user_id` int(10) NOT NULL,
                PRIMARY KEY (`id`))",
            'server_options' => "(
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `server_id` int(10) NOT NULL,
                `name` varchar(50) NOT NULL,
                `value` text NOT NULL,
                PRIMARY KEY (`id`),
                KEY `name` (`name`))",
            'users' => "(
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `username` varchar(255) NOT NULL,
                `slug` varchar(255) NOT NULL,
                `password` varchar(128) DEFAULT NULL,
                `password_token` varchar(128) DEFAULT NULL,
                `email` varchar(255) DEFAULT NULL,
                `email_verified` tinyint(1) DEFAULT 0,
                `email_token` varchar(255) DEFAULT NULL,
                `email_token_expires` datetime DEFAULT NULL,
                `tos` tinyint(1) DEFAULT 0,
                `active` tinyint(1) DEFAULT 0,
                `last_login` datetime DEFAULT NULL,
                `last_action` datetime DEFAULT NULL,
                `is_admin` tinyint(1) DEFAULT 0,
                `group_id` int(11) NOT NULL DEFAULT 3,
                `role` varchar(255) DEFAULT NULL,
                `created` datetime DEFAULT NULL,
                `modified` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `BY_USERNAME` (`username`),
                KEY `BY_EMAIL` (`email`))",
            'user_details' => "(
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` varchar(36) NOT NULL,
                `position` float NOT NULL DEFAULT 1,
                `field` varchar(255) NOT NULL,
                `value` text,
                `input` varchar(16) NOT NULL,
                `data_type` varchar(16) NOT NULL,
                `label` varchar(128) NOT NULL,
                `created` datetime DEFAULT NULL,
                `modified` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `UNIQUE_PROFILE_PROPERTY` (`field`(191), `user_id`))",
            'user_soldiers' => "(
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` varchar(36) NOT NULL,
                `server_id` int(5) NOT NULL,
                `playerstats_id` int(10) NOT NULL,
                PRIMARY KEY (`id`))",
        ];

        $schema = DB::getSchemaBuilder();
        foreach ($tables as $name => $definition) {
            if ($schema->hasTable($name)) {
                $this->components->twoColumnDetail("Table {$name}", '<fg=gray>exists</>');
                continue;
            }
            DB::statement("CREATE TABLE `{$name}` {$definition} {$engine}");
            $this->components->twoColumnDetail("Table {$name}", '<fg=green>created</>');
        }
    }

    private function seed(): void
    {
        $now = now()->toDateTimeString();
        DB::table('groups')->insertOrIgnore([
            ['id' => 1, 'name' => 'Super Admin', 'level' => 100, 'created' => $now, 'modified' => $now],
            ['id' => 2, 'name' => 'Admin', 'level' => 40, 'created' => $now, 'modified' => $now],
            ['id' => 3, 'name' => 'User', 'level' => 1, 'created' => $now, 'modified' => $now],
        ]);
        DB::table('server_groups')->insertOrIgnore([
            ['id' => 1, 'name' => 'default', 'description' => 'This is the default server group', 'active_group' => 0],
        ]);

        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $options = [
            ['server', 'min_connections', '10', '<b>[10]</b> Minimum number of connections before showing up in a league'],
            ['server', 'min_kills', '100', '<b>[100]</b> Minimum number of kills before showing up in a league'],
            ['server', 'max_days', '60', '<b>[60]</b> Maximum number of days before a player is considered M.I.A.'],
            ['server', 'hide_banned', '1', '<b>[Yes]</b> Hide banned players from the leagues?'],
            ['website', 'show_banlist', '1', '<b>[Yes]</b> Show Bans or Penalties'],
            ['website', 'show_bans_only', '0', '<b>[No]</b> Show bans only (or also penalties and kicks)'],
            ['server', 'showMIA', '1', '<b>[Yes]</b> Show M.I.A. playerblock'],
            ['server', 'opponents_count', '15', '<b>[15]</b> How many opponents to show on the player pages'],
            ['website', 'logo_text', '', 'Text logo of the Dark theme, the part from the first "|" on is shown in the accent color (empty: logo image)'],
            ['website', 'theme', 'Command', '<b>[Command]</b> Site theme: Command, Dark, DefaultDark, 10Tr, Default or Minimal'],
            ['website', 'homelink', 'https://' . $host . '/', 'URL to your main community site'],
            ['website', 'tos_organisation', $host, 'Terms Of Service: your clan-, community- or organisation name'],
            ['website', 'tos_country', 'Croatia', 'Terms Of Service: your country'],
        ];
        foreach (['playerstats', 'opponents', 'bodyparts', 'playerbody', 'mapstats', 'playermaps', 'weaponstats',
            'weaponusage', 'actionstats', 'playeractions', 'history_monthly', 'history_weekly', 'ctime'] as $t) {
            $options[] = ['tables', 'table_' . $t, 'xlr_' . $t, '<b>[xlr_' . $t . ']</b> Table name for ' . $t];
        }
        $options[] = ['tables', 'table_current_svars', 'current_svars', '<b>[current_svars]</b> Table name for status plugin: server variables'];
        $options[] = ['tables', 'table_current_clients', 'current_clients', '<b>[current_clients]</b> Table name for status plugin: current clients'];

        $added = 0;
        foreach ($options as [$group, $name, $value, $description]) {
            $added += DB::table('options')->insertOrIgnore(['group' => $group, 'name' => $name, 'value' => $value, 'locked' => 0, 'description' => $description]);
        }
        $this->components->twoColumnDetail('Default options and groups', $added ? "<fg=green>{$added} options added</>" : '<fg=gray>exist</>');
    }

    private function createAdmin(): bool
    {
        if (DB::table('users')->where('group_id', 1)->exists()) {
            $this->components->twoColumnDetail('Super Admin', '<fg=gray>exists</>');

            return true;
        }

        $this->newLine();
        $this->components->info('First Super Admin account');
        $username = (string) ($this->option('username') ?: $this->ask('Username'));
        $email = mb_strtolower((string) ($this->option('email') ?: $this->ask('E-mail')));
        $password = (string) ($this->option('password') ?: $this->secret('Password (at least 8 characters)'));

        $errors = [];
        if (! preg_match('/^[A-Za-z0-9_\-.]{3,32}$/', $username)) {
            $errors[] = 'Username: 3-32 letters, numbers, dot, dash or underscore.';
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'E-mail address is not valid.';
        }
        if (mb_strlen($password) < 8) {
            $errors[] = 'Password needs at least 8 characters.';
        }
        if (DB::table('users')->where('username', $username)->orWhere('email', $email)->exists()) {
            $errors[] = 'A user with this username or e-mail exists already.';
        }
        if ($errors) {
            foreach ($errors as $error) {
                $this->components->error($error);
            }
            $this->line('  Nothing else was changed; run php artisan xlr:install again.');

            return false;
        }

        $now = now()->toDateTimeString();
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'slug' => Str::slug($username) ?: 'admin',
            'password' => Hash::make($password),
            'email' => $email,
            'email_verified' => 1,
            'tos' => 1,
            'active' => 1,
            'is_admin' => 1,
            'group_id' => 1,
            'role' => 'admin',
            'created' => $now,
            'modified' => $now,
        ]);
        DB::table('server_groups_users')->insert(['server_group_id' => 1, 'user_id' => $id]);
        $this->components->twoColumnDetail("Super Admin {$username}", '<fg=green>created</>');

        return true;
    }

    private function addServer(): void
    {
        if (DB::table('servers')->exists()) {
            $this->components->twoColumnDetail('Game servers', '<fg=gray>exist</>');

            return;
        }
        $this->newLine();
        if (! $this->input->isInteractive() || ! $this->confirm('Add the first game server (its B3 database) now?', true)) {
            $this->line('  Add servers later in the dashboard: Dashboard > Servers > Add server.');

            return;
        }

        $games = array_keys(config('xlrstats.games'));
        $server = [
            'servername' => (string) $this->ask('Server name (shown on the site)'),
            'gamename' => (string) $this->choice('Game', $games, array_search('cod4', $games, true) ?: 0),
            'dbhost' => (string) $this->ask('B3 database host (host or host:port)', 'localhost'),
            'dbname' => (string) $this->ask('B3 database name'),
            'dbuser' => (string) $this->ask('B3 database user'),
            'dbpass' => (string) $this->secret('B3 database password'),
        ];

        [$host, $port] = array_pad(explode(':', $server['dbhost'], 2), 2, null);
        config(['database.connections.xlr_install_b3' => array_merge(config('database.connections.mysql'), [
            'host' => $host, 'port' => $port ?: 3306, 'database' => $server['dbname'],
            'username' => $server['dbuser'], 'password' => $server['dbpass'],
        ])]);
        try {
            $b3 = DB::connection('xlr_install_b3');
            $players = $b3->getSchemaBuilder()->hasTable('xlr_playerstats') ? $b3->table('xlr_playerstats')->count() : null;
            $this->components->twoColumnDetail('B3 database', '<fg=green>connected</>' . ($players === null ? ' <fg=yellow>(no xlr_playerstats table yet: enable the B3 xlrstats plugin)</>' : " ({$players} players)"));
        } catch (\Throwable $e) {
            $this->components->warn('Cannot connect to the B3 database: ' . $e->getMessage());
            if (! $this->confirm('Save the server anyway (fix it later in the dashboard)?', false)) {
                return;
            }
            $b3 = null;
        }

        DB::table('servers')->insert($server + ['active' => 1, 'servername_a' => '', 'server_group_id' => 1, 'statusurl' => '', 'slogan' => '']);
        $this->components->twoColumnDetail('Server ' . $server['servername'], '<fg=green>added</>');

        if ($b3 && $this->confirm('Add the recommended indexes to the B3 database (faster pages on big databases)?', true)) {
            $this->addIndexes($b3);
        }
    }

    private function addIndexes($b3): void
    {
        $indexes = [
            ['xlr_playerstats', 'xlr_skill', '(skill)'],
            ['xlr_playerstats', 'xlr_hide_skill', '(hide, skill)'],
            ['clients', 'xlr_time_edit', '(time_edit)'],
            ['clients', 'xlr_connections', '(connections)'],
            ['xlr_ctime', 'xlr_guid', '(guid)'],
            ['xlr_history_weekly', 'xlr_client', '(client_id)'],
            ['xlr_history_monthly', 'xlr_client', '(client_id)'],
            ['penalties', 'xlr_client_type', '(client_id, type, inactive)'],
        ];
        foreach ($indexes as [$table, $index, $columns]) {
            try {
                $b3->statement("CREATE INDEX IF NOT EXISTS `{$index}` ON `{$table}` {$columns}");
                $this->components->twoColumnDetail("Index {$table}.{$index}", '<fg=green>OK</>');
            } catch (\Throwable) {
                $this->components->twoColumnDetail("Index {$table}.{$index}", '<fg=yellow>skipped (table missing or no permission)</>');
            }
        }
    }
}
