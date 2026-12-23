<?php

declare(strict_types=1);

namespace App\Storefront;

use RuntimeException;

/**
 * The reason code is for server logs. Callers must show visitors a generic failure.
 */
final class InvalidStorefrontUrl extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
