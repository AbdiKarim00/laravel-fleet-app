<?php

namespace App\Notifications;

use App\Models\VehicleBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;

class VehicleBookingCreated extends Notification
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
            ->subject('New Vehicle Booking Request')
            ->greeting('Hello ' . $notifiable->name)
            ->line('A new vehicle booking has been submitted and requires your attention.')
            ->line('**Booking Details:**')
            ->line('Booking Number: ' . $this->booking->booking_number)
            ->line('Vehicle: ' . $this->booking->vehicle->registration_number)
            ->line('Requested by: ' . $this->booking->user->name)
            ->line('Purpose: ' . ucfirst($this->booking->purpose))
            ->line('Date/Time: ' . $this->booking->start_datetime->format('M j, Y g:i A') . ' - ' . $this->booking->end_datetime->format('g:i A'))
            ->line('Duration: ' . $this->booking->start_datetime->diffInHours($this->booking->end_datetime) . ' hours')
            ->action('Review Booking', url('/bookings/' . $this->booking->id))
            ->line('Please review and approve or reject this booking request.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_number' => $this->booking->booking_number,
            'vehicle_registration' => $this->booking->vehicle->registration_number,
            'user_name' => $this->booking->user->name,
            'start_datetime' => $this->booking->start_datetime,
            'end_datetime' => $this->booking->end_datetime,
            'priority' => $this->booking->priority_level,
            'message' => 'New vehicle booking requires approval',
            'action_url' => '/bookings/' . $this->booking->id,
        ];
    }
}
