<?php

namespace App\Notifications;

use App\Models\AssignmentIncident;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentIncidentReported extends Notification
{
    use Queueable;

    public function __construct(
        private AssignmentIncident $incident
    ) {}

    /**
     * Get the notification's delivery channels.
     */
    public function via(mixed $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Assignment Incident Reported')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('A new incident has been reported for assignment #' . $this->incident->assignment_id)
            ->line('Incident Type: ' . $this->incident->incident_type_label)
            ->line('Severity: ' . $this->incident->severity_label)
            ->line('Description: ' . $this->incident->description)
            ->action('View Incident', url('/transport/incidents/' . $this->incident->id))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(mixed $notifiable): array
    {
        return [
            'incident_id' => $this->incident->id,
            'assignment_id' => $this->incident->assignment_id,
            'incident_type' => $this->incident->incident_type,
            'severity' => $this->incident->severity,
            'description' => $this->incident->description,
            'reported_by' => $this->incident->reportedBy->name ?? 'Unknown',
            'message' => 'New incident reported: ' . $this->incident->incident_type_label,
        ];
    }
}