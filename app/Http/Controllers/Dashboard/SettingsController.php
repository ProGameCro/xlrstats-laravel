<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Mail\LinkMail;
use App\Support\AccessRules;
use App\Support\Settings;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/** Dashboard > Settings: Mail, Anti-bot and Maintenance. */
class SettingsController extends Controller
{
    public function themes(\App\Support\Xlr $xlr)
    {
        $global = (string) (\Illuminate\Support\Facades\DB::table('options')->where('name', 'theme')->value('value') ?? 'Command');

        $logoText = (string) (\Illuminate\Support\Facades\DB::table('options')->where('name', 'logo_text')->value('value') ?? '');

        return view('dashboard.themes', ['global' => $global, 'logoText' => $logoText]);
    }

    public function saveTheme(Request $request)
    {
        if ($request->has('logo_text')) {
            $data = $request->validate(['logo_text' => ['nullable', 'string', 'max:40']]);
            \Illuminate\Support\Facades\DB::table('options')->updateOrInsert(['name' => 'logo_text'], ['group' => 'website', 'value' => trim((string) $data['logo_text']), 'locked' => 0,
                'description' => 'Text logo of the Dark theme, the part from the first "|" on is shown in the accent color (empty: logo image)']);
            Cache::flush();

            return back()->with('status', __('Logo saved.'));
        }
        $data = $request->validate(['theme' => ['required', 'in:' . implode(',', array_keys(\App\Support\Xlr::THEMES))]]);
        // one theme for the whole site: per server themes are removed
        \Illuminate\Support\Facades\DB::table('options')->updateOrInsert(['name' => 'theme'], ['group' => 'website', 'value' => $data['theme'], 'locked' => 0,
            'description' => '<b>[Command]</b> Site theme: Command, Dark, DefaultDark, 10Tr, Default or Minimal']);
        \Illuminate\Support\Facades\DB::table('server_options')->where('name', 'theme')->delete();
        Cache::flush();

        return back()->with('status', __('Theme saved.'));
    }

    public function mail()
    {
        return view('dashboard.mail', [
            'provider' => Settings::get('mail.provider', ''),
            'env' => config('mail.default'),
        ]);
    }

