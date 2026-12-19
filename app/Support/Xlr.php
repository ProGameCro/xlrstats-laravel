<?php

namespace App\Support;

use App\Models\Server;
use App\Support\GeoIp\GeoIp;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The current server (from the URL) and everything that depends on it: its B3 database,
 * the options (global, overridden per server), the game names and the rank/level/league lookups.
 */
class Xlr
{
    private ?Server $server = null;

    private ?array $options = null;

    private ?array $game = null;

    /** All servers, ordered by id (cached shortly: read on every page for the server switch). */
    public function servers()
    {
        $rows = Cache::remember('xlr.servers', 60, fn () => Server::query()->orderBy('id')->get()->map->getAttributes()->all());

        return Server::hydrate($rows);
    }

    public function setServer(Server $server): void
    {
        $this->server = $server;
        $this->options = null;
        $this->game = null;
    }

    public function server(): Server
    {
        if ($this->server === null) {
            abort(404);
        }

        return $this->server;
    }

    public function hasServer(): bool
    {
        return $this->server !== null;
    }

    public function serverId(): int
    {
        return (int) $this->server()->id;
    }

    /** The B3 database of the current server. */
    public function b3(): Connection
    {
        $server = $this->server();
        $name = 'b3_' . $server->id;
        if (! config()->has("database.connections.$name")) {
            [$host, $port] = array_pad(explode(':', (string) $server->dbhost, 2), 2, null);
            config(["database.connections.$name" => [
                'driver' => 'mysql',
                'host' => $host ?: '127.0.0.1',
                'port' => $port ?: 3306,
                'database' => $server->dbname,
                'username' => $server->dbuser,
                'password' => $server->dbpass,
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'strict' => false,
                'options' => [\PDO::ATTR_TIMEOUT => 5],
            ]]);
        }

        return DB::connection($name);
    }

    /** Options: the global ones, overridden by the server options of the current server. */
    public function option(string $name, $default = null)
    {
        if ($this->options === null) {
            $serverId = $this->server ? $this->server->id : 0;
            $this->options = Cache::remember("xlr.options.$serverId", 60, function () use ($serverId) {
                $options = DB::table('options')->pluck('value', 'name')->all();
                if ($serverId) {
                    foreach (DB::table('server_options')->where('server_id', $serverId)->pluck('value', 'name') as $k => $v) {
                        $options[$k] = $v;
                    }
                }

                return $options;
            });
        }

        return array_key_exists($name, $this->options) ? $this->options[$name] : $default;
    }

    /** Real table name of a B3/XLRstats table (the table_* options), e.g. table('playerstats'). */
    public function table(string $key): string
    {
        $defaults = [
            'clients' => 'clients', 'penalties' => 'penalties', 'aliases' => 'aliases', 'ipaliases' => 'ipaliases',
            'current_svars' => 'current_svars', 'current_clients' => 'current_clients', 'ctime' => 'xlr_ctime',
        ];
        $name = $this->option('table_' . $key, $defaults[$key] ?? 'xlr_' . $key);
        if ($key === 'ctime' && $name === 'ctime') {
            $name = 'xlr_ctime';
        }

        return preg_replace('/[^A-Za-z0-9_]/', '', (string) $name);
    }

    /** Game data of the current server: names of weapons, maps, teams. */
    public function game(): array
    {
        if ($this->game === null) {
            $game = preg_replace('/[^a-z0-9]/', '', strtolower((string) ($this->server?->gamename)));
            $file = resource_path("games/$game.php");
            $this->game = is_file($file) ? require $file : require resource_path('games/default.php');
        }

        return $this->game;
    }

    public function weaponName(?string $key): string
    {
        $key = (string) $key;

        return $this->game()['weapons'][$key] ?? $key;
    }

    public function mapName(?string $key): string
    {
        $key = (string) $key;

        return $this->game()['maps'][$key] ?? $key;
    }

    /** Themes shown in the old XLRstats layout with their original compiled CSS (public/theme/{slug}/css). */
    public const CLASSIC = ['dark' => true];

