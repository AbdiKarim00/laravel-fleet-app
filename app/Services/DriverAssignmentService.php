<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Assignment;
use App\Models\DriverAvailability;
use App\Models\AssignmentRequest;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DriverAssignmentService
{
    /**
     * Driver availability statuses
     */
    public const AVAILABILITY_STATUSES = [
        'available' => [
            'name' => 'Available',
            'description' => 'Driver is available for assignment',
            'color' => 'green'
        ],
        'assigned' => [
            'name' => 'Assigned',
            'description' => 'Driver is currently assigned to a vehicle',
            'color' => 'blue'
        ],
        'on_leave' => [
            'name' => 'On Leave',
            'description' => 'Driver is on scheduled leave',
            'color' => 'yellow'
        ],
        'sick_leave' => [
            'name' => 'Sick Leave',
            'description' => 'Driver is on sick leave',
            'color' => 'orange'
        ],
        'suspended' => [
            'name' => 'Suspended',
            'description' => 'Driver is suspended from duties',
            'color' => 'red'
        ],
        'training' => [
            'name' => 'In Training',
            'description' => 'Driver is undergoing training',
            'color' => 'purple'
        ],
        'inactive' => [
            'name' => 'Inactive',
            'description' => 'Driver is inactive',
            'color' => 'gray'
        ]
    ];

    /**
     * Assignment priorities
     */
    public const ASSIGNMENT_PRIORITIES = [
        'low' => ['name' => 'Low', 'weight' => 1],
        'normal' => ['name' => 'Normal', 'weight' => 2],
        'high' => ['name' => 'High', 'weight' => 3],
        'urgent' => ['name' => 'Urgent', 'weight' => 4],
        'emergency' => ['name' => 'Emergency', 'weight' => 5]
    ];

    /**
     * Get driver availability dashboard data
     */
    public function getAvailabilityDashboard(): array
    {
        $totalDrivers = Driver::where('is_active', true)->count();
        $availabilityStats = [];

        foreach (self::AVAILABILITY_STATUSES as $status => $config) {
            $count = $this->getDriversByAvailabilityStatus($status)->count();
            $availabilityStats[$status] = [
                'name' => $config['name'],
                'count' => $count,
                'percentage' => $totalDrivers > 0 ? round(($count / $totalDrivers) * 100, 1) : 0,
                'color' => $config['color']
            ];
        }

        return [
            'total_drivers' => $totalDrivers,
            'availability_breakdown' => $availabilityStats,
            'utilization_rate' => $this->calculateUtilizationRate(),
            'average_assignment_duration' => $this->calculateAverageAssignmentDuration(),
            'pending_requests' => AssignmentRequest::where('status', 'pending')->count(),
            'overdue_returns' => $this->getOverdueReturns()->count(),
            'upcoming_availability_changes' => $this->getUpcomingAvailabilityChanges(),
            'workload_distribution' => $this->getWorkloadDistribution(),
        ];
    }

    /**
     * Get drivers by availability status
     */
    public function getDriversByAvailabilityStatus(string $status): Collection
    {
        $query = Driver::where('is_active', true);

        switch ($status) {
            case 'available':
                return $query->whereDoesntHave('activeAssignments')
                           ->whereDoesntHave('driverAvailability', function($q) {
                               $q->where('status', '!=', 'available')
                                 ->where('start_date', '<=', Carbon::now())
                                 ->where(function($subQ) {
                                     $subQ->whereNull('end_date')
                                          ->orWhere('end_date', '>=', Carbon::now());
                                 });
                           })->get();

            case 'assigned':
                return $query->whereHas('activeAssignments')->get();

            default:
                return $query->whereHas('driverAvailability', function($q) use ($status) {
                    $q->where('status', $status)
                      ->where('start_date', '<=', Carbon::now())
                      ->where(function($subQ) {
                          $subQ->whereNull('end_date')
                               ->orWhere('end_date', '>=', Carbon::now());
                      });
                })->get();
        }
    }

    /**
     * Get current assignments with detailed information
     */
    public function getCurrentAssignments(): Collection
    {
        return Assignment::where('status', 'active')
            ->whereNull('end_date')
            ->with([
                'driver' => function($query) {
                    $query->select('id', 'name', 'personal_number', 'phone', 'license_class');
                },
                'vehicle' => function($query) {
                    $query->select('id', 'registration_number', 'make_model', 'year_of_purchase', 'fuel_type');
                },
                'assignedBy' => function($query) {
                    $query->select('id', 'name');
                }
            ])
            ->orderBy('start_date', 'desc')
            ->get()
            ->map(function($assignment) {
                $assignment->duration_days = Carbon::parse($assignment->start_date)->diffInDays(Carbon::now());
                $assignment->workload_score = $this->calculateDriverWorkloadScore($assignment->driver);
                return $assignment;
            });
    }

    /**
     * Get assignment history with analytics
     */
    public function getAssignmentHistory(array $filters = []): array
    {
        $query = Assignment::with(['driver', 'vehicle', 'assignedBy', 'endedBy']);

        // Apply filters
        if (isset($filters['driver_id'])) {
            $query->where('driver_id', $filters['driver_id']);
        }

        if (isset($filters['vehicle_id'])) {
            $query->where('vehicle_id', $filters['vehicle_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->where('start_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('start_date', '<=', $filters['date_to']);
        }

        $assignments = $query->orderBy('start_date', 'desc')->paginate(20);

        // Calculate analytics
        $analytics = $this->calculateAssignmentAnalytics($query->get());

        return [
            'assignments' => $assignments,
            'analytics' => $analytics,
            'filters' => $filters
        ];
    }

    /**
     * Get driver workload analytics
     */
    public function getDriverWorkloadAnalytics(): array
    {
        $drivers = Driver::where('is_active', true)
            ->with(['activeAssignments.vehicle', 'performanceRecords'])
            ->get();

        $workloadData = $drivers->map(function($driver) {
            $workloadScore = $this->calculateDriverWorkloadScore($driver);
            $utilizationRate = $this->calculateDriverUtilizationRate($driver);
            $performanceScore = $this->getDriverPerformanceScore($driver);

            return [
                'driver' => $driver,
                'workload_score' => $workloadScore,
                'utilization_rate' => $utilizationRate,
                'performance_score' => $performanceScore,
                'current_assignment' => $driver->activeAssignments->first(),
                'assignments_this_month' => $this->getDriverAssignmentsThisMonth($driver),
                'average_assignment_duration' => $this->getDriverAverageAssignmentDuration($driver),
                'workload_category' => $this->categorizeWorkload($workloadScore),
            ];
        });

        return [
            'drivers' => $workloadData->sortByDesc('workload_score'),
            'workload_distribution' => $this->getWorkloadDistribution(),
            'utilization_summary' => $this->getUtilizationSummary($workloadData),
            'recommendations' => $this->generateWorkloadRecommendations($workloadData),
        ];
    }

    /**
     * Create driver assignment with validation
     */
    public function createAssignment(array $data): Assignment
    {
        // Validate driver availability
        $driver = Driver::findOrFail($data['driver_id']);
        $vehicle = Vehicle::findOrFail($data['vehicle_id']);

        $this->validateAssignmentEligibility($driver, $vehicle, $data);

        DB::beginTransaction();
        try {
            // End any existing assignments for the vehicle
            Assignment::where('vehicle_id', $vehicle->id)
                ->where('status', 'active')
                ->whereNull('end_date')
                ->update([
                    'status' => 'ended',
                    'end_date' => Carbon::now(),
                    'ended_by' => auth()->user()->id,
                    'end_reason' => 'New assignment created'
                ]);

            // Create new assignment
            $assignment = Assignment::create([
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
                'start_date' => $data['start_date'] ?? Carbon::now(),
                'expected_end_date' => $data['expected_end_date'] ?? null,
                'purpose' => $data['purpose'] ?? 'General use',
                'priority' => $data['priority'] ?? 'normal',
                'notes' => $data['notes'] ?? null,
                'assigned_by' => auth()->user()->id,
                'status' => 'active',
            ]);

            // Update driver availability if needed
            if ($driver->driverAvailability()->where('status', 'available')->exists()) {
                $driver->driverAvailability()
                    ->where('status', 'available')
                    ->update(['status' => 'assigned']);
            }

            // Log the assignment
            Log::info("Assignment created", [
                'assignment_id' => $assignment->id,
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
                'assigned_by' => auth()->user()->id
            ]);

            DB::commit();
            return $assignment;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Assignment creation failed", [
                'error' => $e->getMessage(),
                'driver_id' => $data['driver_id'],
                'vehicle_id' => $data['vehicle_id']
            ]);
            throw $e;
        }
    }

    /**
     * End assignment with validation
     */
    public function endAssignment(Assignment $assignment, array $data): Assignment
    {
        DB::beginTransaction();
        try {
            $assignment->update([
                'status' => 'ended',
                'end_date' => $data['end_date'] ?? Carbon::now(),
                'end_reason' => $data['end_reason'] ?? 'Assignment completed',
                'end_notes' => $data['end_notes'] ?? null,
                'final_mileage' => $data['final_mileage'] ?? null,
                'fuel_level_end' => $data['fuel_level_end'] ?? null,
                'condition_notes' => $data['condition_notes'] ?? null,
                'ended_by' => auth()->id(),
            ]);

            // Update driver availability
            $this->updateDriverAvailability($assignment->driver, 'available');

            // Log the assignment end
            Log::info("Assignment ended", [
                'assignment_id' => $assignment->id,
                'driver_id' => $assignment->driver_id,
                'vehicle_id' => $assignment->vehicle_id,
                'ended_by' => auth()->id(),
                'reason' => $data['end_reason'] ?? 'Assignment completed'
            ]);

            DB::commit();
            return $assignment;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Assignment end failed", [
                'error' => $e->getMessage(),
                'assignment_id' => $assignment->id
            ]);
            throw $e;
        }
    }

    /**
     * Update driver availability status
     */
    public function updateDriverAvailability(Driver $driver, string $status, array $data = []): DriverAvailability
    {
        // End current availability record
        DriverAvailability::where('driver_id', $driver->id)
            ->whereNull('end_date')
            ->update(['end_date' => Carbon::now()]);

        // Create new availability record
        return DriverAvailability::create([
            'driver_id' => $driver->id,
            'status' => $status,
            'start_date' => $data['start_date'] ?? Carbon::now(),
            'end_date' => $data['end_date'] ?? null,
            'reason' => $data['reason'] ?? null,
            'notes' => $data['notes'] ?? null,
            'updated_by' => auth()->id(),
        ]);
    }

    /**
     * Get optimal driver suggestions for vehicle assignment
     */
    public function getOptimalDriverSuggestions(Vehicle $vehicle, array $criteria = []): Collection
    {
        $availableDrivers = $this->getDriversByAvailabilityStatus('available');

        return $availableDrivers->map(function($driver) use ($vehicle, $criteria) {
            $score = $this->calculateAssignmentScore($driver, $vehicle, $criteria);
            
            return [
                'driver' => $driver,
                'compatibility_score' => $score,
                'reasons' => $this->getAssignmentReasons($driver, $vehicle),
                'workload_score' => $this->calculateDriverWorkloadScore($driver),
                'performance_score' => $this->getDriverPerformanceScore($driver),
                'license_compatibility' => $this->checkLicenseCompatibility($driver, $vehicle),
                'recent_assignments' => $this->getDriverRecentAssignments($driver, 5),
            ];
        })->sortByDesc('compatibility_score')->values();
    }

    /**
     * Private helper methods
     */
    private function validateAssignmentEligibility(Driver $driver, Vehicle $vehicle, array $data): void
    {
        // Check driver license compatibility
        if (!$this->checkLicenseCompatibility($driver, $vehicle)) {
            throw new \InvalidArgumentException("Driver license class not compatible with vehicle type");
        }

        // Check driver availability
        if (!$this->isDriverAvailable($driver, $data['start_date'] ?? Carbon::now())) {
            throw new \InvalidArgumentException("Driver is not available for assignment");
        }

        // Check vehicle availability
        if (!$this->isVehicleAvailable($vehicle, $data['start_date'] ?? Carbon::now())) {
            throw new \InvalidArgumentException("Vehicle is not available for assignment");
        }

        // Check driver performance restrictions
        if ($this->hasPerformanceRestrictions($driver)) {
            throw new \InvalidArgumentException("Driver has performance restrictions preventing assignment");
        }
    }

    private function calculateUtilizationRate(): float
    {
        $totalDrivers = Driver::where('is_active', true)->count();
        $assignedDrivers = $this->getDriversByAvailabilityStatus('assigned')->count();

        return $totalDrivers > 0 ? round(($assignedDrivers / $totalDrivers) * 100, 1) : 0;
    }

    private function calculateAverageAssignmentDuration(): float
    {
        $completedAssignments = Assignment::where('status', 'ended')
            ->whereNotNull('end_date')
            ->where('start_date', '>=', Carbon::now()->subMonths(6))
            ->get();

        if ($completedAssignments->isEmpty()) {
            return 0;
        }

        $totalDays = $completedAssignments->sum(function($assignment) {
            return Carbon::parse($assignment->start_date)->diffInDays($assignment->end_date);
        });

        return round($totalDays / $completedAssignments->count(), 1);
    }

    private function getOverdueReturns(): Collection
    {
        return Assignment::where('status', 'active')
            ->whereNotNull('expected_end_date')
            ->where('expected_end_date', '<', Carbon::now())
            ->with(['driver', 'vehicle'])
            ->get();
    }

    private function getUpcomingAvailabilityChanges(): Collection
    {
        return DriverAvailability::where('start_date', '>', Carbon::now())
            ->where('start_date', '<=', Carbon::now()->addDays(7))
            ->with('driver')
            ->orderBy('start_date')
            ->get();
    }

    private function getWorkloadDistribution(): array
    {
        $drivers = Driver::where('is_active', true)->get();
        $distribution = ['low' => 0, 'medium' => 0, 'high' => 0, 'overloaded' => 0];

        foreach ($drivers as $driver) {
            $workloadScore = $this->calculateDriverWorkloadScore($driver);
            $category = $this->categorizeWorkload($workloadScore);
            $distribution[$category]++;
        }

        return $distribution;
    }

    private function calculateDriverWorkloadScore(Driver $driver): float
    {
        $score = 0;

        // Current assignment weight
        if ($driver->activeAssignments->isNotEmpty()) {
            $score += 40;
            
            // Add duration factor
            $assignment = $driver->activeAssignments->first();
            $durationDays = Carbon::parse($assignment->start_date)->diffInDays(Carbon::now());
            $score += min($durationDays * 0.5, 20); // Max 20 points for duration
        }

        // Recent assignments (last 30 days)
        $recentAssignments = Assignment::where('driver_id', $driver->id)
            ->where('start_date', '>=', Carbon::now()->subDays(30))
            ->count();
        $score += $recentAssignments * 5;

        // Performance factor (negative impact for poor performance)
        $performanceScore = $this->getDriverPerformanceScore($driver);
        if ($performanceScore < 70) {
            $score += (70 - $performanceScore) * 0.3;
        }

        return round($score, 1);
    }

    private function calculateDriverUtilizationRate(Driver $driver): float
    {
        $totalDays = 30; // Last 30 days
        $assignedDays = Assignment::where('driver_id', $driver->id)
            ->where('start_date', '>=', Carbon::now()->subDays($totalDays))
            ->get()
            ->sum(function($assignment) {
                $start = max(Carbon::parse($assignment->start_date), Carbon::now()->subDays(30));
                $end = $assignment->end_date ? 
                    min(Carbon::parse($assignment->end_date), Carbon::now()) : 
                    Carbon::now();
                return $start->diffInDays($end);
            });

        return round(($assignedDays / $totalDays) * 100, 1);
    }

    private function getDriverPerformanceScore(Driver $driver): float
    {
        // This would integrate with the performance service
        // For now, return a default score
        return 85.0;
    }

    private function getDriverAssignmentsThisMonth(Driver $driver): int
    {
        return Assignment::where('driver_id', $driver->id)
            ->whereMonth('start_date', Carbon::now()->month)
            ->whereYear('start_date', Carbon::now()->year)
            ->count();
    }

    private function getDriverAverageAssignmentDuration(Driver $driver): float
    {
        $assignments = Assignment::where('driver_id', $driver->id)
            ->where('status', 'ended')
            ->whereNotNull('end_date')
            ->where('start_date', '>=', Carbon::now()->subMonths(6))
            ->get();

        if ($assignments->isEmpty()) {
            return 0;
        }

        $totalDays = $assignments->sum(function($assignment) {
            return Carbon::parse($assignment->start_date)->diffInDays($assignment->end_date);
        });

        return round($totalDays / $assignments->count(), 1);
    }

    private function categorizeWorkload(float $score): string
    {
        if ($score >= 80) return 'overloaded';
        if ($score >= 60) return 'high';
        if ($score >= 30) return 'medium';
        return 'low';
    }

    private function getUtilizationSummary(Collection $workloadData): array
    {
        return [
            'average_utilization' => $workloadData->avg('utilization_rate'),
            'highest_utilized' => $workloadData->sortByDesc('utilization_rate')->first(),
            'lowest_utilized' => $workloadData->sortBy('utilization_rate')->first(),
            'optimal_range_count' => $workloadData->whereBetween('utilization_rate', [60, 85])->count(),
        ];
    }

    private function generateWorkloadRecommendations(Collection $workloadData): array
    {
        $recommendations = [];

        $overloaded = $workloadData->where('workload_category', 'overloaded');
        if ($overloaded->isNotEmpty()) {
            $recommendations[] = [
                'type' => 'warning',
                'title' => 'Overloaded Drivers Detected',
                'message' => $overloaded->count() . ' drivers are overloaded. Consider redistributing assignments.',
                'drivers' => $overloaded->pluck('driver.name')->toArray()
            ];
        }

        $underutilized = $workloadData->where('workload_category', 'low');
        if ($underutilized->count() > 3) {
            $recommendations[] = [
                'type' => 'info',
                'title' => 'Underutilized Drivers',
                'message' => $underutilized->count() . ' drivers are underutilized. Consider increasing their assignments.',
                'drivers' => $underutilized->pluck('driver.name')->toArray()
            ];
        }

        return $recommendations;
    }

    private function calculateAssignmentScore(Driver $driver, Vehicle $vehicle, array $criteria): float
    {
        $score = 0;

        // License compatibility (40 points)
        if ($this->checkLicenseCompatibility($driver, $vehicle)) {
            $score += 40;
        }

        // Performance score factor (30 points)
        $performanceScore = $this->getDriverPerformanceScore($driver);
        $score += ($performanceScore / 100) * 30;

        // Workload factor (20 points) - lower workload gets higher score
        $workloadScore = $this->calculateDriverWorkloadScore($driver);
        $score += max(0, 20 - ($workloadScore / 5));

        // Experience with similar vehicles (10 points)
        $experienceScore = $this->calculateVehicleExperience($driver, $vehicle);
        $score += $experienceScore;

        return round($score, 1);
    }

    private function getAssignmentReasons(Driver $driver, Vehicle $vehicle): array
    {
        $reasons = [];

        if ($this->checkLicenseCompatibility($driver, $vehicle)) {
            $reasons[] = 'Compatible license class';
        }

        $workloadScore = $this->calculateDriverWorkloadScore($driver);
        if ($workloadScore < 50) {
            $reasons[] = 'Low current workload';
        }

        $performanceScore = $this->getDriverPerformanceScore($driver);
        if ($performanceScore >= 85) {
            $reasons[] = 'High performance rating';
        }

        return $reasons;
    }

    private function checkLicenseCompatibility(Driver $driver, Vehicle $vehicle): bool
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

    private function isDriverAvailable(Driver $driver, Carbon $date): bool
    {
        // Check if driver has any conflicting availability records
        return !DriverAvailability::where('driver_id', $driver->id)
            ->whereIn('status', ['on_leave', 'sick_leave', 'suspended', 'inactive'])
            ->where('start_date', '<=', $date)
            ->where(function($q) use ($date) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $date);
            })
            ->exists();
    }

    private function isVehicleAvailable(Vehicle $vehicle, Carbon $date): bool
    {
        // Check if vehicle has active assignment
        return !Assignment::where('vehicle_id', $vehicle->id)
            ->where('status', 'active')
            ->where('start_date', '<=', $date)
            ->whereNull('end_date')
            ->exists();
    }

    private function hasPerformanceRestrictions(Driver $driver): bool
    {
        // Check for recent serious performance issues
        return $driver->performanceRecords()
            ->whereIn('severity', ['serious', 'critical'])
            ->where('incident_date', '>=', Carbon::now()->subDays(30))
            ->where('status', '!=', 'resolved')
            ->exists();
    }

    private function getDriverRecentAssignments(Driver $driver, int $limit): Collection
    {
        return Assignment::where('driver_id', $driver->id)
            ->with('vehicle')
            ->orderBy('start_date', 'desc')
            ->limit($limit)
            ->get();
    }

    private function calculateVehicleExperience(Driver $driver, Vehicle $vehicle): float
    {
        // Calculate experience with similar vehicle types
        $similarAssignments = Assignment::where('driver_id', $driver->id)
            ->whereHas('vehicle', function($q) use ($vehicle) {
                $q->where('type', $vehicle->type)
                  ->orWhere('make', $vehicle->make);
            })
            ->count();

        return min($similarAssignments * 2, 10); // Max 10 points
    }

    private function calculateAssignmentAnalytics(Collection $assignments): array
    {
        return [
            'total_assignments' => $assignments->count(),
            'active_assignments' => $assignments->where('status', 'active')->count(),
            'completed_assignments' => $assignments->where('status', 'ended')->count(),
            'average_duration' => $this->calculateAverageAssignmentDuration(),
            'most_assigned_driver' => $this->getMostAssignedDriver($assignments),
            'most_used_vehicle' => $this->getMostUsedVehicle($assignments),
            'assignment_trends' => $this->getAssignmentTrends($assignments),
        ];
    }

    private function getMostAssignedDriver(Collection $assignments): ?array
    {
        $driverCounts = $assignments->groupBy('driver_id')->map->count();
        $topDriverId = $driverCounts->keys()->first();
        
        if (!$topDriverId) return null;

        $driver = Driver::find($topDriverId);
        return [
            'driver' => $driver,
            'assignment_count' => $driverCounts[$topDriverId]
        ];
    }

    private function getMostUsedVehicle(Collection $assignments): ?array
    {
        $vehicleCounts = $assignments->groupBy('vehicle_id')->map->count();
        $topVehicleId = $vehicleCounts->keys()->first();
        
        if (!$topVehicleId) return null;

        $vehicle = Vehicle::find($topVehicleId);
        return [
            'vehicle' => $vehicle,
            'assignment_count' => $vehicleCounts[$topVehicleId]
        ];
    }

    private function getAssignmentTrends(Collection $assignments): array
    {
        $monthlyTrends = [];
        
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $count = $assignments->filter(function($assignment) use ($month) {
                return Carbon::parse($assignment->start_date)->isSameMonth($month);
            })->count();
            
            $monthlyTrends[] = [
                'month' => $month->format('M Y'),
                'assignments' => $count
            ];
        }

        return $monthlyTrends;
    }
}