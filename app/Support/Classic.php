<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Markup helpers of the classic themes (the old XLRstats look, e.g. "Dark").
 * Same html as the old XlrFunctionsHelper, so the old theme CSS styles it.
 */
class Classic
{
    private const RANK_CODES = [
        'Private' => ['PVT', 1], 'Private First Class' => ['PFC', 1], 'Lance Corporal' => ['LCPL', 1], 'Corporal' => ['CPL', 2],
        'Sergeant' => ['SGT', 2], 'Staff Sergeant' => ['SSGT', 2], 'Gunnery Sergeant' => ['GYSGT', 3], 'Master Sergeant' => ['MSGT', 3],
        'Master Gunnery Sgt' => ['MGYSGT', 3], '2nd Lieutenant' => ['2LT', 4], '1st Lieutenant' => ['1LT', 4], 'Captain' => ['CPT', 4],
        'Major' => ['MAJ', 5], 'Lieutenant Colonel' => ['LTCOL', 5], 'Colonel' => ['COL', 5], 'Brigadier General' => ['BGEN', 6],
        'Major General' => ['MGEN', 6], 'Lieutenant General' => ['LTGEN', 6], 'General' => ['GEN', 6], 'Commander' => ['CMDR', 7],
    ];

    private static ?array $avatars = null;

    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /** Short rank code with a tier color and stars, e.g. "PFC★★". */
    public static function rankChip(int $kills): string
    {
        $nr = Xlr::rank($kills);
        $rank = config("xlrstats.ranks.$nr");
        if (! $rank) {
            return '';
        }
        $full = (string) $rank['name'];
        $file = (string) ($rank['image'] ?? '');
        $stars = str_starts_with($file, '2_stars/') ? 2 : (str_starts_with($file, '1_star/') ? 1 : 0);
        $base = trim(preg_replace('/\s*\d+$/', '', $full));
        if (isset(self::RANK_CODES[$base])) {
            [$code, $tier] = self::RANK_CODES[$base];
        } else {
            $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', implode('', array_map(fn ($w) => substr($w, 0, 1), preg_split('/\s+/', $base)))));
            $code = $code !== '' ? substr($code, 0, 5) : '?';
            $tier = min(7, 1 + intdiv($nr, 9));
        }

        return '<span class="rank-chip rank-tier-' . $tier . '" rel="tooltip" data-original-title="' . self::e(__($full)) . '">'
            . self::e($code) . ($stars ? '<i>' . str_repeat('&#9733;', $stars) . '</i>' : '') . '</span>';
    }

    public static function posChip(int $position): string
    {
        $class = $position >= 1 && $position <= 3 ? ' pos-' . $position : ' pos-chip-muted';

        return '<span class="pos-chip' . $class . '">' . $position . '</span>';
    }

    public static function flagChip(?string $ip): string
    {
        [$code, $name] = Xlr::flag($ip);
        $code = preg_match('/^[a-z0-9_\-]+$/i', (string) $code) ? strtolower($code) : 'unknown';

        return '<img src="' . asset('img/flags/' . $code . '.gif') . '" class="flag-chip" alt="' . self::e($name) . '" rel="tooltip" data-original-title="' . self::e($name) . '"/>';
    }

    /** Small round picture: Gravatar of the user that claimed the player, a silhouette otherwise. */
    public static function avatar($playerId): string
    {
        $email = self::avatars()[(string) $playerId] ?? null;
        $img = $email !== null
            ? '<img src="https://www.gravatar.com/avatar/' . md5(strtolower(trim($email))) . '?s=64&r=g&d=mm" alt="" loading="lazy" onerror="this.parentNode.removeChild(this)">'
            : '';

        return '<span class="player-ava player-ava-none"><i class="icon-user"></i>' . $img . '</span>';
    }

    /** Picture and name, linked to the profile. $p needs id, name, fixed_name. */
    public static function playerLink(object $p, int $truncate = 0, ?int $id = null): string
    {
        $name = Xlr::playerName($p->name ?? '', $p->fixed_name ?? null);
        $short = $truncate > 0 && mb_strlen($name) > $truncate ? mb_substr($name, 0, $truncate) . '...' : $name;
        $id ??= $p->id;
        $title = $short !== $name ? ' rel="tooltip" data-original-title="' . self::e($name) . '"' : '';

        return '<a href="' . route('players.show', ['player' => $id]) . '" class="player-link"' . $title . '>'
            . self::avatar($id) . '<span class="player-name">' . self::e($short) . '</span></a>';
    }

    /** playerstats id => email of the users that claimed a player on the current server. */
    private static function avatars(): array
    {
        if (self::$avatars === null) {
            try {
                self::$avatars = DB::table('user_soldiers as us')->join('users as u', 'u.id', '=', 'us.user_id')
                    ->where('us.server_id', app(Xlr::class)->serverId())->where('u.active', 1)
                    ->pluck('u.email', 'us.playerstats_id')->mapWithKeys(fn ($v, $k) => [(string) $k => (string) $v])->all();
            } catch (\Throwable) {
                self::$avatars = [];
            }
        }

        return self::$avatars;
    }

    /** Carousel images of the game ("default" if there is no folder for it). */
    public static function carousel(string $game): array
    {
        $dir = public_path('img/carousel/' . $game);
        if (! is_dir($dir) || preg_match('/[^a-z0-9_]/i', $game)) {
            $game = 'default';
            $dir = public_path('img/carousel/default');
        }
        $files = glob($dir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: [];
        sort($files);

        return array_map(fn ($f) => 'img/carousel/' . $game . '/' . basename($f), $files);
    }
}
