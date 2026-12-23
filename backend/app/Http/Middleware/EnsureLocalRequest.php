<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * The platform has no login and can act as any customer of a connected
 * project, so it only answers requests from this machine.
 */
class EnsureLocalRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(IpUtils::checkIp((string) $request->ip(), ['127.0.0.0/8', '::1']), 403);

        return $next($request);
    }
}
