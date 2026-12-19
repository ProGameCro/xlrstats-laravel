<?php

namespace App\Http\Controllers;

use App\Models\UserSoldier;
use App\Support\Xlr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** The logged in user's own account: profile, password and linked players ("My soldiers"). */
class AccountController extends Controller
{
    /** Profile fields kept in user_details (field => label). */
    public const FIELDS = [
        'clan_tag' => 'Clan tag',
        'public_email' => 'Public e-mail',
        'steam_account' => 'Steam',
        'origin_account' => 'Origin / EA',
        'twitter' => 'X / Twitter',
        'facebook' => 'Facebook',
    ];

    public function show(Request $request, Xlr $xlr)
    {
        $user = $request->user();
        $current = $xlr->server();

        // linked players, with their name, on every server
        $soldiers = [];
        foreach ($user->soldiers()->orderBy('server_id')->get() as $soldier) {
            $server = $xlr->servers()->firstWhere('id', $soldier->server_id);
            $player = null;
            if ($server) {
                $xlr->setServer($server);
                try {
                    $player = app(\App\Support\Stats::class)->player((int) $soldier->playerstats_id);
                } catch (\Throwable) {
                }
            }
            $soldiers[] = ['soldier' => $soldier, 'server' => $server, 'player' => $player];
        }

        // players on the current server that typed !xlrid with this account's token
        $xlr->setServer($current);
        $linked = $user->soldiers()->where('server_id', $current->id)->pluck('playerstats_id')->all();
        $candidates = [];
        try {
            $candidates = $xlr->b3()->table($xlr->table('playerstats') . ' as s')
                ->join($xlr->table('clients') . ' as c', 'c.id', '=', 's.client_id')
                ->where('s.id_token', $user->playerToken())
                ->whereNotIn('s.id', $linked ?: [0])
                ->limit(10)->get(['s.id', 's.skill', 's.kills', 'c.name', 's.fixed_name', 'c.ip'])->all();
        } catch (\Throwable) {
        }

        return view('account.show', [
            'user' => $user,
            'details' => $user->details(),
            'soldiers' => $soldiers,
            'candidates' => $candidates,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $rules = [];
        foreach (array_keys(self::FIELDS) as $field) {
            $rules[$field] = ['nullable', 'string', 'max:100'];
        }
        $rules['public_email'][] = 'email';
        $data = $request->validate($rules);
        $user = $request->user();

        foreach (array_keys(self::FIELDS) as $field) {
            $key = ['user_id' => $user->id, 'field' => 'User.' . $field];
            $value = trim((string) ($data[$field] ?? ''));
            if (DB::table('user_details')->where($key)->exists()) {
                DB::table('user_details')->where($key)->update(['value' => $value, 'modified' => now()]);
            } else {
                DB::table('user_details')->insert($key + ['value' => $value, 'position' => 1, 'input' => '', 'data_type' => '', 'label' => '', 'created' => now(), 'modified' => now()]);
            }
        }

        return back()->with('status', __('Profile saved.'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $user = $request->user();
        $user->password = Hash::make($request->input('password'));
        $user->save();

        return back()->with('status', __('Password changed.'));
    }

    /** Link a player that has this account's token set in game. */
    public function claim(Request $request, Xlr $xlr)
    {
        $id = (int) $request->input('playerstats_id');
        $user = $request->user();
        $player = $xlr->b3()->table($xlr->table('playerstats'))->where('id', $id)->first(['id', 'id_token']);

        if (! $player || ! $player->id_token || ! hash_equals($user->playerToken(), (string) $player->id_token)) {
            return back()->withErrors(['claim' => __('This player has not typed your token in game yet.')]);
        }
        UserSoldier::firstOrCreate(['user_id' => $user->id, 'server_id' => $xlr->serverId(), 'playerstats_id' => $id]);

        return back()->with('status', __('Player linked to your account.'));
    }

    public function unclaim(Request $request, UserSoldier $soldier)
    {
        abort_unless((int) $soldier->user_id === (int) $request->user()->id, 403);
        $soldier->delete();

        return back()->with('status', __('Player removed from your account.'));
    }
}
