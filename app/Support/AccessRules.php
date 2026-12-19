<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Registration / login rules from Dashboard > Anti-bot:
 *  - e-mail: block disposable addresses (list + their mail servers), optionally free webmail,
 *    own lists of blocked and always allowed domains
 *  - VPN / proxy detection of the visitor's IP with proxycheck.io, cached a day per IP
 */
class AccessRules
{
    /** Null when the address may be used, else the message for the visitor. */
    public static function emailProblem(string $email): ?string
    {
        $at = strrpos($email, '@');
        if ($at === false) {
            return null;
        }
        $domain = strtolower(trim(substr($email, $at + 1), " .\t\n\r"));
        $candidates = self::domainAndParents($domain);

        if (array_intersect($candidates, self::parseDomains((string) Settings::get('antibot.email_allowed', '')))) {
            return null;
        }
        if (array_intersect($candidates, self::parseDomains((string) Settings::get('antibot.email_blocked', '')))) {
            return __('E-mail addresses from :domain can not be used here.', ['domain' => $domain]);
        }
        if (Settings::flag('antibot.email_block_disposable')) {
            $disposable = self::domainMap('disposable');
            $isDisposable = self::inMap($candidates, $disposable);
            if (! $isDisposable) {
                // temporary mail services use new domains all the time but the same few mail servers
                $mx = self::mailHosts($domain);
                if ($mx === []) {
                    return __('The domain :domain can not receive e-mail. Please check the address.', ['domain' => $domain]);
                }
                foreach ((array) $mx as $host) {
                    if (self::inMap(self::domainAndParents(strtolower(rtrim($host, '.'))), $disposable)) {
                        $isDisposable = true;
                        break;
                    }
                }
            }
            if ($isDisposable) {
                return __('Temporary / disposable e-mail addresses can not be used. Please use your real address.');
            }
        }
        if (Settings::flag('antibot.email_block_free') && self::inMap($candidates, self::domainMap('free'))) {
            return __('Free webmail addresses (:domain) can not be used here.', ['domain' => $domain]);
        }

        return null;
    }

    /** Null when the IP may register / log in ($context register or login), else the message. */
    public static function ipProblem(?string $ip, string $context): ?string
    {
        if (! Settings::flag('antibot.vpn_enabled') || ! Settings::flag('antibot.vpn_' . $context, $context === 'register')) {
            return null;
        }
        $result = self::proxyCheck((string) $ip);
        if ($result && $result['proxy']) {
            Log::warning(sprintf('VPN/proxy blocked on %s: %s (%s %s)', $context, $ip, $result['type'], $result['provider']));

            return __('Registration and login through a VPN or proxy (:type) are not allowed. Please switch it off and try again.', ['type' => $result['type'] ?: 'proxy']);
        }

        return null;
    }

    /** proxycheck.io lookup, null when the IP is private or the service does not answer. */
    public static function proxyCheck(string $ip): ?array
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        return Cache::remember('proxycheck_' . md5($ip), 86400, function () use ($ip) {
            $query = ['vpn' => 1, 'asn' => 1];
            if (($key = Settings::secret('antibot.vpn_key')) !== '') {
                $query['key'] = $key;
            }
            try {
                $data = Http::timeout(6)->get('https://proxycheck.io/v2/' . rawurlencode($ip), $query)->json();
            } catch (\Throwable $e) {
                $data = null;
            }
            if (! is_array($data) || ! isset($data[$ip]) || ($data['status'] ?? '') === 'error') {
                Log::error('proxycheck.io: no answer for ' . $ip . ', visitor allowed');

                return null;
            }

            return [
                'proxy' => ($data[$ip]['proxy'] ?? '') === 'yes',
                'type' => (string) ($data[$ip]['type'] ?? ''),
                'provider' => (string) ($data[$ip]['provider'] ?? ''),
            ];
        });
    }

    public static function domainCount(string $name): int
    {
        return count(self::domainMap($name));
    }

    /** domain => true for the built-in lists (disposable or free). */
    public static function domainMap(string $name): array
    {
        static $maps = [];
        if (! isset($maps[$name])) {
            $file = resource_path('data/' . ($name === 'free' ? 'free_email_domains.txt' : 'disposable_domains.txt'));
            $maps[$name] = array_fill_keys(is_file($file) ? self::parseDomains((string) file_get_contents($file)) : [], true);
        }

        return $maps[$name];
    }

    /** Domain list from text: one per line or separated by commas / spaces, # comments. */
    public static function parseDomains(string $text): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', (string) preg_replace('/#[^\n]*/', '', $text)) as $d) {
            $d = strtolower(trim($d, " .@\t"));
            if ($d !== '' && preg_match('/^[a-z0-9.\-]+\.[a-z]{2,}$/', $d)) {
                $out[$d] = $d;
            }
        }

        return array_values($out);
    }

    /** Mail servers of a domain, [] when it can not receive mail, null when DNS does not work here. */
    private static function mailHosts(string $domain): ?array
    {
        return Cache::remember('mx_' . md5($domain), 86400, function () use ($domain) {
            $mx = [];
            if (function_exists('getmxrr') && @getmxrr($domain, $mx) && $mx) {
                return $mx;
            }
            if (@checkdnsrr($domain, 'A') || @checkdnsrr($domain, 'AAAA')) {
                return [$domain];
            }
            $test = [];
            if (! function_exists('getmxrr') || ! @getmxrr('gmail.com', $test)) {
                return null;
            }

            return [];
        });
    }

    private static function inMap(array $candidates, array $map): bool
    {
        foreach ($candidates as $c) {
            if (isset($map[$c])) {
                return true;
            }
        }

        return false;
    }

    /** mail.example.com -> mail.example.com, example.com */
    private static function domainAndParents(string $domain): array
    {
        $parts = explode('.', $domain);
        $out = [];
        while (count($parts) >= 2) {
            $out[] = implode('.', $parts);
            array_shift($parts);
        }

        return $out;
    }
}
