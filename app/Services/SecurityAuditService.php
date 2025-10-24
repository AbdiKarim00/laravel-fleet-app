<?php

namespace App\Services;

use App\Models\LoginAttempt;
use App\Models\SecurityEvent;
use App\Models\UserActivity;
use App\Models\AccessChange;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Carbon\Carbon;

class SecurityAuditService
{
    /**
     * Detect suspicious activity for a user and IP
     */
    public static function detectSuspiciousActivity(int $userId, string $ipAddress): array
    {
        $suspiciousPatterns = [];
        
        // Check for rapid login attempts
        $recentAttempts = LoginAttempt::where('user_id', $userId)
            ->where('ip_address', $ipAddress)
            ->where('created_at', '>=', Carbon::now()->subMinutes(10))
            ->count();
        
        if ($recentAttempts > 5) {
            $suspiciousPatterns[] = [
                'type' => 'rapid_login_attempts',
                'severity' => 'high',
                'details' => "User {$userId} made {$recentAttempts} login attempts in 10 minutes from IP {$ipAddress}",
            ];
        }
        
        // Check for unusual activity hours
        $afterHoursActivity = UserActivity::byUser($userId)
            ->fromIp($ipAddress)
            ->where('created_at', '>=', Carbon::now()->subHours(24))
            ->whereRaw('HOUR(created_at) < 6 OR HOUR(created_at) > 22')
            ->count();
        
        if ($afterHoursActivity > 20) {
            $suspiciousPatterns[] = [
                'type' => 'after_hours_activity',
                'severity' => 'medium',
                'details' => "User {$userId} had {$afterHoursActivity} activities after hours from IP {$ipAddress}",
            ];
        }
        
        // Check for multiple failed logins from different IPs
        $failedFromDifferentIps = LoginAttempt::where('user_id', $userId)
            ->where('status', 'failed')
            ->where('created_at', '>=', Carbon::now()->subHours(1))
            ->distinct('ip_address')
            ->count();
        
        if ($failedFromDifferentIps > 3) {
            $suspiciousPatterns[] = [
                'type' => 'distributed_attack',
                'severity' => 'critical',
                'details' => "User {$userId} had failed logins from {$failedFromDifferentIps} different IPs in 1 hour",
            ];
        }
        
        return $suspiciousPatterns;
    }

    /**
     * Log a failed login attempt
     */
    public static function logFailedLoginAttempt(string $email, string $ipAddress, string $reason = 'Invalid credentials'): void
    {
        // Log the attempt
        AuditService::logLoginAttempt($email, 'failed', $reason);
        
        // Check if IP should be blocked
        $failedCount = LoginAttempt::getFailedAttemptsForIp($ipAddress, 1);
        
        if ($failedCount >= 5) {
            self::logSecurityThreat('brute_force_attack', 'high', [
                'ip_address' => $ipAddress,
                'email' => $email,
                'failed_attempts' => $failedCount,
                'description' => "Potential brute force attack detected from IP {$ipAddress}",
            ]);
        }
        
        // Check for credential stuffing (multiple emails from same IP)
        $emailsFromIp = LoginAttempt::where('ip_address', $ipAddress)
            ->where('status', 'failed')
            ->where('created_at', '>=', Carbon::now()->subHour())
            ->distinct('email')
            ->count();
        
        if ($emailsFromIp >= 10) {
            self::logSecurityThreat('credential_stuffing', 'high', [
                'ip_address' => $ipAddress,
                'unique_emails_attempted' => $emailsFromIp,
                'description' => "Credential stuffing attack detected from IP {$ipAddress}",
            ]);
        }
    }

    /**
     * Log a successful login
     */
    public static function logSuccessfulLogin(int $userId, string $ipAddress): void
    {
        AuditService::logLoginAttempt(
            User::find($userId)->email,
            'success',
            null,
            $userId
        );
        
        // Check for login from new location/device
        $previousLogins = LoginAttempt::where('user_id', $userId)
            ->where('status', 'success')
            ->where('ip_address', '!=', $ipAddress)
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->exists();
        
        if (!$previousLogins) {
            self::logSecurityEvent('new_device_login', 'medium', [
                'user_id' => $userId,
                'ip_address' => $ipAddress,
                'description' => "User logged in from new IP address: {$ipAddress}",
            ]);
        }
        
        // Log user activity
        AuditService::logActivity('login', 'User logged in successfully');
    }

    /**
     * Log privilege escalation
     */
    public static function logPrivilegeEscalation(int $userId, array $details): void
    {
        $user = User::find($userId);
        
        AuditService::logAccessChange(
            $userId,
            'privilege_escalation',
            'role',
            $details['old_role'] ?? 'unknown',
            $details['new_role'] ?? 'unknown',
            $details['reason'] ?? 'Privilege escalation detected'
        );
        
        self::logSecurityEvent('privilege_escalation', 'high', array_merge($details, [
            'user_id' => $userId,
            'user_email' => $user->email,
            'description' => "Privilege escalation detected for user {$user->email}",
        ]));
    }

    /**
     * Log unauthorized access attempt
     */
    public static function logUnauthorizedAccess(string $resource, array $details = []): void
    {
        $user = Auth::user();
        
        self::logSecurityEvent('unauthorized_access', 'high', array_merge($details, [
            'user_id' => $user?->id,
            'resource' => $resource,
            'url' => Request::fullUrl(),
            'method' => Request::method(),
            'description' => "Unauthorized access attempt to {$resource}",
        ]));
        
        AuditService::logActivity(
            'unauthorized_access',
            "Attempted to access {$resource} without permission",
            'security',
            null,
            $details
        );
    }

