<?php

namespace App\Notifications;

use App\Models\VehicleBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;

class VehicleBookingRejected extends Notification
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
        $reason = $this->booking->rejection_reason ?? 'No reason provided';

        return (new MailMessage)
            ->subject('Vehicle Booking Rejected')
            ->greeting('Hello ' . $notifiable->name)
            ->line('Unfortunately, your vehicle booking request has been rejected.')
            ->line('**Booking Details:**')
            ->line('Booking Number: ' . $this->booking->booking_number)
            ->line('Vehicle: ' . $this->booking->vehicle->registration_number)
            ->line('Requested Date/Time: ' . $this->booking->start_datetime->format('M j, Y g:i A'))
            ->line('Purpose: ' . ucfirst($this->booking->purpose))
            ->line('**Reason for Rejection:**')
            ->line($reason)
            ->action('View Booking', url('/bookings/' . $this->booking->id))
            ->line('You can modify your booking request and submit it again, or contact the transport office for assistance.')
            ->line('If you have questions about this decision, please reach out to the transport officer.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_number' => $this->booking->booking_number,
            'vehicle_registration' => $this->booking->vehicle->registration_number,
            'rejection_reason' => $this->booking->rejection_reason,
            'status' => 'rejected',
            'message' => 'Your vehicle booking has been rejected',
            'action_url' => '/bookings/' . $this->booking->id,
        ];
    }
}
