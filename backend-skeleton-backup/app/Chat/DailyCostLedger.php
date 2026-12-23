<?php

declare(strict_types=1);

namespace App\Chat;

use Illuminate\Support\Facades\Cache;

/**
 * Reserves the per-request ceiling before a reply is generated.
 * A cap of zero rejects every request.
 */
final class DailyCostLedger
{
    public function reserve(int $units): void
    {
        if ($units < 1) {
            throw new DailyCostCapExceeded;
        }

        $cap = (int) config('public_chat.daily_cost_cap');

        if ($cap < 1) {
            throw new DailyCostCapExceeded;
        }

        $key = 'public-chat:cost:'.now()->utc()->toDateString();

        Cache::lock($key.':lock', 10)->block(5, function () use ($key, $units, $cap): void {
            $spent = (int) Cache::get($key, 0);

            if ($spent > ($cap - $units)) {
                throw new DailyCostCapExceeded;
            }

            Cache::put($key, $spent + $units, now()->utc()->endOfDay());
        });
    }
}
