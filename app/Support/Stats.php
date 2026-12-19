<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

/**
 * All reads from the B3 / XLRstats tables of the current server.
 * Queries the home page needs are cached for a few minutes per server.
 */
class Stats
{
    /** Columns a leaderboard can be sorted on (request key => column). */
    public const SORTS = [
        'skill' => 's.skill', 'kills' => 's.kills', 'deaths' => 's.deaths', 'ratio' => 's.ratio',
        'assists' => 's.assists', 'rounds' => 's.rounds', 'winstreak' => 's.winstreak',
        'connections' => 'c.connections', 'name' => 'c.name', 'seen' => 'c.time_edit',
    ];

    private const PLAYER_COLUMNS = [
        's.id', 's.client_id', 's.kills', 's.deaths', 's.teamkills', 's.teamdeaths', 's.suicides', 's.ratio', 's.skill',
        's.assists', 's.assistskill', 's.curstreak', 's.winstreak', 's.losestreak', 's.rounds', 's.hide', 's.fixed_name',
        'c.name', 'c.ip', 'c.connections', 'c.group_bits', 'c.time_add', 'c.time_edit',
    ];

    public function __construct(private Xlr $xlr)
    {
    }

    private function cache(string $key, int $seconds, \Closure $callback)
    {
        return Cache::remember('xlr.' . $this->xlr->serverId() . '.' . $key, $seconds, $callback);
    }

    /** playerstats (s) joined with clients (c). */
    public function players(): Builder
    {
        return $this->xlr->b3()->table($this->xlr->table('playerstats') . ' as s')
            ->join($this->xlr->table('clients') . ' as c', 'c.id', '=', 's.client_id')
            ->select(self::PLAYER_COLUMNS);
    }

    /** Players that are ranked: not hidden, active recently, not banned, over the thresholds. */
    public function ranked(?int $leagueId = null, bool $activeOnly = true): Builder
    {
        $query = $this->players()->where('s.hide', 0);
        $league = $leagueId ? config("xlrstats.leagues.$leagueId") : null;
        $field = $league['field'] ?? 'League.skill';

        if ($league) {
            $column = ['League.skill' => 's.skill', 'Player.connections' => 'c.connections', 'Player.group_bits' => 'c.group_bits'][$field] ?? 's.skill';
            $query->whereBetween($column, [$league['min'], $league['max']]);
        }
        if ($field !== 'Player.connections') {
            $query->where('c.connections', '>', (int) $this->xlr->option('min_connections', 0))
                ->where('s.kills', '>', (int) $this->xlr->option('min_kills', 0));
        }
        $maxDays = (int) $this->xlr->option('max_days', 0);
        if ($activeOnly && $maxDays > 0) {
            $query->where('c.time_edit', '>=', time() - $maxDays * 86400);
        }
        if ((bool) $this->xlr->option('hide_banned', 1)) {
            $this->withoutBanned($query);
        }

        return $query;
    }

    private function withoutBanned(Builder $query): void
    {
        $penalties = $this->xlr->table('penalties');
        $query->whereNotIn('c.id', function (Builder $sub) use ($penalties) {
            $sub->from($penalties)->select('client_id')
                ->whereIn('type', ['Ban', 'TempBan'])
                ->where('inactive', 0)
                ->where(fn (Builder $q) => $q->where('time_expire', -1)->orWhere('time_expire', '>', time()));
        });
    }

    public function leaderboard(?int $leagueId, string $sort, string $direction, ?string $search, int $perPage = 25): LengthAwarePaginator
    {
        $query = $this->ranked($leagueId);
        if ($search !== null && $search !== '') {
            $query->where('c.name', 'like', '%' . addcslashes($search, '%_\\') . '%');
        }
        $column = self::SORTS[$sort] ?? 's.skill';

        return $query->orderBy($column, $direction === 'asc' ? 'asc' : 'desc')->orderBy('s.id')
            ->paginate($perPage)->withQueryString();
    }

