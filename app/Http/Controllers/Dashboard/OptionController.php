<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Global options (table `options`) and per server overrides (table `server_options`). */
class OptionController extends Controller
{
    /** Options shown as on/off switches. */
    public const SWITCHES = ['hide_banned', 'show_banlist', 'show_bans_only', 'ban_disputable', 'showMIA', 'must_accept_cookies', 'show_donate_button'];

    /** Options a server may override. */
    public const OVERRIDABLE = ['min_connections', 'min_kills', 'max_days', 'hide_banned', 'show_banlist', 'showMIA', 'opponents_count', 'homelink', 'theme'];

    public function index()
    {
        return view('dashboard.options', [
            'options' => DB::table('options')->whereNotIn('group', \App\Support\Settings::GROUPS)->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $values = (array) $request->input('options', []);
        $locks = (array) $request->input('locked', []);
        foreach (DB::table('options')->whereNotIn('group', \App\Support\Settings::GROUPS)->get() as $option) {
            $locked = ! empty($locks[$option->name]) ? 1 : 0;
            $update = [];
            if ($locked !== (int) $option->locked) {
                $update['locked'] = $locked;
            }
            if (! $locked) {
                if (in_array($option->name, self::SWITCHES, true)) {
                    $value = $request->boolean("options.{$option->name}") ? '1' : '0';
                } elseif (array_key_exists($option->name, $values)) {
                    $value = mb_substr(trim((string) $values[$option->name]), 0, 2000);
                    if (str_starts_with($option->name, 'table_')) {
                        $value = preg_replace('/[^A-Za-z0-9_]/', '', $value);
                    }
                } else {
                    $value = (string) $option->value;
                }
                if ($value !== (string) $option->value) {
                    $update['value'] = $value;
                }
            }
            if ($update) {
                DB::table('options')->where('id', $option->id)->update($update);
            }
        }
        $this->forget();

        return back()->with('status', __('Options saved.'));
    }

    public function storeServerOption(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'in:' . implode(',', self::OVERRIDABLE)],
            'value' => ['nullable', 'string', 'max:2000'],
        ]);
        $serverId = app(\App\Support\Xlr::class)->serverId();
        if (trim((string) ($data['value'] ?? '')) === '') {
            // empty: the server uses the global value again
            DB::table('server_options')->where('server_id', $serverId)->where('name', $data['name'])->delete();
            $this->forget();

            return back()->with('status', __('Server option removed.'));
        }
        DB::table('server_options')->updateOrInsert(
            ['server_id' => $serverId, 'name' => $data['name']],
            ['value' => (string) ($data['value'] ?? '')],
        );
        $this->forget();

        return back()->with('status', __('Server option saved.'));
    }

    public function destroyServerOption(int $id)
    {
        DB::table('server_options')->where('id', $id)->where('server_id', app(\App\Support\Xlr::class)->serverId())->delete();
        $this->forget();

        return back()->with('status', __('Server option removed.'));
    }

    private function forget(): void
    {
        Cache::flush();
    }
}
