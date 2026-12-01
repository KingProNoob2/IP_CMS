<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds baseline HTTP security headers to all application responses.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Apply Content-Security-Policy on HTML pages (attachment downloads set their own sandbox CSP)
        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if (! $response->headers->has('Content-Security-Policy') && str_contains($contentType, 'text/html')) {
            $viteDevOrigin = '';
            if (app()->isLocal() && file_exists(public_path('hot'))) {
                $hotUrl = trim((string) @file_get_contents(public_path('hot')));
                if ($hotUrl !== '') {
                    $viteDevOrigin = ' '.$hotUrl.' '.preg_replace('#^http#', 'ws', $hotUrl);
                }
            }

            $csp = implode('; ', [
                "default-src 'self'",
                "base-uri 'self'",
                "frame-ancestors 'none'",
                "form-action 'self'",
                "script-src 'self'".$viteDevOrigin,
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com".$viteDevOrigin,
                "font-src 'self' https://fonts.gstatic.com data:",
                "img-src 'self' https://www.frydekmistek.cz data: blob:",
                "connect-src 'self'".$viteDevOrigin,
            ]);

            $response->headers->set('Content-Security-Policy', $csp);
        }

        return $response;
    }
}
