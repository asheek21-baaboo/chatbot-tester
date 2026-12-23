<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\RateLimiter;

final class PublicChatRateLimit
{
    public static function rejectIfExceeded(string $key, int $max): ?JsonResponse
    {
        if ($max < 1 || RateLimiter::tooManyAttempts($key, $max)) {
            $retry = $max < 1 ? 60 : RateLimiter::availableIn($key);

            return PublicChatResponse::make('Too many requests.', 429)
                ->header('Retry-After', (string) max(1, $retry));
        }

        RateLimiter::hit($key, 60);

        return null;
    }
}
