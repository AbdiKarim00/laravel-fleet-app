<?php

namespace App\Notifications;

use App\Models\VehicleBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;

class VehicleBookingDispatched extends Notification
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
            ->subject('Vehicle Dispatched - Ready for Collection')
            ->greeting('Hello ' . $notifiable->name)
            ->line('Your approved vehicle booking has been dispatched and is ready for collection.')
            ->line('**Booking Details:**')
            ->line('Booking Number: ' . $this->booking->booking_number)
            ->line('Vehicle: ' . $this->booking->vehicle->registration_number . ' (' . $this->booking->vehicle->make_model . ')')
            ->when($this->booking->driver, function ($mail) {
                return $mail->line('Driver: ' . $this->booking->driver->name . ' (License: ' . $this->booking->driver->license_number . ')');
            })
            ->line('Collection Time: ' . $this->booking->start_datetime->format('M j, Y g:i A'))
            ->line('Return Time: ' . $this->booking->end_datetime->format('M j, Y g:i A'))
            ->line('Pickup Location: ' . ($this->booking->pickup_location ?? 'Main Transport Office'))
            ->when($this->booking->fuel_card_required, function ($mail) {
                return $mail->line('⚠️ Fuel card will be provided with the vehicle');
            })
            ->action('View Trip Details', url('/bookings/' . $this->booking->id))
            ->line('Please collect the vehicle at the scheduled time.')
            ->line('Remember to conduct the pre-trip inspection and report any issues immediately.')
            ->line('Safe travels!');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_number' => $this->booking->booking_number,
            'vehicle_registration' => $this->booking->vehicle->registration_number,
            'start_datetime' => $this->booking->start_datetime,
            'status' => 'dispatched',
            'message' => 'Your vehicle has been dispatched and is ready for collection',
            'action_url' => '/bookings/' . $this->booking->id,
        ];
    }
}
