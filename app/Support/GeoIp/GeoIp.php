<?php

namespace App\Support\GeoIp;

/**
 * Country of an IP address from the legacy GeoIP country database (the same file XLRstats used).
 */
class GeoIp
{
    private static $handle = null;

    private static array $memo = [];

    /** @return array{0:string,1:string} [lowercase country code or '-', country name] */
    public static function country(?string $ip): array
    {
        $ip = trim((string) $ip);
        if ($ip === '' || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return ['-', __('Unknown')];
        }
        if (isset(self::$memo[$ip])) {
            return self::$memo[$ip];
        }
        $gi = self::open();
        $code = $gi ? (string) geoip_country_code_by_addr($gi, $ip) : '';
        $name = $gi ? (string) geoip_country_name_by_addr($gi, $ip) : '';

        return self::$memo[$ip] = $code === '' ? ['-', __('Unknown')] : [strtolower($code), $name];
    }

    private static function open()
    {
        if (self::$handle === null) {
            $file = storage_path('app/geoip/GeoIP.dat');
            if (! is_file($file)) {
                return self::$handle = false;
            }
            require_once __DIR__ . '/geoip.inc';
            self::$handle = geoip_open($file, GEOIP_STANDARD);
        }

        return self::$handle;
    }
}
