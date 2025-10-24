<?php

namespace App\Services\AssignmentManagement;

use App\Models\Assignment;
use App\Models\AssignmentAllocation;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Resource Allocation Service
 * 
 * Handles intelligent vehicle and driver allocation for assignments
 * with optimization algorithms and utilization tracking.
 * 
 * Implements resource optimization strategies following SOLID principles.
 */
class ResourceAllocationService
{
    public function __construct(
        private AssignmentConflictService $conflictService,
        private AssignmentNotificationService $notificationService
    ) {}

    /**
     * Find optimal resource allocation for an assignment
     */
    public function findOptimalAllocation(Assignment $assignment, array $preferences = []): array
    {
        $recommendations = [];

        // Get available vehicles
        $availableVehicles = $this->findAvailableVehicles(
            $assignment->scheduled_start_time,
            $assignment->scheduled_end_time,
            $preferences['vehicle_requirements'] ?? []
        );

        // Get available drivers
        $availableDrivers = $this->findAvailableDrivers(
            $assignment->scheduled_start_time,
            $assignment->scheduled_end_time,
            $preferences['driver_requirements'] ?? []
        );

        // Generate allocation combinations
        $combinations = $this->generateAllocationCombinations($availableVehicles, $availableDrivers);

        // Score and rank combinations
        foreach ($combinations as $combination) {
            $score = $this->calculateAllocationScore($assignment, $combination);
            $recommendations[] = [
                'vehicle' => $combination['vehicle'],
                'driver' => $combination['driver'],
                'score' => $score,
                'allocation_reasons' => $this->generateAllocationReasons($assignment, $combination, $score),
                'estimated_cost' => $this->estimateAllocationCost($assignment, $combination),
                'efficiency_rating' => $this->calculateEfficiencyRating($combination),
            ];
        }

        // Sort by score (highest first)
        usort($recommendations, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        return array_slice($recommendations, 0, 5); // Return top 5 recommendations
    }

    /**
     * Allocate resources to an assignment
     */
    public function allocateResources(Assignment $assignment, array $allocationData): AssignmentAllocation
    {
        return DB::transaction(function () use ($assignment, $allocationData) {
            // Validate allocation
            $this->validateAllocation($assignment, $allocationData);

            // Create allocation record
            $allocation = AssignmentAllocation::create([
                'assignment_id' => $assignment->id,
                'resource_type' => $this->determineResourceType($allocationData),
                'allocated_vehicle_id' => $allocationData['vehicle_id'] ?? null,
                'allocated_driver_id' => $allocationData['driver_id'] ?? null,
                'allocation_reason' => $allocationData['reason'] ?? 'Manual allocation',
                'allocation_priority' => $allocationData['priority'] ?? AssignmentAllocation::PRIORITY_MANUAL,
                'allocated_at' => now(),
                'allocated_by' => auth()->id(),
            ]);

            // Update assignment with allocated resources
            $assignment->update([
                'vehicle_id' => $allocationData['vehicle_id'] ?? $assignment->vehicle_id,
                'driver_id' => $allocationData['driver_id'] ?? $assignment->driver_id,
                'status' => Assignment::STATUS_ALLOCATED,
            ]);

            // Record workflow state
            $assignment->recordWorkflowState('allocation_complete', auth()->user());

            // Update resource availability
            $this->updateResourceAvailability($allocation);

            // Check for conflicts after allocation
            $conflicts = $this->conflictService->detectAssignmentConflicts($assignment);
            if (!empty($conflicts)) {
                Log::warning('Conflicts detected after resource allocation', [
                    'assignment_id' => $assignment->id,
                    'allocation_id' => $allocation->id,
                    'conflicts' => count($conflicts)
                ]);
            }

            // Send notifications
            $this->notificationService->notifyResourcesAllocated($assignment, $allocation);

            Log::info('Resources allocated to assignment', [
                'assignment_id' => $assignment->id,
                'allocation_id' => $allocation->id,
                'vehicle_id' => $allocation->allocated_vehicle_id,
                'driver_id' => $allocation->allocated_driver_id
            ]);

            return $allocation->load(['allocatedVehicle', 'allocatedDriver', 'allocatedBy']);
        });
    }

    /**
     * Release allocated resources
     */
    public function releaseResources(AssignmentAllocation $allocation, ?string $reason = null): AssignmentAllocation
    {
        return DB::transaction(function () use ($allocation, $reason) {
            // Mark allocation as released
            $allocation->release($reason);

            // Update assignment status if needed
            if ($allocation->assignment->status === Assignment::STATUS_ALLOCATED) {
                $allocation->assignment->update(['status' => Assignment::STATUS_PLANNING]);
            }

            // Update resource availability
            $this->updateResourceAvailabilityOnRelease($allocation);

            // Send notifications
            $this->notificationService->notifyResourcesReleased($allocation, $reason);

            Log::info('Resources released from assignment', [
                'assignment_id' => $allocation->assignment_id,
                'allocation_id' => $allocation->id,
                'reason' => $reason
            ]);

            return $allocation->fresh();
        });
    }

    /**
     * Get resource utilization metrics
     */
    public function getResourceUtilization(array $filters = []): array
    {
        $startDate = Carbon::parse($filters['start_date'] ?? now()->subDays(30));
        $endDate = Carbon::parse($filters['end_date'] ?? now()->addDays(30));

        // Vehicle utilization
        $vehicleUtilizationData = $this->calculateVehicleUtilization($startDate, $endDate);
        
        // Driver utilization
        $driverUtilizationData = $this->calculateDriverUtilization($startDate, $endDate);

        // Overall metrics
        $overallMetrics = $this->calculateOverallUtilizationMetrics($startDate, $endDate);

        // Format data for frontend
        $topVehicles = collect($vehicleUtilizationData)
            ->sortByDesc('utilization_rate')
            ->take(10)
            ->map(function ($item) {
                return $item['vehicle'];
            })
            ->values()
            ->all();
            
        $topDrivers = collect($driverUtilizationData)
            ->sortByDesc('utilization_rate')
            ->take(10)
            ->map(function ($item) {
                return $item['driver'];
            })
            ->values()
            ->all();

        return [
            'vehicle_utilization' => [
                'total_vehicles' => Vehicle::where('status', Vehicle::STATUS_ACTIVE)->count(),
                'active_vehicles' => collect($vehicleUtilizationData)->filter(function ($item) {
                    return $item['assignments_count'] > 0;
                })->count(),
                'utilization_rate' => collect($vehicleUtilizationData)->avg('utilization_rate') ?? 0,
                'top_performers' => $topVehicles
            ],
            'driver_utilization' => [
                'total_drivers' => Driver::where('is_active', true)->count(),
                'active_drivers' => collect($driverUtilizationData)->filter(function ($item) {
                    return $item['assignments_count'] > 0;
                })->count(),
                'utilization_rate' => collect($driverUtilizationData)->avg('utilization_rate') ?? 0,
                'top_performers' => $topDrivers
            ],
            'overall_metrics' => $overallMetrics,
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'days' => $startDate->diffInDays($endDate)
            ]
        ];
    }

