<?php

namespace App\Notifications;

use App\Models\VehicleBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;

class VehicleBookingCompleted extends Notification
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
        $mileageText = $this->booking->actual_mileage
            ? 'Actual Mileage: ' . number_format($this->booking->actual_mileage, 1) . ' km'
            : 'Mileage not recorded';

        $fuelText = $this->booking->fuel_consumed
            ? 'Fuel Consumed: ' . number_format($this->booking->fuel_consumed, 1) . ' liters'
            : 'Fuel consumption not recorded';

        return (new MailMessage)
            ->subject('Vehicle Trip Completed')
            ->greeting('Hello ' . $notifiable->name)
            ->line('Your vehicle booking trip has been completed successfully.')
            ->line('**Trip Summary:**')
            ->line('Booking Number: ' . $this->booking->booking_number)
            ->line('Vehicle: ' . $this->booking->vehicle->registration_number)
            ->line('Trip Duration: ' . $this->booking->start_datetime->diffInHours($this->booking->end_datetime) . ' hours')
            ->line($mileageText)
            ->line($fuelText)
            ->when($this->booking->trip_notes, function ($mail) {
                return $mail->line('Trip Notes: ' . $this->booking->trip_notes);
            })
            ->when($this->booking->damage_reported, function ($mail) {
                return $mail->line('⚠️ Damage was reported during this trip. Please contact the transport office.');
            })
            ->action('View Trip Report', url('/bookings/' . $this->booking->id))
            ->line('Thank you for using the vehicle booking system.')
            ->line('We hope your trip was successful and safe.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_number' => $this->booking->booking_number,
            'vehicle_registration' => $this->booking->vehicle->registration_number,
            'actual_mileage' => $this->booking->actual_mileage,
            'fuel_consumed' => $this->booking->fuel_consumed,
            'damage_reported' => $this->booking->damage_reported,
            'status' => 'completed',
            'message' => 'Vehicle trip has been completed',
            'action_url' => '/bookings/' . $this->booking->id,
        ];
    }
}
