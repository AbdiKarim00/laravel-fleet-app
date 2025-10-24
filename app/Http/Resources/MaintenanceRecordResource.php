<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class MaintenanceRecordResource extends JsonResource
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
            'maintenance_type' => $this->maintenance_type,
            'title' => $this->title,
            'description' => $this->description,
            'scheduled_date' => $this->scheduled_date ? $this->scheduled_date->format('Y-m-d') : null,
            'due_date' => $this->due_date ? $this->due_date->format('Y-m-d') : null,
            'completed_at' => $this->completed_at ? $this->completed_at->format('Y-m-d H:i:s') : null,
            'status' => $this->status,
            'priority' => $this->priority,
            'estimated_cost' => (float) $this->estimated_cost,
            'actual_cost' => (float) $this->actual_cost,
            'estimated_duration' => (int) $this->estimated_duration,
            'notes' => $this->notes,
            'requires_approval' => (bool) $this->requires_approval,
            'is_approved' => (bool) $this->is_approved,
            'approved_at' => $this->approved_at ? $this->approved_at->format('Y-m-d H:i:s') : null,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            
            // Relationships
            'vehicle' => $this->whenLoaded('vehicle', function () {
                return [
                    'id' => $this->vehicle->id,
                    'registration_number' => $this->vehicle->registration_number,
                    'make' => $this->vehicle->make,
                    'model' => $this->vehicle->model,
                    'year' => $this->vehicle->year,
                    'current_mileage' => (int) $this->vehicle->current_mileage,
                ];
            }),
            
            'assigned_mechanic' => $this->whenLoaded('assignedMechanic', function () {
                return $this->assignedMechanic ? [
                    'id' => $this->assignedMechanic->id,
                    'name' => $this->assignedMechanic->name,
                    'email' => $this->assignedMechanic->email,
                ] : null;
            }),
            
            'approver' => $this->whenLoaded('approver', function () {
                return $this->approver ? [
                    'id' => $this->approver->id,
                    'name' => $this->approver->name,
                    'email' => $this->approver->email,
                ] : null;
            }),
            
            'created_by_user' => $this->whenLoaded('createdBy', function () {
                return $this->createdBy ? [
                    'id' => $this->createdBy->id,
                    'name' => $this->createdBy->name,
                    'email' => $this->createdBy->email,
                ] : null;
            }),
            
            'documents' => $this->whenLoaded('documents', function () {
                return $this->documents->map(function ($document) {
                    return [
                        'id' => $document->id,
                        'title' => $document->title,
                        'document_type' => $document->document_type,
                        'file_name' => $document->file_name,
                        'file_url' => $document->file_url,
                        'file_type' => $document->file_type,
                        'file_size' => (int) $document->file_size,
                        'status' => $document->status,
                        'created_at' => $document->created_at->format('Y-m-d H:i:s'),
                    ];
                });
            }),
            
            'parts' => $this->whenLoaded('parts', function () {
                return $this->parts->map(function ($part) {
                    return [
                        'id' => $part->id,
                        'name' => $part->name,
                        'part_number' => $part->part_number,
                        'quantity' => (int) $part->pivot->quantity,
                        'unit_price' => (float) $part->pivot->unit_price,
                        'total_price' => (float) $part->pivot->total_price,
                    ];
                });
            }),
            
            'parent_record' => $this->whenLoaded('parentRecord', function () {
                return $this->parentRecord ? [
                    'id' => $this->parentRecord->id,
                    'title' => $this->parentRecord->title,
                    'status' => $this->parentRecord->status,
                    'scheduled_date' => $this->parentRecord->scheduled_date ? $this->parentRecord->scheduled_date->format('Y-m-d') : null,
                ] : null;
            }),
            
            'child_records' => $this->whenLoaded('childRecords', function () {
                return $this->childRecords->map(function ($child) {
                    return [
                        'id' => $child->id,
                        'title' => $child->title,
                        'status' => $child->status,
                        'scheduled_date' => $child->scheduled_date ? $child->scheduled_date->format('Y-m-d') : null,
                    ];
                });
            }),
            
            // Computed attributes
            'is_overdue' => $this->isOverdue(),
            'days_until_due' => $this->daysUntilDue(),
            'total_cost' => (float) $this->total_cost,
            'labor_cost' => (float) $this->labor_cost,
            'parts_cost' => (float) $this->parts_cost,
            'duration_in_hours' => $this->estimated_duration ? round($this->estimated_duration / 60, 2) : null,
        ];
    }
}
