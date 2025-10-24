<?php

namespace App\Http\Middleware;

use App\Models\SystemConfiguration;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            // Check if maintenance mode is enabled
            $maintenanceConfig = SystemConfiguration::where('key', 'maintenance_mode')->first();
            
            if (!$maintenanceConfig || ($maintenanceConfig->value !== '1' && $maintenanceConfig->value !== 'true')) {
                return $next($request);
            }
        } catch (\Exception $e) {
            // If system_configurations table doesn't exist or there's a database error,
            // assume maintenance mode is disabled and continue
            return $next($request);
        }

        // FIRST: Skip maintenance mode for login/logout routes - users need to be able to log in!
        if ($request->routeIs('login') || 
            $request->routeIs('logout') || 
            $request->routeIs('password.*') ||
            $request->path() === 'login' ||
            str_starts_with($request->path(), 'api/')) {
            return $next($request);
        }

        // Skip maintenance mode for admin routes - they have their own role middleware
        if (str_starts_with($request->path(), 'admin/')) {
            return $next($request);
        }

        // Allow system admins to bypass maintenance mode
        // Check both default guard and personal_number guard to be safe
        $user = Auth::user() ?: Auth::guard('personal_number')->user();
        if ($user && $user->hasRole('system_admin')) {
            return $next($request);
        }

        // Check if the current IP is in the allowed IPs list
        try {
            $allowedIpsConfig = SystemConfiguration::where('key', 'maintenance_allowed_ips')->first();
            if ($allowedIpsConfig && !empty($allowedIpsConfig->value)) {
                $allowedIps = array_map('trim', explode(',', $allowedIpsConfig->value));
                $clientIp = $request->ip();
                
                if (in_array($clientIp, $allowedIps)) {
                    return $next($request);
                }
            }
        } catch (\Exception $e) {
            // If there's a database error, skip IP check
        }

        // Get maintenance message
        try {
            $messageConfig = SystemConfiguration::where('key', 'maintenance_message')->first();
            $message = $messageConfig ? $messageConfig->value : 'System is currently under maintenance. Please try again later.';
        } catch (\Exception $e) {
            $message = 'System is currently under maintenance. Please try again later.';
        }

        // Return maintenance page
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'System is under maintenance',
                'maintenance_message' => $message,
                'retry_after' => 3600, // 1 hour
            ], 503);
        }

        return Inertia::render('Maintenance', [
            'message' => $message,
            'title' => 'System Under Maintenance',
            'estimated_completion' => null,
        ])->toResponse($request)->setStatusCode(503);
    }
}
