<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Server groups (table `server_groups`); group 1 is the default and can not be deleted. */
class ServerGroupController extends Controller
{
    public function index()
    {
        return view('dashboard.groups', [
            'groups' => DB::table('server_groups')->orderBy('id')->get(),
            'counts' => DB::table('servers')->selectRaw('server_group_id, COUNT(*) n')->groupBy('server_group_id')->pluck('n', 'server_group_id'),
        ]);
    }

    public function store(Request $request)
    {
        DB::table('server_groups')->insert($this->validated($request) + ['active_group' => 0]);

        return back()->with('status', __('Server group added.'));
    }

    public function update(Request $request, int $id)
    {
        DB::table('server_groups')->where('id', $id)->update($this->validated($request));
        Cache::forget('xlr.servers');

        return back()->with('status', __('Server group saved.'));
    }

    public function destroy(int $id)
    {
        abort_if($id === 1, 403, __('The default group can not be deleted.'));
        DB::table('servers')->where('server_group_id', $id)->update(['server_group_id' => 1]);
        DB::table('server_groups_users')->where('server_group_id', $id)->delete();
        DB::table('server_groups')->where('id', $id)->delete();
        Cache::forget('xlr.servers');

        return back()->with('status', __('Server group deleted, its servers moved to the default group.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:16'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        return ['name' => $data['name'], 'description' => (string) ($data['description'] ?? '')];
    }
}
