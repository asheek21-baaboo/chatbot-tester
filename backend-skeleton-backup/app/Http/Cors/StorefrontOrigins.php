<?php

declare(strict_types=1);

namespace App\Http\Cors;

use App\Support\PublicHostname;

/**
 * Exact https://host origins. Wildcards, ports, paths, and userinfo are dropped.
 */
final class StorefrontOrigins
{
    /**
     * @return list<string>
     */
    public static function normalize(mixed $configured): array
    {
        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        if (! is_array($configured)) {
            return [];
        }

        $origins = [];

        foreach ($configured as $origin) {
            if (! is_string($origin)) {
                continue;
            }

            $origin = trim($origin);

            if ($origin === ''
                || str_contains($origin, '*')
                || str_contains($origin, '\\')
                || str_contains($origin, '@')
                || preg_match('/[^\x21-\x7e]/', $origin) === 1) {
                continue;
            }

            $parts = parse_url($origin);

            if ($parts === false || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
                continue;
            }

            if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
                || isset($parts['path']) || isset($parts['query']) || isset($parts['fragment'])) {
                continue;
            }

            $host = strtolower((string) ($parts['host'] ?? ''));

            if ($host === '' || PublicHostname::rejectionReason($host) !== null) {
                continue;
            }

            $origins[] = 'https://'.$host;
        }

        return array_values(array_unique($origins));
    }
}
