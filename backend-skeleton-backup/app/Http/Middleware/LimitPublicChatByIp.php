<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\PublicChatRateLimit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keys the limit on the socket address. Forwarded headers are not trusted here.
 */
final class LimitPublicChatByIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $rejection = PublicChatRateLimit::rejectIfExceeded(
            'public-chat:ip:'.(string) $request->ip(),
            (int) config('public_chat.rate_limit_per_minute_ip'),
        );

        if ($rejection !== null) {
            return $rejection;
        }

        return $next($request);
    }
}
