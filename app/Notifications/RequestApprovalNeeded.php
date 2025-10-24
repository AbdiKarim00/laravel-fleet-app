<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RequestApprovalNeeded extends Notification implements ShouldQueue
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
        $requester = $this->data['requester'];

        return (new MailMessage)
            ->subject('Approval Required - ' . $request['title'])
            ->greeting("Hello {$notifiable->name}!")
            ->line("A new request requires your approval.")
            ->line("Request: {$request['title']}")
            ->line("Requested by: {$requester['name']}")
            ->line("Priority: " . ucfirst($request['priority']))
            ->action('Review Request', url("/vehicle-requests/{$request['id']}"))
            ->line('Please review and approve or reject this request.');
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'request_approval_needed',
            'title' => 'Approval Required',
            'message' => "Request \"{$this->data['request']['title']}\" requires your approval",
            'request_id' => $this->data['request']['id'],
            'requester' => $this->data['requester']['name'],
            'priority' => $this->data['request']['priority'],
            'action_url' => "/vehicle-requests/{$this->data['request']['id']}",
            'is_urgent' => in_array($this->data['request']['priority'], ['high', 'urgent']),
        ];
    }
}