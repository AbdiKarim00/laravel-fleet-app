<?php

namespace App\Services\Assignment;

use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Assignment Analytics Service
 * 
 * Handles all analytics, reporting, and scoring for assignment operations
 */
class AssignmentAnalyticsService
{
    /**
     * Get comprehensive assignment statistics
     */
    public function getAssignmentStatistics(): array
    {
        $totalVehicles = Vehicle::whereNull('date_of_disposal')->count();
        $assignedVehicles = Vehicle::whereNotNull('driver_id')->whereNull('date_of_disposal')->count();
        $unassignedVehicles = $totalVehicles - $assignedVehicles;

        $totalDrivers = Driver::where('is_active', true)->count();
        $driversWithAssignments = Driver::whereHas('assignments', function($query) {
            $query->where('status', Assignment::STATUS_ACTIVE)->whereNull('end_date');
        })->count();
        $driversWithoutAssignments = $totalDrivers - $driversWithAssignments;

        // Assignment duration statistics
        $completedAssignments = Assignment::where('status', Assignment::STATUS_COMPLETED)
            ->whereNotNull('end_date')
            ->where('created_at', '>=', Carbon::now()->subMonths(6))
            ->get();

        $avgAssignmentDuration = 0;
        if ($completedAssignments->count() > 0) {
            $totalDays = $completedAssignments->sum(function($assignment) {
                return Carbon::parse($assignment->start_date)->diffInDays($assignment->end_date);
            });
            $avgAssignmentDuration = round($totalDays / $completedAssignments->count(), 1);
        }

        // Recent assignments
        $recentAssignments = Assignment::with(['vehicle', 'driver', 'assignedBy'])
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return [
            'vehicles' => [
                'total' => $totalVehicles,
                'assigned' => $assignedVehicles,
                'unassigned' => $unassignedVehicles,
                'assignment_rate' => $totalVehicles > 0 ? round(($assignedVehicles / $totalVehicles) * 100, 1) : 0,
            ],
            'drivers' => [
                'total' => $totalDrivers,
                'with_assignments' => $driversWithAssignments,
                'without_assignments' => $driversWithoutAssignments,
                'utilization_rate' => $totalDrivers > 0 ? round(($driversWithAssignments / $totalDrivers) * 100, 1) : 0,
            ],
            'assignments' => [
                'total_active' => Assignment::where('status', Assignment::STATUS_ACTIVE)->count(),
                'total_completed' => $completedAssignments->count(),
                'avg_duration_days' => $avgAssignmentDuration,
                'overdue_count' => $this->getOverdueAssignmentsCount(),
                'expiring_soon_count' => $this->getExpiringSoonAssignmentsCount(),
            ],
            'recent_assignments' => $recentAssignments,
        ];
    }

    /**
     * Get driver availability dashboard data
     */
    public function getAvailabilityDashboard(): array
    {
        $totalDrivers = Driver::where('is_active', true)->count();
        $availabilityStats = [];

        foreach (\App\Services\Assignment\AssignmentWorkflowService::AVAILABILITY_STATUSES as $status => $config) {
            $count = $this->getDriverCountByStatus($status);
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
            'pending_requests' => 0, // Placeholder for assignment requests
            'overdue_returns' => $this->getOverdueAssignmentsCount(),
            'upcoming_availability_changes' => $this->getUpcomingAvailabilityChanges(),
            'workload_distribution' => $this->getWorkloadDistribution(),
        ];
    }

