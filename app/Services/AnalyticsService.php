<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\VehicleRequest;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsService
{
    /**
     * Get fleet utilization data for charts
     */
    public function getFleetUtilizationData(string $period = '30d'): array
    {
        $startDate = $this->getStartDate($period);
        
        // Daily utilization data
        $dailyData = DB::table('assignments')
            ->select(
                DB::raw('DATE(start_date) as date'),
                DB::raw('COUNT(DISTINCT vehicle_id) as vehicles_used'),
                DB::raw('COUNT(*) as total_assignments')
            )
            ->where('start_date', '>=', $startDate)
            ->where('status', '!=', 'cancelled')
            ->groupBy(DB::raw('DATE(start_date)'))
            ->orderBy('date')
            ->get();

        $totalVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count();
        
        return [
            'daily_utilization' => $dailyData->map(function ($item) use ($totalVehicles) {
                return [
                    'date' => $item->date,
                    'utilization_rate' => $totalVehicles > 0 ? ($item->vehicles_used / $totalVehicles) * 100 : 0,
                    'vehicles_used' => $item->vehicles_used,
                    'total_assignments' => $item->total_assignments,
                    'available_vehicles' => $totalVehicles - $item->vehicles_used,
                ];
            }),
            'summary' => [
                'total_vehicles' => $totalVehicles,
                'average_utilization' => $dailyData->avg(fn($item) => $totalVehicles > 0 ? ($item->vehicles_used / $totalVehicles) * 100 : 0),
                'peak_utilization' => $dailyData->max(fn($item) => $totalVehicles > 0 ? ($item->vehicles_used / $totalVehicles) * 100 : 0),
                'total_assignments' => $dailyData->sum('total_assignments'),
            ]
        ];
    }

    /**
     * Get cost analysis data for charts
     */
    public function getCostAnalysisData(string $period = '12m'): array
    {
        $startDate = $this->getStartDate($period);
        
        // Monthly cost breakdown
        $monthlyCosts = DB::table('vehicles')
            ->select(
                DB::raw('DATE_TRUNC(\'month\', created_at) as month'),
                DB::raw('SUM(amount) as acquisition_cost'),
                DB::raw('SUM(annual_depreciation) / 12 as monthly_depreciation'),
                DB::raw('COUNT(*) as vehicles_acquired')
            )
            ->where('created_at', '>=', $startDate)
            ->groupBy(DB::raw('DATE_TRUNC(\'month\', created_at)'))
            ->orderBy('month')
            ->get();

        // Cost by vehicle type
        $costByType = Vehicle::select(
                'vehicle_type',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(amount) as total_cost'),
                DB::raw('AVG(amount) as average_cost'),
                DB::raw('SUM(annual_depreciation) as total_depreciation')
            )
            ->groupBy('vehicle_type')
            ->get();

        // Depreciation trends
        $depreciationTrends = Vehicle::select(
                DB::raw('DATE_TRUNC(\'month\', created_at) as month'),
                DB::raw('SUM(amount - (annual_depreciation * EXTRACT(YEAR FROM AGE(NOW(), created_at)))) as current_value'),
                DB::raw('SUM(amount) as original_value'),
                DB::raw('SUM(annual_depreciation * EXTRACT(YEAR FROM AGE(NOW(), created_at))) as total_depreciation')
            )
            ->where('created_at', '>=', $startDate)
            ->groupBy(DB::raw('DATE_TRUNC(\'month\', created_at)'))
            ->orderBy('month')
            ->get();

        return [
            'monthly_costs' => $monthlyCosts->map(function ($item) {
                return [
                    'month' => Carbon::parse($item->month)->format('Y-m'),
                    'acquisition_cost' => (float) $item->acquisition_cost,
                    'monthly_depreciation' => (float) $item->monthly_depreciation,
                    'vehicles_acquired' => $item->vehicles_acquired,
                    'total_monthly_cost' => (float) $item->acquisition_cost + (float) $item->monthly_depreciation,
                ];
            }),
            'cost_by_type' => $costByType->map(function ($item) {
                return [
                    'type' => $item->vehicle_type,
                    'count' => $item->count,
                    'total_cost' => (float) $item->total_cost,
                    'average_cost' => (float) $item->average_cost,
                    'total_depreciation' => (float) $item->total_depreciation,
                ];
            }),
            'depreciation_trends' => $depreciationTrends->map(function ($item) {
                return [
                    'month' => Carbon::parse($item->month)->format('Y-m'),
                    'current_value' => max(0, (float) $item->current_value),
                    'original_value' => (float) $item->original_value,
                    'total_depreciation' => (float) $item->total_depreciation,
                    'depreciation_rate' => $item->original_value > 0 ? 
                        ((float) $item->total_depreciation / (float) $item->original_value) * 100 : 0,
                ];
            }),
        ];
    }

    /**
     * Get request trends and analytics
     */
    public function getRequestTrendsData(string $period = '6m'): array
    {
        $startDate = $this->getStartDate($period);
        
        // Daily request trends
        $dailyRequests = VehicleRequest::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total_requests'),
                DB::raw('SUM(CASE WHEN status = \'approved\' THEN 1 ELSE 0 END) as approved'),
                DB::raw('SUM(CASE WHEN status = \'rejected\' THEN 1 ELSE 0 END) as rejected'),
                DB::raw('SUM(CASE WHEN status = \'pending\' THEN 1 ELSE 0 END) as pending'),
                DB::raw('SUM(CASE WHEN priority = \'urgent\' THEN 1 ELSE 0 END) as urgent_requests')
            )
            ->where('created_at', '>=', $startDate)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get();

        // Request status distribution
        $statusDistribution = VehicleRequest::select(
                'status',
                DB::raw('COUNT(*) as count'),
                DB::raw('ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM vehicle_requests WHERE created_at >= ?), 2) as percentage')
            )
            ->where('created_at', '>=', $startDate)
            ->groupBy('status')
            ->setBindings([$startDate])
            ->get();

        // Priority distribution
        $priorityDistribution = VehicleRequest::select(
                'priority',
                DB::raw('COUNT(*) as count'),
                DB::raw('ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM vehicle_requests WHERE created_at >= ?), 2) as percentage')
            )
            ->where('created_at', '>=', $startDate)
            ->groupBy('priority')
            ->setBindings([$startDate])
            ->get();

        // Average processing time by priority
        $processingTimes = VehicleRequest::select(
                'priority',
                DB::raw('AVG(EXTRACT(EPOCH FROM (updated_at - created_at))/3600) as avg_hours'),
                DB::raw('COUNT(*) as count')
            )
            ->whereIn('status', ['approved', 'rejected'])
            ->where('created_at', '>=', $startDate)
            ->groupBy('priority')
            ->get();

        return [
            'daily_trends' => $dailyRequests->map(function ($item) {
                return [
                    'date' => $item->date,
                    'total_requests' => $item->total_requests,
                    'approved' => $item->approved,
                    'rejected' => $item->rejected,
                    'pending' => $item->pending,
                    'urgent_requests' => $item->urgent_requests,
                    'approval_rate' => $item->total_requests > 0 ? 
                        ($item->approved / $item->total_requests) * 100 : 0,
                ];
            }),
            'status_distribution' => $statusDistribution,
            'priority_distribution' => $priorityDistribution,
            'processing_times' => $processingTimes->map(function ($item) {
                return [
                    'priority' => $item->priority,
                    'avg_hours' => round((float) $item->avg_hours, 2),
                    'count' => $item->count,
                ];
            }),
        ];
    }

    /**
     * Get driver performance analytics
     */
    public function getDriverPerformanceData(string $period = '6m'): array
    {
        $startDate = $this->getStartDate($period);
        
        // Driver assignment statistics
        $driverStats = DB::table('assignments')
            ->join('drivers', 'assignments.driver_id', '=', 'drivers.id')
            ->select(
                'drivers.id',
                'drivers.name',
                DB::raw('COUNT(*) as total_assignments'),
                DB::raw('SUM(CASE WHEN assignments.status = \'completed\' THEN 1 ELSE 0 END) as completed_assignments'),
                DB::raw('AVG(CASE WHEN assignments.end_date IS NOT NULL THEN EXTRACT(EPOCH FROM (assignments.end_date - assignments.start_date))/3600 ELSE NULL END) as avg_assignment_hours')
            )
            ->where('assignments.created_at', '>=', $startDate)
            ->groupBy('drivers.id', 'drivers.name')
            ->having('total_assignments', '>', 0)
            ->orderBy('total_assignments', 'desc')
            ->limit(20)
            ->get();

        // Monthly driver activity
        $monthlyActivity = DB::table('assignments')
            ->select(
                DB::raw('DATE_TRUNC(\'month\', start_date) as month'),
                DB::raw('COUNT(DISTINCT driver_id) as active_drivers'),
                DB::raw('COUNT(*) as total_assignments'),
                DB::raw('AVG(EXTRACT(EPOCH FROM (end_date - start_date))/3600) as avg_duration_hours')
            )
            ->where('start_date', '>=', $startDate)
            ->where('status', '!=', 'cancelled')
            ->groupBy(DB::raw('DATE_TRUNC(\'month\', start_date)'))
            ->orderBy('month')
            ->get();

        // Driver availability trends
        $availabilityTrends = Driver::select(
                'employment_type',
                DB::raw('COUNT(*) as count'),
                DB::raw('ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM drivers), 2) as percentage')
            )
            ->groupBy('employment_type')
            ->get();

        return [
            'driver_statistics' => $driverStats->map(function ($item) {
                return [
                    'driver_id' => $item->id,
                    'driver_name' => $item->name,
                    'total_assignments' => $item->total_assignments,
                    'completed_assignments' => $item->completed_assignments,
                    'completion_rate' => $item->total_assignments > 0 ? 
                        ($item->completed_assignments / $item->total_assignments) * 100 : 0,
                    'avg_assignment_hours' => round((float) $item->avg_assignment_hours, 2),
                ];
            }),
            'monthly_activity' => $monthlyActivity->map(function ($item) {
                return [
                    'month' => Carbon::parse($item->month)->format('Y-m'),
                    'active_drivers' => $item->active_drivers,
                    'total_assignments' => $item->total_assignments,
                    'avg_duration_hours' => round((float) $item->avg_duration_hours, 2),
                ];
            }),
            'availability_trends' => $availabilityTrends,
        ];
    }

    /**
     * Get vehicle performance and maintenance analytics
     */
    public function getVehiclePerformanceData(string $period = '12m'): array
    {
        $startDate = $this->getStartDate($period);
        
        // Vehicle utilization by type
        $utilizationByType = DB::table('vehicles')
            ->leftJoin('assignments', 'vehicles.id', '=', 'assignments.vehicle_id')
            ->select(
                'vehicles.vehicle_type',
                DB::raw('COUNT(DISTINCT vehicles.id) as total_vehicles'),
                DB::raw('COUNT(assignments.id) as total_assignments'),
                DB::raw('ROUND(COUNT(assignments.id) * 1.0 / COUNT(DISTINCT vehicles.id), 2) as assignments_per_vehicle')
            )
            ->where('assignments.created_at', '>=', $startDate)
            ->orWhereNull('assignments.created_at')
            ->groupBy('vehicles.vehicle_type')
            ->get();

        // Vehicle condition trends
        $conditionTrends = Vehicle::select(
                'asset_condition',
                DB::raw('COUNT(*) as count'),
                DB::raw('ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM vehicles), 2) as percentage')
            )
            ->groupBy('asset_condition')
            ->get();

        // Age distribution
        $ageDistribution = Vehicle::select(
                DB::raw('CASE 
                    WHEN EXTRACT(YEAR FROM AGE(NOW(), created_at)) < 1 THEN \'0-1 years\'
                    WHEN EXTRACT(YEAR FROM AGE(NOW(), created_at)) < 3 THEN \'1-3 years\'
                    WHEN EXTRACT(YEAR FROM AGE(NOW(), created_at)) < 5 THEN \'3-5 years\'
                    WHEN EXTRACT(YEAR FROM AGE(NOW(), created_at)) < 10 THEN \'5-10 years\'
                    ELSE \'10+ years\'
                END as age_group'),
                DB::raw('COUNT(*) as count'),
                DB::raw('AVG(amount) as avg_value'),
                DB::raw('AVG(annual_depreciation) as avg_depreciation')
            )
            ->groupBy(DB::raw('CASE 
                WHEN EXTRACT(YEAR FROM AGE(NOW(), created_at)) < 1 THEN \'0-1 years\'
                WHEN EXTRACT(YEAR FROM AGE(NOW(), created_at)) < 3 THEN \'1-3 years\'
                WHEN EXTRACT(YEAR FROM AGE(NOW(), created_at)) < 5 THEN \'3-5 years\'
                WHEN EXTRACT(YEAR FROM AGE(NOW(), created_at)) < 10 THEN \'5-10 years\'
                ELSE \'10+ years\'
            END'))
            ->get();

        return [
            'utilization_by_type' => $utilizationByType,
            'condition_trends' => $conditionTrends,
            'age_distribution' => $ageDistribution->map(function ($item) {
                return [
                    'age_group' => $item->age_group,
                    'count' => $item->count,
                    'avg_value' => round((float) $item->avg_value, 2),
                    'avg_depreciation' => round((float) $item->avg_depreciation, 2),
                ];
            }),
        ];
    }

    /**
     * Get real-time analytics data for dashboard updates
     */
    public function getRealTimeAnalytics(): array
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        
        // Get active assignments count using the active() scope
        $activeAssignmentsCount = Assignment::active()->count();
        
        // Get active drivers count using the active() scope
        $activeDriversCount = Assignment::active()->distinct('driver_id')->count();
        
        // Get completed assignments for today
        $completedAssignmentsToday = Assignment::whereDate('end_date', $today)
            ->where('status', \App\Models\Assignment::STATUS_COMPLETED)
            ->count();
            
        // Get overdue assignments (active but past end date)
        $overdueAssignments = Assignment::active()
            ->where(function($q) {
                $q->where('end_date', '<', now())
                  ->orWhereNull('end_date');
            })
            ->count();
        
        return [
            'current_stats' => [
                'active_assignments' => $activeAssignmentsCount,
                'pending_requests' => VehicleRequest::where('status', 'pending')->count(),
                'available_vehicles' => Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
                    ->whereDoesntHave('assignments', function($q) {
                        $q->active();
                    })
                    ->count(),
                'active_drivers' => $activeDriversCount,
            ],
            'today_stats' => [
                'new_requests' => VehicleRequest::whereDate('created_at', $today)->count(),
                'completed_assignments' => $completedAssignmentsToday,
                'approved_requests' => VehicleRequest::whereDate('updated_at', $today)
                    ->where('status', 'approved')->count(),
            ],
            'month_stats' => [
                'total_requests' => VehicleRequest::where('created_at', '>=', $thisMonth)->count(),
                'total_assignments' => Assignment::where('created_at', '>=', $thisMonth)->count(),
                'approval_rate' => $this->calculateApprovalRate($thisMonth),
                'utilization_rate' => $this->calculateUtilizationRate($thisMonth),
            ],
            'alerts' => [
                'overdue_assignments' => $overdueAssignments,
                'urgent_requests' => VehicleRequest::where('status', 'pending')
                    ->where('priority', 'urgent')->count(),
                'maintenance_due' => Vehicle::whereHas('maintenances', fn($q) => 
                    $q->where('status', 'scheduled')->where('scheduled_date', '<=', now()->addDays(7))
                )->count(),
            ],
        ];
    }

    /**
     * Get comparative analytics for period comparison
     */
    public function getComparativeAnalytics(string $currentPeriod = '30d', string $previousPeriod = '30d'): array
    {
        $currentStart = $this->getStartDate($currentPeriod);
        $previousStart = $this->getStartDate($previousPeriod, $currentStart);
        $previousEnd = $currentStart;

        $currentData = $this->getPeriodData($currentStart, now());
        $previousData = $this->getPeriodData($previousStart, $previousEnd);

        return [
            'current_period' => $currentData,
            'previous_period' => $previousData,
            'comparisons' => [
                'requests_change' => $this->calculatePercentageChange(
                    $previousData['total_requests'], 
                    $currentData['total_requests']
                ),
                'assignments_change' => $this->calculatePercentageChange(
                    $previousData['total_assignments'], 
                    $currentData['total_assignments']
                ),
                'utilization_change' => $this->calculatePercentageChange(
                    $previousData['utilization_rate'], 
                    $currentData['utilization_rate']
                ),
                'approval_rate_change' => $this->calculatePercentageChange(
                    $previousData['approval_rate'], 
                    $currentData['approval_rate']
                ),
            ],
        ];
    }

    /**
     * Helper method to get start date based on period
     */
    private function getStartDate(string $period, ?Carbon $from = null): Carbon
    {
        $from = $from ?? now();
        
        return match($period) {
            '7d' => $from->copy()->subDays(7),
            '30d' => $from->copy()->subDays(30),
            '3m' => $from->copy()->subMonths(3),
            '6m' => $from->copy()->subMonths(6),
            '12m' => $from->copy()->subMonths(12),
            '1y' => $from->copy()->subYear(),
            default => $from->copy()->subDays(30),
        };
    }

    /**
     * Calculate approval rate for a given period
     */
    private function calculateApprovalRate(Carbon $startDate): float
    {
        $totalRequests = VehicleRequest::where('created_at', '>=', $startDate)->count();
        $approvedRequests = VehicleRequest::where('created_at', '>=', $startDate)
            ->where('status', 'approved')->count();
            
        return $totalRequests > 0 ? ($approvedRequests / $totalRequests) * 100 : 0;
    }

    /**
     * Calculate utilization rate for a given period
     */
    private function calculateUtilizationRate(Carbon $startDate): float
    {
        $totalVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count();
        $assignedVehicles = Assignment::where('created_at', '>=', $startDate)
            ->where('status', '!=', 'cancelled')
            ->distinct('vehicle_id')
            ->count();
            
        return $totalVehicles > 0 ? ($assignedVehicles / $totalVehicles) * 100 : 0;
    }

    /**
     * Get period data for comparison
     */
    private function getPeriodData(Carbon $start, Carbon $end): array
    {
        return [
            'total_requests' => VehicleRequest::whereBetween('created_at', [$start, $end])->count(),
            'total_assignments' => Assignment::whereBetween('created_at', [$start, $end])->count(),
            'approval_rate' => $this->calculateApprovalRate($start),
            'utilization_rate' => $this->calculateUtilizationRate($start),
        ];
    }

    /**
     * Calculate percentage change between two values
     */
    private function calculatePercentageChange(float $oldValue, float $newValue): float
    {
        if ($oldValue == 0) {
            return $newValue > 0 ? 100 : 0;
        }
        
        return (($newValue - $oldValue) / $oldValue) * 100;
    }
}