<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Pool;
use App\Models\Project;
use App\Models\Assignment;
use App\Models\Maintenance;
use App\Models\FuelLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;

class VehicleSearchReportingService
{
    /**
     * Advanced vehicle search with multiple filters
     */
    public function advancedSearch(array $filters): Builder
    {
        $query = Vehicle::with(['driver', 'pool', 'project', 'latestConditionChange']);

        // Basic text search
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('registration_number', 'ILIKE', "%{$search}%")
                  ->orWhere('make_model', 'ILIKE', "%{$search}%")
                  ->orWhere('engine_number', 'ILIKE', "%{$search}%")
                  ->orWhere('chassis_number', 'ILIKE', "%{$search}%")
                  ->orWhere('tag_number', 'ILIKE', "%{$search}%")
                  ->orWhere('pv_number', 'ILIKE', "%{$search}%");
            });
        }

        // Condition filter
        if (!empty($filters['condition'])) {
            if (is_array($filters['condition'])) {
                $query->whereIn('asset_condition', $filters['condition']);
            } else {
                $query->where('asset_condition', $filters['condition']);
            }
        }

        // Pool filter
        if (!empty($filters['pool_id'])) {
            if (is_array($filters['pool_id'])) {
                $query->whereIn('pool_id', $filters['pool_id']);
            } else {
                $query->where('pool_id', $filters['pool_id']);
            }
        }

        // Project filter
        if (!empty($filters['project_id'])) {
            if (is_array($filters['project_id'])) {
                $query->whereIn('project_id', $filters['project_id']);
            } else {
                $query->where('project_id', $filters['project_id']);
            }
        }

        // Assignment status filter
        if (!empty($filters['assignment_status'])) {
            switch ($filters['assignment_status']) {
                case 'assigned':
                    $query->whereNotNull('driver_id');
                    break;
                case 'unassigned':
                    $query->whereNull('driver_id');
                    break;
            }
        }

        // Year range filter
        if (!empty($filters['year_from'])) {
            $query->where('year_of_purchase', '>=', $filters['year_from']);
        }
        if (!empty($filters['year_to'])) {
            $query->where('year_of_purchase', '<=', $filters['year_to']);
        }

        // Value range filter
        if (!empty($filters['value_from'])) {
            $query->where('amount', '>=', $filters['value_from']);
        }
        if (!empty($filters['value_to'])) {
            $query->where('amount', '<=', $filters['value_to']);
        }

        // Disposal status filter
        if (!empty($filters['disposal_status'])) {
            switch ($filters['disposal_status']) {
                case 'active':
                    $query->whereNull('date_of_disposal');
                    break;
                case 'disposed':
                    $query->whereNotNull('date_of_disposal');
                    break;
            }
        }

        // Location filter
        if (!empty($filters['location'])) {
            $query->where(function($q) use ($filters) {
                $q->where('current_location', 'ILIKE', "%{$filters['location']}%")
                  ->orWhere('original_location', 'ILIKE', "%{$filters['location']}%");
            });
        }

        // Maintenance status filter
        if (!empty($filters['maintenance_status'])) {
            switch ($filters['maintenance_status']) {
                case 'overdue':
                    $query->whereHas('maintenances', function($q) {
                        $q->where('status', 'scheduled')
                          ->where('scheduled_date', '<', Carbon::now());
                    });
                    break;
                case 'upcoming':
                    $query->whereHas('maintenances', function($q) {
                        $q->where('status', 'scheduled')
                          ->where('scheduled_date', '>=', Carbon::now())
                          ->where('scheduled_date', '<=', Carbon::now()->addDays(30));
                    });
                    break;
                case 'no_maintenance':
                    $query->whereDoesntHave('maintenances', function($q) {
                        $q->where('status', 'scheduled');
                    });
                    break;
            }
        }

        // Age filter
        if (!empty($filters['age_from']) || !empty($filters['age_to'])) {
            $currentYear = Carbon::now()->year;
            
            if (!empty($filters['age_from'])) {
                $maxYear = $currentYear - $filters['age_from'];
                $query->where('year_of_purchase', '<=', $maxYear);
            }
            
            if (!empty($filters['age_to'])) {
                $minYear = $currentYear - $filters['age_to'];
                $query->where('year_of_purchase', '>=', $minYear);
            }
        }

        return $query;
    }

    /**
     * Generate vehicle utilization report
     */
    public function generateUtilizationReport(array $filters = []): array
    {
        $startDate = isset($filters['start_date']) ? Carbon::parse($filters['start_date']) : Carbon::now()->subDays(90);
        $endDate = isset($filters['end_date']) ? Carbon::parse($filters['end_date']) : Carbon::now();

        // Get vehicles with assignment data
        $vehicles = Vehicle::with(['assignments' => function($query) use ($startDate, $endDate) {
                $query->where(function($q) use ($startDate, $endDate) {
                    $q->whereBetween('start_date', [$startDate, $endDate])
                      ->orWhere(function($subQ) use ($startDate, $endDate) {
                          $subQ->where('start_date', '<', $startDate)
                               ->where(function($endQ) use ($endDate) {
                                   $endQ->whereNull('end_date')
                                        ->orWhere('end_date', '>', $endDate);
                               });
                      });
                });
            }, 'pool', 'project'])
            ->whereNull('date_of_disposal')
            ->get();

        $utilizationData = [];
        $totalDays = $startDate->diffInDays($endDate) + 1;

        foreach ($vehicles as $vehicle) {
            $assignedDays = 0;
            
            foreach ($vehicle->assignments as $assignment) {
                $assignmentStart = max($startDate, Carbon::parse($assignment->start_date));
                $assignmentEnd = min($endDate, $assignment->end_date ? Carbon::parse($assignment->end_date) : $endDate);
                
                if ($assignmentStart <= $assignmentEnd) {
                    $assignedDays += $assignmentStart->diffInDays($assignmentEnd) + 1;
                }
            }

            $utilizationRate = $totalDays > 0 ? ($assignedDays / $totalDays) * 100 : 0;

            $utilizationData[] = [
                'vehicle' => $vehicle,
                'total_days' => $totalDays,
                'assigned_days' => $assignedDays,
                'utilization_rate' => round($utilizationRate, 2),
                'assignments_count' => $vehicle->assignments->count(),
            ];
        }

        // Sort by utilization rate
        usort($utilizationData, function($a, $b) {
            return $b['utilization_rate'] <=> $a['utilization_rate'];
        });

        // Calculate summary statistics
        $totalVehicles = count($utilizationData);
        $avgUtilization = $totalVehicles > 0 ? array_sum(array_column($utilizationData, 'utilization_rate')) / $totalVehicles : 0;
        $highUtilization = array_filter($utilizationData, fn($item) => $item['utilization_rate'] >= 80);
        $lowUtilization = array_filter($utilizationData, fn($item) => $item['utilization_rate'] < 30);

        return [
            'vehicles' => $utilizationData,
            'summary' => [
                'total_vehicles' => $totalVehicles,
                'avg_utilization' => round($avgUtilization, 2),
                'high_utilization_count' => count($highUtilization),
                'low_utilization_count' => count($lowUtilization),
                'period_days' => $totalDays,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
        ];
    }

    /**
     * Generate cost analysis report
     */
    public function generateCostAnalysisReport(array $filters = []): array
    {
        $startDate = isset($filters['start_date']) ? Carbon::parse($filters['start_date']) : Carbon::now()->subYear();
        $endDate = isset($filters['end_date']) ? Carbon::parse($filters['end_date']) : Carbon::now();

        $query = Vehicle::with(['maintenances', 'fuelLogs']);

        // Apply vehicle filters
        if (!empty($filters['vehicle_ids'])) {
            $query->whereIn('id', $filters['vehicle_ids']);
        }
        if (!empty($filters['pool_id'])) {
            $query->where('pool_id', $filters['pool_id']);
        }
        if (!empty($filters['condition'])) {
            $query->where('asset_condition', $filters['condition']);
        }

        $vehicles = $query->get();
        $costData = [];

        foreach ($vehicles as $vehicle) {
            // Depreciation cost
            $age = Carbon::now()->year - $vehicle->year_of_purchase;
            $annualDepreciation = $vehicle->amount * ($vehicle->depreciation_rate / 100);
            $depreciationCost = $annualDepreciation * $age;

            // Maintenance costs
            $maintenanceCost = $vehicle->maintenances()
                ->whereBetween('completed_date', [$startDate, $endDate])
                ->sum('actual_cost') ?? 0;

            // Fuel costs
            $fuelCost = $vehicle->fuelLogs()
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('cost') ?? 0;

            // Calculate cost per kilometer (if mileage data available)
            $totalKilometers = $vehicle->fuelLogs()
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('kilometers') ?? 0;

            $totalCost = $depreciationCost + $maintenanceCost + $fuelCost;
            $costPerKm = $totalKilometers > 0 ? $totalCost / $totalKilometers : 0;

            $costData[] = [
                'vehicle' => $vehicle,
                'depreciation_cost' => $depreciationCost,
                'maintenance_cost' => $maintenanceCost,
                'fuel_cost' => $fuelCost,
                'total_cost' => $totalCost,
                'total_kilometers' => $totalKilometers,
                'cost_per_km' => round($costPerKm, 2),
                'cost_breakdown' => [
                    'depreciation_percentage' => $totalCost > 0 ? ($depreciationCost / $totalCost) * 100 : 0,
                    'maintenance_percentage' => $totalCost > 0 ? ($maintenanceCost / $totalCost) * 100 : 0,
                    'fuel_percentage' => $totalCost > 0 ? ($fuelCost / $totalCost) * 100 : 0,
                ],
            ];
        }

        // Sort by total cost
        usort($costData, function($a, $b) {
            return $b['total_cost'] <=> $a['total_cost'];
        });

        // Calculate summary
        $totalCosts = array_sum(array_column($costData, 'total_cost'));
        $totalMaintenance = array_sum(array_column($costData, 'maintenance_cost'));
        $totalFuel = array_sum(array_column($costData, 'fuel_cost'));
        $totalDepreciation = array_sum(array_column($costData, 'depreciation_cost'));

        return [
            'vehicles' => $costData,
            'summary' => [
                'total_vehicles' => count($costData),
                'total_costs' => $totalCosts,
                'total_maintenance' => $totalMaintenance,
                'total_fuel' => $totalFuel,
                'total_depreciation' => $totalDepreciation,
                'avg_cost_per_vehicle' => count($costData) > 0 ? $totalCosts / count($costData) : 0,
                'period_start' => $startDate->format('Y-m-d'),
                'period_end' => $endDate->format('Y-m-d'),
            ],
        ];
    }

    /**
     * Generate fleet overview report
     */
    public function generateFleetOverviewReport(): array
    {
        $totalVehicles = Vehicle::count();
        $activeVehicles = Vehicle::whereNull('date_of_disposal')->count();
        $disposedVehicles = Vehicle::whereNotNull('date_of_disposal')->count();

        // Condition breakdown - use the actual enum values from the Vehicle model
        $conditionBreakdown = [
            Vehicle::CONDITION_SERVICEABLE => [
                'label' => Vehicle::CONDITIONS[Vehicle::CONDITION_SERVICEABLE],
                'count' => Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
                    ->whereNull('date_of_disposal')
                    ->count(),
            ],
            Vehicle::CONDITION_UNSERVICEABLE => [
                'label' => Vehicle::CONDITIONS[Vehicle::CONDITION_UNSERVICEABLE],
                'count' => Vehicle::where('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)
                    ->whereNull('date_of_disposal')
                    ->count(),
            ],
            Vehicle::CONDITION_MARKED_FOR_DISPOSAL => [
                'label' => Vehicle::CONDITIONS[Vehicle::CONDITION_MARKED_FOR_DISPOSAL],
                'count' => Vehicle::where('asset_condition', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)
                    ->whereNull('date_of_disposal')
                    ->count(),
            ],
            Vehicle::CONDITION_UNKNOWN => [
                'label' => Vehicle::CONDITIONS[Vehicle::CONDITION_UNKNOWN],
                'count' => Vehicle::where('asset_condition', Vehicle::CONDITION_UNKNOWN)
                    ->whereNull('date_of_disposal')
                    ->count(),
            ],
        ];

        // Calculate percentages
        foreach ($conditionBreakdown as $condition => &$data) {
            $data['percentage'] = $activeVehicles > 0 ? ($data['count'] / $activeVehicles) * 100 : 0;
        }

        // Age distribution
        $currentYear = Carbon::now()->year;
        $ageDistribution = [
            '0-2 years' => Vehicle::where('year_of_purchase', '>=', $currentYear - 2)->whereNull('date_of_disposal')->count(),
            '3-5 years' => Vehicle::whereBetween('year_of_purchase', [$currentYear - 5, $currentYear - 3])->whereNull('date_of_disposal')->count(),
            '6-10 years' => Vehicle::whereBetween('year_of_purchase', [$currentYear - 10, $currentYear - 6])->whereNull('date_of_disposal')->count(),
            '10+ years' => Vehicle::where('year_of_purchase', '<', $currentYear - 10)->whereNull('date_of_disposal')->count(),
        ];

        // Pool distribution
        $poolDistribution = Pool::withCount(['vehicles' => function($query) {
                $query->whereNull('date_of_disposal');
            }])
            ->get()
            ->mapWithKeys(function($pool) {
                return [$pool->name => $pool->vehicles_count];
            })
            ->toArray();

        // Assignment statistics
        $assignedVehicles = Vehicle::whereNotNull('driver_id')->whereNull('date_of_disposal')->count();
        $unassignedVehicles = $activeVehicles - $assignedVehicles;

        // Financial summary
        $totalValue = Vehicle::whereNull('date_of_disposal')->sum('amount') ?? 0;
        $totalDepreciation = Vehicle::whereNull('date_of_disposal')->sum('accumulated_depreciation') ?? 0;
        $currentValue = $totalValue - $totalDepreciation;

        return [
            'fleet_size' => [
                'total' => $totalVehicles,
                'active' => $activeVehicles,
                'disposed' => $disposedVehicles,
            ],
            'condition_breakdown' => $conditionBreakdown,
            'age_distribution' => $ageDistribution,
            'pool_distribution' => $poolDistribution,
            'assignment_status' => [
                'assigned' => $assignedVehicles,
                'unassigned' => $unassignedVehicles,
                'assignment_rate' => $activeVehicles > 0 ? ($assignedVehicles / $activeVehicles) * 100 : 0,
            ],
            'financial_summary' => [
                'total_value' => $totalValue,
                'current_value' => $currentValue,
                'total_depreciation' => $totalDepreciation,
                'depreciation_rate' => $totalValue > 0 ? ($totalDepreciation / $totalValue) * 100 : 0,
            ],
            'generated_at' => Carbon::now(),
        ];
    }

    /**
     * Get search filters options
     */
    public function getSearchFiltersOptions(): array
    {
        return [
            'conditions' => Vehicle::CONDITIONS,
            'pools' => Pool::select('id', 'name')->get(),
            'projects' => Project::select('id', 'name')->get(),
            'years' => range(2000, Carbon::now()->year),
            'locations' => Vehicle::select('current_location')
                ->distinct()
                ->whereNotNull('current_location')
                ->pluck('current_location')
                ->sort()
                ->values(),
        ];
    }

    /**
     * Export search results to array for CSV
     */
    public function exportSearchResults(Builder $query): array
    {
        $vehicles = $query->get();
        $exportData = [];

        foreach ($vehicles as $vehicle) {
            $exportData[] = [
                'Registration Number' => $vehicle->registration_number,
                'Make/Model' => $vehicle->make_model,
                'Year' => $vehicle->year_of_purchase,
                'Engine Number' => $vehicle->engine_number,
                'Chassis Number' => $vehicle->chassis_number,
                'Current Location' => $vehicle->current_location,
                'Condition' => Vehicle::CONDITIONS[$vehicle->asset_condition] ?? $vehicle->asset_condition,
                'Pool' => $vehicle->pool?->name ?? 'No Pool',
                'Project' => $vehicle->project?->name ?? 'No Project',
                'Driver' => $vehicle->driver?->name ?? 'Unassigned',
                'Original Value' => $vehicle->amount,
                'Current Value' => $vehicle->net_book_value,
                'Depreciation Rate' => $vehicle->depreciation_rate . '%',
                'Responsible Officer' => $vehicle->responsible_officer,
                'Has Log Book' => $vehicle->has_log_book ? 'Yes' : 'No',
                'Disposal Date' => $vehicle->date_of_disposal?->format('Y-m-d') ?? 'Active',
                'Notes' => $vehicle->notes,
            ];
        }

        return $exportData;
    }

    /**
     * Get saved search queries for user
     */
    public function getSavedSearches(int $userId): Collection
    {
        // This would typically be stored in a saved_searches table
        // For now, return empty collection
        return collect([]);
    }

    /**
     * Save search query for user
     */
    public function saveSearch(int $userId, string $name, array $filters): bool
    {
        // This would typically save to a saved_searches table
        // Implementation would depend on requirements
        return true;
    }
}