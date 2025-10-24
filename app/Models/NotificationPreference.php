<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'notification_type',
        'channels',
        'is_enabled',
        'settings',
    ];

    protected $casts = [
        'channels' => 'array',
        'settings' => 'array',
        'is_enabled' => 'boolean',
    ];

    const CHANNELS = [
        'email' => 'Email',
        'sms' => 'SMS',
        'in_app' => 'In-App',
        'push' => 'Push Notification',
    ];

    const NOTIFICATION_TYPES = [
        'request_status_change' => 'Request Status Changes',
        'request_approval_needed' => 'Approval Required',
        'request_approved' => 'Request Approved',
        'request_rejected' => 'Request Rejected',
        'vehicle_assigned' => 'Vehicle Assigned',
        'driver_assigned' => 'Driver Assigned',
        'license_expiry' => 'License Expiry',
        'maintenance_due' => 'Maintenance Due',
        'conflict_detected' => 'Conflict Detected',
        'workflow_escalation' => 'Workflow Escalation',
        'pool_alert' => 'Pool Alert',
        'compliance_alert' => 'Compliance Alert',
        'performance_review' => 'Performance Review',
        'assignment_reminder' => 'Assignment Reminder',
        'system_maintenance' => 'System Maintenance',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('notification_type', $type);
    }

    public function hasChannel(string $channel): bool
    {
        return in_array($channel, $this->channels ?? []);
    }

    public function isInQuietHours(): bool
    {
        $settings = $this->settings ?? [];
        
        if (!isset($settings['quiet_hours_enabled']) || !$settings['quiet_hours_enabled']) {
            return false;
        }

        $now = now();
        $startTime = $settings['quiet_hours_start'] ?? '22:00';
        $endTime = $settings['quiet_hours_end'] ?? '08:00';

        $start = $now->copy()->setTimeFromTimeString($startTime);
        $end = $now->copy()->setTimeFromTimeString($endTime);

        // Handle overnight quiet hours
        if ($start->gt($end)) {
            return $now->gte($start) || $now->lte($end);
        }

        return $now->between($start, $end);
    }

    public function shouldSendNotification(string $channel): bool
    {
        if (!$this->is_enabled) {
            return false;
        }

        if (!$this->hasChannel($channel)) {
            return false;
        }

        // Check quiet hours for non-urgent notifications
        if ($channel !== 'in_app' && $this->isInQuietHours()) {
            $settings = $this->settings ?? [];
            $urgentOnly = $settings['quiet_hours_urgent_only'] ?? true;
            
            if ($urgentOnly) {
                return false; // Will be overridden for urgent notifications
            }
        }

        return true;
    }
}