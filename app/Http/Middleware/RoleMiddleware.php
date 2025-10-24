<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();
        
        // Special case: If route is for transport_officer, deny system_admin
        if (in_array('transport_officer', $roles) && $user->hasRole('system_admin')) {
            abort(403, 'Unauthorized access. System administrators cannot access transport officer routes.');
        }
        
        // Check if user has any of the required roles
        if (!$user->hasAnyRole($roles)) {
            abort(403, 'Unauthorized access.');
        }

        return $next($request);
    }
}
