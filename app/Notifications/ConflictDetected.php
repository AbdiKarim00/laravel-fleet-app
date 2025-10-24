<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConflictDetected extends Notification implements ShouldQueue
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
        $conflict = $this->data['conflict'];

        $message = (new MailMessage)
            ->subject('Conflict Detected - ' . $conflict['title'])
            ->greeting("Hello {$notifiable->name}!")
            ->line("A conflict has been detected that may affect your request or assignment.")
            ->line("Conflict Type: {$conflict['type']}")
            ->line("Severity: " . ucfirst($conflict['severity']))
            ->line("Description: {$conflict['description']}");

        if ($conflict['severity'] === 'critical') {
            $message->error();
        }

        return $message->action('View Conflict Details', url("/conflict-management/{$conflict['id']}"))
            ->line('Please review the conflict and take appropriate action.');
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'conflict_detected',
            'title' => 'Conflict Detected',
            'message' => $this->data['conflict']['title'],
            'conflict_id' => $this->data['conflict']['id'],
            'conflict_type' => $this->data['conflict']['type'],
            'severity' => $this->data['conflict']['severity'],
            'description' => $this->data['conflict']['description'],
            'action_url' => "/conflict-management/{$this->data['conflict']['id']}",
            'is_urgent' => $this->data['conflict']['severity'] === 'critical',
        ];
    }
}