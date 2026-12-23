<?php

declare(strict_types=1);

namespace App\Storefront;

/**
 * The only product identity taken from a storefront page URL.
 */
final readonly class ParsedProductRef
{
    public function __construct(
        public string $host,
        public string $handle,
    ) {}
}
