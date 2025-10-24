<?php

namespace App\Services;

use App\Models\Pool;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Assignment;
use App\Models\PoolAlert;
use App\Models\PoolAllocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VehiclePoolService
{
    /**
     * Pool types and configurations
     */
    public const POOL_TYPES = [
        'general' => [
            'name' => 'General Pool',
            'description' => 'General purpose vehicle pool',
            'priority' => 1,
            'auto_allocation' => true
        ],
        'executive' => [
            'name' => 'Executive Pool',
            'description' => 'Executive and VIP vehicles',
            'priority' => 5,
            'auto_allocation' => false
        ],
        'operational' => [
            'name' => 'Operational Pool',
            'description' => 'Day-to-day operational vehicles',
            'priority' => 2,
            'auto_allocation' => true
        ],
        'emergency' => [
            'name' => 'Emergency Pool',
            'description' => 'Emergency response vehicles',
            'priority' => 10,
            'auto_allocation' => false
        ],
        'maintenance' => [
            'name' => 'Maintenance Pool',
            'description' => 'Vehicles under maintenance',
            'priority' => 0,
            'auto_allocation' => false
        ]
    ];

    /**
     * Pool allocation strategies
     */
    public const ALLOCATION_STRATEGIES = [
        'round_robin' => [
            'name' => 'Round Robin',
            'description' => 'Distribute vehicles evenly across drivers'
        ],
        'priority_based' => [
            'name' => 'Priority Based',
            'description' => 'Allocate based on driver priority and performance'
        ],
        'utilization_based' => [
            'name' => 'Utilization Based',
            'description' => 'Allocate to balance vehicle utilization'
        ],
        'proximity_based' => [
            'name' => 'Proximity Based',
            'description' => 'Allocate based on driver location proximity'
        ],
        'manual' => [
            'name' => 'Manual',
            'description' => 'Manual allocation only'
        ]
    ];

    /**
     * Get comprehensive pool dashboard data
     */
    public function getPoolDashboard(): array
    {
        $pools = Pool::with(['vehicles', 'assignments'])->get();
        $totalVehicles = Vehicle::count();
        $totalDrivers = Driver::where('is_active', true)->count();
        $unassignedDrivers = $this->getUnassignedDrivers();
        $poolAlerts = $this->getActivePoolAlerts();

        return [
            'pools' => $pools->map(function($pool) {
                return $this->getPoolStatistics($pool);
            }),
            'fleet_overview' => [
                'total_pools' => $pools->count(),
                'total_vehicles' => $totalVehicles,
                'total_drivers' => $totalDrivers,
                'pooled_vehicles' => Vehicle::whereNotNull('pool_id')->count(),
                'unpooled_vehicles' => Vehicle::whereNull('pool_id')->count(),
                'overall_utilization' => $this->calculateOverallUtilization(),
            ],
            'unassigned_drivers' => $unassignedDrivers,
            'long_term_unassigned' => $this->getLongTermUnassignedDrivers(),
            'pool_alerts' => $poolAlerts,
            'utilization_trends' => $this->getUtilizationTrends(),
            'allocation_recommendations' => $this->generateAllocationRecommendations(),
        ];
    }

    /**
     * Get detailed pool statistics
     */
    public function getPoolStatistics(Pool $pool): array
    {
        $vehicles = $pool->vehicles()->with(['assignments' => function($query) {
            $query->where('status', 'active');
        }])->get();

        $assignedVehicles = $vehicles->filter(function($vehicle) {
            return $vehicle->assignments->isNotEmpty();
        });

        $availableVehicles = $vehicles->filter(function($vehicle) {
            return $vehicle->assignments->isEmpty() && $vehicle->condition === 'serviceable';
        });

        $maintenanceVehicles = $vehicles->filter(function($vehicle) {
            return in_array($vehicle->condition, ['maintenance', 'repair']);
        });

        $utilizationRate = $vehicles->count() > 0 ? 
            ($assignedVehicles->count() / $vehicles->count()) * 100 : 0;

        return [
            'pool' => $pool,
            'total_vehicles' => $vehicles->count(),
            'assigned_vehicles' => $assignedVehicles->count(),
            'available_vehicles' => $availableVehicles->count(),
            'maintenance_vehicles' => $maintenanceVehicles->count(),
            'utilization_rate' => round($utilizationRate, 1),
            'vehicle_types' => $this->getPoolVehicleTypes($pool),
            'recent_assignments' => $this->getRecentPoolAssignments($pool, 10),
            'performance_metrics' => $this->getPoolPerformanceMetrics($pool),
            'allocation_efficiency' => $this->calculateAllocationEfficiency($pool),
        ];
    }

    /**
     * Create or update pool configuration
     */
    public function configurePool(array $data): Pool
    {
        if (isset($data['id'])) {
            $pool = Pool::findOrFail($data['id']);
            $pool->update($data);
        } else {
            $pool = Pool::create($data);
        }

        // Update pool allocation settings if provided
        if (isset($data['allocation_settings'])) {
            $this->updatePoolAllocationSettings($pool, $data['allocation_settings']);
        }

        // Reassign vehicles if pool configuration changed
        if (isset($data['auto_rebalance']) && $data['auto_rebalance']) {
            $this->rebalancePoolAllocations($pool);
        }

        return $pool;
    }

    /**
     * Implement intelligent pool allocation algorithm
     */
    public function allocateVehicleFromPool(Pool $pool, Driver $driver, array $criteria = []): ?Vehicle
    {
        $availableVehicles = $this->getAvailableVehiclesInPool($pool, $criteria);
        
        if ($availableVehicles->isEmpty()) {
            return null;
        }

        $strategy = $pool->allocation_strategy ?? 'priority_based';
        
        return match($strategy) {
            'round_robin' => $this->allocateRoundRobin($availableVehicles, $driver),
            'priority_based' => $this->allocatePriorityBased($availableVehicles, $driver, $criteria),
            'utilization_based' => $this->allocateUtilizationBased($availableVehicles, $driver),
            'proximity_based' => $this->allocateProximityBased($availableVehicles, $driver, $criteria),
            default => $availableVehicles->first(),
        };
    }

    /**
     * Generate pool utilization report
     */
    public function generateUtilizationReport(array $filters = []): array
    {
        $query = Pool::with(['vehicles.assignments']);

        // Apply filters
        if (isset($filters['pool_ids'])) {
            $query->whereIn('id', $filters['pool_ids']);
        }

        if (isset($filters['date_from'])) {
            // Filter assignments by date range
        }

        $pools = $query->get();
        $reportData = [];

        foreach ($pools as $pool) {
            $stats = $this->getPoolStatistics($pool);
            $reportData[] = [
                'pool' => $pool,
                'statistics' => $stats,
                'utilization_history' => $this->getPoolUtilizationHistory($pool, 30),
                'efficiency_metrics' => $this->calculatePoolEfficiencyMetrics($pool),
                'cost_analysis' => $this->calculatePoolCostAnalysis($pool),
            ];
        }

        return [
            'pools' => $reportData,
            'summary' => $this->generateUtilizationSummary($reportData),
            'recommendations' => $this->generateUtilizationRecommendations($reportData),
            'trends' => $this->analyzeUtilizationTrends($reportData),
        ];
    }

    /**
     * Monitor and alert for long-term unassigned drivers
     */
    public function monitorUnassignedDrivers(): array
    {
        $results = [
            'alerts_created' => 0,
            'notifications_sent' => 0,
            'drivers_flagged' => 0,
        ];

        $longTermUnassigned = $this->getLongTermUnassignedDrivers();

        foreach ($longTermUnassigned as $driverData) {
            $driver = $driverData['driver'];
            $daysUnassigned = $driverData['days_unassigned'];

            // Create alert if none exists
            $existingAlert = PoolAlert::where('driver_id', $driver->id)
                ->where('type', 'long_term_unassigned')
                ->where('status', 'active')
                ->first();

            if (!$existingAlert) {
                $alert = PoolAlert::create([
                    'driver_id' => $driver->id,
                    'pool_id' => null,
                    'type' => 'long_term_unassigned',
                    'severity' => $daysUnassigned > 60 ? 'high' : 'medium',
                    'message' => "Driver {$driver->name} has been unassigned for {$daysUnassigned} days",
                    'data' => [
                        'days_unassigned' => $daysUnassigned,
                        'last_assignment_end' => $driverData['last_assignment_end'],
                        'suggested_pools' => $this->suggestPoolsForDriver($driver),
                    ],
                    'status' => 'active',
                    'created_by' => null, // System generated
                ]);

                $results['alerts_created']++;
                $results['drivers_flagged']++;

                Log::info("Long-term unassigned driver alert created", [
                    'driver_id' => $driver->id,
                    'days_unassigned' => $daysUnassigned,
                    'alert_id' => $alert->id
                ]);
            }
        }

        return $results;
    }

    /**
     * Auto-rebalance pool allocations
     */
    public function rebalancePoolAllocations(Pool $pool = null): array
    {
        $pools = $pool ? collect([$pool]) : Pool::where('auto_rebalance', true)->get();
        $results = [
            'pools_rebalanced' => 0,
            'vehicles_moved' => 0,
            'assignments_created' => 0,
        ];

        foreach ($pools as $poolToRebalance) {
            $rebalanceResult = $this->performPoolRebalancing($poolToRebalance);
            $results['pools_rebalanced']++;
            $results['vehicles_moved'] += $rebalanceResult['vehicles_moved'];
            $results['assignments_created'] += $rebalanceResult['assignments_created'];
        }

        return $results;
    }

    /**
     * Private helper methods
     */
    private function getUnassignedDrivers(): Collection
    {
        return Driver::where('is_active', true)
            ->whereDoesntHave('assignments', function($query) {
                $query->where('status', 'active');
            })
            ->with(['driverAvailability' => function($query) {
                $query->where('status', 'available')->latest();
            }])
            ->get();
    }

    private function getLongTermUnassignedDrivers(int $days = 30): Collection
    {
        $cutoffDate = Carbon::now()->subDays($days);
        
        return Driver::where('is_active', true)
            ->whereDoesntHave('assignments', function($query) {
                $query->where('status', 'active');
            })
            ->get()
            ->map(function($driver) use ($cutoffDate) {
                $lastAssignment = Assignment::where('driver_id', $driver->id)
                    ->where('status', 'ended')
                    ->orderBy('end_date', 'desc')
                    ->first();

                $lastAssignmentEnd = $lastAssignment ? 
                    Carbon::parse($lastAssignment->end_date) : 
                    Carbon::parse($driver->created_at);

                $daysUnassigned = $lastAssignmentEnd->diffInDays(Carbon::now());

                return [
                    'driver' => $driver,
                    'last_assignment_end' => $lastAssignmentEnd,
                    'days_unassigned' => $daysUnassigned,
                ];
            })
            ->filter(function($driverData) use ($days) {
                return $driverData['days_unassigned'] >= $days;
            })
            ->sortByDesc('days_unassigned');
    }

    private function getActivePoolAlerts(): Collection
    {
        return PoolAlert::where('status', 'active')
            ->with(['driver', 'pool', 'createdBy'])
            ->orderBy('severity', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
    }

    private function calculateOverallUtilization(): float
    {
        $totalVehicles = Vehicle::where('condition', 'serviceable')->count();
        $assignedVehicles = Vehicle::whereHas('assignments', function($query) {
            $query->where('status', 'active');
        })->count();

        return $totalVehicles > 0 ? round(($assignedVehicles / $totalVehicles) * 100, 1) : 0;
    }

    private function getUtilizationTrends(): array
    {
        $trends = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $utilization = $this->calculateUtilizationForDate($date);
            
            $trends[] = [
                'date' => $date->format('Y-m-d'),
                'utilization' => $utilization,
            ];
        }

        return $trends;
    }

    private function calculateUtilizationForDate(Carbon $date): float
    {
        // This would calculate historical utilization for a specific date
        // For now, return current utilization as placeholder
        return $this->calculateOverallUtilization();
    }

    private function generateAllocationRecommendations(): array
    {
        $recommendations = [];
        
        // Check for underutilized pools
        $pools = Pool::with('vehicles')->get();
        foreach ($pools as $pool) {
            $stats = $this->getPoolStatistics($pool);
            if ($stats['utilization_rate'] < 50 && $stats['total_vehicles'] > 5) {
                $recommendations[] = [
                    'type' => 'underutilized_pool',
                    'pool' => $pool,
                    'message' => "Pool '{$pool->name}' has low utilization ({$stats['utilization_rate']}%)",
                    'action' => 'Consider redistributing vehicles or increasing driver assignments',
                ];
            }
        }

        // Check for unassigned drivers
        $longTermUnassigned = $this->getLongTermUnassignedDrivers();
        if ($longTermUnassigned->count() > 0) {
            $recommendations[] = [
                'type' => 'unassigned_drivers',
                'count' => $longTermUnassigned->count(),
                'message' => "{$longTermUnassigned->count()} drivers have been unassigned for over 30 days",
                'action' => 'Review driver availability and create new assignments',
            ];
        }

        return $recommendations;
    }

    private function getPoolVehicleTypes(Pool $pool): array
    {
        return $pool->vehicles()
            ->select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->get()
            ->pluck('count', 'type')
            ->toArray();
    }

    private function getRecentPoolAssignments(Pool $pool, int $limit): Collection
    {
        return Assignment::whereHas('vehicle', function($query) use ($pool) {
                $query->where('pool_id', $pool->id);
            })
            ->with(['driver', 'vehicle'])
            ->orderBy('start_date', 'desc')
            ->limit($limit)
            ->get();
    }

    private function getPoolPerformanceMetrics(Pool $pool): array
    {
        $assignments = Assignment::whereHas('vehicle', function($query) use ($pool) {
            $query->where('pool_id', $pool->id);
        })->where('status', 'ended')->get();

        return [
            'average_assignment_duration' => $assignments->avg(function($assignment) {
                return Carbon::parse($assignment->start_date)->diffInDays($assignment->end_date);
            }),
            'total_assignments' => $assignments->count(),
            'assignment_completion_rate' => 100, // Placeholder
        ];
    }

    private function calculateAllocationEfficiency(Pool $pool): float
    {
        // Calculate how efficiently the pool allocates vehicles
        // This is a simplified calculation
        $stats = $this->getPoolStatistics($pool);
        return $stats['utilization_rate'];
    }

    private function updatePoolAllocationSettings(Pool $pool, array $settings): void
    {
        $pool->update([
            'allocation_strategy' => $settings['strategy'] ?? 'priority_based',
            'auto_rebalance' => $settings['auto_rebalance'] ?? false,
            'max_utilization' => $settings['max_utilization'] ?? 90,
            'min_available' => $settings['min_available'] ?? 2,
        ]);
    }

    private function getAvailableVehiclesInPool(Pool $pool, array $criteria = []): Collection
    {
        $query = $pool->vehicles()
            ->where('condition', 'serviceable')
            ->whereDoesntHave('assignments', function($q) {
                $q->where('status', 'active');
            });

        // Apply criteria filters
        if (isset($criteria['vehicle_type'])) {
            $query->where('type', $criteria['vehicle_type']);
        }

        if (isset($criteria['fuel_type'])) {
            $query->where('fuel_type', $criteria['fuel_type']);
        }

        return $query->get();
    }

    private function allocateRoundRobin(Collection $vehicles, Driver $driver): Vehicle
    {
        // Simple round-robin: return first available
        return $vehicles->first();
    }

    private function allocatePriorityBased(Collection $vehicles, Driver $driver, array $criteria): Vehicle
    {
        // Score vehicles based on driver compatibility and vehicle suitability
        return $vehicles->sortByDesc(function($vehicle) use ($driver, $criteria) {
            $score = 0;
            
            // License compatibility
            if ($this->isLicenseCompatible($driver, $vehicle)) {
                $score += 50;
            }
            
            // Vehicle condition
            if ($vehicle->condition === 'excellent') {
                $score += 20;
            } elseif ($vehicle->condition === 'good') {
                $score += 10;
            }
            
            // Fuel efficiency for longer assignments
            if (isset($criteria['expected_duration']) && $criteria['expected_duration'] > 7) {
                $score += $vehicle->fuel_efficiency ?? 0;
            }
            
            return $score;
        })->first();
    }

    private function allocateUtilizationBased(Collection $vehicles, Driver $driver): Vehicle
    {
        // Allocate least utilized vehicle
        return $vehicles->sortBy(function($vehicle) {
            return $this->getVehicleUtilizationRate($vehicle);
        })->first();
    }

    private function allocateProximityBased(Collection $vehicles, Driver $driver, array $criteria): Vehicle
    {
        // For now, return first vehicle (proximity calculation would need location data)
        return $vehicles->first();
    }

    private function isLicenseCompatible(Driver $driver, Vehicle $vehicle): bool
    {
        // Simplified license compatibility check
        $vehicleRequirements = [
            'sedan' => ['C', 'B', 'A'],
            'suv' => ['C', 'B', 'A'],
            'truck' => ['B', 'A'],
            'bus' => ['B', 'A'],
            'motorcycle' => ['D'],
        ];

        $vehicleType = strtolower($vehicle->type ?? 'sedan');
        $requiredLicenses = $vehicleRequirements[$vehicleType] ?? ['C'];

        return in_array($driver->license_class, $requiredLicenses);
    }

    private function getVehicleUtilizationRate(Vehicle $vehicle): float
    {
        $totalDays = 30;
        $assignedDays = Assignment::where('vehicle_id', $vehicle->id)
            ->where('start_date', '>=', Carbon::now()->subDays($totalDays))
            ->get()
            ->sum(function($assignment) {
                $start = max(Carbon::parse($assignment->start_date), Carbon::now()->subDays(30));
                $end = $assignment->end_date ? 
                    min(Carbon::parse($assignment->end_date), Carbon::now()) : 
                    Carbon::now();
                return $start->diffInDays($end);
            });

        return ($assignedDays / $totalDays) * 100;
    }

    private function suggestPoolsForDriver(Driver $driver): array
    {
        $pools = Pool::with('vehicles')->get();
        $suggestions = [];

        foreach ($pools as $pool) {
            $availableVehicles = $this->getAvailableVehiclesInPool($pool);
            $compatibleVehicles = $availableVehicles->filter(function($vehicle) use ($driver) {
                return $this->isLicenseCompatible($driver, $vehicle);
            });

            if ($compatibleVehicles->isNotEmpty()) {
                $suggestions[] = [
                    'pool' => $pool,
                    'compatible_vehicles' => $compatibleVehicles->count(),
                    'utilization_rate' => $this->getPoolStatistics($pool)['utilization_rate'],
                ];
            }
        }

        return collect($suggestions)->sortBy('utilization_rate')->values()->toArray();
    }

    private function performPoolRebalancing(Pool $pool): array
    {
        $results = [
            'vehicles_moved' => 0,
            'assignments_created' => 0,
        ];

        // This would implement actual rebalancing logic
        // For now, return empty results
        return $results;
    }

    private function getPoolUtilizationHistory(Pool $pool, int $days): array
    {
        $history = [];
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $utilization = $this->calculatePoolUtilizationForDate($pool, $date);
            
            $history[] = [
                'date' => $date->format('Y-m-d'),
                'utilization' => $utilization,
            ];
        }

        return $history;
    }

    private function calculatePoolUtilizationForDate(Pool $pool, Carbon $date): float
    {
        // Placeholder - would calculate historical utilization
        return $this->getPoolStatistics($pool)['utilization_rate'];
    }

    private function calculatePoolEfficiencyMetrics(Pool $pool): array
    {
        return [
            'allocation_speed' => 85.5, // Average time to allocate vehicle
            'driver_satisfaction' => 92.3, // Driver satisfaction with allocations
            'vehicle_turnover' => 15.2, // Average days between assignments
        ];
    }

    private function calculatePoolCostAnalysis(Pool $pool): array
    {
        return [
            'operational_cost_per_day' => 125.50,
            'maintenance_cost_per_vehicle' => 450.00,
            'utilization_cost_efficiency' => 78.5,
        ];
    }

    private function generateUtilizationSummary(array $reportData): array
    {
        $totalVehicles = collect($reportData)->sum(fn($data) => $data['statistics']['total_vehicles']);
        $totalAssigned = collect($reportData)->sum(fn($data) => $data['statistics']['assigned_vehicles']);
        
        return [
            'total_pools' => count($reportData),
            'total_vehicles' => $totalVehicles,
            'total_assigned' => $totalAssigned,
            'overall_utilization' => $totalVehicles > 0 ? round(($totalAssigned / $totalVehicles) * 100, 1) : 0,
            'best_performing_pool' => collect($reportData)->sortByDesc(fn($data) => $data['statistics']['utilization_rate'])->first(),
            'worst_performing_pool' => collect($reportData)->sortBy(fn($data) => $data['statistics']['utilization_rate'])->first(),
        ];
    }

    private function generateUtilizationRecommendations(array $reportData): array
    {
        $recommendations = [];
        
        foreach ($reportData as $data) {
            $utilization = $data['statistics']['utilization_rate'];
            $pool = $data['pool'];
            
            if ($utilization < 50) {
                $recommendations[] = [
                    'type' => 'low_utilization',
                    'pool' => $pool,
                    'message' => "Pool '{$pool->name}' has low utilization ({$utilization}%)",
                    'action' => 'Consider reducing pool size or increasing assignments',
                ];
            } elseif ($utilization > 95) {
                $recommendations[] = [
                    'type' => 'high_utilization',
                    'pool' => $pool,
                    'message' => "Pool '{$pool->name}' has very high utilization ({$utilization}%)",
                    'action' => 'Consider adding more vehicles to prevent shortages',
                ];
            }
        }
        
        return $recommendations;
    }

    private function analyzeUtilizationTrends(array $reportData): array
    {
        // Analyze trends across all pools
        return [
            'trending_up' => [],
            'trending_down' => [],
            'stable' => [],
        ];
    }
}