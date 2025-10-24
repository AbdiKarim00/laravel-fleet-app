<?php

namespace App\Services;

use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Assignment;
use App\Models\Budget;
use App\Models\BudgetTransaction;
use App\Models\NotificationLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class MaintenanceScheduleService
{
    /**
     * Get upcoming maintenance for the next 14 days
     */
    public function getUpcomingMaintenance(int $days = 14): Collection
    {
        try {
            $endDate = now()->addDays($days);
            
            return MaintenanceSchedule::with(['vehicle'])
                ->where('scheduled_date', '<=', $endDate)
                ->where('status', 'scheduled')
                ->orderBy('scheduled_date', 'asc')
                ->orderByRaw("FIELD(priority, 'critical', 'high', 'medium', 'low')")
                ->get()
                ->map(function ($maintenance) {
                    return [
                        'id' => $maintenance->id,
                        'vehicle_id' => $maintenance->vehicle_id,
                        'vehicle_registration' => $maintenance->vehicle->registration_number ?? 'Unknown',
                        'maintenance_type' => $maintenance->maintenance_type,
                        'scheduled_date' => $maintenance->scheduled_date->toISOString(),
                        'estimated_cost' => $maintenance->estimated_cost,
                        'priority' => $maintenance->priority,
                        'status' => $maintenance->status,
                        'assigned_mechanic' => $maintenance->assigned_mechanic,
                        'notes' => $maintenance->notes,
                        'days_until_due' => now()->diffInDays($maintenance->scheduled_date, false),
                    ];
                });
        } catch (\Exception $e) {
            Log::error('MaintenanceScheduleService getUpcomingMaintenance error: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Get overdue maintenance items
     */
    public function getOverdueMaintenance(): Collection
    {
        try {
            return MaintenanceSchedule::with(['vehicle'])
                ->where('scheduled_date', '<', now())
                ->whereIn('status', ['scheduled', 'in_progress'])
                ->orderBy('scheduled_date', 'asc')
                ->orderByRaw("FIELD(priority, 'critical', 'high', 'medium', 'low')")
                ->get()
                ->map(function ($maintenance) {
                    $daysOverdue = now()->diffInDays($maintenance->scheduled_date);
                    
                    return [
                        'id' => $maintenance->id,
                        'vehicle_id' => $maintenance->vehicle_id,
                        'vehicle_registration' => $maintenance->vehicle->registration_number ?? 'Unknown',
                        'maintenance_type' => $maintenance->maintenance_type,
                        'scheduled_date' => $maintenance->scheduled_date->toISOString(),
                        'estimated_cost' => $maintenance->estimated_cost,
                        'priority' => $maintenance->priority,
                        'status' => 'overdue',
                        'assigned_mechanic' => $maintenance->assigned_mechanic,
                        'notes' => $maintenance->notes,
                        'days_overdue' => $daysOverdue,
                        'escalation_level' => $this->getEscalationLevel($daysOverdue, $maintenance->priority),
                    ];
                });
        } catch (\Exception $e) {
            Log::error('MaintenanceScheduleService getOverdueMaintenance error: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Schedule new maintenance
     */
    public function scheduleMaintenance(array $maintenanceData): array
    {
        try {
            DB::beginTransaction();

            // Validate vehicle exists and is available for maintenance
            $vehicle = Vehicle::findOrFail($maintenanceData['vehicle_id']);
            
            // Check for scheduling conflicts
            $conflicts = $this->checkSchedulingConflicts(
                $maintenanceData['vehicle_id'],
                $maintenanceData['scheduled_date']
            );

            if ($conflicts->isNotEmpty()) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'Scheduling conflicts detected',
                    'conflicts' => $conflicts->toArray(),
                ];
            }

            // Create maintenance schedule
            $maintenance = MaintenanceSchedule::create([
                'vehicle_id' => $maintenanceData['vehicle_id'],
                'maintenance_type' => $maintenanceData['maintenance_type'],
                'scheduled_date' => $maintenanceData['scheduled_date'],
                'estimated_cost' => $maintenanceData['estimated_cost'],
                'priority' => $maintenanceData['priority'],
                'assigned_mechanic' => $maintenanceData['assigned_mechanic'],
                'notes' => $maintenanceData['notes'] ?? null,
                'status' => 'scheduled',
                'created_by' => auth()->id(),
            ]);

            // Check budget impact
            $budgetCheck = $this->checkBudgetImpact($maintenanceData['estimated_cost']);
            
            // Create budget transaction if cost exceeds threshold
            if ($maintenanceData['estimated_cost'] > 100000) {
                $this->createBudgetTransaction($maintenance, 'maintenance_scheduled');
            }

            // Schedule automated reminders
            $this->scheduleMaintenanceReminders($maintenance);

            // Update vehicle status if maintenance is immediate
            if (Carbon::parse($maintenanceData['scheduled_date'])->isToday()) {
                $vehicle->update(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);
                
                // Notify about immediate vehicle unavailability
                $this->notifyVehicleUnavailability($vehicle, $maintenance);
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'Maintenance scheduled successfully',
                'maintenance_id' => $maintenance->id,
                'budget_impact' => $budgetCheck,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('MaintenanceScheduleService scheduleMaintenance error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to schedule maintenance: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Update existing maintenance schedule
     */
    public function updateMaintenance(int $maintenanceId, array $updateData): array
    {
        try {
            DB::beginTransaction();

            $maintenance = MaintenanceSchedule::findOrFail($maintenanceId);
            
            // Check if maintenance can be updated
            if (in_array($maintenance->status, ['completed', 'cancelled'])) {
                throw new \Exception('Cannot update completed or cancelled maintenance');
            }

            // If rescheduling, check for new conflicts
            if (isset($updateData['scheduled_date']) && 
                $updateData['scheduled_date'] !== $maintenance->scheduled_date->format('Y-m-d')) {
                
                $conflicts = $this->checkSchedulingConflicts(
                    $maintenance->vehicle_id,
                    $updateData['scheduled_date']
                );

                if ($conflicts->isNotEmpty()) {
                    DB::rollBack();
                    return [
                        'success' => false,
                        'message' => 'Rescheduling conflicts detected',
                        'conflicts' => $conflicts->toArray(),
                    ];
                }
            }

            // Update maintenance record
            $maintenance->update(array_filter([
                'maintenance_type' => $updateData['maintenance_type'] ?? null,
                'scheduled_date' => $updateData['scheduled_date'] ?? null,
                'estimated_cost' => $updateData['estimated_cost'] ?? null,
                'priority' => $updateData['priority'] ?? null,
                'assigned_mechanic' => $updateData['assigned_mechanic'] ?? null,
                'notes' => $updateData['notes'] ?? null,
                'status' => $updateData['status'] ?? null,
                'updated_by' => auth()->id(),
            ]));

            // Update budget impact if cost changed
            if (isset($updateData['estimated_cost']) && 
                $updateData['estimated_cost'] !== $maintenance->getOriginal('estimated_cost')) {
                
                $this->updateBudgetTransaction($maintenance, $updateData['estimated_cost']);
            }

            // Handle status changes
            if (isset($updateData['status'])) {
                $this->handleStatusChange($maintenance, $updateData['status']);
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'Maintenance updated successfully',
                'maintenance_id' => $maintenance->id,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('MaintenanceScheduleService updateMaintenance error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to update maintenance: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Complete maintenance and record actual costs
     */
    public function completeMaintenance(int $maintenanceId, array $completionData): array
    {
        try {
            DB::beginTransaction();

            $maintenance = MaintenanceSchedule::findOrFail($maintenanceId);
            
            if ($maintenance->status === 'completed') {
                throw new \Exception('Maintenance is already completed');
            }

            // Update maintenance record
            $maintenance->update([
                'status' => 'completed',
                'actual_cost' => $completionData['actual_cost'] ?? $maintenance->estimated_cost,
                'completion_date' => $completionData['completion_date'] ?? now(),
                'completion_notes' => $completionData['completion_notes'] ?? null,
                'parts_used' => $completionData['parts_used'] ?? null,
                'work_performed' => $completionData['work_performed'] ?? null,
                'completed_by' => auth()->id(),
            ]);

            // Update vehicle status back to serviceable
            $vehicle = $maintenance->vehicle;
            if ($vehicle->asset_condition === Vehicle::CONDITION_UNSERVICEABLE) {
                $vehicle->update([
                    'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                    'last_maintenance_date' => $maintenance->completion_date,
                    'next_maintenance_due' => $this->calculateNextMaintenanceDate(
                        $maintenance->maintenance_type,
                        $maintenance->completion_date
                    ),
                ]);
            }

            // Record actual budget transaction
            $this->recordActualMaintenanceCost($maintenance);

            // Generate maintenance report
            $report = $this->generateMaintenanceReport($maintenance);

            // Schedule next maintenance if recurring
            if ($completionData['schedule_next'] ?? false) {
                $this->scheduleRecurringMaintenance($maintenance, $completionData['next_interval'] ?? 30);
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'Maintenance completed successfully',
                'maintenance_id' => $maintenance->id,
                'report' => $report,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('MaintenanceScheduleService completeMaintenance error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to complete maintenance: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get maintenance cost tracking and budget analysis
     */
    public function getMaintenanceCostTracking(): array
    {
        try {
            $currentMonth = now()->startOfMonth();
            $currentYear = now()->startOfYear();

            // Current month costs
            $monthlyActualCosts = MaintenanceSchedule::where('status', 'completed')
                ->where('completion_date', '>=', $currentMonth)
                ->sum('actual_cost');

            $monthlyEstimatedCosts = MaintenanceSchedule::whereIn('status', ['scheduled', 'in_progress'])
                ->where('scheduled_date', '>=', $currentMonth)
                ->where('scheduled_date', '<', $currentMonth->copy()->addMonth())
                ->sum('estimated_cost');

            // Year to date costs
            $ytdActualCosts = MaintenanceSchedule::where('status', 'completed')
                ->where('completion_date', '>=', $currentYear)
                ->sum('actual_cost');

            $ytdEstimatedCosts = MaintenanceSchedule::whereIn('status', ['scheduled', 'in_progress'])
                ->where('scheduled_date', '>=', $currentYear)
                ->sum('estimated_cost');

            // Budget information
            $maintenanceBudget = Budget::where('category', 'maintenance')
                ->where('year', now()->year)
                ->first();

            $budgetAllocated = $maintenanceBudget ? $maintenanceBudget->allocated_amount : 0;
            $budgetUtilization = $budgetAllocated > 0 ? ($ytdActualCosts / $budgetAllocated) * 100 : 0;

            // Cost breakdown by maintenance type
            $costByType = MaintenanceSchedule::where('status', 'completed')
                ->where('completion_date', '>=', $currentYear)
                ->selectRaw('maintenance_type, SUM(actual_cost) as total_cost, COUNT(*) as count')
                ->groupBy('maintenance_type')
                ->get()
                ->map(function ($item) {
                    return [
                        'type' => $item->maintenance_type,
                        'total_cost' => $item->total_cost,
                        'count' => $item->count,
                        'average_cost' => $item->count > 0 ? $item->total_cost / $item->count : 0,
                    ];
                });

            // Monthly trend
            $monthlyTrend = MaintenanceSchedule::where('status', 'completed')
                ->where('completion_date', '>=', now()->subMonths(12))
                ->selectRaw('YEAR(completion_date) as year, MONTH(completion_date) as month, SUM(actual_cost) as total_cost')
                ->groupBy('year', 'month')
                ->orderBy('year', 'desc')
                ->orderBy('month', 'desc')
                ->get()
                ->map(function ($item) {
                    return [
                        'period' => Carbon::create($item->year, $item->month)->format('Y-m'),
                        'total_cost' => $item->total_cost,
                    ];
                });

            return [
                'current_month' => [
                    'actual_costs' => $monthlyActualCosts,
                    'estimated_costs' => $monthlyEstimatedCosts,
                    'total_projected' => $monthlyActualCosts + $monthlyEstimatedCosts,
                ],
                'year_to_date' => [
                    'actual_costs' => $ytdActualCosts,
                    'estimated_costs' => $ytdEstimatedCosts,
                    'total_projected' => $ytdActualCosts + $ytdEstimatedCosts,
                ],
                'budget' => [
                    'allocated' => $budgetAllocated,
                    'utilized' => $ytdActualCosts,
                    'utilization_percentage' => round($budgetUtilization, 2),
                    'remaining' => $budgetAllocated - $ytdActualCosts,
                ],
                'cost_breakdown' => $costByType,
                'monthly_trend' => $monthlyTrend,
                'variance_analysis' => [
                    'estimated_vs_actual' => $this->calculateVarianceAnalysis(),
                    'budget_variance' => $budgetAllocated > 0 ? 
                        (($ytdActualCosts - $budgetAllocated) / $budgetAllocated) * 100 : 0,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('MaintenanceScheduleService getMaintenanceCostTracking error: ' . $e->getMessage());
            return [
                'current_month' => ['actual_costs' => 0, 'estimated_costs' => 0, 'total_projected' => 0],
                'year_to_date' => ['actual_costs' => 0, 'estimated_costs' => 0, 'total_projected' => 0],
                'budget' => ['allocated' => 0, 'utilized' => 0, 'utilization_percentage' => 0, 'remaining' => 0],
                'cost_breakdown' => collect(),
                'monthly_trend' => collect(),
                'variance_analysis' => ['estimated_vs_actual' => 0, 'budget_variance' => 0],
            ];
        }
    }

    /**
     * Generate automated maintenance reminders and alerts
     */
    public function generateMaintenanceAlerts(): Collection
    {
        try {
            $alerts = collect();

            // Overdue maintenance alerts
            $overdueMaintenance = $this->getOverdueMaintenance();
            foreach ($overdueMaintenance as $maintenance) {
                $alerts->push([
                    'type' => 'overdue_maintenance',
                    'severity' => $this->getAlertSeverity($maintenance['days_overdue'], $maintenance['priority']),
                    'title' => 'Overdue Maintenance',
                    'message' => "Maintenance for {$maintenance['vehicle_registration']} is {$maintenance['days_overdue']} days overdue",
                    'entity_type' => 'maintenance',
                    'entity_id' => $maintenance['id'],
                    'action_required' => true,
                    'due_date' => $maintenance['scheduled_date'],
                ]);
            }

            // Upcoming maintenance alerts (next 7 days)
            $upcomingMaintenance = $this->getUpcomingMaintenance(7);
            foreach ($upcomingMaintenance as $maintenance) {
                if ($maintenance['days_until_due'] <= 3) {
                    $alerts->push([
                        'type' => 'upcoming_maintenance',
                        'severity' => $maintenance['days_until_due'] <= 1 ? 'high' : 'medium',
                        'title' => 'Upcoming Maintenance',
                        'message' => "Maintenance for {$maintenance['vehicle_registration']} is due in {$maintenance['days_until_due']} day(s)",
                        'entity_type' => 'maintenance',
                        'entity_id' => $maintenance['id'],
                        'action_required' => false,
                        'due_date' => $maintenance['scheduled_date'],
                    ]);
                }
            }

            // Budget threshold alerts
            $costTracking = $this->getMaintenanceCostTracking();
            if ($costTracking['budget']['utilization_percentage'] > 80) {
                $alerts->push([
                    'type' => 'budget_threshold',
                    'severity' => $costTracking['budget']['utilization_percentage'] > 95 ? 'critical' : 'warning',
                    'title' => 'Maintenance Budget Alert',
                    'message' => "Maintenance budget is {$costTracking['budget']['utilization_percentage']}% utilized",
                    'entity_type' => 'budget',
                    'entity_id' => null,
                    'action_required' => true,
                    'due_date' => null,
                ]);
            }

            // High cost maintenance alerts (>KES 100,000)
            $highCostMaintenance = MaintenanceSchedule::where('estimated_cost', '>', 100000)
                ->whereIn('status', ['scheduled', 'in_progress'])
                ->with('vehicle')
                ->get();

            foreach ($highCostMaintenance as $maintenance) {
                $alerts->push([
                    'type' => 'high_cost_maintenance',
                    'severity' => 'warning',
                    'title' => 'High Cost Maintenance',
                    'message' => "High cost maintenance (KES " . number_format($maintenance->estimated_cost) . ") scheduled for {$maintenance->vehicle->registration_number}",
                    'entity_type' => 'maintenance',
                    'entity_id' => $maintenance->id,
                    'action_required' => true,
                    'due_date' => $maintenance->scheduled_date->toISOString(),
                ]);
            }

            return $alerts->sortBy('severity')->values();
        } catch (\Exception $e) {
            Log::error('MaintenanceScheduleService generateMaintenanceAlerts error: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Generate maintenance analytics and reporting
     */
    public function generateMaintenanceAnalytics(): array
    {
        try {
            $currentYear = now()->year;
            
            // Performance metrics
            $totalMaintenance = MaintenanceSchedule::where('status', 'completed')
                ->whereYear('completion_date', $currentYear)
                ->count();

            $onTimeCompletion = MaintenanceSchedule::where('status', 'completed')
                ->whereYear('completion_date', $currentYear)
                ->whereRaw('completion_date <= scheduled_date')
                ->count();

            $onTimePercentage = $totalMaintenance > 0 ? ($onTimeCompletion / $totalMaintenance) * 100 : 0;

            // Average completion time
            $avgCompletionTime = MaintenanceSchedule::where('status', 'completed')
                ->whereYear('completion_date', $currentYear)
                ->selectRaw('AVG(DATEDIFF(completion_date, scheduled_date)) as avg_days')
                ->value('avg_days') ?? 0;

            // Cost efficiency
            $costEfficiency = $this->calculateCostEfficiency();

            // Vehicle reliability metrics
            $vehicleReliability = $this->calculateVehicleReliabilityMetrics();

            // Maintenance frequency analysis
            $maintenanceFrequency = $this->analyzeMaintenanceFrequency();

            return [
                'performance_metrics' => [
                    'total_maintenance_completed' => $totalMaintenance,
                    'on_time_completion_rate' => round($onTimePercentage, 2),
                    'average_completion_time_days' => round($avgCompletionTime, 1),
                    'cost_efficiency_score' => $costEfficiency,
                ],
                'vehicle_reliability' => $vehicleReliability,
                'maintenance_frequency' => $maintenanceFrequency,
                'cost_analysis' => $this->getMaintenanceCostTracking(),
                'recommendations' => $this->generateMaintenanceRecommendations(),
            ];
        } catch (\Exception $e) {
            Log::error('MaintenanceScheduleService generateMaintenanceAnalytics error: ' . $e->getMessage());
            return [
                'performance_metrics' => [
                    'total_maintenance_completed' => 0,
                    'on_time_completion_rate' => 0,
                    'average_completion_time_days' => 0,
                    'cost_efficiency_score' => 0,
                ],
                'vehicle_reliability' => [],
                'maintenance_frequency' => [],
                'cost_analysis' => [],
                'recommendations' => [],
            ];
        }
    }

    // Private helper methods

    private function checkSchedulingConflicts(int $vehicleId, string $scheduledDate): Collection
    {
        $date = Carbon::parse($scheduledDate);
        
        // Check for existing assignments
        $assignments = Assignment::where('vehicle_id', $vehicleId)
            ->where('status', 'active')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->with(['driver', 'request'])
            ->get();

        // Check for other maintenance on the same day
        $otherMaintenance = MaintenanceSchedule::where('vehicle_id', $vehicleId)
            ->whereDate('scheduled_date', $date)
            ->where('status', '!=', 'cancelled')
            ->get();

        $conflicts = collect();

        foreach ($assignments as $assignment) {
            $conflicts->push([
                'type' => 'assignment_conflict',
                'description' => "Vehicle is assigned to {$assignment->driver->name} for {$assignment->request->title}",
                'severity' => 'high',
                'start_date' => $assignment->start_date,
                'end_date' => $assignment->end_date,
            ]);
        }

        foreach ($otherMaintenance as $maintenance) {
            $conflicts->push([
                'type' => 'maintenance_conflict',
                'description' => "Another maintenance ({$maintenance->maintenance_type}) is scheduled on the same day",
                'severity' => 'medium',
                'scheduled_date' => $maintenance->scheduled_date,
            ]);
        }

        return $conflicts;
    }

    private function getEscalationLevel(int $daysOverdue, string $priority): string
    {
        if ($priority === 'critical' && $daysOverdue > 0) return 'immediate';
        if ($priority === 'high' && $daysOverdue > 2) return 'urgent';
        if ($priority === 'medium' && $daysOverdue > 7) return 'escalated';
        if ($daysOverdue > 14) return 'critical';
        
        return 'normal';
    }

    private function checkBudgetImpact(float $estimatedCost): array
    {
        $costTracking = $this->getMaintenanceCostTracking();
        $currentUtilization = $costTracking['budget']['utilization_percentage'];
        $budgetAllocated = $costTracking['budget']['allocated'];
        
        $newUtilization = $budgetAllocated > 0 ? 
            (($costTracking['budget']['utilized'] + $estimatedCost) / $budgetAllocated) * 100 : 0;

        return [
            'current_utilization' => $currentUtilization,
            'projected_utilization' => $newUtilization,
            'budget_impact' => $newUtilization - $currentUtilization,
            'exceeds_threshold' => $newUtilization > 90,
            'requires_approval' => $estimatedCost > 100000,
        ];
    }

    private function createBudgetTransaction(MaintenanceSchedule $maintenance, string $type): void
    {
        BudgetTransaction::create([
            'budget_id' => Budget::where('category', 'maintenance')->where('year', now()->year)->first()?->id,
            'transaction_type' => $type,
            'amount' => $maintenance->estimated_cost,
            'description' => "Maintenance scheduled: {$maintenance->maintenance_type} for {$maintenance->vehicle->registration_number}",
            'reference_type' => MaintenanceSchedule::class,
            'reference_id' => $maintenance->id,
            'created_by' => auth()->id(),
        ]);
    }

    private function scheduleMaintenanceReminders(MaintenanceSchedule $maintenance): void
    {
        // Schedule reminders at 7 days, 3 days, and 1 day before maintenance
        $reminderDays = [7, 3, 1];
        
        foreach ($reminderDays as $days) {
            $reminderDate = $maintenance->scheduled_date->subDays($days);
            
            if ($reminderDate->isFuture()) {
                // In a real implementation, this would schedule a job or notification
                Log::info("Maintenance reminder scheduled for {$reminderDate} ({$days} days before maintenance)");
            }
        }
    }

    private function notifyVehicleUnavailability(Vehicle $vehicle, MaintenanceSchedule $maintenance): void
    {
        // Notify relevant stakeholders about vehicle unavailability
        NotificationLog::create([
            'type' => 'vehicle_unavailable',
            'title' => 'Vehicle Unavailable for Maintenance',
            'message' => "Vehicle {$vehicle->registration_number} is unavailable due to scheduled maintenance: {$maintenance->maintenance_type}",
            'recipient_type' => 'transport_officers',
            'data' => [
                'vehicle_id' => $vehicle->id,
                'maintenance_id' => $maintenance->id,
                'estimated_duration' => $maintenance->estimated_duration ?? 'Unknown',
            ],
            'created_by' => auth()->id(),
        ]);
    }

    private function handleStatusChange(MaintenanceSchedule $maintenance, string $newStatus): void
    {
        switch ($newStatus) {
            case 'in_progress':
                $maintenance->vehicle->update(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);
                break;
                
            case 'completed':
                $maintenance->vehicle->update(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
                break;
                
            case 'cancelled':
                if ($maintenance->vehicle->asset_condition === Vehicle::CONDITION_UNSERVICEABLE) {
                    $maintenance->vehicle->update(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
                }
                break;
        }
    }

    private function updateBudgetTransaction(MaintenanceSchedule $maintenance, float $newCost): void
    {
        $transaction = BudgetTransaction::where('reference_type', MaintenanceSchedule::class)
            ->where('reference_id', $maintenance->id)
            ->first();

        if ($transaction) {
            $transaction->update([
                'amount' => $newCost,
                'description' => "Maintenance updated: {$maintenance->maintenance_type} for {$maintenance->vehicle->registration_number}",
            ]);
        }
    }

    private function calculateNextMaintenanceDate(string $maintenanceType, Carbon $completionDate): Carbon
    {
        // Define maintenance intervals by type (in days)
        $intervals = [
            'routine_service' => 90,
            'oil_change' => 90,
            'brake_service' => 180,
            'tire_replacement' => 365,
            'engine_repair' => 180,
            'transmission_service' => 365,
            'electrical_repair' => 180,
            'body_work' => 365,
            'air_conditioning' => 180,
            'suspension_repair' => 180,
            'annual_inspection' => 365,
            'emergency_repair' => 90,
        ];

        $interval = $intervals[$maintenanceType] ?? 90;
        return $completionDate->addDays($interval);
    }

    private function recordActualMaintenanceCost(MaintenanceSchedule $maintenance): void
    {
        BudgetTransaction::create([
            'budget_id' => Budget::where('category', 'maintenance')->where('year', now()->year)->first()?->id,
            'transaction_type' => 'maintenance_completed',
            'amount' => $maintenance->actual_cost,
            'description' => "Maintenance completed: {$maintenance->maintenance_type} for {$maintenance->vehicle->registration_number}",
            'reference_type' => MaintenanceSchedule::class,
            'reference_id' => $maintenance->id,
            'created_by' => auth()->id(),
        ]);
    }

    private function generateMaintenanceReport(MaintenanceSchedule $maintenance): array
    {
        return [
            'maintenance_id' => $maintenance->id,
            'vehicle_registration' => $maintenance->vehicle->registration_number,
            'maintenance_type' => $maintenance->maintenance_type,
            'scheduled_date' => $maintenance->scheduled_date->toDateString(),
            'completion_date' => $maintenance->completion_date->toDateString(),
            'estimated_cost' => $maintenance->estimated_cost,
            'actual_cost' => $maintenance->actual_cost,
            'cost_variance' => $maintenance->actual_cost - $maintenance->estimated_cost,
            'cost_variance_percentage' => $maintenance->estimated_cost > 0 ? 
                (($maintenance->actual_cost - $maintenance->estimated_cost) / $maintenance->estimated_cost) * 100 : 0,
            'duration_days' => $maintenance->scheduled_date->diffInDays($maintenance->completion_date),
            'mechanic' => $maintenance->assigned_mechanic,
            'parts_used' => $maintenance->parts_used,
            'work_performed' => $maintenance->work_performed,
            'notes' => $maintenance->completion_notes,
        ];
    }

    private function scheduleRecurringMaintenance(MaintenanceSchedule $maintenance, int $intervalDays): void
    {
        $nextDate = $maintenance->completion_date->addDays($intervalDays);
        
        MaintenanceSchedule::create([
            'vehicle_id' => $maintenance->vehicle_id,
            'maintenance_type' => $maintenance->maintenance_type,
            'scheduled_date' => $nextDate,
            'estimated_cost' => $maintenance->actual_cost, // Use actual cost as estimate
            'priority' => $maintenance->priority,
            'assigned_mechanic' => $maintenance->assigned_mechanic,
            'notes' => "Recurring maintenance based on previous completion",
            'status' => 'scheduled',
            'created_by' => auth()->id(),
        ]);
    }

    private function getAlertSeverity(int $daysOverdue, string $priority): string
    {
        if ($priority === 'critical') return 'critical';
        if ($daysOverdue > 14) return 'critical';
        if ($daysOverdue > 7 || $priority === 'high') return 'high';
        if ($daysOverdue > 3 || $priority === 'medium') return 'medium';
        return 'low';
    }

    private function calculateVarianceAnalysis(): float
    {
        $completedMaintenance = MaintenanceSchedule::where('status', 'completed')
            ->whereYear('completion_date', now()->year)
            ->whereNotNull('actual_cost')
            ->get();

        if ($completedMaintenance->isEmpty()) {
            return 0;
        }

        $totalVariance = $completedMaintenance->sum(function ($maintenance) {
            return abs($maintenance->actual_cost - $maintenance->estimated_cost);
        });

        $totalEstimated = $completedMaintenance->sum('estimated_cost');

        return $totalEstimated > 0 ? ($totalVariance / $totalEstimated) * 100 : 0;
    }

    private function calculateCostEfficiency(): float
    {
        // Calculate cost efficiency based on actual vs estimated costs
        $completedMaintenance = MaintenanceSchedule::where('status', 'completed')
            ->whereYear('completion_date', now()->year)
            ->whereNotNull('actual_cost')
            ->get();

        if ($completedMaintenance->isEmpty()) {
            return 100;
        }

        $totalActual = $completedMaintenance->sum('actual_cost');
        $totalEstimated = $completedMaintenance->sum('estimated_cost');

        if ($totalEstimated == 0) {
            return 100;
        }

        $efficiency = ($totalEstimated / $totalActual) * 100;
        return min(100, max(0, $efficiency)); // Cap between 0 and 100
    }

    private function calculateVehicleReliabilityMetrics(): array
    {
        $vehicles = Vehicle::with(['maintenanceSchedules' => function ($query) {
            $query->where('status', 'completed')
                  ->whereYear('completion_date', now()->year);
        }])->get();

        return $vehicles->map(function ($vehicle) {
            $maintenanceCount = $vehicle->maintenanceSchedules->count();
            $totalCost = $vehicle->maintenanceSchedules->sum('actual_cost');
            
            return [
                'vehicle_id' => $vehicle->id,
                'registration' => $vehicle->registration_number,
                'maintenance_frequency' => $maintenanceCount,
                'total_maintenance_cost' => $totalCost,
                'average_cost_per_maintenance' => $maintenanceCount > 0 ? $totalCost / $maintenanceCount : 0,
                'reliability_score' => $this->calculateReliabilityScore($vehicle),
            ];
        })->toArray();
    }

    private function analyzeMaintenanceFrequency(): array
    {
        return MaintenanceSchedule::where('status', 'completed')
            ->whereYear('completion_date', now()->year)
            ->selectRaw('maintenance_type, COUNT(*) as frequency, AVG(actual_cost) as avg_cost')
            ->groupBy('maintenance_type')
            ->orderBy('frequency', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'maintenance_type' => $item->maintenance_type,
                    'frequency' => $item->frequency,
                    'average_cost' => round($item->avg_cost, 2),
                ];
            })
            ->toArray();
    }

    private function calculateReliabilityScore(Vehicle $vehicle): float
    {
        // Simple reliability score based on maintenance frequency and cost
        $maintenanceCount = $vehicle->maintenanceSchedules->count();
        $avgMaintenancePerMonth = $maintenanceCount / 12;
        
        // Lower maintenance frequency = higher reliability
        if ($avgMaintenancePerMonth <= 0.5) return 95;
        if ($avgMaintenancePerMonth <= 1) return 85;
        if ($avgMaintenancePerMonth <= 2) return 75;
        if ($avgMaintenancePerMonth <= 3) return 65;
        return 50;
    }

    private function generateMaintenanceRecommendations(): array
    {
        $recommendations = [];

        // High maintenance cost vehicles
        $highCostVehicles = Vehicle::with(['maintenanceSchedules' => function ($query) {
            $query->where('status', 'completed')
                  ->whereYear('completion_date', now()->year);
        }])->get()->filter(function ($vehicle) {
            return $vehicle->maintenanceSchedules->sum('actual_cost') > 200000;
        });

        if ($highCostVehicles->isNotEmpty()) {
            $recommendations[] = [
                'type' => 'high_cost_vehicles',
                'priority' => 'high',
                'title' => 'High Maintenance Cost Vehicles',
                'description' => 'Consider replacement or detailed inspection for vehicles with high maintenance costs',
                'affected_vehicles' => $highCostVehicles->pluck('registration_number')->toArray(),
            ];
        }

        // Frequent maintenance types
        $frequentMaintenance = $this->analyzeMaintenanceFrequency();
        $topMaintenance = collect($frequentMaintenance)->where('frequency', '>', 10)->first();

        if ($topMaintenance) {
            $recommendations[] = [
                'type' => 'frequent_maintenance',
                'priority' => 'medium',
                'title' => 'Frequent Maintenance Type',
                'description' => "Consider preventive measures for {$topMaintenance['maintenance_type']} (occurs {$topMaintenance['frequency']} times/year)",
            ];
        }

        return $recommendations;
    }
}