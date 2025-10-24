<?php

namespace App\Events;

use App\Models\Assignment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AssignmentEnded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Assignment $assignment
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('assignments'),
            new PrivateChannel('driver.' . $this->assignment->driver_id),
            new PrivateChannel('vehicle.' . $this->assignment->vehicle_id),
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'assignment' => [
                'id' => $this->assignment->id,
                'vehicle_id' => $this->assignment->vehicle_id,
                'driver_id' => $this->assignment->driver_id,
                'start_date' => $this->assignment->start_date,
                'end_date' => $this->assignment->end_date,
                'status' => $this->assignment->status,
                'end_reason' => $this->assignment->end_reason,
                'vehicle' => [
                    'id' => $this->assignment->vehicle->id,
                    'registration_number' => $this->assignment->vehicle->registration_number,
                    'make' => $this->assignment->vehicle->make,
                    'model' => $this->assignment->vehicle->model,
                ],
                'driver' => [
                    'id' => $this->assignment->driver->id,
                    'name' => $this->assignment->driver->name,
                    'personal_number' => $this->assignment->driver->personal_number,
                ],
            ],
            'timestamp' => now(),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'assignment.ended';
    }
}