<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

/** Where a visitor comes from. Only asked outside when the owner chose a service for it. */
final class Address
{
    private const array NOTHING = ['vpn' => false, 'country' => null, 'who' => null];

    /** @var array{service: string, key: string} */
    public static array $settings = ['service' => 'none', 'key' => ''];

    /** @return array{vpn: bool, country: ?string, who: ?string} */
    public static function of(?string $ip): array
    {
        if (self::$settings['service'] === 'none' || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return self::NOTHING;
        }
        $key = 'bxguard:ip:'.hash('sha256', $ip);
        if (is_array($known = Cache::get($key))) {
            return $known;
        }
        // While the service is silent nobody waits for it, and nobody is refused because of it.
        if (Cache::has('bxguard:silent')) {
            return self::NOTHING;
        }
        try {
            $said = Http::timeout(3)->connectTimeout(2)->acceptJson()->get("https://proxycheck.io/v2/$ip", array_filter(['vpn' => 1, 'asn' => 1, 'key' => self::$settings['key']]))->throw()->json();
            $one = is_array($said) && in_array($said['status'] ?? '', ['ok', 'warning'], true) ? ($said[$ip] ?? null) : null;
        } catch (Throwable) {
            $one = null;
        }
        if (! is_array($one)) {
            Cache::put('bxguard:silent', true, 60);

            return self::NOTHING;
        }
        $country = $one['isocode'] ?? null;
        $found = ['vpn' => ($one['proxy'] ?? 'no') === 'yes', 'country' => is_string($country) && preg_match('/^[A-Z]{2}$/', $country) ? $country : null, 'who' => is_string($one['provider'] ?? null) ? mb_substr($one['provider'], 0, 80) : null];
        Cache::put($key, $found, 86400);

        return $found;
    }

    /** An address or a network that is not so large that it takes half the world. */
    public static function network(string $value): bool
    {
        [$ip, $bits] = array_pad(explode('/', $value, 2), 2, null);
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        [$least, $most] = str_contains($ip, ':') ? [19, 128] : [8, 32];

        return $bits === null || (ctype_digit($bits) && $bits >= $least && $bits <= $most);
    }

    public static function within(string $ip, string $network): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) && self::network($network) && IpUtils::checkIp($ip, $network);
    }
}
