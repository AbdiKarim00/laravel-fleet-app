<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'trip_id' => $this->trip_id,
            'status_update' => $this->status_update,
            'status_label' => $this->status_label,
            'status_color' => $this->status_color,
            'status_icon' => $this->getStatusIcon(),
            'location' => $this->location,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'address' => $this->address,
            'has_gps' => $this->has_gps,
            'logged_at' => $this->logged_at->toISOString(),
            'actual_time' => $this->actual_time?->toISOString(),
            'time_since' => $this->time_since,
            'remarks' => $this->remarks,
            'metadata' => $this->metadata,
            'update_source' => $this->update_source,
            'source_label' => $this->source_label,
            'is_verified' => $this->is_verified,
            'verified_at' => $this->verified_at?->toISOString(),
            'is_major_update' => $this->isMajorUpdate(),
            
            // Relationships
            'logged_by' => $this->whenLoaded('loggedBy', function () {
                return [
                    'id' => $this->loggedBy->id,
                    'name' => $this->loggedBy->name,
                    'email' => $this->loggedBy->email,
                ];
            }),
            
            'verified_by' => $this->whenLoaded('verifiedBy', function () {
                return [
                    'id' => $this->verifiedBy->id,
                    'name' => $this->verifiedBy->name,
                    'email' => $this->verifiedBy->email,
                ];
            }),
            
            'trip' => $this->whenLoaded('trip', function () {
                return [
                    'id' => $this->trip->id,
                    'origin' => $this->trip->origin,
                    'destination' => $this->trip->destination,
                    'status' => $this->trip->status,
                    'departure_time' => $this->trip->departure_time->toISOString(),
                    'driver' => $this->trip->assignment?->driver ? [
                        'id' => $this->trip->assignment->driver->id,
                        'name' => $this->trip->assignment->driver->name,
                        'license_number' => $this->trip->assignment->driver->license_number,
                    ] : null,
                    'vehicle' => $this->trip->assignment?->vehicle ? [
                        'id' => $this->trip->assignment->vehicle->id,
                        'registration_number' => $this->trip->assignment->vehicle->registration_number,
                        'make' => $this->trip->assignment->vehicle->make,
                        'model' => $this->trip->assignment->vehicle->model,
                    ] : null,
                ];
            }),
            
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}