    /** Number of ranked players per league, for the league cards. */
    public function leagueSizes(): array
    {
        return $this->cache('league_sizes', 300, function () {
            $sizes = [];
            foreach (array_keys(config('xlrstats.leagues')) as $id) {
                $sizes[$id] = $this->ranked($id)->count();
            }

            return $sizes;
        });
    }

    /** Top players of each league, for the home page. */
    public function leagueTops(int $limit = 5): array
    {
        return $this->cache("league_tops_$limit", 300, function () use ($limit) {
            $tops = [];
            foreach (array_keys(config('xlrstats.leagues')) as $id) {
                $tops[$id] = $this->ranked($id)->orderByDesc('s.skill')->limit($limit)->get()->all();
            }

            return $tops;
        });
    }

    /** Players that played last, also those under the ranking thresholds (not hidden). */
    public function recentPlayers(int $limit = 8): array
    {
        return $this->cache("recent_players_$limit", 120, fn () => $this->players()->where('s.hide', 0)
            ->orderByDesc('c.time_edit')->limit($limit)->get()->all());
    }

    /** Most kills per round (award of the classic home page). */
    public function mostEfficient(): ?object
    {
        return $this->cache('most_efficient', 300, fn () => $this->ranked()->where('s.rounds', '>', 0)
            ->selectRaw('s.kills / s.rounds as efficiency')->orderByDesc('efficiency')->first());
    }

    public function topPlayers(int $limit = 10): array
    {
        return $this->cache("top_players_$limit", 300, fn () => $this->ranked()->orderByDesc('s.skill')->limit($limit)->get()->all());
    }

    public function lastSeen(int $limit = 10): array
    {
        return $this->cache("last_seen_$limit", 120, fn () => $this->ranked(null, false)->orderByDesc('c.time_edit')->limit($limit)->get()->all());
    }

    /** Ranked players that have not played for max_days: missing in action. */
    public function missingInAction(int $limit = 10): array
    {
        $maxDays = (int) $this->xlr->option('max_days', 0);
        if ($maxDays <= 0) {
            return [];
        }

        return $this->cache("mia_$limit", 300, fn () => $this->ranked(null, false)
            ->where('c.time_edit', '<', time() - $maxDays * 86400)
            ->orderByDesc('s.skill')->limit($limit)->get()->all());
    }

    public function totals(): array
    {
        return $this->cache('totals', 300, function () {
            $b3 = $this->xlr->b3();
            $sum = $b3->table($this->xlr->table('playerstats'))
                ->selectRaw('COUNT(*) players, COALESCE(SUM(kills),0) kills, COALESCE(SUM(deaths),0) deaths, COALESCE(SUM(teamkills),0) teamkills, COALESCE(SUM(suicides),0) suicides, COALESCE(SUM(assists),0) assists')
                ->first();
            $rounds = $b3->table($this->xlr->table('mapstats'))->sum('rounds');

            return [
                'players' => (int) $sum->players,
                'ranked' => $this->ranked()->count(),
                'kills' => (int) $sum->kills,
                'deaths' => (int) $sum->deaths,
                'teamkills' => (int) $sum->teamkills,
                'suicides' => (int) $sum->suicides,
                'assists' => (int) $sum->assists,
                'rounds' => (int) $rounds,
                'clients' => (int) $b3->table($this->xlr->table('clients'))->count(),
                'maps' => (int) $b3->table($this->xlr->table('mapstats'))->count(),
            ];
        });
    }

    // ---- server status ----------------------------------------------------------------------

    /** current_svars as name => value (written by B3 status plugin), null when unavailable. */
    public function serverVars(): ?array
    {
        return $this->cache('svars', 30, function () {
            try {
                $vars = $this->xlr->b3()->table($this->xlr->table('current_svars'))->pluck('value', 'name')->all();
            } catch (\Throwable) {
                return null;
            }

            return $vars ?: null;
        });
    }

