<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops cross-site request forgery on the only routes that use a cookie.
 * Another website cannot add this header without permission, which config/cors.php never gives.
 */
class EnsureSameOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->headers->get('Origin');
        $sameOrigin = $origin === null || $origin === rtrim((string) config('app.url'), '/');

        abort_unless($sameOrigin && $request->headers->get('X-App-Request') === '1', 403);

        return $next($request);
    }
}