    /**
     * Calculate driver workload score
     */
    public function calculateDriverWorkloadScore(Driver $driver): float
    {
        $score = 0;

        // Current assignment weight (40 points)
        $activeAssignments = $driver->assignments()
            ->where('status', Assignment::STATUS_ACTIVE)
            ->whereNull('end_date')
            ->get();

        if ($activeAssignments->isNotEmpty()) {
            $score += 40;
            
            // Add duration factor for each assignment
            foreach ($activeAssignments as $assignment) {
                $durationDays = Carbon::parse($assignment->start_date)->diffInDays(Carbon::now());
                $score += min($durationDays * 0.5, 20); // Max 20 points per assignment for duration
            }
        }

        // Recent assignments (last 30 days) - 5 points each
        $recentAssignments = Assignment::where('driver_id', $driver->id)
            ->where('start_date', '>=', Carbon::now()->subDays(30))
            ->count();
        $score += $recentAssignments * 5;

        // Performance factor (negative impact for poor performance)
        $performanceScore = $this->getDriverPerformanceScore($driver);
        if ($performanceScore < 70) {
            $score += (70 - $performanceScore) * 0.3;
        }

        // Overdue assignments penalty
        $overdueAssignments = Assignment::where('driver_id', $driver->id)
            ->where('status', Assignment::STATUS_ACTIVE)
            ->whereNotNull('expected_end_date')
            ->where('expected_end_date', '<', Carbon::now())
            ->count();
        $score += $overdueAssignments * 15; // 15 points penalty per overdue assignment

        return round($score, 1);
    }

    /**
     * Calculate assignment compatibility score between driver and vehicle
     */
    public function calculateAssignmentCompatibilityScore(Driver $driver, Vehicle $vehicle, array $criteria = []): float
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

        // Priority criteria adjustments
        if (isset($criteria['priority'])) {
            $priorityWeights = \App\Services\Assignment\AssignmentWorkflowService::ASSIGNMENT_PRIORITIES;
            $priorityWeight = $priorityWeights[$criteria['priority']]['weight'] ?? 1;
            
            // Adjust score based on priority - higher priority assignments favor better drivers
            if ($priorityWeight >= 4) { // Urgent/Emergency
                $score *= 1.2; // 20% bonus for high-performing drivers on urgent assignments
            }
        }

