<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class VehicleResource extends JsonResource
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
            'registration_number' => $this->registration_number,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year,
            'vin' => $this->vin,
            'engine_number' => $this->engine_number,
            'color' => $this->color,
            'fuel_type' => $this->fuel_type,
            'transmission_type' => $this->transmission_type,
            'purchase_date' => $this->purchase_date ? $this->purchase_date->format('Y-m-d') : null,
            'purchase_price' => $this->purchase_price,
            'current_mileage' => (int) $this->current_mileage,
            'next_service_mileage' => (int) $this->next_service_mileage,
            'last_service_date' => $this->last_service_date ? $this->last_service_date->format('Y-m-d') : null,
            'insurance_provider' => $this->insurance_provider,
            'insurance_policy_number' => $this->insurance_policy_number,
            'insurance_expiry_date' => $this->insurance_expiry_date ? $this->insurance_expiry_date->format('Y-m-d') : null,
            'status' => $this->status,
            'condition' => $this->condition,
            'notes' => $this->notes,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            
            // Relationships
            'assigned_driver' => $this->whenLoaded('assignedDriver', function () {
                return [
                    'id' => $this->assignedDriver->id,
                    'name' => $this->assignedDriver->name,
                    'email' => $this->assignedDriver->email,
                ];
            }),
            
            'assigned_department' => $this->whenLoaded('assignedDepartment', function () {
                return [
                    'id' => $this->assignedDepartment->id,
                    'name' => $this->assignedDepartment->name,
                ];
            }),
            
            // Additional computed attributes
            'is_due_for_service' => $this->isDueForService(),
            'has_expired_documents' => $this->hasExpiredDocuments(),
            'has_documents_expiring_soon' => $this->hasDocumentsExpiringSoon(),
            'next_maintenance' => $this->whenLoaded('maintenanceRecords', function () {
                $nextMaintenance = $this->maintenanceRecords
                    ->whereIn('status', ['PENDING', 'IN_PROGRESS'])
                    ->sortBy('scheduled_date')
                    ->first();
                
                return $nextMaintenance ? [
                    'id' => $nextMaintenance->id,
                    'title' => $nextMaintenance->title,
                    'scheduled_date' => $nextMaintenance->scheduled_date->format('Y-m-d'),
                    'status' => $nextMaintenance->status,
                    'priority' => $nextMaintenance->priority,
                ] : null;
            }),
            
            'recent_maintenance' => $this->whenLoaded('maintenanceRecords', function () {
                return $this->maintenanceRecords
                    ->where('status', 'COMPLETED')
                    ->sortByDesc('completed_at')
                    ->take(3)
                    ->map(function ($record) {
                        return [
                            'id' => $record->id,
                            'title' => $record->title,
                            'completed_at' => $record->completed_at ? $record->completed_at->format('Y-m-d') : null,
                            'status' => $record->status,
                            'cost' => $record->actual_cost,
                        ];
                    })->values();
            }),
            
            'documents_summary' => $this->whenLoaded('documents', function () {
                $documents = $this->documents->groupBy('document_type');
                
                return [
                    'total' => $this->documents->count(),
                    'by_type' => $documents->map(function ($docs, $type) {
                        $expired = $docs->where('status', 'EXPIRED')->count();
                        $expiring = $docs->where('status', 'EXPIRING_SOON')->count();
                        
                        return [
                            'type' => $type,
                            'count' => $docs->count(),
                            'expired' => $expired,
                            'expiring' => $expiring,
                        ];
                    })->values(),
                ];
            }),
        ];
    }
}
