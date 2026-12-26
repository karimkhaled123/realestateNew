<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        header_remove('X-Powered-By');
        $headers = $response->headers;

        $headers->set('Content-Security-Policy', $this->policy());
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        // OpenStreetMap requires the site address to be sent with each map tile request.
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=(), payment=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if (! config('site.indexable')) {
            $headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }

    private function policy(): string
    {
        $tiles = parse_url(config('site.map.tile_url'));

        // No inline scripts or styles are allowed anywhere. Keep Angular styles in src/styles.css.
        return implode('; ', [
            "default-src 'none'",
            "script-src 'self'",
            "style-src 'self'",
            "font-src 'self'",
            "connect-src 'self'",
            "img-src 'self' data: {$tiles['scheme']}://{$tiles['host']}",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