        return round($score, 1);
    }

    /**
     * Get driver performance score
     */
    public function getDriverPerformanceScore(Driver $driver): float
    {
        // Base score
        $score = 85.0;

        // Adjust based on assignment history
        $completedAssignments = Assignment::where('driver_id', $driver->id)
            ->where('status', Assignment::STATUS_COMPLETED)
            ->where('created_at', '>=', Carbon::now()->subMonths(6))
            ->get();

        if ($completedAssignments->isNotEmpty()) {
            // On-time completion rate
            $onTimeCompletions = $completedAssignments->filter(function($assignment) {
                return !$assignment->expected_end_date || 
                       Carbon::parse($assignment->end_date)->lte(Carbon::parse($assignment->expected_end_date));
            })->count();

            $onTimeRate = ($onTimeCompletions / $completedAssignments->count()) * 100;
            $score = ($score + $onTimeRate) / 2; // Average with on-time rate
        }

        // Penalty for current overdue assignments
        $overdueCount = Assignment::where('driver_id', $driver->id)
            ->where('status', Assignment::STATUS_ACTIVE)
            ->whereNotNull('expected_end_date')
            ->where('expected_end_date', '<', Carbon::now())
            ->count();

        $score -= ($overdueCount * 10); // 10 point penalty per overdue assignment

        return max(0, round($score, 1));
    }

    /**
     * Get assignment analytics for reporting
     */
    public function getAssignmentAnalytics(int $days = 90): array
    {
        $startDate = Carbon::now()->subDays($days);

        // Assignment trends
        $assignmentTrends = Assignment::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        // Fill missing dates
        $trends = [];
        for ($i = $days; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $trends[] = [
                'date' => $date,
                'assignments' => $assignmentTrends->get($date)?->count ?? 0,
            ];
        }

        // Top drivers by assignments
        $topDrivers = Driver::withCount(['assignments' => function($query) use ($startDate) {
                $query->where('created_at', '>=', $startDate);
            }])
            ->having('assignments_count', '>', 0)
            ->orderBy('assignments_count', 'desc')
            ->limit(10)
            ->get();

        // Most assigned vehicles
        $topVehicles = Vehicle::withCount(['assignments' => function($query) use ($startDate) {
                $query->where('created_at', '>=', $startDate);
            }])
            ->having('assignments_count', '>', 0)
            ->orderBy('assignments_count', 'desc')
            ->limit(10)
            ->get();

        // Assignment purposes
        $purposes = Assignment::where('created_at', '>=', $startDate)
            ->selectRaw('purpose, COUNT(*) as count')
            ->groupBy('purpose')
            ->orderBy('count', 'desc')
            ->get();

        // Assignment duration analysis
        $durationAnalysis = $this->getAssignmentDurationAnalysis($startDate);

        return [
            'trends' => $trends,
            'top_drivers' => $topDrivers,
            'top_vehicles' => $topVehicles,
            'purposes' => $purposes,
            'duration_analysis' => $durationAnalysis,
            'period_days' => $days,
            'summary' => [
                'total_assignments' => Assignment::where('created_at', '>=', $startDate)->count(),
                'active_assignments' => Assignment::where('status', Assignment::STATUS_ACTIVE)->count(),
                'completed_assignments' => Assignment::where('status', Assignment::STATUS_COMPLETED)
                    ->where('created_at', '>=', $startDate)->count(),
                'average_duration' => $this->calculateAverageAssignmentDuration($startDate),
            ],
        ];
    }

    /**
     * Generate assignment report data
     */
    public function generateAssignmentReport(array $filters = []): array
    {
        $query = Assignment::with(['vehicle', 'driver', 'assignedBy', 'endedBy']);

        // Apply filters
        if (isset($filters['start_date'])) {
            $query->where('start_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('start_date', '<=', $filters['end_date']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['driver_id'])) {
            $query->where('driver_id', $filters['driver_id']);
        }

        if (isset($filters['vehicle_id'])) {
            $query->where('vehicle_id', $filters['vehicle_id']);
        }

        $assignments = $query->orderBy('start_date', 'desc')->get();
        $statistics = $this->getAssignmentStatistics();
        $analytics = $this->getAssignmentAnalytics();

        return [
            'assignments' => $assignments,
            'statistics' => $statistics,
            'analytics' => $analytics,
            'filters_applied' => $filters,
            'generated_at' => Carbon::now(),
            'summary' => [
                'total_records' => $assignments->count(),
                'date_range' => [
                    'from' => $filters['start_date'] ?? 'All time',
                    'to' => $filters['end_date'] ?? 'Present',
                ],
            ],
        ];
    }

    // ========================================
    // PRIVATE HELPER METHODS
    // ========================================

    private function getDriverCountByStatus(string $status): int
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
                           })->count();

            case 'assigned':
                return $query->whereHas('activeAssignments')->count();

            default:
                return $query->whereHas('driverAvailability', function($q) use ($status) {
                    $q->where('status', $status)
                      ->where('start_date', '<=', Carbon::now())
                      ->where(function($subQ) {
                          $subQ->whereNull('end_date')
                               ->orWhere('end_date', '>=', Carbon::now());
                      });
                })->count();
        }
    }

    private function calculateUtilizationRate(): float
    {
        $totalDrivers = Driver::where('is_active', true)->count();
        $assignedDrivers = $this->getDriverCountByStatus('assigned');

        return $totalDrivers > 0 ? round(($assignedDrivers / $totalDrivers) * 100, 1) : 0;
    }

    private function calculateAverageAssignmentDuration(?Carbon $fromDate = null): float
    {
        $query = Assignment::where('status', Assignment::STATUS_COMPLETED)
            ->whereNotNull('end_date');

        if ($fromDate) {
            $query->where('start_date', '>=', $fromDate);
        } else {
            $query->where('start_date', '>=', Carbon::now()->subMonths(6));
        }

        $completedAssignments = $query->get();

        if ($completedAssignments->isEmpty()) {
            return 0;
        }

        $totalDays = $completedAssignments->sum(function($assignment) {
            return Carbon::parse($assignment->start_date)->diffInDays($assignment->end_date);
        });

        return round($totalDays / $completedAssignments->count(), 1);
    }

    private function getOverdueAssignmentsCount(): int
    {
        return Assignment::whereIn('status', [Assignment::STATUS_ACTIVE, Assignment::STATUS_IN_PROGRESS])
            ->whereNotNull('expected_end_date')
            ->where('expected_end_date', '<', Carbon::now())
            ->count();
    }

    private function getExpiringSoonAssignmentsCount(int $days = 7): int
    {
        return Assignment::whereIn('status', [Assignment::STATUS_ACTIVE, Assignment::STATUS_IN_PROGRESS])
            ->whereNotNull('expected_end_date')
            ->whereBetween('expected_end_date', [Carbon::now(), Carbon::now()->addDays($days)])
            ->count();
    }

    private function getUpcomingAvailabilityChanges(): Collection
    {
        return collect([]); // Placeholder - implement based on DriverAvailability model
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

    private function categorizeWorkload(float $score): string
    {
        if ($score >= 80) return 'overloaded';
        if ($score >= 60) return 'high';
        if ($score >= 30) return 'medium';
        return 'low';
    }

    private function checkLicenseCompatibility(Driver $driver, Vehicle $vehicle): bool
    {
        $vehicleRequirements = [
            'sedan' => ['C', 'B', 'A'],
            'suv' => ['C', 'B', 'A'],
            'hatchback' => ['C', 'B', 'A'],
            'pickup' => ['C', 'B', 'A'],
            'truck' => ['B', 'A'],
            'bus' => ['B', 'A'],
            'minibus' => ['B', 'A'],
            'motorcycle' => ['D'],
            'trailer' => ['E'],
            'tractor' => ['F'],
            'special' => ['G'],
        ];

        $vehicleType = strtolower($vehicle->type ?? 'sedan');
        $requiredLicenses = $vehicleRequirements[$vehicleType] ?? ['C'];

        return in_array($driver->license_class, $requiredLicenses);
    }

    private function calculateVehicleExperience(Driver $driver, Vehicle $vehicle): float
    {
        $similarAssignments = Assignment::where('driver_id', $driver->id)
            ->whereHas('vehicle', function($q) use ($vehicle) {
                $q->where('type', $vehicle->type)
                  ->orWhere('make', $vehicle->make);
            })
            ->count();

        return min($similarAssignments * 2, 10); // Max 10 points
    }

    private function getAssignmentDurationAnalysis(Carbon $fromDate): array
    {
        $assignments = Assignment::where('status', Assignment::STATUS_COMPLETED)
            ->whereNotNull('end_date')
            ->where('created_at', '>=', $fromDate)
            ->get();

        if ($assignments->isEmpty()) {
            return [
                'average_days' => 0,
                'median_days' => 0,
                'shortest_days' => 0,
                'longest_days' => 0,
                'distribution' => [],
            ];
        }

        $durations = $assignments->map(function($assignment) {
            return Carbon::parse($assignment->start_date)->diffInDays($assignment->end_date);
        })->sort()->values();

        $distribution = [
            '1-7 days' => $durations->filter(fn($d) => $d >= 1 && $d <= 7)->count(),
            '8-30 days' => $durations->filter(fn($d) => $d >= 8 && $d <= 30)->count(),
            '31-90 days' => $durations->filter(fn($d) => $d >= 31 && $d <= 90)->count(),
            '91+ days' => $durations->filter(fn($d) => $d > 90)->count(),
        ];

        return [
            'average_days' => round($durations->avg(), 1),
            'median_days' => $durations->median(),
            'shortest_days' => $durations->min(),
            'longest_days' => $durations->max(),
            'distribution' => $distribution,
        ];
    }
}