<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceJobResource extends JsonResource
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
            'vehicle_id' => $this->vehicle_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'scheduled_date' => optional($this->scheduled_date)->toDateString(),
            'due_date' => optional($this->due_date)->toDateString(),
            'completed_at' => optional($this->completed_at)->toDateTimeString(),
            'work_order_url' => $this->work_order_path ? asset('storage/'.$this->work_order_path) : null,
            'cost' => $this->cost,
            'vendor' => $this->vendor,
            'created_at' => optional($this->created_at)->toDateTimeString(),
            'updated_at' => optional($this->updated_at)->toDateTimeString(),
            'vehicle' => $this->whenLoaded('vehicle', function () {
                return [
                    'id' => $this->vehicle->id,
                    'registration_number' => $this->vehicle->registration_number,
                    'make_model' => $this->vehicle->make_model,
                ];
            }),
            'created_by' => $this->whenLoaded('createdBy', function () {
                return [
                    'id' => $this->createdBy->id,
                    'name' => $this->createdBy->name,
                ];
            }),
            'completed_by' => $this->whenLoaded('completedBy', function () {
                return $this->completedBy ? [
                    'id' => $this->completedBy->id,
                    'name' => $this->completedBy->name,
                ] : null;
            }),
        ];
    }
}
