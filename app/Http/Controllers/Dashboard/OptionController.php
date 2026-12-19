<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Global options (table `options`) and per server overrides (table `server_options`). */
class OptionController extends Controller
{
    /** Options shown as on/off switches. */
    public const SWITCHES = ['hide_banned', 'show_banlist', 'show_bans_only', 'ban_disputable', 'showMIA', 'must_accept_cookies', 'show_donate_button'];

    /** Options a server may override. */
    public const OVERRIDABLE = ['min_connections', 'min_kills', 'max_days', 'hide_banned', 'show_banlist', 'showMIA', 'opponents_count', 'homelink'];

    public function index()
    {
        return view('dashboard.options', [
            'options' => DB::table('options')->orderBy('id')->get(),
            'servers' => Server::orderBy('id')->get(),
            'serverOptions' => DB::table('server_options')->orderBy('server_id')->orderBy('name')->get()->groupBy('server_id'),
        ]);
    }

    public function update(Request $request)
    {
        $values = (array) $request->input('options', []);
        foreach (DB::table('options')->where(fn ($q) => $q->whereNull('locked')->orWhere('locked', 0))->get() as $option) {
            if (in_array($option->name, self::SWITCHES, true)) {
                $value = $request->boolean("options.{$option->name}") ? '1' : '0';
            } elseif (array_key_exists($option->name, $values)) {
                $value = mb_substr(trim((string) $values[$option->name]), 0, 2000);
                if (str_starts_with($option->name, 'table_')) {
                    $value = preg_replace('/[^A-Za-z0-9_]/', '', $value);
                }
            } else {
                continue;
            }
            if ($value !== (string) $option->value) {
                DB::table('options')->where('id', $option->id)->update(['value' => $value]);
            }
        }
        $this->forget();

        return back()->with('status', __('Options saved.'));
    }

    public function storeServerOption(Request $request)
    {
        $data = $request->validate([
            'server_id' => ['required', 'integer', 'exists:servers,id'],
            'name' => ['required', 'in:' . implode(',', self::OVERRIDABLE)],
            'value' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::table('server_options')->updateOrInsert(
            ['server_id' => $data['server_id'], 'name' => $data['name']],
            ['value' => (string) ($data['value'] ?? '')],
        );
        $this->forget();

        return back()->with('status', __('Server option saved.'));
    }

    public function destroyServerOption(int $id)
    {
        DB::table('server_options')->where('id', $id)->delete();
        $this->forget();

        return back()->with('status', __('Server option removed.'));
    }

    private function forget(): void
    {
        Cache::flush();
    }
}
