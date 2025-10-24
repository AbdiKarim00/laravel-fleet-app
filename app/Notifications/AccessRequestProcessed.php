<?php

namespace App\Notifications;

use App\Models\AccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccessRequestProcessed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public AccessRequest $accessRequest,
        public string $action // 'approved' or 'rejected'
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
        $subject = $this->action === 'approved' 
            ? 'Access Request Approved' 
            : 'Access Request Rejected';

        $message = (new MailMessage)
            ->subject($subject)
            ->line("Your access request has been {$this->action}.")
            ->line("**Request ID:** #{$this->accessRequest->id}")
            ->line("**Requested Role:** {$this->accessRequest->requested_role}")
            ->line("**Department:** {$this->accessRequest->department}");

        if ($this->action === 'approved') {
            $message->line('Your account will be provisioned shortly. You will receive login credentials via email.');
        } else {
            $message->line("**Reason:** {$this->accessRequest->rejection_reason}");
        }

        return $message->action('View Request Status', url("/access-request/status/{$this->accessRequest->id}"));
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->action === 'approved' ? 'Access Request Approved' : 'Access Request Rejected',
            'message' => "Your access request #{$this->accessRequest->id} for {$this->accessRequest->requested_role} has been {$this->action}.",
            'type' => $this->action === 'approved' ? 'success' : 'error',
            'action_url' => "/access-request/status/{$this->accessRequest->id}",
            'request_id' => $this->accessRequest->id,
            'action' => $this->action,
            'requested_role' => $this->accessRequest->requested_role,
        ];
    }

    /**
     * Get the notification's database type.
     */
    public function databaseType(object $notifiable): string
    {
        return 'access_request_processed';
    }
}