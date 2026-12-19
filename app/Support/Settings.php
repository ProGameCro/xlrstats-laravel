<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Settings edited in the dashboard (Mail, Anti-bot), stored in the `options` table as locked rows
 * named "mail.*" / "antibot.*" so they never show up among the normal options. Secrets are stored
 * encrypted with APP_KEY. Anything not set here falls back to .env.
 */
class Settings
{
    public const GROUPS = ['mail', 'antibot'];

    public const SECRETS = ['mail.brevo_key', 'mail.smtp_password', 'antibot.secret_key', 'antibot.vpn_key'];

    private static ?array $values = null;

    public static function all(): array
    {
        if (self::$values === null) {
            self::$values = Cache::rememberForever('xlr.settings', fn () => DB::table('options')
                ->whereIn('group', self::GROUPS)->pluck('value', 'name')->map(fn ($v) => (string) $v)->all());
        }

        return self::$values;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = self::all()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    public static function has(string $key): bool
    {
        return (self::all()[$key] ?? '') !== '';
    }

    public static function flag(string $key, bool $default = false): bool
    {
        $value = self::all()[$key] ?? null;

        return $value === null ? $default : $value === '1';
    }

    /** Decrypted secret, '' when not set or not readable (APP_KEY changed). */
    public static function secret(string $key): string
    {
        $value = self::all()[$key] ?? '';
        if ($value === '') {
            return '';
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Saves values (key => string|bool|null). Secrets: null or '' keeps the stored value,
     * false removes it.
     */
    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::SECRETS, true)) {
                if ($value === null || $value === '') {
                    continue;
                }
                $value = $value === false ? '' : Crypt::encryptString((string) $value);
            } elseif (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            DB::table('options')->updateOrInsert(
                ['name' => $key],
                ['group' => strtok($key, '.'), 'value' => (string) $value, 'locked' => 1, 'description' => 'Dashboard setting'],
            );
        }
        self::$values = null;
        Cache::forget('xlr.settings');
    }

    /** Applies the stored settings over the .env configuration. Called on every request. */
    public static function apply(): void
    {
        try {
            $s = self::all();
        } catch (\Throwable) {
            return; // no database yet (install) or not reachable
        }
        if (! $s) {
            return;
        }

        switch (self::get('mail.provider')) {
            case 'brevo':
                config(['mail.default' => 'brevo']);
                if (self::has('mail.brevo_key')) {
                    config(['services.brevo.key' => self::secret('mail.brevo_key')]);
                }
                break;
            case 'smtp':
                $encryption = self::get('mail.smtp_encryption', 'tls');
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => self::get('mail.smtp_host', '127.0.0.1'),
                    'mail.mailers.smtp.port' => (int) self::get('mail.smtp_port', $encryption === 'ssl' ? '465' : '587'),
                    'mail.mailers.smtp.username' => self::get('mail.smtp_username'),
                    'mail.mailers.smtp.password' => self::secret('mail.smtp_password'),
                    'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                ]);
                break;
            case 'log':
                config(['mail.default' => 'log']);
                break;
        }
        if (self::has('mail.from_address')) {
            config(['mail.from.address' => self::get('mail.from_address')]);
        }
        if (self::has('mail.from_name')) {
            config(['mail.from.name' => self::get('mail.from_name')]);
        }

        if (self::has('antibot.saved')) {
            config([
                'services.turnstile.site_key' => self::get('antibot.site_key', config('services.turnstile.site_key')),
                'services.turnstile.secret_key' => self::has('antibot.secret_key') ? self::secret('antibot.secret_key') : config('services.turnstile.secret_key'),
                'services.turnstile.forms' => self::flag('antibot.enabled')
                    ? array_values(array_filter(explode(',', (string) self::get('antibot.forms', ''))))
                    : [],
            ]);
        }
    }
}