    /**
     * Get allocation matrix for planning view
     */
    public function getAllocationMatrix(Carbon $startDate, Carbon $endDate): array
    {
        // Limit date range to prevent timeout (max 7 days)
        if ($startDate->diffInDays($endDate) > 7) {
            $endDate = $startDate->copy()->addDays(7);
        }

        $assignments = Assignment::with(['vehicle', 'driver', 'activeAllocation'])
            ->whereBetween('scheduled_start_time', [$startDate, $endDate])
            ->orderBy('scheduled_start_time')
            ->get();

        $vehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)->get();
        $drivers = Driver::where('is_active', true)->get();

        // Pre-process assignments for faster lookup
        $vehicleAssignments = [];
        $driverAssignments = [];
        
        foreach ($assignments as $assignment) {
            if ($assignment->vehicle_id) {
                $vehicleAssignments[$assignment->vehicle_id][] = $assignment;
            }
            if ($assignment->driver_id) {
                $driverAssignments[$assignment->driver_id][] = $assignment;
            }
        }

        $matrix = [];

        // Build time slots (hourly)
        $current = $startDate->copy();
        $maxSlots = 168; // Max 168 hours (1 week) to prevent timeout
        $slotCount = 0;
        
        while ($current->lte($endDate) && $slotCount < $maxSlots) {
            $timeSlot = $current->format('Y-m-d H:00');
            $matrix[$timeSlot] = [
                'vehicles' => [],
                'drivers' => [],
                'assignments' => []
            ];

            // Check vehicle availability for this time slot
            foreach ($vehicles as $vehicle) {
                $assignment = null;
                $isOccupied = false;
                
                // Check if vehicle has assignment at this time
                if (isset($vehicleAssignments[$vehicle->id])) {
                    foreach ($vehicleAssignments[$vehicle->id] as $vehAssignment) {
                        if ($vehAssignment->scheduled_start_time <= $current &&
                            $vehAssignment->scheduled_end_time >= $current) {
                            $isOccupied = true;
                            $assignment = $vehAssignment;
                            break;
                        }
                    }
                }

                $matrix[$timeSlot]['vehicles'][$vehicle->id] = [
                    'vehicle' => $vehicle,
                    'status' => $isOccupied ? 'occupied' : 'available',
                    'assignment' => $assignment
                ];
            }

            // Check driver availability for this time slot
            foreach ($drivers as $driver) {
                $assignment = null;
                $isOccupied = false;
                
                // Check if driver has assignment at this time
                if (isset($driverAssignments[$driver->id])) {
                    foreach ($driverAssignments[$driver->id] as $drvAssignment) {
                        if ($drvAssignment->scheduled_start_time <= $current &&
                            $drvAssignment->scheduled_end_time >= $current) {
                            $isOccupied = true;
                            $assignment = $drvAssignment;
                            break;
                        }
                    }
                }

                $matrix[$timeSlot]['drivers'][$driver->id] = [
                    'driver' => $driver,
                    'status' => $isOccupied ? 'occupied' : 'available',
                    'assignment' => $assignment
                ];
            }

            $current->addHour();
            $slotCount++;
        }

