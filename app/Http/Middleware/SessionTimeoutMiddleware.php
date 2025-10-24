<?php

namespace App\Http\Middleware;

use App\Services\SessionManagementService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

class SessionTimeoutMiddleware
{
    public function __construct(
        private SessionManagementService $sessionService
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $sessionLifetime = config('session.lifetime') * 60; // Convert to seconds
        $lastActivity = Session::get('last_activity');
        $now = Carbon::now()->timestamp;

        // Check if this is the first request or if session has expired
        if (!$lastActivity || ($now - $lastActivity) > $sessionLifetime) {
            if ($lastActivity) {
                // Session has expired, log the user out gracefully
                $this->sessionService->logSessionActivity(
                    Auth::user(),
                    $request,
                    'expired'
                );
                
                Auth::logout();
                Session::invalidate();
                Session::regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Session expired. Please log in again.',
                        'redirect' => route('login')
                    ], 401);
                }

                return redirect()->route('login')
                    ->with('warning', 'Your session has expired. Please log in again.');
            }
        }

        // Update last activity timestamp
        Session::put('last_activity', $now);
        
        // Update session activity in database
        $this->sessionService->updateSessionActivity(Session::getId());

        // Add session timeout warning for AJAX requests
        if ($request->expectsJson()) {
            $timeRemaining = $sessionLifetime - ($now - $lastActivity);
            $response = $next($request);
            
            if ($timeRemaining < 300) { // 5 minutes warning
                $response->header('X-Session-Warning', 'Session expires in ' . ceil($timeRemaining / 60) . ' minutes');
            }
            
            return $response;
        }

        return $next($request);
    }
}