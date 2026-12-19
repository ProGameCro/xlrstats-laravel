<?php

namespace App\Http\Controllers;

use App\Mail\LinkMail;
use App\Models\User;
use App\Support\AccessRules;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Login, registration, e-mail verification and password reset on the existing `users` table. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $this->turnstile('login', $request);

        $field = str_contains($data['login'], '@') ? 'email' : 'username';
        $user = User::where($field, $data['login'])->first();

        if (! $user || ! Hash::check($data['password'], (string) $user->password)) {
            throw ValidationException::withMessages(['login' => __('Wrong e-mail / username or password.')]);
        }
        if (! $user->active) {
            throw ValidationException::withMessages(['login' => __('This account is disabled.')]);
        }
        // staff is never locked out by the VPN check
        if (! $user->isStaff() && ($problem = AccessRules::ipProblem($request->ip(), 'login'))) {
            throw ValidationException::withMessages(['login' => $problem]);
        }
        if (! $user->email_verified) {
            $request->session()->put('unverified_user', $user->id);

            return back()->withInput($request->only('login'))->withErrors(['login' => __('Please confirm your e-mail address first.')])->with('can_resend', true);
        }

        Auth::login($user);
        $request->session()->regenerate();
        if (Hash::needsRehash((string) $user->password)) {
            $user->password = Hash::make($data['password']);
        }
        $user->last_login = now();
        $user->save();

        return redirect()->intended(route('account'))->with('status', __('Welcome back, :name!', ['name' => $user->username]));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('root');
    }

    public function showRegister()
    {
        abort_unless(config('xlrstats.registration', true), 404);

        return view('auth.register');
    }

    public function register(Request $request)
    {
        abort_unless(config('xlrstats.registration', true), 404);
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9_\-.]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'tos' => ['accepted'],
        ], ['username.regex' => __('Use only letters, numbers, dot, dash and underscore.')]);
        $this->turnstile('register', $request);
        if ($problem = AccessRules::emailProblem($data['email'])) {
            throw ValidationException::withMessages(['email' => $problem]);
        }
        if ($problem = AccessRules::ipProblem($request->ip(), 'register')) {
            throw ValidationException::withMessages(['email' => $problem]);
        }

        $user = DB::transaction(function () use ($data) {
            $user = new User();
            $user->forceFill([
                'username' => $data['username'],
                'slug' => $this->uniqueSlug($data['username']),
                'email' => mb_strtolower($data['email']),
                'password' => Hash::make($data['password']),
                'tos' => 1,
                'active' => 1,
                'email_verified' => 0,
                'is_admin' => 0,
                'group_id' => User::GROUP_USER,
                'role' => 'registered',
            ])->save();
            // like the old site: new accounts join the default server group
            if (DB::table('server_groups')->where('id', 1)->exists()) {
                DB::table('server_groups_users')->insert(['server_group_id' => 1, 'user_id' => $user->id]);
            }

            return $user;
        });

        $this->sendVerification($user);

        return redirect()->route('login')->with('status', __('Almost done: we sent a confirmation link to :email.', ['email' => $user->email]));
    }

    public function resendVerification(Request $request)
    {
        $id = (int) $request->session()->pull('unverified_user');
        $user = $id ? User::find($id) : null;
        if ($user && ! $user->email_verified) {
            $this->sendVerification($user);
        }

        return redirect()->route('login')->with('status', __('If the account exists, a new confirmation link is on its way.'));
    }

    public function verify(Request $request, User $user, string $hash)
    {
        abort_unless(hash_equals(sha1((string) $user->email), $hash), 403);
        if (! $user->email_verified) {
            $user->forceFill(['email_verified' => 1, 'email_token' => null, 'email_token_expires' => null])->save();
        }

        return redirect()->route('login')->with('status', __('E-mail confirmed, you can log in now.'));
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $this->turnstile('reset', $request);

        $user = User::where('email', $data['email'])->where('active', 1)->first();
        if ($user) {
            $url = URL::temporarySignedRoute('password.reset', now()->addHour(), ['user' => $user->id, 'h' => $this->passwordFingerprint($user)]);
            $this->send($user, new LinkMail(
                __('Reset your password'),
                __('Somebody (hopefully you) asked to reset the password of :name. The link works for one hour.', ['name' => $user->username]),
                __('Choose a new password'),
                $url,
                __('Did not ask for it? Then just ignore this mail.'),
            ));
        }

        // same answer whether the address exists or not
        return back()->with('status', __('If the address belongs to an account, a reset link is on its way.'));
    }

    public function showReset(Request $request, User $user)
    {
        $this->checkResetLink($request, $user);

        return view('auth.reset', ['user' => $user]);
    }

    public function reset(Request $request, User $user)
    {
        $this->checkResetLink($request, $user);
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(8)]]);
        $user->forceFill(['password' => Hash::make($data['password']), 'password_token' => null, 'email_verified' => 1])->save();

        return redirect()->route('login')->with('status', __('Password changed, you can log in now.'));
    }

    // ---- helpers -----------------------------------------------------------------------------

    /** The link stops working once the password was changed. */
    private function passwordFingerprint(User $user): string
    {
        return substr(hash_hmac('sha256', (string) $user->password, (string) config('app.key')), 0, 24);
    }

    private function checkResetLink(Request $request, User $user): void
    {
        abort_unless($request->hasValidSignature() && hash_equals($this->passwordFingerprint($user), (string) $request->query('h')), 403, __('This link is invalid or has expired.'));
    }

    private function sendVerification(User $user): void
    {
        $url = URL::temporarySignedRoute('verification.verify', now()->addDays(2), ['user' => $user->id, 'hash' => sha1((string) $user->email)]);
        $this->send($user, new LinkMail(
            __('Confirm your e-mail address'),
            __('Welcome :name! Confirm your e-mail address to finish the registration.', ['name' => $user->username]),
            __('Confirm e-mail'),
            $url,
        ));
    }

    private function send(User $user, LinkMail $mail): void
    {
        try {
            Mail::to($user->email, $user->username)->send($mail);
        } catch (\Throwable $e) {
            Log::error('Mail to user ' . $user->id . ' failed: ' . $e->getMessage());
        }
    }

    private function turnstile(string $form, Request $request): void
    {
        if (! Turnstile::passes($form, $request)) {
            throw ValidationException::withMessages(['turnstile' => __('Please confirm you are not a robot.')]);
        }
    }

    private function uniqueSlug(string $username): string
    {
        $base = Str::slug($username) ?: 'user';
        $slug = $base;
        for ($i = 2; DB::table('users')->where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
