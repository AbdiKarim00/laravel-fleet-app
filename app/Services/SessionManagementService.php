<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SessionManagementService
{
    /**
     * Log user session activity
     */
    public function logSessionActivity(User $user, Request $request, string $action): void
    {
        DB::table('user_sessions')->insert([
            'user_id' => $user->id,
            'session_id' => Session::getId(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'action' => $action,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
    }

    /**
     * Update session last activity
     */
    public function updateSessionActivity(string $sessionId): void
    {
        DB::table('user_sessions')
            ->where('session_id', $sessionId)
            ->update([
                'last_activity' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
    }

    /**
     * Get active sessions for a user
     */
    public function getActiveSessions(int $userId): array
    {
        return DB::table('user_sessions')
            ->where('user_id', $userId)
            ->where('action', '!=', 'logout')
            ->where('last_activity', '>', Carbon::now()->subMinutes(config('session.lifetime')))
            ->orderBy('last_activity', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Terminate specific session
     */
    public function terminateSession(string $sessionId): bool
    {
        // Update session record
        DB::table('user_sessions')
            ->where('session_id', $sessionId)
            ->update([
                'action' => 'terminated',
                'updated_at' => Carbon::now(),
            ]);

        // Remove from Laravel sessions table
        return DB::table('sessions')
            ->where('id', $sessionId)
            ->delete() > 0;
    }

    /**
     * Terminate all sessions for a user except current
     */
    public function terminateOtherSessions(int $userId, string $currentSessionId): int
    {
        $sessions = DB::table('user_sessions')
            ->where('user_id', $userId)
            ->where('session_id', '!=', $currentSessionId)
            ->where('action', '!=', 'logout')
            ->where('action', '!=', 'terminated')
            ->pluck('session_id');

        $terminated = 0;
        foreach ($sessions as $sessionId) {
            if ($this->terminateSession($sessionId)) {
                $terminated++;
            }
        }

        return $terminated;
    }

    /**
     * Check for concurrent sessions limit
     */
    public function checkConcurrentSessionsLimit(int $userId, int $maxSessions = 3): bool
    {
        $activeSessions = count($this->getActiveSessions($userId));
        return $activeSessions < $maxSessions;
    }

    /**
     * Clean expired sessions
     */
    public function cleanExpiredSessions(): int
    {
        $expiredTime = Carbon::now()->subMinutes(config('session.lifetime'));
        
        return DB::table('user_sessions')
            ->where('last_activity', '<', $expiredTime)
            ->where('action', '!=', 'logout')
            ->where('action', '!=', 'terminated')
            ->update([
                'action' => 'expired',
                'updated_at' => Carbon::now(),
            ]);
    }

    /**
     * Get session statistics
     */
    public function getSessionStatistics(): array
    {
        $now = Carbon::now();
        $sessionLifetime = config('session.lifetime');

        return [
            'active_sessions' => DB::table('user_sessions')
                ->where('last_activity', '>', $now->copy()->subMinutes($sessionLifetime))
                ->where('action', '!=', 'logout')
                ->where('action', '!=', 'terminated')
                ->count(),
            'total_sessions_today' => DB::table('user_sessions')
                ->whereDate('created_at', $now->toDateString())
                ->count(),
            'unique_users_today' => DB::table('user_sessions')
                ->whereDate('created_at', $now->toDateString())
                ->distinct('user_id')
                ->count('user_id'),
            'expired_sessions' => DB::table('user_sessions')
                ->where('action', 'expired')
                ->whereDate('updated_at', $now->toDateString())
                ->count(),
        ];
    }

    /**
     * Get user login history
     */
    public function getUserLoginHistory(int $userId, int $limit = 10): array
    {
        return DB::table('user_sessions')
            ->where('user_id', $userId)
            ->whereIn('action', ['login', 'logout', 'terminated', 'expired'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Detect suspicious login activity
     */
    public function detectSuspiciousActivity(int $userId, Request $request): array
    {
        $suspiciousActivities = [];
        $recentSessions = DB::table('user_sessions')
            ->where('user_id', $userId)
            ->where('created_at', '>', Carbon::now()->subHours(24))
            ->get();

        // Check for multiple IPs
        $uniqueIps = $recentSessions->pluck('ip_address')->unique();
        if ($uniqueIps->count() > 3) {
            $suspiciousActivities[] = [
                'type' => 'multiple_ips',
                'message' => 'Login from multiple IP addresses detected',
                'data' => $uniqueIps->toArray(),
            ];
        }

        // Check for unusual user agents
        $uniqueUserAgents = $recentSessions->pluck('user_agent')->unique();
        if ($uniqueUserAgents->count() > 2) {
            $suspiciousActivities[] = [
                'type' => 'multiple_devices',
                'message' => 'Login from multiple devices detected',
                'data' => $uniqueUserAgents->toArray(),
            ];
        }

        // Check for rapid login attempts
        $loginAttempts = $recentSessions->where('action', 'login')->count();
        if ($loginAttempts > 10) {
            $suspiciousActivities[] = [
                'type' => 'rapid_logins',
                'message' => 'Unusual number of login attempts detected',
                'data' => ['count' => $loginAttempts],
            ];
        }

        return $suspiciousActivities;
    }
}