<?php

namespace App\Notifications;

use App\Models\AssignmentIncident;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentIncidentResolved extends Notification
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
            ->subject('Assignment Incident Resolved')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('An incident has been resolved for assignment #' . $this->incident->assignment_id)
            ->line('Incident Type: ' . $this->incident->incident_type_label)
            ->line('Severity: ' . $this->incident->severity_label)
            ->line('Resolution Notes: ' . $this->incident->resolution_notes)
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
            'resolution_notes' => $this->incident->resolution_notes,
            'resolved_by' => $this->incident->resolvedBy->name ?? 'Unknown',
            'message' => 'Incident resolved: ' . $this->incident->incident_type_label,
        ];
    }
}