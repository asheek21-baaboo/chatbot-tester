<?php

declare(strict_types=1);

namespace App\Chat;

use RuntimeException;

final class DailyCostCapExceeded extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('daily_cost_cap');
    }
}
