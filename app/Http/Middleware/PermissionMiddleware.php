<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, ...$permissions): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();
        
        foreach ($permissions as $permission) {
            if (!$user->hasPermission($permission)) {
                abort(403, 'Insufficient permissions.');
            }
        }

        return $next($request);
    }
}
