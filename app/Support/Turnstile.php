<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Cloudflare Turnstile check for the login, registration and password reset forms. */
class Turnstile
{
    public static function enabled(string $form): bool
    {
        return config('services.turnstile.site_key') && config('services.turnstile.secret_key')
            && in_array($form, config('services.turnstile.forms', []), true);
    }

    public static function siteKey(): string
    {
        return (string) config('services.turnstile.site_key');
    }

    public static function passes(string $form, Request $request): bool
    {
        if (! self::enabled($form)) {
            return true;
        }
        $token = (string) $request->input('cf-turnstile-response', '');
        if ($token === '' || strlen($token) > 2048) {
            return false;
        }
        try {
            $result = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $request->ip(),
            ])->json();
        } catch (\Throwable $e) {
            // Cloudflare not reachable: let the visitor through rather than locking everybody out.
            Log::error('Turnstile: verification request failed, request allowed: ' . $e->getMessage());

            return true;
        }
        if (! empty($result['success'])) {
            return true;
        }
        $errors = (array) ($result['error-codes'] ?? []);
        if (array_intersect($errors, ['invalid-input-secret', 'missing-input-secret'])) {
            // A wrong secret is a setup error, not a bot.
            Log::error('Turnstile: Cloudflare does not accept TURNSTILE_SECRET_KEY, request allowed');

            return true;
        }

        return false;
    }
}
