<?php

namespace App\Observers;

use App\Models\Vehicle;
use App\Services\VehicleMetricsService;
use Illuminate\Support\Facades\Log;

class VehicleObserver
{
    /**
     * Handle the Vehicle "created" event.
     */
    public function created(Vehicle $vehicle): void
    {
        $this->invalidateVehicleMetricsCache('created', $vehicle);
    }

    /**
     * Handle the Vehicle "updated" event.
     */
    public function updated(Vehicle $vehicle): void
    {
        // Check if any cache-relevant fields were changed
        $cacheRelevantFields = [
            'asset_condition',
            'driver_id',
            'pool_id',
            'project_id',
            'date_of_disposal',
            'status',
            'registration_number',
            'make_model',
            'engine_number',
            'chassis_number'
        ];

        $hasRelevantChanges = false;
        $changes = [];
        
        // Check for changes in cache-relevant fields
        foreach ($cacheRelevantFields as $field) {
            if ($vehicle->wasChanged($field) || $vehicle->isDirty($field)) {
                $hasRelevantChanges = true;
                $changes[$field] = [
                    'old' => $vehicle->getOriginal($field),
                    'new' => $vehicle->getAttribute($field)
                ];
            }
        }

        if ($hasRelevantChanges) {
            $this->invalidateVehicleMetricsCache('updated', $vehicle, $changes);
        }
    }

    /**
     * Handle the Vehicle "deleted" event.
     */
    public function deleted(Vehicle $vehicle): void
    {
        $this->invalidateVehicleMetricsCache('deleted', $vehicle);
    }

    /**
     * Handle the Vehicle "restored" event.
     */
    public function restored(Vehicle $vehicle): void
    {
        $this->invalidateVehicleMetricsCache('restored', $vehicle);
    }

    /**
     * Handle the Vehicle "force deleted" event.
     */
    public function forceDeleted(Vehicle $vehicle): void
    {
        $this->invalidateVehicleMetricsCache('force_deleted', $vehicle);
    }

    /**
     * Invalidate vehicle metrics cache when relevant changes occur
     */
    private function invalidateVehicleMetricsCache(string $event, Vehicle $vehicle, array $changes = []): void
    {
        try {
            $vehicleMetricsService = app(VehicleMetricsService::class);
            $vehicleMetricsService->invalidateMetricsCache();

            Log::info('Vehicle metrics cache invalidated due to vehicle change', [
                'event' => $event,
                'vehicle_id' => $vehicle->id,
                'vehicle_registration' => $vehicle->registration_number,
                'changes' => $changes,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to invalidate vehicle metrics cache in observer', [
                'event' => $event,
                'vehicle_id' => $vehicle->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}