        return [
            'matrix' => $matrix,
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'assignments' => $assignments,
            'summary' => $this->generateMatrixSummary($matrix)
        ];
    }

    /**
     * Find available vehicles within time range
     */
    public function findAvailableVehicles(Carbon $startTime, Carbon $endTime, array $requirements = []): Collection
    {
        $query = Vehicle::where('status', Vehicle::STATUS_ACTIVE);

        // Apply requirements filters
        if (isset($requirements['vehicle_type'])) {
            $query->where('type', $requirements['vehicle_type']);
        }

        if (isset($requirements['minimum_capacity'])) {
            $query->where('capacity', '>=', $requirements['minimum_capacity']);
        }

        if (isset($requirements['special_features'])) {
            foreach ($requirements['special_features'] as $feature) {
                $query->whereJsonContains('special_requirements', $feature);
            }
        }

        // Check availability - not assigned during the time period
        $availableVehicles = $query->whereDoesntHave('assignments', function ($assignmentQuery) use ($startTime, $endTime) {
            $assignmentQuery->where('status', '!=', Assignment::STATUS_COMPLETED)
                           ->where(function ($timeQuery) use ($startTime, $endTime) {
                               $timeQuery->whereBetween('scheduled_start_time', [$startTime, $endTime])
                                        ->orWhereBetween('scheduled_end_time', [$startTime, $endTime])
                                        ->orWhere(function ($overlapQuery) use ($startTime, $endTime) {
                                            $overlapQuery->where('scheduled_start_time', '<=', $startTime)
                                                        ->where('scheduled_end_time', '>=', $endTime);
                                        });
                           });
        })->get();

        // Calculate utilization scores for ranking
        return $availableVehicles->map(function ($vehicle) {
            $vehicle->utilization_score = $this->calculateVehicleUtilizationScore($vehicle);
            $vehicle->efficiency_rating = $this->calculateVehicleEfficiencyRating($vehicle);
            return $vehicle;
        })->sortBy('utilization_score');
    }

    /**
     * Find available drivers within time range
     */
    public function findAvailableDrivers(Carbon $startTime, Carbon $endTime, array $requirements = []): Collection
    {
        $query = Driver::where('is_active', true);

        // Apply requirements filters
        if (isset($requirements['license_class'])) {
            $query->where('license_class', $requirements['license_class']);
        }

        if (isset($requirements['minimum_experience'])) {
            $query->where('years_of_experience', '>=', $requirements['minimum_experience']);
        }

        if (isset($requirements['certifications'])) {
            foreach ($requirements['certifications'] as $certification) {
                switch ($certification) {
                    case 'defensive_driving':
                        $query->where('has_defensive_driving', true);
                        break;
                    case 'first_aid':
                        $query->where('has_first_aid', true);
                        break;
                }
            }
        }

        // Check availability - not assigned during the time period
        $availableDrivers = $query->whereDoesntHave('assignments', function ($assignmentQuery) use ($startTime, $endTime) {
            $assignmentQuery->where('status', '!=', Assignment::STATUS_COMPLETED)
                           ->where(function ($timeQuery) use ($startTime, $endTime) {
                               $timeQuery->whereBetween('scheduled_start_time', [$startTime, $endTime])
                                        ->orWhereBetween('scheduled_end_time', [$startTime, $endTime])
                                        ->orWhere(function ($overlapQuery) use ($startTime, $endTime) {
                                            $overlapQuery->where('scheduled_start_time', '<=', $startTime)
                                                        ->where('scheduled_end_time', '>=', $endTime);
                                        });
                           });
        })->get();

        // Calculate performance scores for ranking
        return $availableDrivers->map(function ($driver) {
            $driver->performance_score = $this->calculateDriverPerformanceScore($driver);
            $driver->utilization_score = $this->calculateDriverUtilizationScore($driver);
            return $driver;
        })->sortByDesc('performance_score');
    }

    /**
     * Generate allocation combinations
     */
    private function generateAllocationCombinations(Collection $vehicles, Collection $drivers): array
    {
        $combinations = [];

        foreach ($vehicles->take(10) as $vehicle) { // Limit to top 10 vehicles
            foreach ($drivers->take(10) as $driver) { // Limit to top 10 drivers
                // Check compatibility
                if ($this->areResourcesCompatible($vehicle, $driver)) {
                    $combinations[] = [
                        'vehicle' => $vehicle,
                        'driver' => $driver
                    ];
                }
            }
        }

        return $combinations;
    }

    /**
     * Calculate allocation score
     */
    private function calculateAllocationScore(Assignment $assignment, array $combination): float
    {
        $score = 0;
        $vehicle = $combination['vehicle'];
        $driver = $combination['driver'];

        // Vehicle suitability (0-30 points)
        $score += $this->calculateVehicleSuitabilityScore($assignment, $vehicle) * 30;

        // Driver suitability (0-30 points)
        $score += $this->calculateDriverSuitabilityScore($assignment, $driver) * 30;

        // Efficiency factors (0-20 points)
        $score += $this->calculateEfficiencyScore($assignment, $combination) * 20;

        // Cost factors (0-10 points)
        $score += $this->calculateCostScore($assignment, $combination) * 10;

        // Utilization optimization (0-10 points)
        $score += $this->calculateUtilizationScore($combination) * 10;

        return round($score, 2);
    }

    /**
     * Generate allocation reasons
     */
    private function generateAllocationReasons(Assignment $assignment, array $combination, float $score): array
    {
        $reasons = [];
        $vehicle = $combination['vehicle'];
        $driver = $combination['driver'];

        if ($score >= 80) {
            $reasons[] = 'Optimal match for assignment requirements';
        }

        if ($vehicle->fuel_efficiency_rating >= 4) {
            $reasons[] = 'High fuel efficiency vehicle';
        }

        if ($driver->performance_score >= 4) {
            $reasons[] = 'High-performing driver';
        }

        if ($vehicle->current_location === $assignment->pickup_location) {
            $reasons[] = 'Vehicle already at pickup location';
        }

        if ($driver->utilization_score < 0.7) {
            $reasons[] = 'Helps balance driver workload';
        }

        return $reasons;
    }

    /**
     * Estimate allocation cost
     */
    private function estimateAllocationCost(Assignment $assignment, array $combination): float
    {
        $baseCost = 0;
        $vehicle = $combination['vehicle'];
        $driver = $combination['driver'];

        // Vehicle operational cost per hour
        $vehicleCostPerHour = $vehicle->operational_cost_per_hour ?? 15.0;

        // Driver cost per hour
        $driverCostPerHour = $driver->hourly_rate ?? 20.0;

        // Calculate duration
        $duration = $assignment->scheduled_start_time->diffInHours($assignment->scheduled_end_time ?? $assignment->scheduled_start_time->addHours(8));

        $baseCost = ($vehicleCostPerHour + $driverCostPerHour) * $duration;

        // Add fuel costs if distance is available
        if ($assignment->estimated_distance_km) {
            $fuelCost = ($assignment->estimated_distance_km / ($vehicle->fuel_efficiency_kmpl ?? 12)) * 1.5; // Fuel price per liter
            $baseCost += $fuelCost;
        }

        return round($baseCost, 2);
    }

    /**
     * Calculate efficiency rating
     */
    private function calculateEfficiencyRating(array $combination): float
    {
        $vehicle = $combination['vehicle'];
        $driver = $combination['driver'];

        $vehicleEfficiency = $vehicle->efficiency_rating ?? 0.7;
        $driverEfficiency = $driver->performance_score ?? 0.7;

        return round(($vehicleEfficiency + $driverEfficiency) / 2, 2);
    }

    /**
     * Validate allocation
     */
    private function validateAllocation(Assignment $assignment, array $allocationData): void
    {
        if (isset($allocationData['vehicle_id'])) {
            $vehicle = Vehicle::find($allocationData['vehicle_id']);
            if (!$vehicle || $vehicle->status !== Vehicle::STATUS_ACTIVE) {
                throw new \InvalidArgumentException('Selected vehicle is not available');
            }
        }

        if (isset($allocationData['driver_id'])) {
            $driver = Driver::find($allocationData['driver_id']);
            if (!$driver || !$driver->is_active) {
                throw new \InvalidArgumentException('Selected driver is not available');
            }
        }
    }

    /**
     * Determine resource type from allocation data
     */
    private function determineResourceType(array $allocationData): string
    {
        $hasVehicle = isset($allocationData['vehicle_id']);
        $hasDriver = isset($allocationData['driver_id']);

        if ($hasVehicle && $hasDriver) {
            return AssignmentAllocation::RESOURCE_BOTH;
        } elseif ($hasVehicle) {
            return AssignmentAllocation::RESOURCE_VEHICLE;
        } elseif ($hasDriver) {
            return AssignmentAllocation::RESOURCE_DRIVER;
        }

        throw new \InvalidArgumentException('At least one resource must be allocated');
    }

    /**
     * Update resource availability
     */
    private function updateResourceAvailability(AssignmentAllocation $allocation): void
    {
        // Update vehicle status if allocated
        if ($allocation->allocated_vehicle_id) {
            $allocation->allocatedVehicle->update(['status' => Vehicle::STATUS_ACTIVE]);
        }

        // Update driver availability if allocated
        if ($allocation->allocated_driver_id) {
            // Driver availability is managed through assignments relationship
            // No direct status update needed
        }
    }

    /**
     * Update resource availability on release
     */
    private function updateResourceAvailabilityOnRelease(AssignmentAllocation $allocation): void
    {
        // Check if vehicle has other active assignments
        if ($allocation->allocated_vehicle_id) {
            $hasOtherAssignments = Assignment::where('vehicle_id', $allocation->allocated_vehicle_id)
                ->where('id', '!=', $allocation->assignment_id)
                ->where('status', '!=', Assignment::STATUS_COMPLETED)
                ->exists();

            if (!$hasOtherAssignments) {
                $allocation->allocatedVehicle->update(['status' => Vehicle::STATUS_ACTIVE]);
            }
        }
    }

    /**
     * Calculate vehicle utilization
     */
    private function calculateVehicleUtilization(Carbon $startDate, Carbon $endDate): array
    {
        $vehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)
            ->with(['assignments' => function ($query) use ($startDate, $endDate) {
                $query->whereBetween('scheduled_start_time', [$startDate, $endDate]);
            }])
            ->get();

        $utilization = [];
        $totalDays = max(1, $startDate->diffInDays($endDate));

        foreach ($vehicles as $vehicle) {
            $assignedDays = $vehicle->assignments->sum(function ($assignment) {
                if (!$assignment->scheduled_start_time || !$assignment->scheduled_end_time) {
                    return 0;
                }
                return max(0, $assignment->scheduled_start_time->diffInDays($assignment->scheduled_end_time));
            });

            $utilizationRate = ($assignedDays / $totalDays) * 100;

            $utilization[] = [
                'vehicle' => $vehicle,
                'assigned_days' => $assignedDays,
                'total_days' => $totalDays,
                'utilization_rate' => round($utilizationRate, 2),
                'assignments_count' => $vehicle->assignments->count()
            ];
        }

        return $utilization;
    }

    /**
     * Calculate driver utilization
     */
    private function calculateDriverUtilization(Carbon $startDate, Carbon $endDate): array
    {
        $drivers = Driver::where('is_active', true)
            ->with(['assignments' => function ($query) use ($startDate, $endDate) {
                $query->whereBetween('scheduled_start_time', [$startDate, $endDate]);
            }])
            ->get();

        $utilization = [];
        $totalDays = max(1, $startDate->diffInDays($endDate));

        foreach ($drivers as $driver) {
            $assignedDays = $driver->assignments->sum(function ($assignment) {
                if (!$assignment->scheduled_start_time || !$assignment->scheduled_end_time) {
                    return 0;
                }
                return max(0, $assignment->scheduled_start_time->diffInDays($assignment->scheduled_end_time));
            });

            $utilizationRate = ($assignedDays / $totalDays) * 100;

            $utilization[] = [
                'driver' => $driver,
                'assigned_days' => $assignedDays,
                'total_days' => $totalDays,
                'utilization_rate' => round($utilizationRate, 2),
                'assignments_count' => $driver->assignments->count()
            ];
        }

        return $utilization;
    }

    /**
     * Calculate overall utilization metrics
     */
    private function calculateOverallUtilizationMetrics(Carbon $startDate, Carbon $endDate): array
    {
        $totalVehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)->count();
        $totalDrivers = Driver::where('is_active', true)->count();

        $allocations = AssignmentAllocation::whereBetween('allocated_at', [$startDate, $endDate])->get();

        $avgUtilizationScore = $allocations->avg('utilization_score') ?? 0;
        $avgEfficiencyRating = $allocations->avg('efficiency_rating') ?? 0;

        return [
            'total_vehicles' => $totalVehicles,
            'total_drivers' => $totalDrivers,
            'total_allocations' => $allocations->count(),
            'average_utilization_score' => round($avgUtilizationScore, 2),
            'average_efficiency_rating' => round($avgEfficiencyRating, 2),
            'allocation_success_rate' => $this->calculateAllocationSuccessRate($startDate, $endDate),
        ];
    }

    /**
     * Get assignments needing allocation
     */
    public function getAssignmentsNeedingAllocation(array $filters = []): Collection
    {
        $query = Assignment::with([
            'request.requestedBy:id,name,email',
            'request.department:id,name'
        ])
        ->where('status', Assignment::STATUS_APPROVED)
        ->where(function($subQuery) {
            $subQuery->whereNull('vehicle_id')
                     ->orWhereNull('driver_id');
        });

        // Apply filters
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['priority'])) {
            $query->whereHas('request', function($q) use ($filters) {
                $q->where('priority', $filters['priority']);
            });
        }

        if (isset($filters['date_range'])) {
            $dateRange = explode(' to ', $filters['date_range']);
            if (count($dateRange) === 2) {
                $startDate = Carbon::parse($dateRange[0]);
                $endDate = Carbon::parse($dateRange[1]);
                $query->whereBetween('scheduled_start_time', [$startDate, $endDate]);
            }
        }

        if (isset($filters['resource_type'])) {
            if ($filters['resource_type'] === 'vehicle') {
                $query->whereNull('vehicle_id');
            } elseif ($filters['resource_type'] === 'driver') {
                $query->whereNull('driver_id');
            }
        }

        return $query->orderByRaw(
            "CASE 
                WHEN priority = 'emergency' THEN 5 
                WHEN priority = 'urgent' THEN 4 
                WHEN priority = 'high' THEN 3 
                WHEN priority = 'normal' THEN 2 
                WHEN priority = 'low' THEN 1 
                ELSE 0 END DESC"
        )->get();
    }

    /**
     * Get allocation metrics
     */
    public function getAllocationMetrics(): array
    {
        $totalAssignments = Assignment::whereIn('status', [
            Assignment::STATUS_APPROVED,
            Assignment::STATUS_ALLOCATED,
            Assignment::STATUS_PLANNING
        ])->count();

        $allocatedAssignments = Assignment::whereNotNull('vehicle_id')
            ->whereNotNull('driver_id')
            ->count();

        $pendingAllocation = Assignment::where('status', Assignment::STATUS_APPROVED)
            ->where(function($query) {
                $query->whereNull('vehicle_id')
                      ->orWhereNull('driver_id');
            })
            ->count();

        $allocationRate = $totalAssignments > 0 ? 
            round(($allocatedAssignments / $totalAssignments) * 100, 1) : 0;

        return [
            'total_assignments' => $totalAssignments,
            'allocated_assignments' => $allocatedAssignments,
            'pending_allocation' => $pendingAllocation,
            'allocation_rate' => $allocationRate,
            'average_allocation_time' => $this->calculateAverageAllocationTime(),
            'resource_utilization' => $this->calculateCurrentResourceUtilization(),
        ];
    }

    /**
     * Get resource availability summary
     */
    public function getResourceAvailability(): array
    {
        $totalVehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)->count();
        $availableVehicles = $this->getAvailableVehiclesCount();
        $totalDrivers = Driver::where('is_active', true)->count();
        $availableDrivers = $this->getAvailableDriversCount();

        return [
            'vehicles' => [
                'total' => $totalVehicles,
                'available' => $availableVehicles,
                'utilization_rate' => $totalVehicles > 0 ? 
                    round((($totalVehicles - $availableVehicles) / $totalVehicles) * 100, 1) : 0
            ],
            'drivers' => [
                'total' => $totalDrivers,
                'available' => $availableDrivers,
                'utilization_rate' => $totalDrivers > 0 ? 
                    round((($totalDrivers - $availableDrivers) / $totalDrivers) * 100, 1) : 0
            ]
        ];
    }

    /**
     * Generate matrix summary
     */
    private function generateMatrixSummary(array $matrix): array
    {
        $totalSlots = count($matrix);
        $occupiedSlots = 0;
        $conflictSlots = 0;

        foreach ($matrix as $timeSlot => $data) {
            foreach ($data['vehicles'] as $vehicleData) {
                if ($vehicleData['status'] === 'occupied') {
                    $occupiedSlots++;
                }
            }
        }

        return [
            'total_time_slots' => $totalSlots,
            'occupied_slots' => $occupiedSlots,
            'utilization_rate' => $totalSlots > 0 ? round(($occupiedSlots / $totalSlots) * 100, 2) : 0,
            'conflict_slots' => $conflictSlots,
        ];
    }

    /**
     * Check if resources are compatible
     */
    private function areResourcesCompatible(Vehicle $vehicle, Driver $driver): bool
    {
        // Check license class compatibility
        if ($vehicle->required_license_classes && !in_array($driver->license_class, $vehicle->required_license_classes)) {
            return false;
        }

        // Check special requirements
        if ($vehicle->requires_defensive_driving && !$driver->has_defensive_driving) {
            return false;
        }

        if ($vehicle->requires_first_aid && !$driver->has_first_aid) {
            return false;
        }

        // Check minimum experience
        if ($vehicle->minimum_experience_months && $driver->months_of_experience < $vehicle->minimum_experience_months) {
            return false;
        }

        return true;
    }

    /**
     * Calculate vehicle suitability score
     */
    private function calculateVehicleSuitabilityScore(Assignment $assignment, Vehicle $vehicle): float
    {
        $score = 0.5; // Base score

        // Location proximity
        if ($vehicle->current_location === $assignment->pickup_location) {
            $score += 0.3;
        }

        // Fuel efficiency
        if ($vehicle->fuel_efficiency_rating >= 4) {
            $score += 0.2;
        }

        return min(1.0, $score);
    }

    /**
     * Calculate driver suitability score
     */
    private function calculateDriverSuitabilityScore(Assignment $assignment, Driver $driver): float
    {
        $score = 0.5; // Base score

        // Performance rating
        if ($driver->performance_score >= 4) {
            $score += 0.3;
        }

        // Experience level
        if ($driver->years_of_experience >= 5) {
            $score += 0.2;
        }

        return min(1.0, $score);
    }

    /**
     * Calculate efficiency score
     */
    private function calculateEfficiencyScore(Assignment $assignment, array $combination): float
    {
        return 0.7; // Placeholder implementation
    }

    /**
     * Calculate cost score
     */
    private function calculateCostScore(Assignment $assignment, array $combination): float
    {
        return 0.8; // Placeholder implementation
    }

    /**
     * Calculate utilization score
     */
    private function calculateUtilizationScore(array $combination): float
    {
        return 0.6; // Placeholder implementation
    }

    /**
     * Calculate vehicle utilization score
     */
    private function calculateVehicleUtilizationScore(Vehicle $vehicle): float
    {
        // Calculate based on recent assignments
        $recentAssignments = $vehicle->assignments()
            ->where('scheduled_start_time', '>=', now()->subDays(30))
            ->count();

        return min(1.0, $recentAssignments / 20); // Normalize to 0-1
    }

    /**
     * Calculate vehicle efficiency rating
     */
    private function calculateVehicleEfficiencyRating(Vehicle $vehicle): float
    {
        return $vehicle->efficiency_rating ?? 0.7;
    }

    /**
     * Calculate driver performance score
     */
    private function calculateDriverPerformanceScore(Driver $driver): float
    {
        return $driver->performance_score ?? 0.7;
    }

    /**
     * Calculate driver utilization score
     */
    private function calculateDriverUtilizationScore(Driver $driver): float
    {
        // Calculate based on recent assignments
        $recentAssignments = $driver->assignments()
            ->where('scheduled_start_time', '>=', now()->subDays(30))
            ->count();

        return min(1.0, $recentAssignments / 15); // Normalize to 0-1
    }

    /**
     * Calculate allocation success rate
     */
    private function calculateAllocationSuccessRate(Carbon $startDate, Carbon $endDate): float
    {
        $totalAllocations = AssignmentAllocation::whereBetween('allocated_at', [$startDate, $endDate])->count();
        
        if ($totalAllocations === 0) {
            return 0;
        }

        $successfulAllocations = AssignmentAllocation::whereBetween('allocated_at', [$startDate, $endDate])
            ->whereHas('assignment', function ($query) {
                $query->where('status', '!=', Assignment::STATUS_CANCELLED);
            })
            ->count();

        return round(($successfulAllocations / $totalAllocations) * 100, 2);
    }

    /**
     * Calculate average allocation time
     */
    private function calculateAverageAllocationTime(): float
    {
        $allocations = AssignmentAllocation::whereNotNull('allocated_at')
            ->with('assignment')
            ->get();

        if ($allocations->isEmpty()) {
            return 0;
        }

        $totalHours = $allocations->sum(function($allocation) {
            if ($allocation->assignment && $allocation->assignment->created_at) {
                return Carbon::parse($allocation->assignment->created_at)
                    ->diffInHours(Carbon::parse($allocation->allocated_at));
            }
            return 0;
        });

        return round($totalHours / $allocations->count(), 1);
    }

    /**
     * Calculate current resource utilization
     */
    private function calculateCurrentResourceUtilization(): array
    {
        $vehicleUtilization = $this->getVehicleUtilizationRate();
        $driverUtilization = $this->getDriverUtilizationRate();

        return [
            'vehicles' => $vehicleUtilization,
            'drivers' => $driverUtilization,
            'overall' => round(($vehicleUtilization + $driverUtilization) / 2, 1)
        ];
    }

    /**
     * Get available vehicles count
     */
    private function getAvailableVehiclesCount(): int
    {
        return Vehicle::where('status', Vehicle::STATUS_ACTIVE)
            ->whereDoesntHave('assignments', function($query) {
                $query->whereIn('status', [
                    Assignment::STATUS_IN_PROGRESS,
                    Assignment::STATUS_ALLOCATED
                ]);
            })
            ->count();
    }

    /**
     * Get available drivers count
     */
    private function getAvailableDriversCount(): int
    {
        return Driver::where('is_active', true)
            ->whereDoesntHave('assignments', function($query) {
                $query->whereIn('status', [
                    Assignment::STATUS_IN_PROGRESS,
                    Assignment::STATUS_ALLOCATED
                ]);
            })
            ->count();
    }

    /**
     * Get vehicle utilization rate
     */
    private function getVehicleUtilizationRate(): float
    {
        $totalVehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)->count();
        $busyVehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)
            ->whereHas('assignments', function($query) {
                $query->whereIn('status', [
                    Assignment::STATUS_IN_PROGRESS,
                    Assignment::STATUS_ALLOCATED
                ]);
            })
            ->count();

        return $totalVehicles > 0 ? round(($busyVehicles / $totalVehicles) * 100, 1) : 0;
    }

    /**
     * Get driver utilization rate
     */
    private function getDriverUtilizationRate(): float
    {
        $totalDrivers = Driver::where('is_active', true)->count();
        $busyDrivers = Driver::where('is_active', true)
            ->whereHas('assignments', function($query) {
                $query->whereIn('status', [
                    Assignment::STATUS_IN_PROGRESS,
                    Assignment::STATUS_ALLOCATED
                ]);
            })
            ->count();

        return $totalDrivers > 0 ? round(($busyDrivers / $totalDrivers) * 100, 1) : 0;
    }
}