<?php

namespace App\Http\Controllers;

use App\Services\SessionManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SessionManagementController extends Controller
{
    public function __construct(
        private SessionManagementService $sessionService
    ) {}

    /**
     * Show active sessions for the current user
     */
    public function index()
    {
        $user = Auth::user();
        $activeSessions = $this->sessionService->getActiveSessions($user->id);
        $loginHistory = $this->sessionService->getUserLoginHistory($user->id);

        return Inertia::render('Sessions/Index', [
            'activeSessions' => $activeSessions,
            'loginHistory' => $loginHistory,
            'currentSessionId' => session()->getId(),
            'userPreferences' => [
                'session_timeout_minutes' => $user->session_timeout_minutes ?? 60,
                'login_notifications_enabled' => $user->login_notifications_enabled ?? true,
            ],
        ]);
    }

    /**
     * Terminate a specific session
     */
    public function terminate(Request $request)
    {
        $request->validate([
            'session_id' => 'required|string',
        ]);

        $user = Auth::user();
        $currentSessionId = session()->getId();

        // Prevent terminating current session
        if ($request->session_id === $currentSessionId) {
            return back()->withErrors([
                'session' => 'Cannot terminate your current session. Use logout instead.'
            ]);
        }

        // Verify the session belongs to the current user
        $userSessions = collect($this->sessionService->getActiveSessions($user->id));
        $sessionExists = $userSessions->contains('session_id', $request->session_id);

        if (!$sessionExists) {
            return back()->withErrors([
                'session' => 'Session not found or already terminated.'
            ]);
        }

        if ($this->sessionService->terminateSession($request->session_id)) {
            return back()->with('success', 'Session terminated successfully.');
        }

        return back()->withErrors([
            'session' => 'Failed to terminate session.'
        ]);
    }

    /**
     * Terminate all other sessions
     */
    public function terminateOthers(Request $request)
    {
        $user = Auth::user();
        $currentSessionId = session()->getId();

        $terminatedCount = $this->sessionService->terminateOtherSessions($user->id, $currentSessionId);

        if ($terminatedCount > 0) {
            return back()->with('success', "Terminated {$terminatedCount} other sessions.");
        }

        return back()->with('info', 'No other active sessions found.');
    }

    /**
     * Get session status (AJAX endpoint)
     */
    public function status()
    {
        // Return JSON response even if not authenticated to avoid redirect issues
        if (!Auth::check()) {
            return response()->json([
                'authenticated' => false,
                'message' => 'Not authenticated'
            ], 200); // Return 200 to prevent frontend errors
        }

        $user = Auth::user();
        $sessionLifetime = config('session.lifetime') * 60; // Convert to seconds
        $lastActivity = session('last_activity', time());
        $timeRemaining = $sessionLifetime - (time() - $lastActivity);

        // Cache response for a short time to reduce server load
        $cacheKey = 'session_status_' . $user->id . '_' . session()->getId();
        $cached = cache()->get($cacheKey);
        
        if ($cached && $cached['expires_at'] > now()) {
            return response()->json($cached, 200, [
                'Content-Type' => 'application/json',
                'Cache-Control' => 'private, max-age=30', // Cache for 30 seconds
            ]);
        }

        $response = [
            'authenticated' => true,
            'time_remaining' => max(0, $timeRemaining),
            'expires_at' => now()->addSeconds($timeRemaining)->toISOString(),
            'warning' => $timeRemaining < 300, // 5 minutes warning
        ];

        // Cache the response for 30 seconds
        cache()->put($cacheKey, $response, 30);

        return response()->json($response, 200, [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'private, max-age=30',
        ]);
    }

    /**
     * Extend session (AJAX endpoint)
     */
    public function extend(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Not authenticated'], 401);
        }

        // Update last activity
        session(['last_activity' => time()]);
        
        // Update in database
        $this->sessionService->updateSessionActivity(session()->getId());

        $sessionLifetime = config('session.lifetime') * 60;
        
        return response()->json([
            'success' => true,
            'time_remaining' => $sessionLifetime,
            'expires_at' => now()->addSeconds($sessionLifetime)->toISOString(),
        ], 200, [
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     * Update session timeout preference
     */
    public function updateTimeout(Request $request)
    {
        $request->validate([
            'timeout_minutes' => 'required|integer|in:15,30,60,120,240',
        ]);

        $user = Auth::user();
        
        // Update user preference (you might want to add a user_preferences table)
        // For now, we'll store it in the user table or create a simple preference system
        $user->update([
            'session_timeout_minutes' => $request->timeout_minutes
        ]);

        return back()->with('success', "Session timeout updated to {$request->timeout_minutes} minutes.");
    }

    /**
     * Update login notification preference
     */
    public function updateNotifications(Request $request)
    {
        $request->validate([
            'login_notifications' => 'required|boolean',
        ]);

        $user = Auth::user();
        
        // Update user preference
        $user->update([
            'login_notifications_enabled' => $request->login_notifications
        ]);

        $status = $request->login_notifications ? 'enabled' : 'disabled';
        return back()->with('success', "Login notifications {$status}.");
    }
}