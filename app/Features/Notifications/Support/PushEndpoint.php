<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

final class PushEndpoint
{
    /**
     * @var list<string> Hosts of the browser push services, matched exactly or as a parent domain
     */
    public const array SERVICE_HOSTS = [
        'fcm.googleapis.com',
        'push.services.mozilla.com',
        'notify.windows.com',
        'push.apple.com',
    ];

    private const int P256DH_BYTES = 65;

    private const int AUTH_BYTES = 16;

    public static function isAllowed(string $endpoint): bool
    {
        $parts = parse_url($endpoint);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || ($parts['port'] ?? 443) !== 443) {
            return false;
        }

        $host = mb_strtolower($parts['host'] ?? '');

        return array_any(self::SERVICE_HOSTS, fn (string $service): bool => $host === $service || str_ends_with($host, '.'.$service));
    }

    public static function hasValidKeys(string $p256dh, string $auth): bool
    {
        $point = self::decode($p256dh);

        return $point !== null && strlen($point) === self::P256DH_BYTES && $point[0] === "\x04" && strlen(self::decode($auth) ?? '') === self::AUTH_BYTES;
    }

    private static function decode(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