    /** Players currently on the server (current_clients), joined with their stats. */
    public function onlinePlayers(): array
    {
        return $this->cache('online', 30, function () {
            try {
                $rows = $this->xlr->b3()->table($this->xlr->table('current_clients') . ' as o')
                    ->leftJoin($this->xlr->table('playerstats') . ' as s', 's.client_id', '=', 'o.DBID')
                    ->select('o.*', 's.id as stats_id', 's.skill', 's.kills', 's.deaths', 's.ratio', 's.hide')
                    ->orderByDesc('o.Score')->get()->all();
            } catch (\Throwable) {
                return [];
            }

            return array_map(fn ($r) => (array) $r, $rows);
        });
    }

    // ---- player -----------------------------------------------------------------------------

    public function player(int $id): ?object
    {
        return $this->players()->where('s.id', $id)->first();
    }

    /** Position in the skill league the player belongs to, null when not ranked there. */
    public function leaguePosition(object $player, ?int $leagueId): ?int
    {
        if (! $leagueId || ! $this->ranked($leagueId)->where('s.id', $player->id)->exists()) {
            return null;
        }

        return $this->ranked($leagueId)->where('s.skill', '>', $player->skill)->count() + 1;
    }

    public function playerWeapons(int $playerId, int $limit = 100): array
    {
        return $this->xlr->b3()->table($this->xlr->table('weaponusage') . ' as u')
            ->join($this->xlr->table('weaponstats') . ' as w', 'w.id', '=', 'u.weapon_id')
            ->where('u.player_id', $playerId)
            ->select('w.id', 'w.name', 'u.kills', 'u.deaths', 'u.teamkills', 'u.suicides')
            ->orderByDesc('u.kills')->limit($limit)->get()->all();
    }

    public function playerMaps(int $playerId, int $limit = 100): array
    {
        return $this->xlr->b3()->table($this->xlr->table('playermaps') . ' as pm')
            ->join($this->xlr->table('mapstats') . ' as m', 'm.id', '=', 'pm.map_id')
            ->where('pm.player_id', $playerId)
            ->select('m.id', 'm.name', 'pm.kills', 'pm.deaths', 'pm.teamkills', 'pm.suicides', 'pm.rounds')
            ->orderByDesc('pm.kills')->limit($limit)->get()->all();
    }

    /**
     * Opponents of a player, merged from both directions of xlr_opponents:
     * kills = how often the player killed them, deaths = how often they killed the player.
     */
    public function opponents(int $playerId, int $limit = 15): array
    {
        $b3 = $this->xlr->b3();
        $table = $this->xlr->table('opponents');
        $rows = $b3->table($table)->where('killer_id', $playerId)->select('target_id as other', 'kills', 'retals as deaths')
            ->unionAll($b3->table($table)->where('target_id', $playerId)->select('killer_id as other', 'retals as kills', 'kills as deaths'))
            ->get();

        $merged = [];
        foreach ($rows as $row) {
            $merged[$row->other] ??= ['kills' => 0, 'deaths' => 0];
            $merged[$row->other]['kills'] += (int) $row->kills;
            $merged[$row->other]['deaths'] += (int) $row->deaths;
        }
        unset($merged[$playerId]);
        if (! $merged) {
            return [];
        }
        uasort($merged, fn ($a, $b) => ($b['kills'] + $b['deaths']) <=> ($a['kills'] + $a['deaths']));
        $merged = array_slice($merged, 0, $limit, true);

        $names = $this->players()->whereIn('s.id', array_keys($merged))->get()->keyBy('id');
        $result = [];
        foreach ($merged as $id => $counts) {
            if ($p = $names->get($id)) {
                $result[] = (object) ($counts + ['id' => $id, 'name' => $p->name, 'fixed_name' => $p->fixed_name, 'ip' => $p->ip, 'skill' => $p->skill]);
            }
        }

        return $result;
    }