    /**
     * Get security metrics
     */
    public static function getSecurityMetrics(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        return [
            'login_attempts' => [
                'total' => LoginAttempt::where('created_at', '>=', $since)->count(),
                'successful' => LoginAttempt::successful()->where('created_at', '>=', $since)->count(),
                'failed' => LoginAttempt::failed()->where('created_at', '>=', $since)->count(),
                'blocked' => LoginAttempt::blocked()->where('created_at', '>=', $since)->count(),
            ],
            'security_events' => [
                'total' => SecurityEvent::where('created_at', '>=', $since)->count(),
                'critical' => SecurityEvent::where('severity', 'critical')->where('created_at', '>=', $since)->count(),
                'high' => SecurityEvent::where('severity', 'high')->where('created_at', '>=', $since)->count(),
                'medium' => SecurityEvent::where('severity', 'medium')->where('created_at', '>=', $since)->count(),
                'unresolved' => SecurityEvent::unresolved()->where('created_at', '>=', $since)->count(),
            ],
            'access_changes' => AccessChange::getChangeStats($days),
            'suspicious_ips' => LoginAttempt::getSuspiciousIps(24, 5),
            'threat_summary' => self::getThreatSummary($days),
        ];
    }

    /**
     * Get active threats
     */
    public static function getActiveThreats(): array
    {
        return SecurityEvent::unresolved()
            ->whereIn('severity', ['critical', 'high'])
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'type' => $event->event_type,
                    'severity' => $event->severity,
                    'description' => $event->details['description'] ?? 'Security threat detected',
                    'ip_address' => $event->ip_address,
                    'user_id' => $event->user_id,
                    'created_at' => $event->created_at->toISOString(),
                    'age_hours' => $event->created_at->diffInHours(Carbon::now()),
                ];
            })
            ->toArray();
    }

    /**
     * Get failed logins by IP
     */
    public static function getFailedLoginsByIp(string $ipAddress, int $hours = 24): array
    {
        return LoginAttempt::failed()
            ->fromIp($ipAddress)
            ->recent($hours)
            ->with('user')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($attempt) {
                return [
                    'email' => $attempt->email,
                    'user_id' => $attempt->user_id,
                    'failure_reason' => $attempt->failure_reason,
                    'user_agent' => $attempt->user_agent,
                    'created_at' => $attempt->created_at->toISOString(),
                ];
            })
            ->toArray();
    }

    /**
     * Block IP address
     */
    public static function blockIpAddress(string $ipAddress, string $reason = 'Suspicious activity'): void
    {
        // Log the blocking action
        self::logSecurityEvent('ip_blocked', 'medium', [
            'ip_address' => $ipAddress,
            'reason' => $reason,
            'description' => "IP address {$ipAddress} has been blocked due to: {$reason}",
        ]);
        
        // You could implement actual IP blocking logic here
        // For example, adding to a blacklist table or updating firewall rules
    }

    /**
     * Analyze user behavior patterns
     */
    public static function analyzeUserBehavior(int $userId, int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        $activities = UserActivity::byUser($userId)
            ->where('created_at', '>=', $since)
            ->get();
        
        $loginAttempts = LoginAttempt::where('user_id', $userId)
            ->where('created_at', '>=', $since)
            ->get();
        
        // Analyze patterns
        $patterns = [
            'login_frequency' => $loginAttempts->count(),
            'activity_frequency' => $activities->count(),
            'unique_ips' => $loginAttempts->pluck('ip_address')->unique()->count(),
            'after_hours_activity' => $activities->filter(function ($activity) {
                $hour = $activity->created_at->hour;
                return $hour < 6 || $hour > 22;
            })->count(),
            'weekend_activity' => $activities->filter(function ($activity) {
                return $activity->created_at->isWeekend();
            })->count(),
            'most_active_hours' => $activities->groupBy(function ($activity) {
                return $activity->created_at->hour;
            })->map->count()->sortDesc()->take(3)->keys()->toArray(),
        ];
        
        // Calculate risk score
        $riskScore = 0;
        if ($patterns['unique_ips'] > 5) $riskScore += 2;
        if ($patterns['after_hours_activity'] > 20) $riskScore += 3;
        if ($patterns['weekend_activity'] > 10) $riskScore += 1;
        
        $patterns['risk_score'] = min($riskScore, 10);
        $patterns['risk_level'] = $riskScore >= 7 ? 'high' : ($riskScore >= 4 ? 'medium' : 'low');
        
        return $patterns;
    }

    /**
     * Log a security event
     */
    private static function logSecurityEvent(string $eventType, string $severity, array $details = []): SecurityEvent
    {
        return AuditService::logSecurityEvent($eventType, $severity, $details);
    }

    /**
     * Log a security threat
     */
    private static function logSecurityThreat(string $threatType, string $severity, array $details = []): void
    {
        self::logSecurityEvent($threatType, $severity, array_merge($details, [
            'threat_detected' => true,
            'requires_attention' => $severity === 'critical' || $severity === 'high',
        ]));
    }

    /**
     * Get threat summary
     */
    private static function getThreatSummary(int $days): array
    {
        $since = Carbon::now()->subDays($days);
        
        $threats = SecurityEvent::where('created_at', '>=', $since)
            ->selectRaw('event_type, COUNT(*) as count, MAX(severity) as max_severity')
            ->groupBy('event_type')
            ->orderByDesc('count')
            ->get();
        
        return $threats->map(function ($threat) {
            return [
                'type' => $threat->event_type,
                'count' => $threat->count,
                'max_severity' => $threat->max_severity,
            ];
        })->toArray();
    }
}