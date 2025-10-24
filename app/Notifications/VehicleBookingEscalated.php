<?php

namespace App\Notifications;

use App\Models\VehicleBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;

class VehicleBookingEscalated extends Notification
{
    use Queueable;

    public function __construct(
        public VehicleBooking $booking
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Vehicle Booking Escalated for Your Attention')
            ->greeting('Hello ' . $notifiable->name)
            ->line('A vehicle booking has been escalated to your level for approval.')
            ->line('**Booking Details:**')
            ->line('Booking Number: ' . $this->booking->booking_number)
            ->line('Vehicle: ' . $this->booking->vehicle->registration_number)
            ->line('Requested by: ' . $this->booking->user->name)
            ->line('Department: ' . $this->booking->department->name)
            ->line('Date/Time: ' . $this->booking->start_datetime->format('M j, Y g:i A') . ' - ' . $this->booking->end_datetime->format('g:i A'))
            ->line('Purpose: ' . ucfirst($this->booking->purpose))
            ->line('Priority: ' . ucfirst($this->booking->priority_level))
            ->line('**Escalation Note:** This booking was previously reviewed at a lower level and requires your attention.')
            ->action('Review & Approve', url('/bookings/' . $this->booking->id))
            ->line('Please review this escalated booking and provide your decision promptly.')
            ->line('This booking has been pending for ' . $this->booking->created_at->diffInDays(now()) . ' days.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_number' => $this->booking->booking_number,
            'vehicle_registration' => $this->booking->vehicle->registration_number,
            'user_name' => $this->booking->user->name,
            'priority' => $this->booking->priority_level,
            'days_pending' => $this->booking->created_at->diffInDays(now()),
            'message' => 'Vehicle booking has been escalated for your approval',
            'action_url' => '/bookings/' . $this->booking->id,
        ];
    }
}
