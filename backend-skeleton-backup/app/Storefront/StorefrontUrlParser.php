<?php

declare(strict_types=1);

namespace App\Storefront;

use App\Support\PublicHostname;

/**
 * Turns a storefront page URL into a host and a product handle.
 *
 * This class never fetches the URL. Product data is loaded later by handle
 * through the Shopify API. The reason code on failure is for logs only.
 */
final class StorefrontUrlParser
{
    private const MAX_URL_LENGTH = 2048;

    private const MAX_HANDLE_LENGTH = 255;

    public function parse(string $url): ParsedProductRef
    {
        if ($url === '') {
            throw new InvalidStorefrontUrl('empty');
        }

        if (strlen($url) > self::MAX_URL_LENGTH) {
            throw new InvalidStorefrontUrl('too_long');
        }

        if (preg_match('/[^\x21-\x7e]/', $url) === 1 || str_contains($url, '\\')) {
            throw new InvalidStorefrontUrl('illegal_characters');
        }

        $parts = parse_url($url);

        if ($parts === false) {
            throw new InvalidStorefrontUrl('unparseable');
        }

        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            throw new InvalidStorefrontUrl('invalid_scheme');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidStorefrontUrl('userinfo');
        }

        if (isset($parts['port'])) {
            throw new InvalidStorefrontUrl('port');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($host === '') {
            throw new InvalidStorefrontUrl('missing_host');
        }

        $reason = PublicHostname::rejectionReason($host);

        if ($reason !== null) {
            throw new InvalidStorefrontUrl($reason);
        }

        $this->assertHostAllowed($host);

        return new ParsedProductRef($host, $this->extractHandle((string) ($parts['path'] ?? '')));
    }

    private function assertHostAllowed(string $host): void
    {
        if (! in_array($host, $this->allowedHosts(), true)) {
            throw new InvalidStorefrontUrl('host_not_allowed');
        }
    }

    /**
     * @return list<string>
     */
    private function allowedHosts(): array
    {
        $configured = config('storefront.allowed_hosts', []);

        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        if (! is_array($configured)) {
            return [];
        }

        $hosts = [];

        foreach ($configured as $host) {
            if (! is_string($host)) {
                continue;
            }

            $host = strtolower(trim($host));

            if ($host !== '') {
                $hosts[] = $host;
            }
        }

        return $hosts;
    }

    private function extractHandle(string $path): string
    {
        if ($path === '' || preg_match('/[^\x21-\x7e]/', $path) === 1 || str_contains($path, '\\')) {
            throw new InvalidStorefrontUrl('invalid_path');
        }

        $decoded = rawurldecode($path);

        if (str_contains($decoded, '%')
            || str_contains($decoded, '\\')
            || str_contains($decoded, '..')
            || str_contains($decoded, '//')
            || preg_match('/[^\x21-\x7e]/', $decoded) === 1) {
            throw new InvalidStorefrontUrl('invalid_path');
        }

        $decoded = strtolower(rtrim($decoded, '/'));

        if (preg_match(
            '#^(?:/[a-z0-9](?:[a-z0-9-]{0,253}[a-z0-9])?)*/products/([a-z0-9]+(?:-[a-z0-9]+)*)$#',
            $decoded,
            $matches,
        ) !== 1) {
            throw new InvalidStorefrontUrl('invalid_path');
        }

        $handle = $matches[1];

        if (strlen($handle) > self::MAX_HANDLE_LENGTH) {
            throw new InvalidStorefrontUrl('invalid_handle');
        }

        return $handle;
    }
}
