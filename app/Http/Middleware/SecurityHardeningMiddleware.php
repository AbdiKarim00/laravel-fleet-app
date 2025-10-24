<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Services\SecurityHardeningService;
use Symfony\Component\HttpFoundation\Response;

class SecurityHardeningMiddleware
{
    protected SecurityHardeningService $securityService;

    public function __construct(SecurityHardeningService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        
        // Check if IP is blocked
        if ($this->securityService->isIpBlocked($ip)) {
            Log::warning('Blocked IP attempted access', [
                'ip' => $ip,
                'url' => $request->fullUrl(),
                'user_agent' => $request->userAgent(),
            ]);
            
            return response()->json([
                'error' => 'Access denied. Your IP has been temporarily blocked due to suspicious activity.',
                'retry_after' => SecurityHardeningService::LOCKOUT_DURATION,
            ], 429);
        }
        
        // Check for suspicious activity
        if ($this->securityService->detectSuspiciousActivity($request)) {
            // Don't block immediately, but log and monitor
            Log::warning('Suspicious activity detected but allowing request', [
                'ip' => $ip,
                'url' => $request->fullUrl(),
                'user_agent' => $request->userAgent(),
            ]);
        }
        
        // Rate limiting for API endpoints
        if ($request->is('api/*')) {
            $rateLimitKey = "api_rate_limit:{$ip}";
            $requests = Cache::get($rateLimitKey, 0) + 1;
            
            // Allow 60 requests per minute for API
            if ($requests > 60) {
                return response()->json([
                    'error' => 'Rate limit exceeded. Please try again later.',
                    'retry_after' => 60,
                ], 429);
            }
            
            Cache::put($rateLimitKey, $requests, 60);
        }
        
        $response = $next($request);
        
        // Add security headers
        $this->addSecurityHeaders($response);
        
        return $response;
    }

    /**
     * Add security headers to response
     */
    private function addSecurityHeaders(Response $response): void
    {
        // Content Security Policy
        $response->headers->set(
            'Content-Security-Policy',
            $this->securityService->generateCSPHeader()
        );
        
        // Prevent clickjacking
        $response->headers->set('X-Frame-Options', 'DENY');
        
        // Prevent MIME type sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        
        // Enable XSS protection
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        
        // Force HTTPS
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        
        // Prevent referrer leakage
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        
        // Feature policy
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
        
        // Remove server information
        $response->headers->remove('Server');
        $response->headers->remove('X-Powered-By');
    }
}