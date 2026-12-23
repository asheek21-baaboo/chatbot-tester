<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Host checks shared by storefront URL parsing and CORS.
 * A non-null return is a rejection reason.
 */
final class PublicHostname
{
    /** @var list<string> */
    private const RESERVED_HOSTS = [
        'localhost',
        'localhost.localdomain',
        'metadata.google.internal',
    ];

    /** @var list<string> */
    private const RESERVED_SUFFIXES = [
        '.localhost',
        '.local',
        '.internal',
        '.localdomain',
        '.arpa',
    ];

    public static function rejectionReason(string $host): ?string
    {
        if (str_contains($host, '%') || str_ends_with($host, '.')) {
            return 'invalid_host';
        }

        $literal = trim($host, '[]');

        if (filter_var($host, FILTER_VALIDATE_IP) !== false
            || filter_var($literal, FILTER_VALIDATE_IP) !== false
            || self::labelsLookLikeAnIp($host)) {
            return 'ip_host';
        }

        if (self::isReservedHost($host)) {
            return 'reserved_host';
        }

        if (preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host) !== 1) {
            return 'invalid_host';
        }

        return null;
    }

    private static function labelsLookLikeAnIp(string $host): bool
    {
        $labels = explode('.', $host);

        foreach ($labels as $label) {
            if (! ctype_digit($label)) {
                return false;
            }
        }

        return $labels !== [];
    }

    private static function isReservedHost(string $host): bool
    {
        if (in_array($host, self::RESERVED_HOSTS, true)) {
            return true;
        }

        foreach (self::RESERVED_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }
}
