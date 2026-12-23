<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Cors\StorefrontOrigins;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs before HandleCors and removes wildcard origins, origin patterns, and credentials.
 */
final class ForceSafeCorsConfig
{
    public function handle(Request $request, Closure $next): Response
    {
        config([
            'cors.paths' => ['api/public/*'],
            'cors.allowed_methods' => ['POST', 'OPTIONS'],
            'cors.allowed_origins' => StorefrontOrigins::normalize(config('cors.allowed_origins', [])),
            'cors.allowed_origins_patterns' => [],
            'cors.allowed_headers' => ['Content-Type', 'Accept'],
            'cors.exposed_headers' => [],
            'cors.max_age' => 600,
            'cors.supports_credentials' => false,
        ]);

        return $next($request);
    }
}
