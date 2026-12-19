<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\Stats;
use App\Support\Xlr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Moderation of players on a server: hide from the stats, fixed display name. */
class PlayerController extends Controller
{
    public function index(Request $request, Xlr $xlr, Stats $stats)
    {
        $server = $this->server($request, $xlr);
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 32);
        $query = $stats->players()->addSelect('s.hide');
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            ctype_digit($q)
                ? $query->where('s.id', (int) $q)
                : $query->where(fn ($w) => $w->where('c.name', 'like', $like)->orWhere('s.fixed_name', 'like', $like));
        } elseif ($request->query('hidden')) {
            $query->where('s.hide', 1);
        }

        return view('dashboard.players', [
            'current' => $server,
            'servers' => $xlr->servers(),
            'players' => $query->orderByDesc('s.skill')->paginate(30)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function update(Request $request, Xlr $xlr, int $player)
    {
        $this->server($request, $xlr);
        $data = $request->validate(['fixed_name' => ['nullable', 'string', 'max:64'], 'hide' => ['nullable', 'boolean']]);
        $xlr->b3()->table($xlr->table('playerstats'))->where('id', $player)->update([
            'fixed_name' => trim((string) ($data['fixed_name'] ?? '')),
            'hide' => $request->boolean('hide') ? 1 : 0,
        ]);
        Cache::flush();

        return back()->with('status', __('Player saved.'));
    }

    private function server(Request $request, Xlr $xlr)
    {
        $id = (int) $request->input('server', $xlr->serverId());
        $server = $xlr->servers()->firstWhere('id', $id);
        abort_if($server === null, 404);
        $xlr->setServer($server);

        return $server;
    }
}
