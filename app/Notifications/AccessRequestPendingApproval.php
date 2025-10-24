<?php

namespace App\Notifications;

use App\Models\AccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccessRequestPendingApproval extends Notification
{
    use Queueable;

    public function __construct(
        public AccessRequest $accessRequest
    ) {}

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Access Request Pending Approval')
            ->line("A new access request requires your approval.")
            ->line("**Requester:** {$this->accessRequest->name}")
            ->line("**Email:** {$this->accessRequest->email}")
            ->line("**Department:** {$this->accessRequest->department}")
            ->line("**Requested Role:** {$this->accessRequest->requested_role}")
            ->line("**Priority:** {$this->accessRequest->getFormattedPriority()}")
            ->line("**Justification:** {$this->accessRequest->reason}")
            ->action('Review Request', url("/admin/access-requests/{$this->accessRequest->id}"))
            ->line('Please review and approve or reject this request.');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Access Request Pending Approval',
            'message' => "#{$this->accessRequest->id} - {$this->accessRequest->name} ({$this->accessRequest->email}) requesting {$this->accessRequest->requested_role}",
            'type' => 'warning',
            'action_url' => "/admin/access-requests/{$this->accessRequest->id}",
            'request_id' => $this->accessRequest->id,
            'priority' => $this->accessRequest->priority,
            'requester_name' => $this->accessRequest->name,
            'requester_email' => $this->accessRequest->email,
            'requested_role' => $this->accessRequest->requested_role,
            'department' => $this->accessRequest->department,
        ];
    }

    /**
     * Get the notification's database type.
     */
    public function databaseType(object $notifiable): string
    {
        return 'access_request_pending_approval';
    }
}