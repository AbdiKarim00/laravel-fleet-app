<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminSecurityMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Set common security headers
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'no-referrer-when-downgrade');

        // Content Security Policy (CSP)
        $directives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'" . (app()->environment('local') ? ' http://localhost:* http://127.0.0.1:* http://0.0.0.0:5173 http://[::1]:5173 http://[::1]:5174 ws://localhost:* ws://127.0.0.1:* ws://0.0.0.0:5173 ws://[::1]:5173 ws://[::1]:5174' : ''), // Needed for Inertia/Vue
            "style-src 'self' 'unsafe-inline'" . (app()->environment('local') ? ' http://localhost:* http://127.0.0.1:* http://0.0.0.0:5173 http://[::1]:5173 http://[::1]:5174' : ''),
            "img-src 'self' data: https:" . (app()->environment('local') ? ' http://localhost:* http://127.0.0.1:* http://0.0.0.0:5173 http://[::1]:5173 http://[::1]:5174' : ''),
            "font-src 'self' data:" . (app()->environment('local') ? ' http://localhost:* http://127.0.0.1:* http://0.0.0.0:5173 http://[::1]:5173 http://[::1]:5174' : ''),
            "connect-src 'self'" . (app()->environment('local') ? ' http://localhost:* http://127.0.0.1:* http://0.0.0.0:5173 http://[::1]:5173 http://[::1]:5174 ws://localhost:* ws://127.0.0.1:* ws://0.0.0.0:5173 ws://[::1]:5173 ws://[::1]:5174' : ''),
            "frame-ancestors 'none'",
        ];

        $response->headers->set('Content-Security-Policy', implode('; ', $directives));

        return $response;
    }
}