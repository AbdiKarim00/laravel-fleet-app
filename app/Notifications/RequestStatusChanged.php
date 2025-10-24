<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RequestStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private array $data
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $request = $this->data['request'];
        $oldStatus = $this->data['old_status'];
        $newStatus = $this->data['new_status'];

        return (new MailMessage)
            ->subject('Request Status Updated')
            ->greeting("Hello {$notifiable->name}!")
            ->line("Your request \"{$request['title']}\" status has been updated.")
            ->line("Previous Status: " . ucfirst($oldStatus))
            ->line("New Status: " . ucfirst($newStatus))
            ->action('View Request', url("/vehicle-requests/{$request['id']}"))
            ->line('Thank you for using our fleet management system!');
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'request_status_change',
            'title' => 'Request Status Updated',
            'message' => "Your request \"{$this->data['request']['title']}\" status changed to {$this->data['new_status']}",
            'request_id' => $this->data['request']['id'],
            'old_status' => $this->data['old_status'],
            'new_status' => $this->data['new_status'],
            'action_url' => "/vehicle-requests/{$this->data['request']['id']}",
        ];
    }
}