<?php

namespace App\Notifications;

use App\Models\VehicleBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;

class VehicleBookingCancelled extends Notification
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
        $cancelledBy = $this->booking->canceller ? $this->booking->canceller->name : 'System';
        $reason = $this->booking->cancellation_reason ?? 'No reason provided';

        return (new MailMessage)
            ->subject('Vehicle Booking Cancelled')
            ->greeting('Hello ' . $notifiable->name)
            ->line('A vehicle booking has been cancelled.')
            ->line('**Booking Details:**')
            ->line('Booking Number: ' . $this->booking->booking_number)
            ->line('Vehicle: ' . $this->booking->vehicle->registration_number)
            ->line('Originally requested by: ' . $this->booking->user->name)
            ->line('Scheduled Date/Time: ' . $this->booking->start_datetime->format('M j, Y g:i A'))
            ->line('Cancelled by: ' . $cancelledBy)
            ->line('**Reason for Cancellation:**')
            ->line($reason)
            ->action('View Booking', url('/bookings/' . $this->booking->id))
            ->line('If this cancellation affects your plans, please contact the transport office to arrange alternative transportation.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_number' => $this->booking->booking_number,
            'vehicle_registration' => $this->booking->vehicle->registration_number,
            'cancelled_by' => $this->booking->canceller?->name,
            'cancellation_reason' => $this->booking->cancellation_reason,
            'status' => 'cancelled',
            'message' => 'Vehicle booking has been cancelled',
            'action_url' => '/bookings/' . $this->booking->id,
        ];
    }
}
