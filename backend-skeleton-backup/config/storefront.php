<?php

declare(strict_types=1);

$hosts = explode(',', (string) env('STOREFRONT_ALLOWED_HOSTS', ''));

return [

    /*
    |--------------------------------------------------------------------------
    | Storefront hosts
    |--------------------------------------------------------------------------
    |
    | HTTPS hostnames of storefronts this bot may identify a product for.
    | Matching is exact. The page URL is parsed for a product handle and is
    | never fetched.
    |
    */

    'allowed_hosts' => array_values(array_filter(array_map(
        static fn (string $host): string => strtolower(trim($host)),
        $hosts,
    ), static fn (string $host): bool => $host !== '')),

];
