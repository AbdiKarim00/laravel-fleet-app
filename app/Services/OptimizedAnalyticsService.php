<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\VehicleRequest;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class OptimizedAnalyticsService extends AnalyticsService
{
    private int $cacheMinutes = 15; // Cache results for 15 minutes

    /**
     * Get start date based on period (replaces private parent method)
     */
    private function getOptimizedStartDate(string $period, ?Carbon $from = null): Carbon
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
     * Get fleet utilization data with caching and optimized queries
     */
    public function getFleetUtilizationData(string $period = '30d'): array
    {
        $cacheKey = "fleet_utilization_{$period}";
        
        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($period) {
            $startDate = $this->getOptimizedStartDate($period);
            
            // Optimized single query for daily utilization data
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

            // Cache total vehicles count separately
            $totalVehicles = Cache::remember('total_serviceable_vehicles', 60 * 60, function () {
                return Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count();
            });
            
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
        });
    }

    /**
     * Get cost analysis data with optimized queries and caching
     */
    public function getCostAnalysisData(string $period = '12m'): array
    {
        $cacheKey = "cost_analysis_{$period}";
        
        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($period) {
            $startDate = $this->getOptimizedStartDate($period);
            
            // Optimized monthly costs query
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

            // Optimized cost by type query
            $costByType = DB::table('vehicles')
                ->select(
                    'make_model',
                    DB::raw('COUNT(*) as count'),
                    DB::raw('SUM(amount) as total_cost'),
                    DB::raw('AVG(amount) as average_cost'),
                    DB::raw('SUM(annual_depreciation) as total_depreciation')
                )
                ->groupBy('make_model')
                ->get();

            // Optimized depreciation trends
            $depreciationTrends = DB::table('vehicles')
                ->select(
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
                        'type' => $item->make_model,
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
        });
    }

    /**
     * Get driver performance data with eager loading
     */
    public function getDriverPerformanceData(string $period = '6m'): array
    {
        $cacheKey = "driver_performance_{$period}";
        
        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($period) {
            $startDate = $this->getOptimizedStartDate($period);
            
            // Optimized driver statistics with single query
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
                ->havingRaw('COUNT(*) > 0')
                ->orderBy('total_assignments', 'desc')
                ->limit(20)
                ->get();

            // Optimized monthly activity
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

            // Cache driver availability trends
            $availabilityTrends = Cache::remember('driver_availability_trends', 60 * 60, function () {
                return DB::table('drivers')
                    ->select(
                        'employment_type',
                        DB::raw('COUNT(*) as count'),
                        DB::raw('ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM drivers), 2) as percentage')
                    )
                    ->groupBy('employment_type')
                    ->get();
            });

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
        });
    }

    /**
     * Get vehicle performance data with optimized queries
     */
    public function getVehiclePerformanceData(string $period = '12m'): array
    {
        $cacheKey = "vehicle_performance_{$period}";
        
        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($period) {
            $startDate = $this->getOptimizedStartDate($period);
            
            // Optimized utilization by type
            $utilizationByType = DB::table('vehicles')
                ->leftJoin('assignments', function ($join) use ($startDate) {
                    $join->on('vehicles.id', '=', 'assignments.vehicle_id')
                         ->where('assignments.created_at', '>=', $startDate);
                })
                ->select(
                    'vehicles.make_model',
                    DB::raw('COUNT(DISTINCT vehicles.id) as total_vehicles'),
                    DB::raw('COUNT(assignments.id) as total_assignments'),
                    DB::raw('ROUND(COUNT(assignments.id) * 1.0 / NULLIF(COUNT(DISTINCT vehicles.id), 0), 2) as assignments_per_vehicle')
                )
                ->groupBy('vehicles.make_model')
                ->get();

            // Cache condition trends (relatively static)
            $conditionTrends = Cache::remember('vehicle_condition_trends', 60 * 60, function () {
                return DB::table('vehicles')
                    ->select(
                        'asset_condition',
                        DB::raw('COUNT(*) as count'),
                        DB::raw('ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM vehicles), 2) as percentage')
                    )
                    ->groupBy('asset_condition')
                    ->get();
            });

            // Cache age distribution (relatively static)
            $ageDistribution = Cache::remember('vehicle_age_distribution', 60 * 60, function () {
                return DB::table('vehicles')
                    ->select(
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
            });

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
        });
    }

    /**
     * Get real-time analytics with optimized queries
     */
    public function getRealTimeAnalytics(): array
    {
        $cacheKey = 'real_time_analytics';
        
        return Cache::remember($cacheKey, 5 * 60, function () { // 5 minute cache for real-time data
            $today = Carbon::today();
            $thisMonth = Carbon::now()->startOfMonth();
            
            // Get active assignments count using the active() scope
            $activeAssignmentsCount = \App\Models\Assignment::active()->count();
            
            // Get active drivers count using a subquery with the active() scope
            $activeDriversCount = \App\Models\Assignment::select(DB::raw('COUNT(DISTINCT driver_id) as count'))
                ->active()
                ->first()
                ->count;
                
            // Get available vehicles count using a subquery with the active() scope
            $availableVehiclesCount = \App\Models\Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
                ->whereDoesntHave('assignments', function($q) {
                    $q->active();
                })
                ->count();
                
            $currentStats = (object) [
                'active_assignments' => $activeAssignmentsCount,
                'pending_requests' => \App\Models\VehicleRequest::where('status', 'pending')->count(),
                'available_vehicles' => $availableVehiclesCount,
                'active_drivers' => $activeDriversCount
            ];

            // Get today's stats using the Assignment model's query builder
            $todayNewRequests = \App\Models\VehicleRequest::whereDate('created_at', $today)->count();
            $todayCompletedAssignments = \App\Models\Assignment::whereDate('end_date', $today)
                ->where('status', \App\Models\Assignment::STATUS_COMPLETED)
                ->count();
            $todayApprovedRequests = \App\Models\VehicleRequest::whereDate('updated_at', $today)
                ->where('status', 'approved')
                ->count();
                
            $todayStats = (object) [
                'new_requests' => $todayNewRequests,
                'completed_assignments' => $todayCompletedAssignments,
                'approved_requests' => $todayApprovedRequests
            ];

            // Get month stats using the model's query builder
            $monthTotalRequests = \App\Models\VehicleRequest::where('created_at', '>=', $thisMonth)->count();
            $monthTotalAssignments = \App\Models\Assignment::where('created_at', '>=', $thisMonth)->count();
            
            $approvalRate = $this->calculateApprovalRate($thisMonth);
            $utilizationRate = $this->calculateUtilizationRate($thisMonth);
            
            $monthStats = (object) [
                'total_requests' => $monthTotalRequests,
                'total_assignments' => $monthTotalAssignments,
                'approval_rate' => $approvalRate,
                'utilization_rate' => $utilizationRate
            ];
            
            // Get alerts
            $alerts = $this->getOptimizedAlerts();

            return [
                'current_stats' => [
                    'active_assignments' => $currentStats->active_assignments,
                    'pending_requests' => $currentStats->pending_requests,
                    'available_vehicles' => $currentStats->available_vehicles,
                    'active_drivers' => $currentStats->active_drivers,
                ],
                'today_stats' => [
                    'new_requests' => $todayStats->new_requests,
                    'completed_assignments' => $todayStats->completed_assignments,
                    'approved_requests' => $todayStats->approved_requests,
                ],
                'month_stats' => [
                    'total_requests' => $monthStats->total_requests,
                    'total_assignments' => $monthStats->total_assignments,
                    'approval_rate' => $this->calculateOptimizedApprovalRate($thisMonth),
                    'utilization_rate' => $this->calculateOptimizedUtilizationRate($thisMonth),
                ],
                'alerts' => $this->getOptimizedAlerts(),
            ];
        });
    }

    /**
     * Get optimized alerts with single query
     */
    private function getOptimizedAlerts(): array
    {
        return Cache::remember('dashboard_alerts', 10 * 60, function () {
            $alerts = DB::select("
                SELECT 
                    (SELECT COUNT(*) FROM assignments 
                     WHERE status = ? 
                     AND (end_date < NOW() OR end_date IS NULL)) as overdue_assignments,
                    (SELECT COUNT(*) FROM requests 
                     WHERE status = 'pending' AND priority = 'urgent') as urgent_requests,
                    0 as maintenance_due
            ", [\App\Models\Assignment::STATUS_ACTIVE])[0];

            return [
                'overdue_assignments' => $alerts->overdue_assignments,
                'urgent_requests' => $alerts->urgent_requests,
                'maintenance_due' => $alerts->maintenance_due,
            ];
        });
    }

    /**
     * Clear analytics cache
     */
    public function clearCache(): void
    {
        $cacheKeys = [
            'fleet_utilization_30d',
            'fleet_utilization_7d',
            'fleet_utilization_3m',
            'cost_analysis_12m',
            'cost_analysis_6m',
            'driver_performance_6m',
            'driver_performance_3m',
            'vehicle_performance_12m',
            'vehicle_performance_6m',
            'real_time_analytics',
            'dashboard_alerts',
            'total_serviceable_vehicles',
            'driver_availability_trends',
            'vehicle_condition_trends',
            'vehicle_age_distribution',
        ];

        foreach ($cacheKeys as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Warm up analytics cache
     */
    public function warmUpCache(): array
    {
        $results = [];
        
        try {
            // Warm up common analytics queries
            $this->getFleetUtilizationData('30d');
            $results[] = 'Fleet utilization cache warmed';
            
            $this->getCostAnalysisData('12m');
            $results[] = 'Cost analysis cache warmed';
            
            $this->getDriverPerformanceData('6m');
            $results[] = 'Driver performance cache warmed';
            
            $this->getVehiclePerformanceData('12m');
            $results[] = 'Vehicle performance cache warmed';
            
            $this->getRealTimeAnalytics();
            $results[] = 'Real-time analytics cache warmed';
            
            return [
                'success' => true,
                'results' => $results,
                'timestamp' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'results' => $results,
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Calculate approval rate for optimized service
     */
    private function calculateOptimizedApprovalRate(Carbon $startDate): float
    {
        $stats = DB::select("
            SELECT 
                COUNT(*) as total_requests,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_requests
            FROM requests 
            WHERE created_at >= ?
        ", [$startDate])[0];
        
        return $stats->total_requests > 0 ? ($stats->approved_requests / $stats->total_requests) * 100 : 0;
    }

    /**
     * Calculate utilization rate for optimized service
     */
    private function calculateOptimizedUtilizationRate(Carbon $startDate): float
    {
        $stats = DB::select("
            SELECT 
                (SELECT COUNT(*) FROM vehicles WHERE asset_condition = ?) as total_vehicles,
                COUNT(DISTINCT vehicle_id) as assigned_vehicles
            FROM assignments 
            WHERE created_at >= ? AND status != 'cancelled'
        ", [Vehicle::CONDITION_SERVICEABLE, $startDate])[0];
        
        return $stats->total_vehicles > 0 ? ($stats->assigned_vehicles / $stats->total_vehicles) * 100 : 0;
    }
}