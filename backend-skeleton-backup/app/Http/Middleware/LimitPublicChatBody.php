<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\PublicChatResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class LimitPublicChatBody
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/public/chat')) {
            return $next($request);
        }

        $max = (int) config('public_chat.max_body_bytes');

        if ($max < 1) {
            return PublicChatResponse::make('The request could not be processed.', 413);
        }

        $declared = $request->server->get('CONTENT_LENGTH');

        if (is_numeric($declared) && (int) $declared > $max) {
            return PublicChatResponse::make('The request could not be processed.', 413);
        }

        if (strlen($request->getContent()) > $max) {
            return PublicChatResponse::make('The request could not be processed.', 413);
        }

        return $next($request);
    }
}