    public function saveMail(Request $request)
    {
        $data = $request->validate([
            'provider' => ['nullable', 'in:,brevo,smtp,log'],
            'brevo_key' => ['nullable', 'string', 'max:500'],
            'smtp_host' => ['nullable', 'required_if:provider,smtp', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'between:1,65535'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:500'],
            'from_address' => ['nullable', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:100'],
            'test_to' => ['nullable', 'email', 'max:255'],
        ]);
        if (($data['provider'] ?? '') === 'brevo' && ! filled($data['brevo_key'] ?? null) && ! Settings::has('mail.brevo_key') && ! config('services.brevo.key')) {
            return back()->withInput()->withErrors(['brevo_key' => __('Enter the Brevo API key.')]);
        }
        Settings::save([
            'mail.provider' => (string) ($data['provider'] ?? ''),
            'mail.brevo_key' => $request->boolean('brevo_key_clear') ? false : ($data['brevo_key'] ?? null),
            'mail.smtp_host' => (string) ($data['smtp_host'] ?? ''),
            'mail.smtp_port' => (string) ($data['smtp_port'] ?? ''),
            'mail.smtp_encryption' => (string) ($data['smtp_encryption'] ?? 'tls'),
            'mail.smtp_username' => (string) ($data['smtp_username'] ?? ''),
            'mail.smtp_password' => $request->boolean('smtp_password_clear') ? false : ($data['smtp_password'] ?? null),
            'mail.from_address' => (string) ($data['from_address'] ?? ''),
            'mail.from_name' => (string) ($data['from_name'] ?? ''),
        ]);
        Settings::apply();
        app('mail.manager')->forgetMailers();

        if ($request->input('action') !== 'test') {
            return back()->with('status', __('Mail settings saved.'));
        }
        $to = $data['test_to'] ?? $request->user()->email;
        try {
            Mail::to($to)->send(new LinkMail(
                __('Test mail'),
                __('If you can read this, sending mail from :app works.', ['app' => config('app.name')]),
            ));
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['mail' => __('Settings saved, but sending failed: :e', ['e' => mb_substr($e->getMessage(), 0, 300)])]);
        }

        return back()->withInput()->with('status', __('Settings saved and test mail sent to :email.', ['email' => $to]));
    }

    public function antibot()
    {
        return view('dashboard.antibot', [
            'forms' => Settings::has('antibot.saved')
                ? array_filter(explode(',', (string) Settings::get('antibot.forms', '')))
                : (array) config('services.turnstile.forms'),
            'enabled' => Settings::has('antibot.saved') ? Settings::flag('antibot.enabled') : (bool) Turnstile::enabled('register'),
            'disposable' => AccessRules::domainCount('disposable'),
            'free' => AccessRules::domainCount('free'),
        ]);
    }

    public function saveAntibot(Request $request)
    {
        $request->validate([
            'site_key' => ['nullable', 'string', 'max:255'],
            'secret_key' => ['nullable', 'string', 'max:255'],
            'forms' => ['nullable', 'array'],
            'forms.*' => ['in:register,login,reset'],
            'email_blocked' => ['nullable', 'string', 'max:20000'],
            'email_allowed' => ['nullable', 'string', 'max:20000'],
            'vpn_key' => ['nullable', 'string', 'max:255'],
        ]);
        $enabled = $request->boolean('enabled');
        $siteKey = trim((string) $request->input('site_key'));
        if ($enabled && ($siteKey === '' || (! filled($request->input('secret_key')) && ! Settings::has('antibot.secret_key') && ! config('services.turnstile.secret_key')))) {
            return back()->withInput()->withErrors(['site_key' => __('Enter the Turnstile site key and secret key before switching the check on.')]);
        }
        Settings::save([
            'antibot.saved' => '1',
            'antibot.enabled' => $enabled,
            'antibot.site_key' => $siteKey,
            'antibot.secret_key' => $request->boolean('secret_key_clear') ? false : $request->input('secret_key'),
            'antibot.forms' => implode(',', (array) $request->input('forms', [])),
            'antibot.email_block_disposable' => $request->boolean('email_block_disposable'),
            'antibot.email_block_free' => $request->boolean('email_block_free'),
            'antibot.email_blocked' => implode("\n", AccessRules::parseDomains((string) $request->input('email_blocked'))),
            'antibot.email_allowed' => implode("\n", AccessRules::parseDomains((string) $request->input('email_allowed'))),
            'antibot.vpn_enabled' => $request->boolean('vpn_enabled'),
            'antibot.vpn_register' => $request->boolean('vpn_register'),
            'antibot.vpn_login' => $request->boolean('vpn_login'),
            'antibot.vpn_key' => $request->boolean('vpn_key_clear') ? false : $request->input('vpn_key'),
        ]);

        return back()->with('status', __('Anti-bot settings saved.'));
    }

    public function maintenance()
    {
        return view('dashboard.maintenance', [
            'info' => [
                'PHP' => PHP_VERSION,
                'Laravel' => app()->version(),
                __('Environment') => app()->environment(),
                __('Debug mode') => config('app.debug') ? __('on') : __('off'),
                __('Cache driver') => config('cache.default'),
                __('Mailer') => config('mail.default'),
                __('Config cached') => app()->configurationIsCached() ? __('yes') : __('no'),
                __('Routes cached') => app()->routesAreCached() ? __('yes') : __('no'),
            ],
            'report' => session('report'),
        ]);
    }

    public function clearCache()
    {
        Cache::flush();
        Artisan::call('view:clear');

        return back()->with('status', __('Cache cleared.'));
    }

    /** Runs the health check without web requests (pages are rendered in-process). */
    public function check()
    {
        @set_time_limit(120);
        Artisan::call('xlr:check', ['--no-http' => true]);
        $report = trim(preg_replace('/\e\[[\d;]*m/', '', Artisan::output()));

        return back()->with('report', $report);
    }
}
