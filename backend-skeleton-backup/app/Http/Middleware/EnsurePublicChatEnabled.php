<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\PublicChatResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePublicChatEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! filter_var(config('public_chat.enabled'), FILTER_VALIDATE_BOOLEAN)) {
            return PublicChatResponse::make('The assistant is unavailable.', 503);
        }

        return $next($request);
    }
}
