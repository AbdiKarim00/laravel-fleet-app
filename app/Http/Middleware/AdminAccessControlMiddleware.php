<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\SecurityEvent;
use Symfony\Component\HttpFoundation\Response;

class AdminAccessControlMiddleware
{
    /**
     * Handle an incoming request for admin functions
     */
    public function handle(Request $request, Closure $next, ...$requiredRoles): Response
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            $this->logUnauthorizedAccess($request, null, 'Not authenticated');
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required',
                    'error_code' => 'AUTH_REQUIRED'
                ], 401);
            }
            
            return redirect('/login')->withErrors([
                'error' => 'You must be logged in to access this resource.'
            ]);
        }

        $user = Auth::user();
        
        // Ensure role relationship is loaded for authorization checks
        if ($user && !$user->relationLoaded('role')) {
            $user->load('role');
        }
        
        // Allow specific admin users by email
        $adminEmails = ['ADMIN002@your-domain.com'];
        
        // Check if user has required roles or is in the admin emails list
        if (!empty($requiredRoles) && !$user->hasAnyRole($requiredRoles) && !in_array($user->email, $adminEmails)) {
            $this->logUnauthorizedAccess($request, $user->id, 'Insufficient permissions', [
                'user_role' => $user->role?->name,
                'required_roles' => $requiredRoles,
                'attempted_action' => $this->getAttemptedAction($request)
            ]);
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient permissions to access this resource',
                    'error_code' => 'INSUFFICIENT_PERMISSIONS'
                ], 403);
            }
            
            abort(403, 'You do not have permission to access this resource.');
        }



        // Log successful admin access for audit trail
        $this->logAdminAccess($request, $user->id);

        return $next($request);
    }



    /**
     * Get the attempted action from the request
     */
    private function getAttemptedAction(Request $request): string
    {
        $method = $request->method();
        $path = $request->path();
        
        if (str_contains($path, 'security/dashboard')) {
            return 'view_security_dashboard';
        } elseif (str_contains($path, 'security/events')) {
            return 'view_security_events';
        }
        
        return $method . ' ' . $path;
    }

    /**
     * Log unauthorized access attempt
     */
    private function logUnauthorizedAccess(Request $request, ?int $userId, string $reason, array $additionalDetails = []): void
    {
        try {
            SecurityEvent::logUnauthorizedAccess($userId, array_merge([
                'reason' => $reason,
                'attempted_url' => $request->fullUrl(),
                'method' => $request->method(),
                'referer' => $request->header('referer'),
                'timestamp' => now()->toISOString(),
            ], $additionalDetails));
        } catch (\Exception $e) {
            Log::error('Failed to log unauthorized access attempt', [
                'user_id' => $userId,
                'reason' => $reason,
                'url' => $request->fullUrl(),
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Log successful admin access for audit trail
     */
    private function logAdminAccess(Request $request, int $userId): void
    {
        try {
            // Only log significant admin actions, not every page view
            if ($this->shouldLogAccess($request)) {
                Log::info('Admin access granted', [
                    'user_id' => $userId,
                    'action' => $this->getAttemptedAction($request),
                    'url' => $request->fullUrl(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'timestamp' => now()->toISOString(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to log admin access', [
                'user_id' => $userId,
                'url' => $request->fullUrl(),
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Determine if this access should be logged
     */
    private function shouldLogAccess(Request $request): bool
    {
        $path = $request->path();
        $method = $request->method();
        
        // Log POST/PUT/DELETE actions and sensitive GET requests
        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            return true;
        }
        
        // Log access to sensitive admin areas
        $sensitiveAreas = [
            'admin/security/events',
            'admin/security/audit'
        ];
        
        foreach ($sensitiveAreas as $area) {
            if (str_contains($path, $area)) {
                return true;
            }
        }
        
        return false;
    }
}