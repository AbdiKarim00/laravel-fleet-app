<?php

namespace App\Services;

use App\Models\User;
use App\Models\NotificationPreference;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Log;
use App\Notifications\RequestStatusChanged;
use App\Notifications\RequestApprovalNeeded;
use App\Notifications\RequestApproved;
use App\Notifications\RequestRejected;
use App\Notifications\VehicleAssigned;
use App\Notifications\LicenseExpiry;
use App\Notifications\ConflictDetected;
use App\Notifications\GenericNotification;
use App\Events\RealTimeNotification; // Added this line

class NotificationService
{
    /**
     * Send notification to user(s) based on their preferences
     */
    public function sendNotification(
        $users, 
        string $notificationType, 
        array $data, 
        bool $isUrgent = false
    ): array {
        $users = $this->normalizeUsers($users);
        $results = [];

        foreach ($users as $user) {
            $result = $this->sendToUser($user, $notificationType, $data, $isUrgent);
            $results[$user->id] = $result;
        }

        return [
            'total_users' => count($users),
            'successful_sends' => collect($results)->where('success', true)->count(),
            'failed_sends' => collect($results)->where('success', false)->count(),
            'results' => $results,
        ];
    }

    /**
     * Send notification to a single user
     */
    private function sendToUser(User $user, string $notificationType, array $data, bool $isUrgent): array
    {
        $preference = $this->getUserPreference($user, $notificationType);
        $channels = $this->determineChannels($preference, $isUrgent);
        
        $results = [];
        
        foreach ($channels as $channel) {
            try {
                $result = $this->sendViaChannel($user, $channel, $notificationType, $data, $isUrgent);
                $results[$channel] = $result;
            } catch (\Exception $e) {
                $results[$channel] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
                
                $this->logNotification($user, $notificationType, $channel, 'failed', [
                    'error' => $e->getMessage(),
                    'data' => $data,
                ]);
            }
        }

        return [
            'success' => collect($results)->contains('success', true),
            'channels' => $results,
        ];
    }

    /**
     * Send notification via specific channel
     */
    private function sendViaChannel(
        User $user, 
        string $channel, 
        string $notificationType, 
        array $data, 
        bool $isUrgent
    ): array {
        switch ($channel) {
            case 'email':
                return $this->sendEmail($user, $notificationType, $data, $isUrgent);
            
            case 'sms':
                return $this->sendSMS($user, $notificationType, $data, $isUrgent);
            
            case 'in_app':
                return $this->sendInApp($user, $notificationType, $data, $isUrgent);
            
            case 'push':
                return $this->sendPush($user, $notificationType, $data, $isUrgent);
            
            default:
                throw new \InvalidArgumentException("Unsupported channel: {$channel}");
        }
    }

    /**
     * Send email notification
     */
    private function sendEmail(User $user, string $notificationType, array $data, bool $isUrgent): array
    {
        $template = $this->getEmailTemplate($notificationType);
        $subject = $this->generateSubject($notificationType, $data, $isUrgent);
        $content = $this->generateEmailContent($notificationType, $data, $user);

        // Log the notification attempt
        $log = $this->logNotification($user, $notificationType, 'email', 'pending', [
            'recipient' => $user->email,
            'subject' => $subject,
            'content' => $content,
            'template' => $template,
        ]);

        try {
            // Send email using Laravel's mail system
            Mail::send($template, array_merge($data, ['user' => $user]), function ($message) use ($user, $subject) {
                $message->to($user->email, $user->name)
                        ->subject($subject);
            });

            $log->markAsSent();

            return [
                'success' => true,
                'log_id' => $log->id,
            ];
        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            throw $e;
        }
    }

    /**
     * Send SMS notification
     */
    private function sendSMS(User $user, string $notificationType, array $data, bool $isUrgent): array
    {
        if (!$user->phone) {
            throw new \Exception('User has no phone number');
        }

        $content = $this->generateSMSContent($notificationType, $data, $user);

        // Log the notification attempt
        $log = $this->logNotification($user, $notificationType, 'sms', 'pending', [
            'recipient' => $user->phone,
            'content' => $content,
        ]);

        try {
            // Here you would integrate with SMS service (Twilio, AWS SNS, etc.)
            // For now, we'll simulate the SMS sending
            $this->sendSMSViaProvider($user->phone, $content);

            $log->markAsSent();

            return [
                'success' => true,
                'log_id' => $log->id,
            ];
        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            throw $e;
        }
    }

    /**
     * Send in-app notification
     */
    private function sendInApp(User $user, string $notificationType, array $data, bool $isUrgent): array
    {
        $notificationClass = $this->getNotificationClass($notificationType);
        
        // Log the notification attempt
        $log = $this->logNotification($user, $notificationType, 'in_app', 'pending', [
            'data' => $data,
        ]);

        try {
            // Create database notification
            $user->notify(new $notificationClass($data));

            // Dispatch real-time event
            event(new RealTimeNotification($data, (string) $user->id));

            $log->markAsSent();

            return [
                'success' => true,
                'log_id' => $log->id,
            ];
        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            throw $e;
        }
    }

