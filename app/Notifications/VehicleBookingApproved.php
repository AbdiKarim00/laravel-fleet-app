<?php

namespace App\Notifications;

use App\Models\VehicleBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;

class VehicleBookingApproved extends Notification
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
            ->subject('Vehicle Booking Approved')
            ->greeting('Hello ' . $notifiable->name)
            ->line('Great news! Your vehicle booking has been approved.')
            ->line('**Booking Details:**')
            ->line('Booking Number: ' . $this->booking->booking_number)
            ->line('Vehicle: ' . $this->booking->vehicle->registration_number . ' (' . $this->booking->vehicle->make_model . ')')
            ->line('Date/Time: ' . $this->booking->start_datetime->format('M j, Y g:i A') . ' - ' . $this->booking->end_datetime->format('g:i A'))
            ->line('Duration: ' . $this->booking->start_datetime->diffInHours($this->booking->end_datetime) . ' hours')
            ->line('Purpose: ' . ucfirst($this->booking->purpose))
            ->when($this->booking->driver, function ($mail) {
                return $mail->line('Driver: ' . $this->booking->driver->name);
            })
            ->action('View Booking', url('/bookings/' . $this->booking->id))
            ->line('Your vehicle will be ready for pickup at the scheduled time.')
            ->line('Please ensure you have all necessary documentation and arrive on time.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_number' => $this->booking->booking_number,
            'vehicle_registration' => $this->booking->vehicle->registration_number,
            'start_datetime' => $this->booking->start_datetime,
            'status' => 'approved',
            'message' => 'Your vehicle booking has been approved',
            'action_url' => '/bookings/' . $this->booking->id,
        ];
    }
}