    /** Weekly skill history of a player (oldest first). */
    public function playerHistory(int $clientId, int $weeks = 26): array
    {
        try {
            return $this->xlr->b3()->table($this->xlr->table('history_weekly'))
                ->where('client_id', $clientId)
                ->orderByDesc('year')->orderByDesc('week')->limit($weeks)
                ->get(['year', 'week', 'skill', 'kills', 'deaths'])->reverse()->values()->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public function playerPenalties(int $clientId): array
    {
        return $this->xlr->b3()->table($this->xlr->table('penalties'))
            ->where('client_id', $clientId)->whereIn('type', ['Ban', 'TempBan', 'Kick', 'Warning'])
            ->orderByDesc('time_add')->limit(20)->get(['type', 'duration', 'inactive', 'reason', 'time_add', 'time_expire'])->all();
    }

    public function search(string $term, int $limit = 30): array
    {
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return [];
        }

        return $this->players()->where('s.hide', 0)
            ->where(fn (Builder $q) => $q->where('c.name', 'like', '%' . addcslashes($term, '%_\\') . '%')
                ->orWhere('s.fixed_name', 'like', '%' . addcslashes($term, '%_\\') . '%'))
            ->orderByDesc('s.skill')->limit($limit)->get()->all();
    }

    // ---- weapons and maps -------------------------------------------------------------------

    public function weapons(): array
    {
        return $this->cache('weapons', 300, fn () => $this->xlr->b3()->table($this->xlr->table('weaponstats'))
            ->orderByDesc('kills')->get()->all());
    }

    public function maps(): array
    {
        return $this->cache('maps', 300, fn () => $this->xlr->b3()->table($this->xlr->table('mapstats'))
            ->orderByDesc('rounds')->orderByDesc('kills')->get()->all());
    }

    public function weapon(int $id): ?object
    {
        return $this->xlr->b3()->table($this->xlr->table('weaponstats'))->where('id', $id)->first();
    }

    public function map(int $id): ?object
    {
        return $this->xlr->b3()->table($this->xlr->table('mapstats'))->where('id', $id)->first();
    }

    /** Best players with a weapon. */
    public function weaponPlayers(int $weaponId, int $limit = 25): array
    {
        return $this->ranked(null, false)
            ->join($this->xlr->table('weaponusage') . ' as u', 'u.player_id', '=', 's.id')
            ->where('u.weapon_id', $weaponId)
            ->addSelect(['u.kills as w_kills', 'u.deaths as w_deaths', 'u.teamkills as w_teamkills', 'u.suicides as w_suicides'])
            ->orderByDesc('u.kills')->limit($limit)->get()->all();
    }

    /** Best players on a map. */
    public function mapPlayers(int $mapId, int $limit = 25): array
    {
        return $this->ranked(null, false)
            ->join($this->xlr->table('playermaps') . ' as pm', 'pm.player_id', '=', 's.id')
            ->where('pm.map_id', $mapId)
            ->addSelect(['pm.kills as m_kills', 'pm.deaths as m_deaths', 'pm.rounds as m_rounds', 'pm.suicides as m_suicides'])
            ->orderByDesc('pm.kills')->limit($limit)->get()->all();
    }

    /** Penalties list (banlist): only active bans, or all penalty types when show_bans_only is off. */
    public function penalties(int $perPage = 30): LengthAwarePaginator
    {
        $bansOnly = (bool) $this->xlr->option('show_bans_only', 0);
        $query = $this->xlr->b3()->table($this->xlr->table('penalties') . ' as p')
            ->join($this->xlr->table('clients') . ' as c', 'c.id', '=', 'p.client_id')
            ->leftJoin($this->xlr->table('playerstats') . ' as s', 's.client_id', '=', 'p.client_id')
            ->where('p.inactive', 0)
            ->select('p.id as penalty_id', 'p.type', 'p.reason', 'p.time_add', 'p.time_expire', 'p.duration', 'c.name', 'c.ip', 's.id', 's.fixed_name', 's.hide');
        if ($bansOnly) {
            $query->whereIn('p.type', ['Ban', 'TempBan'])
                ->where(fn (Builder $q) => $q->where('p.time_expire', -1)->orWhere('p.time_expire', '>', time()));
        } else {
            $query->whereIn('p.type', ['Ban', 'TempBan', 'Kick', 'Warning']);
        }

        return $query->orderByDesc('p.time_add')->paginate($perPage)->withQueryString();
    }

    /** The account a player is linked to on the current server, with its public profile details. */
    public function owner(int $playerId): ?array
    {
        $row = \Illuminate\Support\Facades\DB::table('user_soldiers as us')->join('users as u', 'u.id', '=', 'us.user_id')
            ->where('us.server_id', $this->xlr->serverId())->where('us.playerstats_id', $playerId)->where('u.active', 1)
            ->first(['u.id', 'u.username', 'u.email']);
        if (! $row) {
            return null;
        }
        $details = \Illuminate\Support\Facades\DB::table('user_details')->where('user_id', $row->id)
            ->whereIn('field', ['User.clan_tag', 'User.steam_account', 'User.twitter'])->pluck('value', 'field');

        return ['username' => $row->username, 'avatar' => 'https://www.gravatar.com/avatar/' . md5(strtolower(trim((string) $row->email))) . '?s=160&d=404', 'clan_tag' => (string) ($details['User.clan_tag'] ?? ''), 'steam' => (string) ($details['User.steam_account'] ?? ''), 'twitter' => (string) ($details['User.twitter'] ?? '')];
    }

    // ---- medals and hall of fame ------------------------------------------------------------

    /** Ids of the weapons (weaponstats) whose key matches a pattern of config('xlrstats.medals'). */
    public function weaponIds(string $pattern): array
    {
        return $this->cache('weapon_ids_' . md5($pattern), 3600, fn () => $this->xlr->b3()->table($this->xlr->table('weaponstats'))
            ->get(['id', 'name'])->filter(fn ($w) => @preg_match($pattern, (string) $w->name))->pluck('id')->map(fn ($id) => (int) $id)->values()->all());
    }

    /** Ids of the body parts that are the head. */
    private function headIds(): array
    {
        return $this->cache('head_ids', 3600, function () {
            try {
                return $this->xlr->b3()->table($this->xlr->table('bodyparts'))->get(['id', 'name'])
                    ->filter(fn ($b) => preg_match('/^(head|helmet)/i', (string) $b->name))->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /** Medals of a player: value, level 0..5, next level and progress. */
    public function playerMedals(object $p): array
    {
        $usage = $this->xlr->b3()->table($this->xlr->table('weaponusage'))->where('player_id', $p->id)->pluck('kills', 'weapon_id');
        $headshots = 0;
        if ($ids = $this->headIds()) {
            $headshots = (int) $this->xlr->b3()->table($this->xlr->table('playerbody'))->where('player_id', $p->id)->whereIn('bodypart_id', $ids)->sum('kills');
        }
        $stats = ['kills' => (int) $p->kills, 'winstreak' => (int) $p->winstreak, 'rounds' => (int) $p->rounds, 'headshots' => $headshots];

        $medals = [];
        foreach (config('xlrstats.medals') as $key => $medal) {
            if (isset($medal['weapons'])) {
                $ids = $this->weaponIds($medal['weapons']);
                if (! $ids) {
                    continue; // the game has no such weapons
                }
                $value = (int) collect($ids)->sum(fn ($id) => (int) ($usage[$id] ?? 0));
            } else {
                $value = $stats[$medal['stat']] ?? 0;
            }
            $level = 0;
            foreach ($medal['levels'] as $i => $needed) {
                if ($value >= $needed) {
                    $level = $i + 1;
                }
            }
            $next = $medal['levels'][$level] ?? null;
            $from = $level > 0 ? $medal['levels'][$level - 1] : 0;
            $medals[$key] = $medal + [
                'key' => $key,
                'value' => $value,
                'level' => $level,
                'next' => $next,
                'percent' => $next ? (int) floor(max(0, $value - $from) / max(1, $next - $from) * 100) : 100,
            ];
        }
        uasort($medals, fn ($a, $b) => [$b['level'], $b['percent']] <=> [$a['level'], $a['percent']]);

        return $medals;
    }

    /** Best (and worst) ranked player of every category. */
    public function hallOfFame(): array
    {
        return $this->cache('hall_of_fame', 3600, function () {
            $best = function (string $column, string $dir = 'desc') {
                $row = $this->ranked()->orderBy($column, $dir)->first();

                return $row ? ['player' => $row, 'value' => $row->{str_replace(['s.', 'c.'], '', $column)}] : null;
            };
            $byWeapons = function (string $pattern, string $field) {
                $ids = $this->weaponIds($pattern);
                if (! $ids) {
                    return null;
                }
                $row = $this->ranked()
                    ->join($this->xlr->table('weaponusage') . ' as u', 'u.player_id', '=', 's.id')
                    ->whereIn('u.weapon_id', $ids)
                    ->selectRaw("SUM(u.$field) as medal_value")
                    ->groupBy(self::PLAYER_COLUMNS)
                    ->orderByDesc('medal_value')->first();

                return $row && $row->medal_value > 0 ? ['player' => $row, 'value' => (int) $row->medal_value] : null;
            };

            $fame = [
                'skill' => ['name' => 'Top Gun', 'description' => 'Highest skill', 'image' => 'xlr_pro_default'] + ($best('s.skill') ?? []),
                'kills' => ['name' => 'Soldier', 'description' => 'Most kills', 'image' => 'xlr_pro_default'] + ($best('s.kills') ?? []),
                'ratio' => ['name' => 'Survivor', 'description' => 'Best kill / death ratio', 'image' => 'xlr_pro_actions', 'decimals' => 2] + ($best('s.ratio') ?? []),
                'winstreak' => ['name' => 'Unstoppable', 'description' => 'Longest kill streak', 'image' => 'xlr_pro_killstreak'] + ($best('s.winstreak') ?? []),
                'rounds' => ['name' => 'Veteran', 'description' => 'Most rounds played', 'image' => 'xlr_pro_rounds'] + ($best('s.rounds') ?? []),
                'assists' => ['name' => 'Team Player', 'description' => 'Most assists', 'image' => 'xlr_pro_bash'] + ($best('s.assists') ?? []),
            ];
            if ($ids = $this->headIds()) {
                $row = $this->ranked()->join($this->xlr->table('playerbody') . ' as pb', 'pb.player_id', '=', 's.id')
                    ->whereIn('pb.bodypart_id', $ids)->selectRaw('SUM(pb.kills) as medal_value')
                    ->groupBy(self::PLAYER_COLUMNS)->orderByDesc('medal_value')->first();
                if ($row && $row->medal_value > 0) {
                    $fame['headshots'] = ['name' => 'Headhunter', 'description' => 'Most headshots', 'image' => 'xlr_pro_headshots', 'player' => $row, 'value' => (int) $row->medal_value];
                }
            }
            foreach (config('xlrstats.medals') as $key => $medal) {
                if (isset($medal['weapons']) && ($r = $byWeapons($medal['weapons'], 'kills'))) {
                    $fame['w_' . $key] = ['name' => $medal['name'], 'description' => $medal['description'], 'image' => $medal['image']] + $r;
                }
            }

            $shame = [];
            foreach (config('xlrstats.shame') as $key => $medal) {
                $r = isset($medal['weapons'])
                    ? $byWeapons($medal['weapons'], 'deaths')
                    : ($medal['stat'] === 'losestreak' ? $best('s.losestreak', 'asc') : $best('s.' . $medal['stat']));
                if ($r && $r['value']) {
                    $shame[$key] = ['name' => $medal['name'], 'description' => $medal['description'], 'image' => $medal['image']] + $r;
                }
            }

            return ['fame' => array_filter($fame, fn ($a) => isset($a['player'])), 'shame' => $shame];
        });
    }

    // ---- player extras ----------------------------------------------------------------------

    /** Kills and deaths per body part. */
    public function hitZones(int $playerId): array
    {
        try {
            return $this->xlr->b3()->table($this->xlr->table('playerbody') . ' as pb')
                ->join($this->xlr->table('bodyparts') . ' as b', 'b.id', '=', 'pb.bodypart_id')
                ->where('pb.player_id', $playerId)
                ->orderByDesc('pb.kills')->get(['b.name', 'pb.kills', 'pb.deaths'])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Play time from xlr_ctime: total, sessions, a weekday x hour heat map (minutes), the last sessions.
     * Only the last :days days count for the heat map.
     */
    public function activity(int $clientId, int $days = 180): ?array
    {
        $guid = $this->xlr->b3()->table($this->xlr->table('clients'))->where('id', $clientId)->value('guid');
        if (! $guid) {
            return null;
        }
        try {
            $rows = $this->xlr->b3()->table($this->xlr->table('ctime'))
                ->where('guid', $guid)->where('gone', '>', 0)
                ->orderBy('came')->get(['came', 'gone']);
        } catch (\Throwable) {
            return null;
        }
        if ($rows->isEmpty()) {
            return null;
        }
        $tz = new \DateTimeZone(config('app.timezone'));
        $since = time() - $days * 86400;
        $heat = array_fill(0, 7, array_fill(0, 24, 0));
        $total = 0;
        $perDay = [];
        foreach ($rows as $row) {
            $came = (int) $row->came;
            $gone = min((int) $row->gone, $came + 12 * 3600); // ignore broken sessions longer than 12 hours
            if ($gone <= $came) {
                continue;
            }
            $total += $gone - $came;
            if ($gone < $since) {
                continue;
            }
            // spread the session over the hours it covers
            for ($t = max($came, $since); $t < $gone; $t = $next) {
                $d = (new \DateTimeImmutable('@' . $t))->setTimezone($tz);
                $next = min($gone, $d->setTime((int) $d->format('G'), 0)->getTimestamp() + 3600);
                $heat[(int) $d->format('N') - 1][(int) $d->format('G')] += ($next - $t) / 60;
                $perDay[$d->format('Y-m-d')] = ($perDay[$d->format('Y-m-d')] ?? 0) + ($next - $t);
            }
        }

        return [
            'total' => $total,
            'sessions' => $rows->count(),
            'average' => (int) round($total / max(1, $rows->count())),
            'heat' => $heat,
            'max' => max(1, max(array_map('max', $heat))),
            'days' => count($perDay),
            'last' => $rows->sortByDesc('came')->take(8)->values()->all(),
        ];
    }

    /** Other names a player used. */
    public function aliases(int $clientId, int $limit = 20): array
    {
        try {
            return $this->xlr->b3()->table($this->xlr->table('aliases'))->where('client_id', $clientId)
                ->orderByDesc('num_used')->limit($limit)->get(['alias', 'num_used', 'time_add', 'time_edit'])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /** IP addresses a player used (dashboard only). */
    public function ipAliases(int $clientId, int $limit = 50): array
    {
        try {
            return $this->xlr->b3()->table($this->xlr->table('ipaliases'))->where('client_id', $clientId)
                ->orderByDesc('time_edit')->limit($limit)->get(['ip', 'num_used', 'time_add', 'time_edit'])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Other clients seen on the same IP addresses (dashboard only): the usual way to spot
     * second accounts and ban evaders.
     */
    public function sharedIpClients(int $clientId, array $ips): array
    {
        $ips = array_values(array_unique(array_filter($ips)));
        if ($ips === []) {
            return [];
        }
        $b3 = $this->xlr->b3();
        try {
            $viaAlias = $b3->table($this->xlr->table('ipaliases'))->whereIn('ip', $ips)
                ->where('client_id', '!=', $clientId)->pluck('client_id')->all();
        } catch (\Throwable) {
            $viaAlias = [];
        }
        $viaClient = $b3->table($this->xlr->table('clients'))->whereIn('ip', $ips)
            ->where('id', '!=', $clientId)->pluck('id')->all();
        $ids = array_values(array_unique(array_merge($viaAlias, $viaClient)));
        if ($ids === []) {
            return [];
        }

        return $b3->table($this->xlr->table('clients') . ' as c')
            ->leftJoin($this->xlr->table('playerstats') . ' as s', 's.client_id', '=', 'c.id')
            ->whereIn('c.id', array_slice($ids, 0, 100))
            ->orderByDesc('c.time_edit')
            ->get(['c.id as client_id', 'c.name', 'c.ip', 'c.time_edit', 's.id', 's.skill'])->all();
    }

    /** Every penalty of a client, including notices and expired ones (dashboard only). */
    public function allPenalties(int $clientId, int $limit = 100): array
    {
        return $this->xlr->b3()->table($this->xlr->table('penalties') . ' as p')
            ->leftJoin($this->xlr->table('clients') . ' as a', 'a.id', '=', 'p.admin_id')
            ->where('p.client_id', $clientId)->orderByDesc('p.time_add')->limit($limit)
            ->get(['p.type', 'p.duration', 'p.inactive', 'p.reason', 'p.time_add', 'p.time_expire', 'a.name as admin'])->all();
    }

    /** Monthly skill history of a player (oldest first). */
    public function playerHistoryMonthly(int $clientId, int $months = 24): array
    {
        try {
            return $this->xlr->b3()->table($this->xlr->table('history_monthly'))
                ->where('client_id', $clientId)
                ->orderByDesc('year')->orderByDesc('month')->limit($months)
                ->get(['year', 'month', 'skill', 'kills', 'deaths'])->reverse()->values()->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Best players since the last weekly / monthly snapshot of the history plugin:
     * kills and skill gained since then.
     */
    public function periodLeaders(string $period, int $limit = 10): ?array
    {
        $table = $this->xlr->table($period === 'month' ? 'history_monthly' : 'history_weekly');

        return $this->cache("period_{$period}_{$limit}", 600, function () use ($table, $period, $limit) {
            try {
                $b3 = $this->xlr->b3();
                $last = $b3->table($table)->orderByDesc('year')->orderByDesc($period === 'month' ? 'month' : 'week')->first(['year', 'month', 'week', 'day']);
                if (! $last) {
                    return null;
                }
                $rows = $this->ranked(null, false)
                    ->join($table . ' as h', 'h.client_id', '=', 's.client_id')
                    ->where('h.year', $last->year)
                    ->where($period === 'month' ? 'h.month' : 'h.week', $period === 'month' ? $last->month : $last->week)
                    ->whereRaw('s.kills > h.kills')
                    ->addSelect($b3->raw('s.kills - h.kills as gain_kills'), $b3->raw('s.skill - h.skill as gain_skill'), $b3->raw('s.deaths - h.deaths as gain_deaths'))
                    ->orderByDesc('gain_kills')->limit($limit)->get()->all();

                return ['since' => sprintf('%04d-%02d-%02d', $last->year, $last->month, max(1, (int) $last->day)), 'players' => $rows];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /** Ranked players per country (GeoIP), most first. */
    public function countries(): array
    {
        return $this->cache('countries', 3600, function () {
            $counts = [];
            $names = [];
            $this->ranked(null, false)->select('c.ip', 's.skill')->orderBy('s.id')->chunk(2000, function ($rows) use (&$counts, &$names) {
                foreach ($rows as $row) {
                    [$cc, $name] = Xlr::flag($row->ip);
                    $counts[$cc] = ($counts[$cc] ?? 0) + 1;
                    $names[$cc] = $name;
                }
            });
            arsort($counts);
            $result = [];
            foreach ($counts as $cc => $n) {
                $result[] = ['code' => $cc, 'name' => $names[$cc], 'players' => $n];
            }

            return $result;
        });
    }
}