    /**
     * Send push notification
     */
    private function sendPush(User $user, string $notificationType, array $data, bool $isUrgent): array
    {
        $title = $this->generatePushTitle($notificationType, $data);
        $body = $this->generatePushBody($notificationType, $data, $user);

        // Log the notification attempt
        $log = $this->logNotification($user, $notificationType, 'push', 'pending', [
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);

        try {
            // Here you would integrate with push notification service (FCM, APNS, etc.)
            // For now, we'll simulate the push sending
            $this->sendPushViaProvider($user, $title, $body, $data);

            $log->markAsSent();

            return [
                'success' => true,
                'log_id' => $log->id,
            ];
        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            throw $e;
        }
    }

    /**
     * Get user's notification preference for a specific type
     */
    private function getUserPreference(User $user, string $notificationType): ?NotificationPreference
    {
        return NotificationPreference::forUser($user->id)
            ->byType($notificationType)
            ->first();
    }

    /**
     * Determine which channels to use based on preferences and urgency
     */
    private function determineChannels(?NotificationPreference $preference, bool $isUrgent): array
    {
        if (!$preference) {
            // Default channels if no preference set
            return $isUrgent ? ['email', 'in_app', 'sms'] : ['email', 'in_app'];
        }

        if (!$preference->is_enabled) {
            return $isUrgent ? ['in_app'] : []; // Always show urgent in-app
        }

        $channels = [];
        
        foreach ($preference->channels as $channel) {
            if ($preference->shouldSendNotification($channel) || $isUrgent) {
                $channels[] = $channel;
            }
        }

        // Always include in-app for urgent notifications
        if ($isUrgent && !in_array('in_app', $channels)) {
            $channels[] = 'in_app';
        }

        return $channels;
    }

    /**
     * Log notification attempt
     */
    private function logNotification(
        User $user, 
        string $notificationType, 
        string $channel, 
        string $status, 
        array $metadata = []
    ): NotificationLog {
        return NotificationLog::create([
            'user_id' => $user->id,
            'notification_type' => $notificationType,
            'channel' => $channel,
            'status' => $status,
            'recipient' => $this->getRecipientForChannel($user, $channel),
            'subject' => $metadata['subject'] ?? null,
            'content' => $metadata['content'] ?? null,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Get recipient address for channel
     */
    private function getRecipientForChannel(User $user, string $channel): string
    {
        return match($channel) {
            'email' => $user->email,
            'sms' => $user->phone ?? '',
            'in_app', 'push' => $user->id,
            default => '',
        };
    }

    /**
     * Get notification analytics
     */
    public function getNotificationAnalytics(array $filters = []): array
    {
        $query = NotificationLog::query();

        // Apply filters
        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('created_at', [$filters['start_date'], $filters['end_date']]);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['notification_type'])) {
            $query->where('notification_type', $filters['notification_type']);
        }

        $logs = $query->get();

        $totalNotifications = $logs->count();
        $successfulNotifications = $logs->where('status', 'sent')->count() + 
                                  $logs->where('status', 'delivered')->count();
        $failedNotifications = $logs->where('status', 'failed')->count() + 
                              $logs->where('status', 'bounced')->count();

        // Breakdown by channel
        $channelBreakdown = $logs->groupBy('channel')->map(function ($channelLogs) {
            $total = $channelLogs->count();
            $successful = $channelLogs->whereIn('status', ['sent', 'delivered'])->count();
            
            return [
                'total' => $total,
                'successful' => $successful,
                'failed' => $total - $successful,
                'success_rate' => $total > 0 ? ($successful / $total) * 100 : 0,
            ];
        });

        // Breakdown by type
        $typeBreakdown = $logs->groupBy('notification_type')->map->count();

        // Delivery times
        $avgDeliveryTime = $logs->whereNotNull('delivered_at')
            ->avg(function ($log) {
                return $log->created_at->diffInSeconds($log->delivered_at);
            });

        return [
            'total_notifications' => $totalNotifications,
            'successful_notifications' => $successfulNotifications,
            'failed_notifications' => $failedNotifications,
            'success_rate' => $totalNotifications > 0 ? ($successfulNotifications / $totalNotifications) * 100 : 0,
            'avg_delivery_time_seconds' => round($avgDeliveryTime ?? 0, 2),
            'channel_breakdown' => $channelBreakdown,
            'type_breakdown' => $typeBreakdown,
        ];
    }

    /**
     * Get user's unread notifications
     */
    public function getUnreadNotifications(User $user, int $limit = 10): Collection
    {
        return $user->unreadNotifications()
            ->limit($limit)
            ->get()
            ->map(function (DatabaseNotification $notification) {
                return [
                    'id' => $notification->id,
                    'type' => class_basename($notification->type),
                    'data' => $notification->data,
                    'created_at' => $notification->created_at,
                    'read_at' => $notification->read_at,
                ];
            });
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(User $user, string $notificationId): bool
    {
        $notification = $user->unreadNotifications()->find($notificationId);
        
        if ($notification) {
            $notification->markAsRead();
            return true;
        }

        return false;
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead(User $user): int
    {
        return $user->unreadNotifications()->update(['read_at' => now()]);
    }

    /**
     * Delete a specific notification for a user.
     */
    public function deleteNotification(User $user, string $notificationId): bool
    {
        $notification = $user->notifications()->find($notificationId);

        if ($notification) {
            $notification->delete();
            return true;
        }

        return false;
    }

    /**
     * Clear all read notifications for a user.
     */
    public function clearReadNotifications(User $user): int
    {
        return $user->readNotifications()->delete();
    }

    /**
     * Create or update user notification preferences
     */
    public function updatePreferences(User $user, array $preferences): array
    {
        $updated = [];

        foreach ($preferences as $type => $settings) {
            $preference = NotificationPreference::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'notification_type' => $type,
                ],
                [
                    'channels' => $settings['channels'] ?? ['email', 'in_app'],
                    'is_enabled' => $settings['is_enabled'] ?? true,
                    'settings' => $settings['settings'] ?? [],
                ]
            );

            $updated[] = $preference;
        }

        return $updated;
    }

    // Helper methods for content generation
    private function normalizeUsers($users): Collection
    {
        if ($users instanceof User) {
            return collect([$users]);
        }

        if (is_array($users)) {
            return collect($users);
        }

        if ($users instanceof Collection) {
            return $users;
        }

        return collect();
    }

    private function getEmailTemplate(string $notificationType): string
    {
        $templates = [
            'request_status_change' => 'emails.request-status-change',
            'request_approval_needed' => 'emails.request-approval-needed',
            'request_approved' => 'emails.request-approved',
            'request_rejected' => 'emails.request-rejected',
            'vehicle_assigned' => 'emails.vehicle-assigned',
            'license_expiry' => 'emails.license-expiry',
            'maintenance_due' => 'emails.maintenance-due',
            'conflict_detected' => 'emails.conflict-detected',
        ];

        return $templates[$notificationType] ?? 'emails.generic-notification';
    }

    private function generateSubject(string $notificationType, array $data, bool $isUrgent): string
    {
        $prefix = $isUrgent ? '[URGENT] ' : '';
        
        $subjects = [
            'request_status_change' => 'Request Status Updated',
            'request_approval_needed' => 'Approval Required',
            'request_approved' => 'Request Approved',
            'request_rejected' => 'Request Rejected',
            'vehicle_assigned' => 'Vehicle Assigned',
            'license_expiry' => 'License Expiry Notice',
            'maintenance_due' => 'Maintenance Due',
            'conflict_detected' => 'Conflict Detected',
        ];

        $subject = $subjects[$notificationType] ?? 'Fleet Management Notification';
        
        return $prefix . $subject;
    }

    private function generateEmailContent(string $notificationType, array $data, User $user): string
    {
        // This would typically use blade templates
        // For now, return a simple text version
        return "Dear {$user->name},\n\nYou have a new notification regarding: {$notificationType}\n\nBest regards,\nFleet Management System";
    }

    private function generateSMSContent(string $notificationType, array $data, User $user): string
    {
        $messages = [
            'request_approved' => "Your request has been approved. Check the app for details.",
            'request_rejected' => "Your request has been rejected. Check the app for details.",
            'vehicle_assigned' => "A vehicle has been assigned to your request.",
            'license_expiry' => "Your license expires soon. Please renew it.",
            'conflict_detected' => "A conflict has been detected with your request.",
        ];

        return $messages[$notificationType] ?? "You have a new fleet management notification.";
    }

    private function generatePushTitle(string $notificationType, array $data): string
    {
        $titles = [
            'request_approved' => 'Request Approved',
            'request_rejected' => 'Request Rejected',
            'vehicle_assigned' => 'Vehicle Assigned',
            'license_expiry' => 'License Expiry',
            'conflict_detected' => 'Conflict Detected',
        ];

        return $titles[$notificationType] ?? 'Fleet Notification';
    }

    private function generatePushBody(string $notificationType, array $data, User $user): string
    {
        return $this->generateSMSContent($notificationType, $data, $user);
    }

    private function getNotificationClass(string $notificationType): string
    {
        // Map notification types to notification classes
        $classes = [
            'request_status_change' => \App\Notifications\RequestStatusChanged::class,
            'request_approval_needed' => \App\Notifications\RequestApprovalNeeded::class,
            'request_approved' => \App\Notifications\RequestApproved::class,
            'request_rejected' => \App\Notifications\RequestRejected::class,
            'vehicle_assigned' => \App\Notifications\VehicleAssigned::class,
            'license_expiry' => \App\Notifications\LicenseExpiry::class,
            'conflict_detected' => \App\Notifications\ConflictDetected::class,
        ];

        return $classes[$notificationType] ?? \App\Notifications\GenericNotification::class;
    }

    private function sendSMSViaProvider(string $phone, string $content): void
    {
        // Simulate SMS sending - integrate with actual SMS provider
        Log::info("SMS sent to {$phone}: {$content}");
    }

    private function sendPushViaProvider(User $user, string $title, string $body, array $data): void
    {
        // Simulate push notification - integrate with actual push service
        Log::info("Push sent to user {$user->id}: {$title} - {$body}");
    }
}