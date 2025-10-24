<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

/**
 * CSRF Protection Middleware
 * 
 * Rebuilt from scratch to align with standard Laravel auth + multi-tenancy
 * Using personal_number authentication system
 */
class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     * 
     * Only exclude routes that genuinely don't need CSRF protection:
     * - API routes (stateless)
     * - Webhooks from external services
     * - Public endpoints that don't modify state
     *
     * @var array<int, string>
     */
    protected $except = [
        'api/*',
        'webhooks/*',
        'external/*',
    ];
    
    /**
     * Determine if the request has a URI that should pass through CSRF verification.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function inExceptArray($request)
    {
        // Enhanced CSRF protection for admin routes
        if ($request->is('admin/*')) {
            // Log CSRF attempts on admin routes for security monitoring
            if (!$this->tokensMatch($request)) {
                \Log::warning('CSRF token mismatch on admin route', [
                    'url' => $request->fullUrl(),
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => auth()->id(),
                ]);
            }
        }
        
        return parent::inExceptArray($request);
    }
    
    /**
     * Add the CSRF token to the response cookies.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Symfony\Component\HttpFoundation\Response  $response
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function addCookieToResponse($request, $response)
    {
        $response = parent::addCookieToResponse($request, $response);
        
        // Add additional security headers for admin routes
        if ($request->is('admin/*')) {
            $response->headers->set('X-Frame-Options', 'DENY');
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        
        return $response;
    }
}