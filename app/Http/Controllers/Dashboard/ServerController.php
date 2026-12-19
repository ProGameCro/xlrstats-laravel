<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServerController extends Controller
{
    public function index(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 64);
        $servers = Server::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('servername', 'like', '%' . addcslashes($q, '%_\\') . '%')->orWhere('id', (int) $q)))
            ->orderBy('id')->paginate(25)->withQueryString();

        return view('dashboard.servers.index', ['servers' => $servers, 'q' => $q, 'groups' => $this->groups()]);
    }

    public function create()
    {
        $server = (new Server())->forceFill(['active' => true, 'gamename' => 'cod4', 'dbhost' => 'localhost', 'server_group_id' => 1]);

        return view('dashboard.servers.form', ['s' => $server, 'groups' => $this->groups()]);
    }

    public function store(Request $request)
    {
        $server = new Server();
        $server->forceFill($this->validated($request, true) + ['time_add' => now()])->save();
        $this->forget();

        return redirect()->route('dashboard.servers.index')->with('status', __('Server added.'));
    }

    public function edit(Server $gameserver)
    {
        return view('dashboard.servers.form', ['s' => $gameserver, 'groups' => $this->groups()]);
    }

    public function update(Request $request, Server $gameserver)
    {
        $data = $this->validated($request, false);
        if (($data['dbpass'] ?? '') === '') {
            unset($data['dbpass']); // empty: keep the current password
        }
        $gameserver->forceFill($data)->save();
        $this->forget();

        return redirect()->route('dashboard.servers.index')->with('status', __('Server saved.'));
    }

    public function destroy(Server $gameserver)
    {
        DB::table('server_options')->where('server_id', $gameserver->id)->delete();
        DB::table('user_soldiers')->where('server_id', $gameserver->id)->delete();
        $gameserver->delete();
        $this->forget();

        return redirect()->route('dashboard.servers.index')->with('status', __('Server deleted.'));
    }

    /** Tries the B3 database of a server. */
    public function test(Server $gameserver)
    {
        [$host, $port] = array_pad(explode(':', (string) $gameserver->dbhost, 2), 2, 3306);
        try {
            $pdo = new \PDO("mysql:host=$host;port=" . ((int) $port ?: 3306) . ";dbname={$gameserver->dbname};charset=utf8mb4", $gameserver->dbuser, $gameserver->dbpass, [\PDO::ATTR_TIMEOUT => 5, \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $players = $pdo->query('SELECT COUNT(*) FROM xlr_playerstats')->fetchColumn();
        } catch (\Throwable $e) {
            return back()->withErrors(['test' => __('Connection to ":s" failed: :e', ['s' => $gameserver->displayName(), 'e' => mb_substr($e->getMessage(), 0, 200)])]);
        }

        return back()->with('status', __('Connection to ":s" works: :n players.', ['s' => $gameserver->displayName(), 'n' => number_format((int) $players)]));
    }

    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'servername' => ['required', 'string', 'max:100'],
            'servername_a' => ['nullable', 'string', 'max:255'],
            'slogan' => ['nullable', 'string', 'max:255'],
            'gamename' => ['required', Rule::in(array_keys(config('xlrstats.games')))],
            'dbhost' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9.\-]+(:\d{1,5})?$/'],
            'dbname' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'dbuser' => ['required', 'string', 'max:64'],
            'dbpass' => [$creating ? 'required' : 'nullable', 'string', 'max:255'],
            'server_group_id' => ['nullable', 'integer'],
            'statusurl' => ['nullable', 'string', 'max:255'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['active'] = $request->boolean('active');
        foreach (['servername_a', 'slogan', 'statusurl'] as $k) {
            $data[$k] = (string) ($data[$k] ?? '');
        }
        $data['server_group_id'] = (int) ($data['server_group_id'] ?? 1);

        return $data;
    }

    private function groups()
    {
        return DB::table('server_groups')->orderBy('id')->pluck('name', 'id');
    }

    private function forget(): void
    {
        Cache::forget('xlr.servers');
    }
}