    /** Site themes: option value (old XLRstats theme names) => [slug, browser bar color]. */
    public const THEMES = [
        'Command' => ['command', '#07090d'],
        'Dark' => ['dark', '#0e1116'],
        'DefaultDark' => ['defaultdark', '#000000'],
        '10Tr' => ['10tr', '#000000'],
        'Default' => ['default', '#eef0f3'],
        'Minimal' => ['minimal', '#fafafa'],
    ];

    private function themeEntry(): array
    {
        $value = trim((string) $this->option('theme', 'Command'));
        // staff can look at any theme with ?theme=Name (Dashboard > Themes > Preview)
        $preview = request()->query('theme');
        if (is_string($preview) && $preview !== '' && auth()->user()?->isStaff()) {
            $value = $preview;
        }
        foreach (self::THEMES as $name => $entry) {
            if (strcasecmp($name, $value) === 0) {
                return $entry;
            }
        }

        return $value === '' ? self::THEMES['Default'] : self::THEMES['Command'];
    }

    /** Theme of the current server as used in <html data-site-theme>. */
    public function theme(): string
    {
        return $this->themeEntry()[0];
    }

    public function themeColor(): string
    {
        return $this->themeEntry()[1];
    }

    /** "tdm" -> "Team Deathmatch" (game types of CoD and Urban Terror). */
    public function gameTypeName(?string $type): string
    {
        $names = [
            'dm' => 'Deathmatch', 'tdm' => 'Team Deathmatch', 'war' => 'Team Deathmatch', 'sd' => 'Search & Destroy',
            'dom' => 'Domination', 'koth' => 'Headquarters', 'hq' => 'Headquarters', 'sab' => 'Sabotage', 'ctf' => 'Capture the Flag',
            'ffa' => 'Free for All', 'lms' => 'Last Man Standing', 'ts' => 'Team Survivor', 'ftl' => 'Follow the Leader',
            'cah' => 'Capture and Hold', 'bomb' => 'Bomb mode', 'jump' => 'Jump mode', 'gun' => 'Gun Game', 'freeze' => 'Freeze Tag',
        ];
        $type = strtolower(trim((string) $type));

        return $type === '' ? '' : __($names[$type] ?? strtoupper($type));
    }

    public function teamName($team): string
    {
        $teams = $this->game()['teams'] ?? [];
        $map = ['red' => '2', 'blue' => '3', 'spectator' => '-1', 'spec' => '-1'];
        $key = $map[strtolower((string) $team)] ?? (string) $team;

        return $teams[$key] ?? ucfirst(strtolower((string) $team));
    }

    // ---- ranks, levels, leagues -------------------------------------------------------------

    /** Rank number for a number of kills. */
    public static function rank(int $kills): int
    {
        $result = 1;
        foreach (config('xlrstats.ranks') as $nr => $rank) {
            if ($rank['kills'] <= $kills) {
                $result = $nr;
            }
        }

        return $result;
    }

    /** @return array{name:string,image:string,short:string} */
    public static function rankInfo(int $nr): array
    {
        $rank = config("xlrstats.ranks.$nr") ?? config('xlrstats.ranks.1');
        $words = preg_split('/\s+/', preg_replace('/\s*\d+$/', '', $rank['name']));
        $short = strtoupper(implode('', array_map(fn ($w) => substr($w, 0, 1), $words)));

        return ['name' => $rank['name'], 'image' => 'img/ranks/' . $rank['image'], 'short' => $short, 'stars' => (int) (preg_match('/(\d+)$/', $rank['name'], $m) ? $m[1] : 0)];
    }

    /** Kills needed for the next rank, null on the highest rank. */
    public static function rankProgress(int $kills): ?array
    {
        $ranks = config('xlrstats.ranks');
        $current = self::rank($kills);
        if (! isset($ranks[$current + 1])) {
            return null;
        }
        $from = $ranks[$current]['kills'];
        $to = $ranks[$current + 1]['kills'];

        return ['next' => $current + 1, 'needed' => $to - $kills, 'percent' => $to > $from ? (int) floor(($kills - $from) / ($to - $from) * 100) : 100];
    }

