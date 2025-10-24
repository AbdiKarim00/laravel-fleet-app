<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class LoginController extends Controller
{
    /**
     * Show the login form
     */
    public function showLoginForm()
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Handle login attempt
     */
    public function login(Request $request)
    {
        // Validate input
        $request->validate([
            'personal_number' => 'required|string',
            'password' => 'required|string',
        ]);

        // Find user for logging purposes with role relationship
        $user = User::with('role')->where('personal_number', $request->personal_number)->first();

        // Simple authentication attempt
        if (Auth::attempt([
            'personal_number' => $request->personal_number,
            'password' => $request->password,
        ], $request->boolean('remember'))) {
            
            $request->session()->regenerate();
            
            // Log successful login
            SecurityEvent::create([
                'event_type' => 'successful_login',
                'severity' => 'low',
                'user_id' => auth()->user()->id, // Use the actual numeric ID
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'details' => [
                    'personal_number' => $request->personal_number,
                    'timestamp' => now()->toISOString(),
                ],
            ]);
            
            return redirect()->intended('/dashboard');
        }

        // Log failed login attempt
        SecurityEvent::create([
            'event_type' => 'failed_login',
            'severity' => 'medium',
            'user_id' => $user?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'details' => [
                'attempted_personal_number' => $request->personal_number,
                'timestamp' => now()->toISOString(),
                'reason' => 'invalid_credentials',
            ],
        ]);

        // Login failed
        throw ValidationException::withMessages([
            'personal_number' => 'The provided credentials do not match our records.',
        ]);
    }

    /**
     * Handle logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect('/login')->with('success', 'You have been logged out successfully.');
    }
}