<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\AccessChange;
use App\Models\UserActivity;
use App\Models\SystemEvent;
use App\Models\SecurityEvent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Carbon\Carbon;

class AuditService
{
    /**
     * Log a user action
     */
    public static function logUserAction(string $action, array $details = []): void
    {
        $user = Auth::user();
        
        AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'auditable_type' => $details['model'] ?? null,
            'auditable_id' => $details['id'] ?? null,
            'old_values' => $details['old_values'] ?? null,
            'new_values' => $details['new_values'] ?? null,
            'url' => Request::fullUrl(),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'metadata' => array_merge($details, [
                'timestamp' => Carbon::now()->toISOString(),
                'session_id' => session()->getId(),
            ]),
        ]);
    }

    /**
     * Log a system event
     */
    public static function logSystemEvent(
        string $eventType,
        string $severity = 'info',
        string $title = null,
        string $description = null,
        array $metadata = [],
        string $category = 'system'
    ): SystemEvent {
        return SystemEvent::createEvent(
            $eventType,
            $severity,
            $title ?? ucfirst(str_replace('_', ' ', $eventType)),
            $description ?? "System event: {$eventType}",
            $metadata,
            $category,
            0,
            'audit_service'
        );
    }

    /**
     * Log a security event
     */
    public static function logSecurityEvent(
        string $eventType,
        string $severity,
        array $details = []
    ): SecurityEvent {
        $user = Auth::user();
        
        return SecurityEvent::create([
            'event_type' => $eventType,
            'severity' => $severity,
            'user_id' => $user?->id,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'details' => array_merge($details, [
                'url' => Request::fullUrl(),
                'method' => Request::method(),
                'timestamp' => Carbon::now()->toISOString(),
            ]),
            'resolved' => false,
        ]);
    }

    /**
     * Log an access change
     */
    public static function logAccessChange(
        int $userId,
        string $changeType,
        string $fieldName,
        $oldValue,
        $newValue,
        string $reason = null
    ): AccessChange {
        $user = Auth::user();
        
        return AccessChange::create([
            'user_id' => $userId,
            'changed_by' => $user?->id,
            'change_type' => $changeType,
            'field_name' => $fieldName,
            'old_value' => is_array($oldValue) ? $oldValue : [$oldValue],
            'new_value' => is_array($newValue) ? $newValue : [$newValue],
            'reason' => $reason,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'metadata' => [
                'url' => Request::fullUrl(),
                'method' => Request::method(),
                'timestamp' => Carbon::now()->toISOString(),
            ],
        ]);
    }

    /**
     * Log a login attempt
     */
    public static function logLoginAttempt(
        string $email,
        string $status,
        string $reason = null,
        int $userId = null
    ): LoginAttempt {
        return LoginAttempt::create([
            'user_id' => $userId,
            'email' => $email,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'status' => $status,
            'failure_reason' => $reason,
            'session_id' => $status === 'success' ? session()->getId() : null,
            'metadata' => [
                'url' => Request::fullUrl(),
                'method' => Request::method(),
                'timestamp' => Carbon::now()->toISOString(),
                'device_type' => self::detectDeviceType(Request::userAgent()),
                'browser' => self::detectBrowser(Request::userAgent()),
            ],
            'created_at' => Carbon::now(),
        ]);
    }

    /**
     * Log user activity
     */
    public static function logActivity(
        string $activityType,
        string $description = null,
        string $resourceType = null,
        int $resourceId = null,
        array $metadata = []
    ): UserActivity {
        $user = Auth::user();
        
        return UserActivity::create([
            'user_id' => $user?->id,
            'activity_type' => $activityType,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'action' => $activityType,
            'description' => $description ?? ucfirst(str_replace('_', ' ', $activityType)),
            'url' => Request::fullUrl(),
            'method' => Request::method(),
            'metadata' => array_merge($metadata, [
                'timestamp' => Carbon::now()->toISOString(),
                'session_id' => session()->getId(),
            ]),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => Carbon::now(),
        ]);
    }

    /**
     * Get audit trail for a user
     */
    public static function getAuditTrail(int $userId, int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        $auditLogs = AuditLog::where('user_id', $userId)
            ->where('created_at', '>=', $since)
            ->orderByDesc('created_at')
            ->get();
        
        $activities = UserActivity::byUser($userId)
            ->where('created_at', '>=', $since)
            ->orderByDesc('created_at')
            ->get();
        
        $accessChanges = AccessChange::byUser($userId)
            ->where('created_at', '>=', $since)
            ->orderByDesc('created_at')
            ->get();
        
        return [
            'audit_logs' => $auditLogs->toArray(),
            'activities' => $activities->toArray(),
            'access_changes' => $accessChanges->toArray(),
            'summary' => [
                'total_actions' => $auditLogs->count() + $activities->count(),
                'access_changes' => $accessChanges->count(),
                'date_range' => [
                    'from' => $since->toISOString(),
                    'to' => Carbon::now()->toISOString(),
                ],
            ],
        ];
    }

    /**
     * Get system events
     */
    public static function getSystemEvents(int $days = 7): array
    {
        return SystemEvent::where('created_at', '>=', Carbon::now()->subDays($days))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    /**
     * Get security summary
     */
    public static function getSecuritySummary(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        return [
            'login_attempts' => LoginAttempt::getLoginStats($days),
            'security_events' => SecurityEvent::where('created_at', '>=', $since)->count(),
            'access_changes' => AccessChange::getChangeStats($days),
            'system_events' => SystemEvent::getEventStats($days),
            'suspicious_ips' => LoginAttempt::getSuspiciousIps(24, 5),
            'active_alerts' => SystemEvent::getActiveAlerts(),
        ];
    }

    /**
     * Detect device type from user agent
     */
    private static function detectDeviceType(string $userAgent): string
    {
        if (preg_match('/Mobile|Android|iPhone|iPad/', $userAgent)) {
            return 'mobile';
        } elseif (preg_match('/Tablet|iPad/', $userAgent)) {
            return 'tablet';
        }
        return 'desktop';
    }

    /**
     * Detect browser from user agent
     */
    private static function detectBrowser(string $userAgent): string
    {
        if (preg_match('/Chrome/', $userAgent)) {
            return 'Chrome';
        } elseif (preg_match('/Firefox/', $userAgent)) {
            return 'Firefox';
        } elseif (preg_match('/Safari/', $userAgent)) {
            return 'Safari';
        } elseif (preg_match('/Edge/', $userAgent)) {
            return 'Edge';
        }
        return 'Unknown';
    }

    /**
     * Clean up old audit data
     */
    public static function cleanupOldData(int $daysToKeep = 90): array
    {
        $cutoffDate = Carbon::now()->subDays($daysToKeep);
        
        $deleted = [
            'audit_logs' => AuditLog::where('created_at', '<', $cutoffDate)->delete(),
            'login_attempts' => LoginAttempt::where('created_at', '<', $cutoffDate)->delete(),
            'user_activities' => UserActivity::where('created_at', '<', $cutoffDate)->delete(),
            'access_changes' => AccessChange::where('created_at', '<', $cutoffDate)->delete(),
            'system_events' => SystemEvent::resolved()
                ->where('created_at', '<', $cutoffDate)
                ->delete(),
        ];
        
        self::logSystemEvent(
            'audit_cleanup',
            'info',
            'Audit Data Cleanup',
            "Cleaned up audit data older than {$daysToKeep} days",
            $deleted
        );
        
        return $deleted;
    }
}