<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Stats;
use App\Support\Xlr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Dashboard > Current server: home, options and player soldiers of the selected server. */
class ServerPageController extends Controller
{
    public function home(Xlr $xlr, Stats $stats)
    {
        $vars = rescue(fn () => $stats->serverVars(), null, false);
        $error = null;
        try {
            $totals = $stats->totals();
            $players = $xlr->b3()->table($xlr->table('playerstats'))->count();
            $hidden = $xlr->b3()->table($xlr->table('playerstats'))->where('hide', 1)->count();
            $online = count($stats->onlinePlayers());
        } catch (\Throwable $e) {
            $totals = [];
            $players = $hidden = $online = 0;
            $error = mb_substr($e->getMessage(), 0, 300);
        }

        return view('dashboard.server', [
            's' => $xlr->server(),
            'vars' => $vars ?? [],
            'totals' => $totals,
            'players' => $players,
            'hidden' => $hidden,
            'online' => $online,
            'error' => $error,
            'soldiers' => DB::table('user_soldiers')->where('server_id', $xlr->serverId())->count(),
            'group' => DB::table('server_groups')->where('id', $xlr->server()->server_group_id)->value('name'),
        ]);
    }

    public function options(Xlr $xlr)
    {
        return view('dashboard.server-options', [
            'globals' => DB::table('options')->whereIn('name', OptionController::OVERRIDABLE)->pluck('value', 'name'),
            'descriptions' => DB::table('options')->whereIn('name', OptionController::OVERRIDABLE)->pluck('description', 'name'),
            'overrides' => DB::table('server_options')->where('server_id', $xlr->serverId())->orderBy('name')->get()->keyBy('name'),
        ]);
    }

    public function soldiers(Request $request, Xlr $xlr)
    {
        $soldiers = DB::table('user_soldiers as us')
            ->leftJoin('users as u', 'u.id', '=', 'us.user_id')
            ->where('us.server_id', $xlr->serverId())
            ->orderByDesc('us.id')
            ->select('us.id', 'us.user_id', 'us.playerstats_id', 'u.username', 'u.email')
            ->paginate(30);
        $names = [];
        $ids = collect($soldiers->items())->pluck('playerstats_id')->all();
        if ($ids) {
            $names = rescue(fn () => $xlr->b3()->table($xlr->table('playerstats') . ' as s')
                ->join($xlr->table('clients') . ' as c', 'c.id', '=', 's.client_id')
                ->whereIn('s.id', $ids)->pluck('c.name', 's.id')->all(), [], false);
        }

        return view('dashboard.soldiers', ['soldiers' => $soldiers, 'names' => $names]);
    }

    public function storeSoldier(Request $request, Xlr $xlr)
    {
        $data = $request->validate([
            'user' => ['required', 'string', 'max:255'],
            'player' => ['required', 'integer', 'min:1'],
        ]);
        $user = User::where('username', $data['user'])->orWhere('email', $data['user'])->orWhere('id', ctype_digit($data['user']) ? (int) $data['user'] : 0)->first();
        if (! $user) {
            return back()->withInput()->withErrors(['user' => __('No user with that name, e-mail or id.')]);
        }
        if (! $xlr->b3()->table($xlr->table('playerstats'))->where('id', $data['player'])->exists()) {
            return back()->withInput()->withErrors(['player' => __('No player with id :id on this server.', ['id' => $data['player']])]);
        }
        DB::table('user_soldiers')->updateOrInsert(['user_id' => $user->id, 'server_id' => $xlr->serverId(), 'playerstats_id' => $data['player']]);

        return back()->with('status', __('Player soldier linked to :name.', ['name' => $user->username]));
    }

    public function destroySoldier(Xlr $xlr, int $id)
    {
        DB::table('user_soldiers')->where('id', $id)->where('server_id', $xlr->serverId())->delete();

        return back()->with('status', __('Player link removed.'));
    }
}
