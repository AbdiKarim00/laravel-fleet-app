<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\VehicleConditionHistory;
use App\Models\Alert;
use App\Models\Maintenance;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class VehicleConditionService
{
    /**
     * Update vehicle condition and log history
     */
    public function updateCondition(Vehicle $vehicle, string $newCondition, ?string $reason = null, ?int $userId = null): VehicleConditionHistory
    {
        $oldCondition = $vehicle->asset_condition;
        
        // Update vehicle condition
        $vehicle->update(['asset_condition' => $newCondition]);
        
        // Log condition change
        $conditionHistory = VehicleConditionHistory::create([
            'vehicle_id' => $vehicle->id,
            'old_condition' => $oldCondition,
            'new_condition' => $newCondition,
            'changed_by' => $userId ?? auth()->id(),
            'reason' => $reason,
            'changed_at' => Carbon::now(),
        ]);
        
        // Create alerts for condition changes
        $this->createConditionChangeAlert($vehicle, $oldCondition, $newCondition, $reason);
        
        // Schedule maintenance if needed
        $this->scheduleMaintenanceBasedOnCondition($vehicle, $newCondition);
        
        return $conditionHistory;
    }

    /**
     * Get condition history for a vehicle
     */
    public function getConditionHistory(Vehicle $vehicle): Collection
    {
        return VehicleConditionHistory::where('vehicle_id', $vehicle->id)
            ->with('changedBy')
            ->orderBy('changed_at', 'desc')
            ->get();
    }

    /**
     * Get vehicles by condition with filters
     */
    public function getVehiclesByCondition(array $filters = []): Collection
    {
        $query = Vehicle::with(['pool', 'driver', 'project']);
        
        if (isset($filters['condition'])) {
            $query->where('asset_condition', $filters['condition']);
        }
        
        if (isset($filters['pool_id'])) {
            $query->where('pool_id', $filters['pool_id']);
        }
        
        if (isset($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        
        if (isset($filters['last_updated_days'])) {
            $query->whereHas('conditionHistories', function($q) use ($filters) {
                $q->where('changed_at', '>=', Carbon::now()->subDays($filters['last_updated_days']));
            });
        }
        
        return $query->get();
    }

    /**
     * Get condition statistics
     */
    public function getConditionStatistics(): array
    {
        $vehicles = Vehicle::whereNull('date_of_disposal')->get();
        $stats = [];
        
        foreach (Vehicle::CONDITIONS as $condition => $label) {
            $count = $vehicles->where('asset_condition', $condition)->count();
            $percentage = $vehicles->count() > 0 ? ($count / $vehicles->count()) * 100 : 0;
            
            $stats[$condition] = [
                'count' => $count,
                'percentage' => round($percentage, 1),
                'label' => $label,
            ];
        }
        
        // Recent condition changes
        $recentChanges = VehicleConditionHistory::with(['vehicle', 'changedBy'])
            ->where('changed_at', '>=', Carbon::now()->subDays(30))
            ->orderBy('changed_at', 'desc')
            ->limit(10)
            ->get();
        
        return [
            'by_condition' => $stats,
            'total_vehicles' => $vehicles->count(),
            'recent_changes' => $recentChanges,
            'condition_trends' => $this->getConditionTrends(),
        ];
    }

    /**
     * Get condition trends over time
     */
    public function getConditionTrends(int $days = 90): array
    {
        $trends = [];
        $startDate = Carbon::now()->subDays($days);
        
        // Get condition changes over the period
        $changes = VehicleConditionHistory::where('changed_at', '>=', $startDate)
            ->selectRaw('DATE(changed_at) as date, new_condition, COUNT(*) as count')
            ->groupBy('date', 'new_condition')
            ->orderBy('date')
            ->get();
        
        // Group by date
        $changesByDate = $changes->groupBy('date');
        
        // Calculate daily condition counts
        for ($i = $days; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $dayChanges = $changesByDate->get($date, collect());
            
            $trends[] = [
                'date' => $date,
                'serviceable' => $dayChanges->where('new_condition', Vehicle::CONDITION_SERVICEABLE)->sum('count'),
                'unserviceable' => $dayChanges->where('new_condition', Vehicle::CONDITION_UNSERVICEABLE)->sum('count'),
                'marked_for_disposal' => $dayChanges->where('new_condition', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)->sum('count'),
            ];
        }
        
        return $trends;
    }

    /**
     * Create alert for condition change
     */
    private function createConditionChangeAlert(Vehicle $vehicle, string $oldCondition, string $newCondition, ?string $reason): void
    {
        $severity = $this->getAlertSeverity($newCondition);
        $message = $this->generateConditionChangeMessage($vehicle, $oldCondition, $newCondition, $reason);
        
        Alert::create([
            'vehicle_id' => $vehicle->id,
            'type' => 'condition_change',
            'severity' => $severity,
            'message' => $message,
            'data' => [
                'old_condition' => $oldCondition,
                'new_condition' => $newCondition,
                'reason' => $reason,
            ],
            'is_resolved' => false,
        ]);
        
        // Log for system monitoring
        Log::info('Vehicle condition changed', [
            'vehicle_id' => $vehicle->id,
            'registration' => $vehicle->registration_number,
            'old_condition' => $oldCondition,
            'new_condition' => $newCondition,
            'reason' => $reason,
        ]);
    }

    /**
     * Get alert severity based on condition
     */
    private function getAlertSeverity(string $condition): string
    {
        return match($condition) {
            Vehicle::CONDITION_UNSERVICEABLE => 'high',
            Vehicle::CONDITION_MARKED_FOR_DISPOSAL => 'critical',
            Vehicle::CONDITION_SERVICEABLE => 'low',
            default => 'medium',
        };
    }

    /**
     * Generate condition change message
     */
    private function generateConditionChangeMessage(Vehicle $vehicle, string $oldCondition, string $newCondition, ?string $reason): string
    {
        $oldLabel = Vehicle::CONDITIONS[$oldCondition] ?? $oldCondition;
        $newLabel = Vehicle::CONDITIONS[$newCondition] ?? $newCondition;
        
        $message = "Vehicle {$vehicle->registration_number} condition changed from {$oldLabel} to {$newLabel}";
        
        if ($reason) {
            $message .= ". Reason: {$reason}";
        }
        
        return $message;
    }

    /**
     * Schedule maintenance based on condition
     */
    private function scheduleMaintenanceBasedOnCondition(Vehicle $vehicle, string $condition): void
    {
        $maintenanceRules = [
            Vehicle::CONDITION_UNSERVICEABLE => [
                'priority' => 'high',
                'due_days' => 3,
                'type' => 'corrective',
                'description' => 'Urgent repair required - vehicle unserviceable',
            ],
            Vehicle::CONDITION_MARKED_FOR_DISPOSAL => [
                'priority' => 'low',
                'due_days' => 30,
                'type' => 'disposal_prep',
                'description' => 'Prepare vehicle for disposal',
            ],
        ];
        
        if (isset($maintenanceRules[$condition])) {
            $rule = $maintenanceRules[$condition];
            
            // Check if similar maintenance is already scheduled
            $existingMaintenance = Maintenance::where('vehicle_id', $vehicle->id)
                ->where('status', 'scheduled')
                ->where('type', $rule['type'])
                ->where('scheduled_date', '>=', Carbon::now())
                ->exists();
            
            if (!$existingMaintenance) {
                Maintenance::create([
                    'vehicle_id' => $vehicle->id,
                    'type' => $rule['type'],
                    'description' => $rule['description'],
                    'priority' => $rule['priority'],
                    'scheduled_date' => Carbon::now()->addDays($rule['due_days']),
                    'status' => 'scheduled',
                    'estimated_cost' => 0,
                    'created_by' => auth()->id(),
                ]);
                
                // Create alert for scheduled maintenance
                Alert::create([
                    'vehicle_id' => $vehicle->id,
                    'type' => 'maintenance_scheduled',
                    'severity' => $rule['priority'] === 'high' ? 'high' : 'medium',
                    'message' => "Maintenance scheduled for {$vehicle->registration_number}: {$rule['description']}",
                    'data' => [
                        'maintenance_type' => $rule['type'],
                        'due_date' => Carbon::now()->addDays($rule['due_days'])->format('Y-m-d'),
                    ],
                    'is_resolved' => false,
                ]);
            }
        }
    }

    /**
     * Get vehicles requiring attention
     */
    public function getVehiclesRequiringAttention(): array
    {
        $unserviceable = Vehicle::unserviceable()
            ->with(['pool', 'driver'])
            ->get();
        
        $markedForDisposal = Vehicle::markedForDisposal()
            ->with(['pool', 'driver'])
            ->get();
        
        // Vehicles with no recent condition updates
        $staleConditions = Vehicle::whereDoesntHave('conditionHistories', function($query) {
                $query->where('changed_at', '>=', Carbon::now()->subDays(90));
            })
            ->whereNull('date_of_disposal')
            ->with(['pool', 'driver'])
            ->get();
        
        return [
            'unserviceable' => $unserviceable,
            'marked_for_disposal' => $markedForDisposal,
            'stale_conditions' => $staleConditions,
            'total_requiring_attention' => $unserviceable->count() + $markedForDisposal->count() + $staleConditions->count(),
        ];
    }

    /**
     * Bulk update vehicle conditions
     */
    public function bulkUpdateConditions(array $vehicleIds, string $newCondition, string $reason, ?int $userId = null): array
    {
        $updated = 0;
        $errors = [];
        
        foreach ($vehicleIds as $vehicleId) {
            try {
                $vehicle = Vehicle::findOrFail($vehicleId);
                $this->updateCondition($vehicle, $newCondition, $reason, $userId);
                $updated++;
            } catch (\Exception $e) {
                $errors[] = "Vehicle ID {$vehicleId}: " . $e->getMessage();
            }
        }
        
        return [
            'updated' => $updated,
            'errors' => $errors,
            'total' => count($vehicleIds),
        ];
    }

    /**
     * Generate condition monitoring report
     */
    public function generateConditionReport(array $filters = []): array
    {
        $vehicles = $this->getVehiclesByCondition($filters);
        $statistics = $this->getConditionStatistics();
        $attention = $this->getVehiclesRequiringAttention();
        
        return [
            'vehicles' => $vehicles,
            'statistics' => $statistics,
            'requiring_attention' => $attention,
            'generated_at' => Carbon::now(),
            'filters_applied' => $filters,
        ];
    }

    /**
     * Get maintenance recommendations based on condition
     */
    public function getMaintenanceRecommendations(Vehicle $vehicle): array
    {
        $recommendations = [];
        $condition = $vehicle->asset_condition;
        $age = $vehicle->age;
        
        // Base recommendations on condition
        switch ($condition) {
            case Vehicle::CONDITION_UNSERVICEABLE:
                $recommendations[] = [
                    'type' => 'immediate_inspection',
                    'priority' => 'critical',
                    'description' => 'Immediate inspection and repair required',
                    'estimated_days' => 1,
                ];
                break;
                
            case Vehicle::CONDITION_SERVICEABLE:
                if ($age > 5) {
                    $recommendations[] = [
                        'type' => 'preventive_maintenance',
                        'priority' => 'medium',
                        'description' => 'Regular preventive maintenance due to vehicle age',
                        'estimated_days' => 14,
                    ];
                }
                break;
                
            case Vehicle::CONDITION_MARKED_FOR_DISPOSAL:
                $recommendations[] = [
                    'type' => 'disposal_preparation',
                    'priority' => 'low',
                    'description' => 'Prepare documentation and process for disposal',
                    'estimated_days' => 30,
                ];
                break;
        }
        
        // Check for overdue maintenance
        $overdueMaintenance = Maintenance::where('vehicle_id', $vehicle->id)
            ->where('status', 'scheduled')
            ->where('scheduled_date', '<', Carbon::now())
            ->count();
        
        if ($overdueMaintenance > 0) {
            $recommendations[] = [
                'type' => 'overdue_maintenance',
                'priority' => 'high',
                'description' => "{$overdueMaintenance} overdue maintenance task(s) require attention",
                'estimated_days' => 3,
            ];
        }
        
        return $recommendations;
    }
}