    public static function level(int $groupBits): array
    {
        foreach (config('xlrstats.levels') as $level => $info) {
            if ($info['bits'] === $groupBits) {
                return ['level' => $level, 'name' => $info['name']];
            }
        }

        return ['level' => 0, 'name' => __('Guest')];
    }

    /** Skill league (id) of a skill value, null when none. */
    public static function skillLeague(float $skill): ?int
    {
        foreach (config('xlrstats.leagues') as $id => $league) {
            if ($league['field'] === 'League.skill' && $league['min'] < $skill && $skill < $league['max']) {
                return $id;
            }
        }

        return null;
    }

    public static function flag(?string $ip): array
    {
        [$code, $name] = GeoIp::country($ip);

        return [$code, self::countryName($code, $name)];
    }

    /** Country name in the current language (intl), the GeoIP English name otherwise. */
    public static function countryName(?string $code, ?string $fallback = null): ?string
    {
        $locale = app()->getLocale();
        if ($locale === 'en' || ! $code || strlen($code) !== 2 || ! class_exists(\Locale::class)) {
            return $fallback;
        }
        $name = \Locale::getDisplayRegion('-' . strtoupper($code), $locale);

        return $name !== '' && strcasecmp($name, $code) !== 0 ? $name : $fallback;
    }

    /** Game color codes (^1 ... ^9) removed. */
    public static function stripColors(?string $text): string
    {
        return preg_replace('/\^[0-9]/', '', (string) $text);
    }

    /** The name to show for a player: the fixed name if set, without color codes. */
    public static function playerName(?string $name, ?string $fixed = null): string
    {
        $name = trim(self::stripColors(trim((string) $fixed) !== '' ? $fixed : $name));

        return $name !== '' ? $name : 'Unknown Soldier';
    }

    /** Points of a sparkline (SVG polyline and area) for a list of values, null with fewer than 2 values. */
    public static function sparkline(array $values, int $w = 600, int $h = 120): ?array
    {
        $values = array_values(array_map('floatval', $values));
        if (count($values) < 2) {
            return null;
        }
        $min = min($values);
        $max = max($values);
        $range = max(1, $max - $min);
        $n = count($values) - 1;
        $coords = [];
        foreach ($values as $i => $v) {
            $coords[] = round($i / $n * $w, 1) . ',' . round($h - 8 - ($v - $min) / $range * ($h - 16), 1);
        }

        return ['line' => implode(' ', $coords), 'area' => "0,$h " . implode(' ', $coords) . " $w,$h", 'w' => $w, 'h' => $h, 'min' => $min, 'max' => $max, 'first' => $values[0], 'last' => $values[$n]];
    }

    /** Roman numeral for medal levels. */
    public static function roman(int $n): string
    {
        return ['', 'I', 'II', 'III', 'IV', 'V'][$n] ?? (string) $n;
    }

    /** Human play time: 3d 4h, 5h 12m, 14m. */
    public static function duration(int $seconds): string
    {
        $d = intdiv($seconds, 86400);
        $h = intdiv($seconds % 86400, 3600);
        $m = intdiv($seconds % 3600, 60);

        return $d ? "{$d}d {$h}h" : ($h ? "{$h}h {$m}m" : "{$m}m");
    }

    /** Body region (head, torso_upper, arm_upper, ...) and side of a game body part name. */
    public static function bodyRegion(string $name): array
    {
        $n = strtolower($name);
        $side = str_contains($n, 'left') ? 'left' : (str_contains($n, 'right') ? 'right' : null);
        $region = match (true) {
            (bool) preg_match('/head|helmet/', $n) => 'head',
            str_contains($n, 'neck') => 'neck',
            (bool) preg_match('/torso_lower|groin|butt|pelvis|stomach|hip/', $n) => 'torso_lower',
            (bool) preg_match('/torso|vest|chest|body|spine/', $n) => 'torso_upper',
            str_contains($n, 'hand') => 'hand',
            str_contains($n, 'foot') => 'foot',
            str_contains($n, 'arm') => str_contains($n, 'lower') ? 'arm_lower' : 'arm_upper',
            str_contains($n, 'leg') => str_contains($n, 'lower') ? 'leg_lower' : 'leg_upper',
            default => null,
        };

        return [$region, $side];
    }
}
