<?php

namespace App\Http\Middleware;

use App\Services\SessionManagementService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SessionActivityMiddleware
{
    public function __construct(
        private SessionManagementService $sessionService
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            
            // Log IP-based access
            $this->logAccessActivity($user, $request);
            
            // Check for suspicious activity
            $suspiciousActivities = $this->sessionService->detectSuspiciousActivity($user->id, $request);
            
            if (!empty($suspiciousActivities)) {
                Log::warning('Suspicious login activity detected', [
                    'user_id' => $user->id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'activities' => $suspiciousActivities,
                ]);
                
                // You could add additional security measures here
                // such as requiring additional authentication
            }
        }

        return $next($request);
    }

    /**
     * Log access activity for IP tracking
     */
    private function logAccessActivity($user, Request $request): void
    {
        // Only log significant page visits, not AJAX requests or assets
        if (!$request->ajax() && !$request->wantsJson()) {
            Log::info('User access logged', [
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
            ]);
        }
    }
}