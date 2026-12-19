<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 64);
        $users = User::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('username', 'like', '%' . addcslashes($q, '%_\\') . '%')->orWhere('email', 'like', '%' . addcslashes($q, '%_\\') . '%')))
            ->orderByDesc('id')->paginate(30)->withQueryString();

        return view('dashboard.users.index', ['users' => $users, 'q' => $q, 'groups' => DB::table('groups')->pluck('name', 'id')]);
    }

    public function create()
    {
        return view('dashboard.users.edit', ['u' => (new User())->forceFill(['group_id' => User::GROUP_USER, 'active' => 1, 'email_verified' => 1]), 'groups' => DB::table('groups')->orderBy('id')->pluck('name', 'id'), 'soldiers' => collect()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9_\-.]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', \Illuminate\Validation\Rules\Password::min(8)],
            'group_id' => ['required', 'integer', 'exists:groups,id'],
        ]);
        $slug = \Illuminate\Support\Str::slug($data['username']) ?: 'user';
        $base = $slug;
        for ($i = 2; User::where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }
        $user = new User();
        $user->forceFill([
            'username' => $data['username'],
            'slug' => $slug,
            'email' => mb_strtolower($data['email']),
            'password' => \Illuminate\Support\Facades\Hash::make($data['password']),
            'group_id' => $data['group_id'],
            'tos' => 1,
            'active' => (int) $request->boolean('active'),
            'email_verified' => (int) $request->boolean('email_verified'),
            'is_admin' => (int) $data['group_id'] === 1 ? 1 : 0,
            'role' => (int) $data['group_id'] === 1 ? 'admin' : 'registered',
        ])->save();
        if (DB::table('server_groups')->where('id', 1)->exists()) {
            DB::table('server_groups_users')->insert(['server_group_id' => 1, 'user_id' => $user->id]);
        }

        return redirect()->route('dashboard.users.index')->with('status', __('User :name added.', ['name' => $user->username]));
    }

    public function edit(User $user)
    {
        return view('dashboard.users.edit', ['u' => $user, 'groups' => DB::table('groups')->orderBy('id')->pluck('name', 'id'), 'soldiers' => $user->soldiers()->get()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'group_id' => ['required', 'integer', 'exists:groups,id'],
            'password' => ['nullable', 'string', \Illuminate\Validation\Rules\Password::min(8)],
        ]);
        if (filled($data['password'] ?? null)) {
            $data['password'] = \Illuminate\Support\Facades\Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        // nobody can lock themselves out of the dashboard
        if ($user->id === $request->user()->id) {
            $data['group_id'] = $user->group_id;
        }
        $user->forceFill($data + [
            'active' => $user->id === $request->user()->id ? 1 : (int) $request->boolean('active'),
            'email_verified' => (int) $request->boolean('email_verified'),
        ])->save();

        return redirect()->route('dashboard.users.index')->with('status', __('User :name saved.', ['name' => $user->username]));
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403, __('You cannot delete your own account.'));
        DB::transaction(function () use ($user) {
            DB::table('user_soldiers')->where('user_id', $user->id)->delete();
            DB::table('user_details')->where('user_id', $user->id)->delete();
            DB::table('server_groups_users')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return redirect()->route('dashboard.users.index')->with('status', __('User deleted.'));
    }

    public function unlinkSoldier(Request $request, User $user, int $soldier)
    {
        DB::table('user_soldiers')->where('id', $soldier)->where('user_id', $user->id)->delete();

        return back()->with('status', __('Player link removed.'));
    }
}
