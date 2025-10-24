<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Request;
use App\Models\VehicleRequest;
use App\Models\Assignment;
use App\Models\Pool;
use App\Models\Conflict;
use App\Models\DriverCompliance;
use App\Models\Maintenance;
use App\Models\MaintenanceSchedule;
// License alert model removed - clean slate
use App\Models\PerformanceRecord;
use App\Models\NotificationLog;
use App\Models\Budget;
use App\Models\BudgetTransaction;
use App\Models\Incident;
use App\Models\AssetDisposal;
use App\Services\ComplianceMonitoringService;
use App\Services\FuelCardService;
use App\Services\VehicleMetricsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DashboardService
{
    /**
     * Get dashboard data based on user role
     */
    public function getDashboardData(User $user): array
    {
        $roleName = $this->getUserRoleName($user);
        
        return match($roleName) {
            'system_admin' => $this->getSystemAdminDashboard($user),
            'transport_officer' => $this->getTransportOfficerDashboard($user),
            'operational_admin' => $this->getOperationalAdminDashboard($user),
            'driver' => $this->getDriverDashboard($user),
            'employee' => $this->getEmployeeDashboard($user),
            default => $this->getBasicDashboard($user),
        };
    }

    /**
     * Get user role name consistently
     */
    private function getUserRoleName(User $user): string
    {
        // Load the role relationship if not already loaded
        if (!$user->relationLoaded('role')) {
            $user->load('role');
        }
        
        // Use relationship only
        if ($user->role) {
            return $user->role->name;
        }
        
        return 'employee'; // Default fallback
    }

    /**
     * System Admin Dashboard - Technical system management focus
     */
    private function getSystemAdminDashboard(User $user): array
    {
        return [
            'role' => 'system_admin',
            'overview' => $this->getSystemOverview(),
            'user_activity' => $this->getUserActivityMetrics(),
            'system_health' => $this->getSystemHealthMetrics(),
            'recent_activities' => $this->getRecentSystemActivities(),
            'alerts' => $this->getSystemAlerts(),
            'security_events' => $this->getSecurityEvents(),
            'audit_metrics' => $this->getAuditMetrics(),
            'performance_metrics' => $this->getSystemPerformanceMetrics(),
            'database_stats' => $this->getDatabaseStats(),
            'notification_stats' => $this->getNotificationStats(),
        ];
    }

    /**
     * Transport Officer Dashboard - Fleet operations focus with admin-style overview
     */
    private function getTransportOfficerDashboard(User $user): array
    {
        // Query for drivers with low average ratings (Uber-style) - PostgreSQL compatible
        $driversWithAvg = \App\Models\Driver::withAvg('performanceReviews', 'overall_score')
            ->with(['performanceReviews' => function ($q) {
                $q->orderByDesc('completed_at')->limit(3);
            }])
            ->get();

        $lowRatingDrivers = $driversWithAvg
            ->filter(function ($driver) {
                return $driver->performance_reviews_avg_overall_score !== null
                    && $driver->performance_reviews_avg_overall_score < 3.0;
            })
            ->take(5)
            ->values();

        return [
            'role' => 'transport_officer',
            
            // Admin-style overview metrics for transport operations
            'systemMetrics' => $this->getTransportSystemMetrics(),
            'systemHealth' => $this->getTransportSystemHealth(),
            'recentActivity' => $this->getTransportRecentActivity(),
            'securityAlerts' => $this->getTransportSecurityAlerts(),
            'configurationStatus' => $this->getTransportConfigurationStatus(),
            
            // Original transport officer data
            'fleet_overview' => $this->getFleetOverview(),
            'vehicle_status' => $this->getVehicleStatusBreakdown(),
            'driver_status' => $this->getDriverStatusBreakdown(),
            'pending_approvals' => $this->getPendingApprovals($user),
            'active_assignments' => $this->getActiveAssignments(),
            'maintenance_overview' => $this->getMaintenanceOverview(),
            'maintenance_schedule' => $this->getMaintenanceSchedule(),
            'pool_utilization' => $this->getPoolUtilization(),
            'recent_requests' => $this->getRecentRequests(),
            'conflicts' => $this->getActiveConflicts(),
            'performance_alerts' => $this->getPerformanceAlerts(),
            'compliance_alerts' => $this->getComplianceAlerts(),
            'fuel_card_management' => $this->getFuelCardManagement(),
            'budget_tracking' => $this->getBudgetTracking(),
            'emergency_response' => $this->getEmergencyResponse(),
            'training_management' => $this->getTrainingManagement(),
            'asset_disposal' => $this->getAssetDisposal(),
            'route_optimization' => $this->getRouteOptimization(),
            'notifications' => $this->getTransportOfficerNotifications($user),
            'low_rating_drivers' => $lowRatingDrivers,
        ];
    }

    /**
     * Get comprehensive transport officer dashboard data with caching
     */
    public function getTransportOfficerDashboardData(User $user): array
    {
        $cacheKey = "transport_dashboard_{$user->id}";

        return cache()->remember($cacheKey, 120, function () use ($user) {
            return $this->getTransportOfficerDashboard($user);
        });
    }

    /**
     * Get real-time fleet metrics with aggregation
     */
    public function getRealtimeFleetMetrics(): array
    {
        return cache()->remember('realtime_fleet_metrics', 60, function () {
            $totalVehicles = Vehicle::count();
            $serviceableVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count();
            $assignedVehicles = Assignment::where('status', 'active')->distinct('vehicle_id')->count();
            $maintenanceVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)->count();

            return [
                'total_vehicles' => $totalVehicles,
                'serviceable_vehicles' => $serviceableVehicles,
                'assigned_vehicles' => $assignedVehicles,
                'available_vehicles' => $serviceableVehicles - $assignedVehicles,
                'maintenance_vehicles' => $maintenanceVehicles,
                'utilization_rate' => $totalVehicles > 0 ? ($assignedVehicles / $totalVehicles) * 100 : 0,
                'availability_rate' => $totalVehicles > 0 ? ($serviceableVehicles / $totalVehicles) * 100 : 0,
                'last_updated' => now()->toISOString(),
            ];
        });
    }

    /**
     * Get real-time driver metrics with aggregation
     */
    public function getRealtimeDriverMetrics(): array
    {
        return cache()->remember('realtime_driver_metrics', 60, function () {
            $totalDrivers = Driver::where('employment_type', '!=', 'terminated')->count();
            $assignedDrivers = Assignment::where('status', 'active')->distinct('driver_id')->count();
            $expiredLicenses = Driver::where('license_expiry', '<', now())->count();
            $expiringSoon = Driver::whereBetween('license_expiry', [now(), now()->addDays(30)])->count();

            return [
                'total_drivers' => $totalDrivers,
                'assigned_drivers' => $assignedDrivers,
                'available_drivers' => $totalDrivers - $assignedDrivers,
                'expired_licenses' => $expiredLicenses,
                'expiring_soon' => $expiringSoon,
                'compliance_rate' => $totalDrivers > 0 ? (($totalDrivers - $expiredLicenses) / $totalDrivers) * 100 : 0,
                'last_updated' => now()->toISOString(),
            ];
        });
    }

    /**
     * Get cached dashboard widget data
     */
    public function getCachedWidgetData(string $widget, int $cacheDuration = 300): array
    {
        $cacheKey = "widget_data_{$widget}";

        return cache()->remember($cacheKey, $cacheDuration, function () use ($widget, $cacheKey) {
            try {
                $startTime = microtime(true);
                
                $data = match($widget) {
                    'fleet_overview' => $this->getFleetOverview(),
                    'vehicle_status' => $this->getVehicleStatusBreakdown(),
                    'driver_status' => $this->getDriverStatusBreakdown(),
                    'maintenance_schedule' => $this->getMaintenanceSchedule()->toArray(),
                    'compliance_alerts' => $this->getComplianceAlerts()->toArray(),
                    'fuel_card_management' => $this->getFuelCardManagement(),
                    'budget_tracking' => $this->getBudgetTracking(),
                    'pool_utilization' => $this->getPoolUtilization()->toArray(),
                    default => [],
                };
                
                $calculationTime = round((microtime(true) - $startTime) * 1000, 2);
                
                Log::info('Widget data cached', [
                    'widget' => $widget,
                    'cache_key' => $cacheKey,
                    'calculation_time_ms' => $calculationTime,
                    'data_size' => is_array($data) ? count($data) : 'non-array'
                ]);
                
                return $data;
                
            } catch (\Exception $e) {
                Log::error('Failed to get cached widget data', [
                    'widget' => $widget,
                    'cache_key' => $cacheKey,
                    'error' => $e->getMessage(),
                    'source' => 'DashboardService::getCachedWidgetData'
                ]);
                
                return [];
            }
        });
    }

    /**
     * Invalidate dashboard cache
     */
    public function invalidateDashboardCache(User $user): void
    {
        try {
            // Invalidate VehicleMetricsService cache first
            $vehicleMetricsService = app(VehicleMetricsService::class);
            $vehicleMetricsService->invalidateMetricsCache();
            
            $cacheKeys = [
                "transport_dashboard_{$user->id}",
                'realtime_fleet_metrics',
                'realtime_driver_metrics',
                'widget_data_fleet_overview',
                'widget_data_vehicle_status',
                'widget_data_driver_status',
                'widget_data_maintenance_schedule',
                'widget_data_compliance_alerts',
                'widget_data_fuel_card_management',
                'widget_data_budget_tracking',
                'widget_data_pool_utilization',
            ];

            $clearedKeys = [];
            foreach ($cacheKeys as $key) {
                try {
                    cache()->forget($key);
                    $clearedKeys[] = $key;
                } catch (\Exception $keyError) {
                    Log::warning('Failed to clear dashboard cache key', [
                        'key' => $key,
                        'error' => $keyError->getMessage()
                    ]);
                }
            }
            
            Log::info('Dashboard cache invalidated', [
                'user_id' => $user->id,
                'cleared_keys' => $clearedKeys,
                'vehicle_metrics_cache_cleared' => true,
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to invalidate dashboard cache', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'source' => 'DashboardService::invalidateDashboardCache'
            ]);
        }
    }

    /**
     * Warm up dashboard cache for better performance
     */
    public function warmUpDashboardCache(User $user): void
    {
        try {
            Log::info('Starting dashboard cache warmup', ['user_id' => $user->id]);
            
            // Warm up vehicle metrics cache
            $vehicleMetricsService = app(VehicleMetricsService::class);
            $vehicleMetricsService->warmUpCache();
            
            // Pre-load dashboard data
            $this->getDashboardData($user);
            
            Log::info('Dashboard cache warmup completed', ['user_id' => $user->id]);
            
        } catch (\Exception $e) {
            Log::error('Dashboard cache warmup failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get widget data for AJAX updates (following admin dashboard patterns)
     */
    public function getWidgetData(User $user, string $widget): array
    {
        return match($widget) {
            'fleet_overview' => $this->getFleetOverview(),
            'vehicle_status' => $this->getVehicleStatusBreakdown(),
            'driver_status' => $this->getDriverStatusBreakdown(),
            'pending_approvals' => $this->getPendingApprovals($user)->toArray(),
            'active_assignments' => $this->getActiveAssignments()->toArray(),
            'maintenance_schedule' => $this->getMaintenanceSchedule()->toArray(),
            'compliance_alerts' => $this->getComplianceAlerts()->toArray(),
            'fuel_card_management' => $this->getFuelCardManagement(),
            'budget_tracking' => $this->getBudgetTracking(),
            'pool_utilization' => $this->getPoolUtilization()->toArray(),
            default => [],
        };
    }

    /**
     * Get fleet utilization trend data (following admin dashboard patterns)
     */
    public function getFleetUtilizationTrend(int $days = 7): array
    {
        try {
            $data = [];
            $startDate = now()->subDays($days);

            for ($i = 0; $i < $days; $i++) {
                $date = $startDate->copy()->addDays($i);
                
                // Get total vehicles for the date
                $totalVehicles = Vehicle::whereDate('created_at', '<=', $date)->count();
                
                // Get assigned vehicles for the date
                $assignedVehicles = Assignment::where('status', 'active')
                    ->whereDate('start_date', '<=', $date)
                    ->where(function($q) use ($date) {
                        $q->whereNull('end_date')
                          ->orWhereDate('end_date', '>=', $date);
                    })
                    ->distinct('vehicle_id')
                    ->count();

                $utilization = $totalVehicles > 0 ? ($assignedVehicles / $totalVehicles) * 100 : 0;
                
                $data[] = [
                    'date' => $date->format('Y-m-d'),
                    'value' => round($utilization, 2),
                ];
            }

            return $data;

        } catch (\Exception $e) {
            Log::error('Fleet utilization trend error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get vehicle utilization trend data (following admin dashboard patterns)
     */
    public function getVehicleUtilizationTrend(int $days = 7): array
    {
        try {
            $data = [];
            $startDate = now()->subDays($days);

            for ($i = 0; $i < $days; $i++) {
                $date = $startDate->copy()->addDays($i);
                
                // Get serviceable vehicles for the date
                $serviceableVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
                    ->whereDate('created_at', '<=', $date)
                    ->count();
                
                $data[] = [
                    'date' => $date->format('Y-m-d'),
                    'value' => $serviceableVehicles,
                ];
            }

            return $data;

        } catch (\Exception $e) {
            Log::error('Vehicle utilization trend error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get maintenance trends data (following admin dashboard patterns)
     */
    public function getMaintenanceTrends(int $days = 7): array
    {
        try {
            $data = [];
            $startDate = now()->subDays($days);

            for ($i = 0; $i < $days; $i++) {
                $date = $startDate->copy()->addDays($i);
                
                // Get vehicles in maintenance for the date
                $maintenanceVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)
                    ->whereDate('updated_at', $date)
                    ->count();
                
                $data[] = [
                    'date' => $date->format('Y-m-d'),
                    'value' => $maintenanceVehicles,
                ];
            }

            return $data;

        } catch (\Exception $e) {
            Log::error('Maintenance trends error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Operational Admin Dashboard - Daily operations focus
     */
    private function getOperationalAdminDashboard(User $user): array
    {
        return [
            'role' => 'operational_admin',
            'daily_operations' => $this->getDailyOperations(),
            'assignment_overview' => $this->getAssignmentOverview(),
            'vehicle_availability' => $this->getVehicleAvailability(),
            'driver_availability' => $this->getDriverAvailability(),
            'today_schedule' => $this->getTodaySchedule(),
            'urgent_requests' => $this->getUrgentRequests(),
            'maintenance_due' => $this->getMaintenanceDue(),
            'fuel_consumption' => $this->getFuelConsumption(),
            'route_optimization' => $this->getRouteOptimization(),
            'operational_alerts' => $this->getOperationalAlerts(),
        ];
    }

    /**
     * Driver Dashboard - Personal assignments and tasks
     */
    private function getDriverDashboard(User $user): array
    {
        $driver = $user->driver;

        if (!$driver) {
            return $this->getBasicDashboard($user);
        }

        return [
            'role' => 'driver',
            'personal_info' => $this->getDriverPersonalInfo($driver),
            'current_assignment' => $this->getCurrentAssignment($driver),
            'upcoming_assignments' => $this->getUpcomingAssignments($driver),
            'vehicle_status' => $this->getAssignedVehicleStatus($driver),
            'performance_summary' => $this->getDriverPerformanceSummary($driver),
            'license_status' => $this->getDriverLicenseStatus($driver),
            'training_records' => $this->getDriverTrainingRecords($driver),
            'compliance_status' => $this->getDriverComplianceStatus($driver),
            'recent_trips' => $this->getRecentTrips($driver),
            'notifications' => $this->getDriverNotifications($user),
        ];
    }

    /**
     * Employee Dashboard - Request-focused view
     */
    private function getEmployeeDashboard(User $user): array
    {
        return [
            'role' => 'employee',
            'my_requests' => $this->getMyRequests($user),
            'request_history' => $this->getRequestHistory($user),
            'available_vehicles' => $this->getAvailableVehiclesForEmployee(),
            'quick_actions' => $this->getQuickActions($user),
            'announcements' => $this->getAnnouncements(),
            'my_notifications' => $this->getEmployeeNotifications($user),
            'request_guidelines' => $this->getRequestGuidelines(),
            'contact_info' => $this->getContactInfo(),
        ];
    }

    /**
     * Basic Dashboard - Fallback for undefined roles
     */
    private function getBasicDashboard(User $user): array
    {
        return [
            'role' => 'basic',
            'welcome_message' => "Welcome, {$user->name}!",
            'system_status' => 'operational',
            'notifications' => $user->unreadNotifications()->limit(5)->get(),
            'quick_links' => [
                ['name' => 'Profile', 'url' => '/profile'],
                ['name' => 'Help', 'url' => '/help'],
            ],
        ];
    }

    // System Admin Helper Methods
    private function getSystemOverview(): array
    {
        try {
            return [
                'total_users' => User::count(),
                'active_users' => User::where('is_active', true)->count(),
                'total_vehicles' => Vehicle::count(),
                'active_vehicles' => Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count(),
                'total_drivers' => Driver::count(),
                'active_drivers' => Driver::where('employment_type', '!=', 'terminated')->count(),
                'total_requests' => Request::where('type', Request::TYPE_VEHICLE_REQUEST)->count(),
                'pending_requests' => Request::where('type', Request::TYPE_VEHICLE_REQUEST)->where('status', 'pending')->count(),
                'active_assignments' => Assignment::where('status', 'active')->count(),
                'system_uptime' => '99.9%', // This would come from monitoring
            ];
        } catch (\Exception $e) {
            Log::error('Dashboard system overview error: ' . $e->getMessage());
            return [
                'total_users' => 0,
                'active_users' => 0,
                'total_vehicles' => 0,
                'active_vehicles' => 0,
                'total_drivers' => 0,
                'active_drivers' => 0,
                'total_requests' => 0,
                'pending_requests' => 0,
                'active_assignments' => 0,
                'system_uptime' => '99.9%',
            ];
        }
    }

    private function getFleetMetrics(): array
    {
        try {
            $totalVehicles = Vehicle::count();
            $availableVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
                ->whereDoesntHave('assignments', fn($q) => $q->where('status', 'active'))
                ->count();

            return [
                'total_vehicles' => $totalVehicles,
                'available_vehicles' => $availableVehicles,
                'utilization_rate' => $totalVehicles > 0 ? (($totalVehicles - $availableVehicles) / $totalVehicles) * 100 : 0,
                'maintenance_due' => 0, // Simplified for now
                'vehicles_by_condition' => Vehicle::select('asset_condition', DB::raw('count(*) as count'))
                    ->groupBy('asset_condition')
                    ->pluck('count', 'asset_condition'),
            ];
        } catch (\Exception $e) {
            Log::error('Dashboard fleet metrics error: ' . $e->getMessage());
            return [
                'total_vehicles' => 0,
                'available_vehicles' => 0,
                'utilization_rate' => 0,
                'maintenance_due' => 0,
                'vehicles_by_condition' => collect(),
            ];
        }
    }

    private function getUserActivityMetrics(): array
    {
        return [
            'daily_active_users' => User::where('last_login_at', '>=', now()->subDay())->count(),
            'weekly_active_users' => User::where('last_login_at', '>=', now()->subWeek())->count(),
            'new_users_this_month' => User::where('created_at', '>=', now()->startOfMonth())->count(),
            'login_trends' => $this->getLoginTrends(),
        ];
    }

    private function getSystemHealthMetrics(): array
    {
        return [
            'database_status' => 'healthy',
            'cache_status' => 'healthy',
            'queue_status' => 'healthy',
            'storage_usage' => '45%',
            'memory_usage' => '62%',
            'cpu_usage' => '23%',
            'active_sessions' => DB::table('sessions')->count(),
            'failed_jobs' => DB::table('failed_jobs')->count(),
        ];
    }

    private function getRecentSystemActivities(): Collection
    {
        // This would typically come from audit logs
        return collect([
            ['type' => 'user_login', 'user' => 'John Doe', 'timestamp' => now()->subMinutes(5)],
            ['type' => 'vehicle_assigned', 'details' => 'Vehicle ABC-123 assigned', 'timestamp' => now()->subMinutes(15)],
            ['type' => 'request_approved', 'details' => 'Request #1234 approved', 'timestamp' => now()->subMinutes(30)],
        ]);
    }

    private function getSystemAlerts(): Collection
    {
        try {
            return Conflict::where('severity', 'critical')
                ->where('status', 'detected')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn($conflict) => [
                    'type' => 'conflict',
                    'title' => $conflict->title,
                    'severity' => $conflict->severity,
                    'created_at' => $conflict->detected_at,
                ]);
        } catch (\Exception $e) {
            Log::warning('Dashboard system alerts error (table may not exist): ' . $e->getMessage());
            return collect();
        }
    }

    // Transport Officer Helper Methods
    private function getComplianceAlerts(): Collection
    {
        try {
            // Use the dedicated compliance monitoring service
            $complianceService = app(ComplianceMonitoringService::class);
            return $complianceService->getComplianceAlertsForDashboard();
        } catch (\Exception $e) {
            Log::error('Dashboard compliance alerts error: ' . $e->getMessage());
            return collect();
        }
    }

    private function getFuelCardManagement(): array
    {
        try {
            $fuelCardService = app(FuelCardService::class);
            return $fuelCardService->getDashboardData();
        } catch (\Exception $e) {
            Log::error('Dashboard fuel card management error: ' . $e->getMessage());
            return [
                'total_cards' => 0,
                'active_cards' => 0,
                'monthly_budget' => 0,
                'current_spending' => 0,
                'budget_utilization' => 0,
                'recent_transactions' => [],
                'spending_by_vehicle' => [],
            ];
        }
    }

    private function getBudgetTracking(): array
    {
        try {
            $currentMonth = now()->startOfMonth();
            $totalBudget = Budget::where('status', 'active')->sum('amount');
            $totalSpent = BudgetTransaction::where('transaction_date', '>=', $currentMonth)->sum('amount');

            $maintenanceBudget = Budget::where('category', 'maintenance')->where('status', 'active')->sum('amount');
            $maintenanceSpent = BudgetTransaction::where('category', 'maintenance')
                ->where('transaction_date', '>=', $currentMonth)
                ->sum('amount');

            $fuelBudget = Budget::where('category', 'fuel')->where('status', 'active')->sum('amount');
            $fuelSpent = BudgetTransaction::where('category', 'fuel')
                ->where('transaction_date', '>=', $currentMonth)
                ->sum('amount');

            $overallUtilization = $totalBudget > 0 ? ($totalSpent / $totalBudget) * 100 : 0;

            // Monthly trend for the last 3 months
            $monthlyTrend = collect();
            for ($i = 2; $i >= 0; $i--) {
                $month = now()->subMonths($i);
                $monthStart = $month->startOfMonth();
                $monthEnd = $month->endOfMonth();

                $maintenance = BudgetTransaction::where('category', 'maintenance')
                    ->whereBetween('transaction_date', [$monthStart, $monthEnd])
                    ->sum('amount');
                $fuel = BudgetTransaction::where('category', 'fuel')
                    ->whereBetween('transaction_date', [$monthStart, $monthEnd])
                    ->sum('amount');

                $monthlyTrend->push([
                    'month' => $month->format('M'),
                    'maintenance' => $maintenance,
                    'fuel' => $fuel,
                ]);
            }

            return [
                'maintenance' => [
                    'budget' => $maintenanceBudget,
                    'spent' => $maintenanceSpent,
                    'remaining' => $maintenanceBudget - $maintenanceSpent,
                    'utilization' => $maintenanceBudget > 0 ? ($maintenanceSpent / $maintenanceBudget) * 100 : 0,
                ],
                'fuel' => [
                    'budget' => $fuelBudget,
                    'spent' => $fuelSpent,
                    'remaining' => $fuelBudget - $fuelSpent,
                    'utilization' => $fuelBudget > 0 ? ($fuelSpent / $fuelBudget) * 100 : 0,
                ],
                'total_budget' => $totalBudget,
                'total_spent' => $totalSpent,
                'overall_utilization' => $overallUtilization,
                'monthly_trend' => $monthlyTrend->toArray(),
            ];
        } catch (\Exception $e) {
            Log::error('Dashboard budget tracking error: ' . $e->getMessage());
            return [
                'maintenance' => ['budget' => 0, 'spent' => 0, 'remaining' => 0, 'utilization' => 0],
                'fuel' => ['budget' => 0, 'spent' => 0, 'remaining' => 0, 'utilization' => 0],
                'total_budget' => 0,
                'total_spent' => 0,
                'overall_utilization' => 0,
                'monthly_trend' => [],
            ];
        }
    }

    private function getEmergencyResponse(): array
    {
        try {
            $activeIncidents = Incident::whereIn('status', [Incident::STATUS_REPORTED, Incident::STATUS_IN_PROGRESS])->count();
            $resolvedToday = Incident::where('status', Incident::STATUS_RESOLVED)
                ->whereDate('resolved_at', now()->toDateString())
                ->count();

            $recentIncidents = Incident::with(['vehicle', 'driver'])
                ->latest('reported_at')
                ->limit(5)
                ->get()
                ->map(function ($incident) {
            return [
                        'id' => $incident->id,
                        'type' => $incident->type,
                        'vehicle' => $incident->vehicle->registration_number ?? 'N/A',
                        'location' => $incident->location,
                        'status' => $incident->status,
                        'reported_at' => $incident->reported_at,
                        'severity' => $incident->severity,
                        'action_url' => route('emergency-response.show', $incident->id),
                    ];
                });

            // Emergency contacts would typically be static or from a configuration
            $emergencyContacts = [
                    ['name' => 'Emergency Dispatch', 'phone' => '+254700000000'],
                    ['name' => 'Maintenance Team', 'phone' => '+254700000001'],
            ];

            return [
                'active_incidents' => $activeIncidents,
                'resolved_today' => $resolvedToday,
                'average_response_time' => 'N/A', // Requires incident logging and resolution time tracking
                'emergency_contacts' => $emergencyContacts,
                'recent_incidents' => $recentIncidents->toArray(),
            ];
        } catch (\Exception $e) {
            Log::error('Dashboard emergency response error: ' . $e->getMessage());
            return [
                'active_incidents' => 0,
                'resolved_today' => 0,
                'average_response_time' => '0 minutes',
                'emergency_contacts' => [],
                'recent_incidents' => [],
            ];
        }
    }

    private function getTrainingManagement(): array
    {
        try {
            $totalDrivers = Driver::count();
            $certifiedDrivers = Driver::where('has_defensive_driving', true)->where('has_first_aid', true)->count();

            // Use Incident model for demo/training placeholder (since TrainingSession model does not exist)
            $pendingTraining = Incident::where('status', Incident::STATUS_REPORTED)
                ->where('reported_at', '>', now()->subDays(30))
                ->count();

            $upcomingSessions = Incident::where('status', Incident::STATUS_REPORTED)
                ->where('reported_at', '>=', now()->subDays(30))
                ->orderBy('reported_at')
                ->limit(5)
                ->get()
                ->map(function ($session) {
                    return [
                        'id' => $session->id,
                        'type' => $session->type,
                        'date' => $session->scheduled_date->format('Y-m-d H:i'),
                        'participants' => $session->participants_count,
                        'instructor' => $session->instructor_name,
                        'action_url' => route('training-management.show', $session->id),
                    ];
                });

            $certificationExpiringSoon = Driver::where(function ($query) {
                $query->whereNotNull('defensive_driving_expiry')
                    ->whereBetween('defensive_driving_expiry', [now(), now()->addDays(60)]);
            })
            ->orWhere(function ($query) {
                $query->whereNotNull('first_aid_expiry')
                    ->whereBetween('first_aid_expiry', [now(), now()->addDays(60)]);
            })
            ->count();

            return [
                'total_drivers' => $totalDrivers,
                'certified_drivers' => $certifiedDrivers,
                'pending_training' => $pendingTraining,
                'upcoming_sessions' => $upcomingSessions->toArray(),
                'certification_expiries' => $certificationExpiringSoon,
            ];
        } catch (\Exception $e) {
            Log::error('Dashboard training management error: ' . $e->getMessage());
            return [
                'total_drivers' => 0,
                'certified_drivers' => 0,
                'pending_training' => 0,
                'upcoming_sessions' => [],
                'certification_expiries' => 0,
            ];
        }
    }

    private function getAssetDisposal(): array
    {
        try {
            $disposalCandidates = Vehicle::where('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)
                ->orWhere('year_of_manufacture', '<', now()->subYears(10)->year)
                ->count();

            $pendingDisposal = AssetDisposal::where('status', 'pending')->count();
            $disposedThisYear = AssetDisposal::where('status', 'completed')
                ->whereYear('actual_disposal_date', now()->year)
                ->count();
            $estimatedDisposalValue = AssetDisposal::where('status', 'pending')->sum('estimated_disposal_value') ?? 0;

            $vehiclesMarkedForDisposal = AssetDisposal::whereIn('status', ['pending', 'approved'])
                ->with('vehicle')
                ->latest('marked_date')
                ->limit(5)
                ->get()
                ->map(function ($disposal) {
                    return [
                        'id' => $disposal->id,
                        'registration' => $disposal->vehicle->registration_number ?? 'N/A',
                        'make_model' => $disposal->vehicle->make_model ?? 'N/A',
                        'reason' => $disposal->reason,
                        'estimated_value' => $disposal->estimated_value,
                        'marked_date' => $disposal->marked_date->format('Y-m-d'),
                        'action_url' => route('asset-disposal.show', $disposal->id),
                    ];
                });

            return [
                'disposal_candidates' => $disposalCandidates,
                'pending_disposal' => $pendingDisposal,
                'disposed_this_year' => $disposedThisYear,
                'estimated_disposal_value' => $estimatedDisposalValue,
                'vehicles_marked_for_disposal' => $vehiclesMarkedForDisposal->toArray(),
            ];
        } catch (\Exception $e) {
            Log::error('Dashboard asset disposal error: ' . $e->getMessage());
            return [
                'disposal_candidates' => 0,
                'pending_disposal' => 0,
                'disposed_this_year' => 0,
                'estimated_disposal_value' => 0,
                'vehicles_marked_for_disposal' => [],
            ];
        }
    }

    // Route optimization feature is disabled (RouteOptimizationResult model does not exist)
    private function getRouteOptimization(): array
    {
        return [
            'total_routes' => 0,
            'optimized_routes' => 0,
            'fuel_savings_percentage' => 0,
            'time_savings_percentage' => 0,
            'shared_trips_today' => 0,
            'optimization_suggestions' => [],
            'error' => 'Route optimization feature is not available.',
        ];
    }

    private function getTransportOfficerNotifications(User $user): Collection
    {
        try {
            return $user->notifications()
                ->whereIn('type', [
                    'App\\Notifications\\LicenseExpiry',
                    'App\\Notifications\\VehicleAssigned',
                    'App\\Notifications\\RequestApprovalNeeded',
                    'App\\Notifications\\ConflictDetected',
                ])
                ->unread()
                ->latest()
                ->limit(10)
                ->get();
        } catch (\Exception $e) {
            Log::error('Dashboard transport officer notifications error: ' . $e->getMessage());
            return collect();
        }
    }

    private function getFleetOverview(): array
    {
        // Use the active scope from the Assignment model
        $activeAssignments = Assignment::active();

        return [
            'total_vehicles' => Vehicle::count(),
            'available_vehicles' => Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
                ->whereDoesntHave('assignments', function($query) {
                    $query->active();
                })
                ->count(),
            'assigned_vehicles' => $activeAssignments->distinct('vehicle_id')->count('vehicle_id'),
            'maintenance_vehicles' => Vehicle::where('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)->count(),
            'total_drivers' => Driver::count(),
            'available_drivers' => Driver::where('employment_type', '!=', 'terminated')
                ->whereDoesntHave('assignments', function($query) {
                    $query->active();
                })
                ->count(),
        ];
    }

    private function getVehicleStatusBreakdown(): array
    {
        try {
            // Use the centralized VehicleMetricsService for consistent calculations
            $vehicleMetricsService = app(VehicleMetricsService::class);
            $metrics = $vehicleMetricsService->getVehicleStatusBreakdown();
            
            // Validate metrics consistency
            $isConsistent = $vehicleMetricsService->validateMetricsConsistency($metrics);
            
            if (!$isConsistent) {
                Log::warning('Vehicle status breakdown consistency validation failed in DashboardService', [
                    'metrics' => $metrics,
                    'source' => 'DashboardService::getVehicleStatusBreakdown'
                ]);
            }
            
            // Log successful calculation for debugging
            Log::info('Vehicle status breakdown calculated via VehicleMetricsService', [
                'total' => $metrics['total'],
                'breakdown' => [
                    'serviceable' => $metrics['serviceable'],
                    'unserviceable' => $metrics['unserviceable'],
                    'maintenance' => $metrics['maintenance'],
                    'marked_for_disposal' => $metrics['marked_for_disposal'],
                    'unknown' => $metrics['unknown']
                ],
                'cache_key' => $metrics['cache_key'] ?? 'unknown',
                'calculation_time_ms' => $metrics['calculation_time_ms'] ?? 0,
                'source' => 'DashboardService::getVehicleStatusBreakdown'
            ]);
            
            return $metrics;
            
        } catch (\Exception $e) {
            Log::error('Failed to get vehicle status breakdown from VehicleMetricsService', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'source' => 'DashboardService::getVehicleStatusBreakdown'
            ]);
            
            // Fallback to direct calculation if service fails
            return $this->getFallbackVehicleStatusBreakdown();
        }
    }

    /**
     * Fallback method for vehicle status breakdown when VehicleMetricsService fails
     */
    private function getFallbackVehicleStatusBreakdown(): array
    {
        try {
            Log::warning('Using fallback vehicle status breakdown calculation', [
                'source' => 'DashboardService::getFallbackVehicleStatusBreakdown'
            ]);
            
            // Get total vehicles first to ensure consistency
            $totalVehicles = Vehicle::count();
            
            // Get counts by condition
            $counts = Vehicle::select('asset_condition', DB::raw('count(*) as count'))
                ->groupBy('asset_condition')
                ->pluck('count', 'asset_condition')
                ->toArray();
                
            // Calculate unknown/uncategorized vehicles
            $knownCounts = array_sum([
                $counts[Vehicle::CONDITION_SERVICEABLE] ?? 0,
                $counts[Vehicle::CONDITION_UNSERVICEABLE] ?? 0,
                $counts[Vehicle::CONDITION_MARKED_FOR_DISPOSAL] ?? 0,
                $counts[Vehicle::CONDITION_UNKNOWN] ?? 0
            ]);
            
            // Ensure all expected keys exist with default 0 values
            // Map to frontend expected field names
            $result = [
                'serviceable' => $counts[Vehicle::CONDITION_SERVICEABLE] ?? 0,
                'maintenance' => $counts[Vehicle::CONDITION_UNSERVICEABLE] ?? 0, // Frontend expects 'maintenance'
                'unserviceable' => $counts[Vehicle::CONDITION_UNSERVICEABLE] ?? 0, // Keep original for compatibility
                'marked_for_disposal' => $counts[Vehicle::CONDITION_MARKED_FOR_DISPOSAL] ?? 0,
                'unknown' => $counts[Vehicle::CONDITION_UNKNOWN] ?? ($totalVehicles - $knownCounts),
                'total' => $totalVehicles,
                'filters_applied' => [],
                'last_updated' => now()->toISOString(),
                'cache_key' => 'fallback_dashboard',
                'calculation_time_ms' => 0,
                'fallback' => true
            ];
            
            // Log any discrepancies for debugging
            $calculatedTotal = array_sum([$result['serviceable'], $result['unserviceable'], $result['marked_for_disposal'], $result['unknown']]);
            if ($calculatedTotal !== $totalVehicles) {
                Log::warning('Fallback vehicle status breakdown discrepancy detected', [
                    'serviceable' => $result['serviceable'],
                    'unserviceable' => $result['unserviceable'],
                    'marked_for_disposal' => $result['marked_for_disposal'],
                    'unknown' => $result['unknown'],
                    'calculated_total' => $calculatedTotal,
                    'actual_total' => $totalVehicles,
                    'source' => 'DashboardService::getFallbackVehicleStatusBreakdown'
                ]);
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Fallback vehicle status breakdown calculation failed', [
                'error' => $e->getMessage(),
                'source' => 'DashboardService::getFallbackVehicleStatusBreakdown'
            ]);
            
            // Return empty metrics as last resort
            return [
                'total' => 0,
                'serviceable' => 0,
                'unserviceable' => 0,
                'maintenance' => 0,
                'marked_for_disposal' => 0,
                'unknown' => 0,
                'filters_applied' => [],
                'last_updated' => now()->toISOString(),
                'cache_key' => 'emergency_fallback',
                'calculation_time_ms' => 0,
                'error' => 'All calculation methods failed'
            ];
        }
    }

    private function getDriverStatusBreakdown(): array
    {
        $activeDrivers = Driver::where('employment_type', '!=', 'terminated')->count();
        $onAssignment = Assignment::where('status', 'active')->distinct('driver_id')->count();
        $licenseExpired = Driver::where('license_expiry', '<', now())->count();
        
        return [
            'active' => $activeDrivers,
            'on_assignment' => $onAssignment,
            'assigned' => $onAssignment, // Frontend expects 'assigned'
            'available' => $activeDrivers - $onAssignment,
            'license_expired' => $licenseExpired,
            'license_issues' => $licenseExpired, // Frontend expects 'license_issues'
        ];
    }

    private function getPendingApprovals(User $user): Collection
    {
        try {
            return Request::where('type', Request::TYPE_VEHICLE_REQUEST)
                ->where('status', 'pending')
                ->whereHas('approvals', fn($q) =>
                    $q->where('approver_id', $user->id)->where('status', 'pending')
                )
                ->with('user')
                ->latest()
                ->limit(10)
                ->get();
        } catch (\Exception $e) {
            Log::error('Dashboard pending approvals error: ' . $e->getMessage());
            return collect();
        }
    }

    private function getActiveAssignments(): array
    {
        try {
            return Assignment::where('status', 'active')
                ->with(['driver', 'vehicle'])
                ->latest()
                ->limit(10)
                ->get()
                ->map(function ($assignment) {
                    return [
                        'id' => $assignment->id,
                        'driver_name' => $assignment->driver->name ?? 'TBD',
                        'vehicle_registration' => $assignment->vehicle->registration_number ?? 'TBD',
                        'start_time' => $assignment->start_time?->format('H:i') ?? 'TBD',
                        'end_time' => $assignment->end_time?->format('H:i') ?? 'TBD',
                        'destination' => $assignment->destination ?? 'TBD',
                        'status' => $assignment->status ?? 'active',
                        'created_at' => $assignment->created_at?->format('Y-m-d H:i') ?? 'Unknown',
                    ];
                })
                ->toArray();
        } catch (\Exception $e) {
            Log::error('Dashboard active assignments error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get maintenance overview for dashboard
     */
    private function getMaintenanceOverview(): array
    {
        try {
            // Check if maintenances table has vehicle_id column
            $hasVehicleId = DB::getSchemaBuilder()->hasColumn('maintenances', 'vehicle_id');
            
            if (!$hasVehicleId) {
                return [
                    'maintenance_due' => 0,
                    'overdue' => 0,
                    'up_to_date' => Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count(),
                    'vehicles_requiring_maintenance' => [],
                ];
            }

            // Get maintenance due counts
            $maintenanceDue = \App\Models\MaintenanceSchedule::where('is_active', true)
                ->where(function ($query) {
                    $query->where('next_due_date', '<=', now()->addDays(7))
                          ->orWhere('next_due_mileage', '<=', function ($subQuery) {
                              $subQuery->select('current_mileage')
                                       ->from('vehicles')
                                       ->whereColumn('vehicles.id', 'maintenance_schedules.vehicle_id')
                                       ->limit(1);
                          });
                })
                ->count();

            $overdue = \App\Models\MaintenanceSchedule::where('is_active', true)
                ->where(function ($query) {
                    $query->where('next_due_date', '<', now())
                          ->orWhere('next_due_mileage', '<', function ($subQuery) {
                              $subQuery->select('current_mileage')
                                       ->from('vehicles')
                                       ->whereColumn('vehicles.id', 'maintenance_schedules.vehicle_id')
                                       ->limit(1);
                          });
                })
                ->count();

            $totalVehicles = Vehicle::count();
            $upToDate = $totalVehicles - $maintenanceDue - $overdue;

            // Get vehicles requiring immediate maintenance
            $vehiclesRequiringMaintenance = \App\Models\MaintenanceSchedule::with(['vehicle'])
                ->where('is_active', true)
                ->where(function ($query) {
                    $query->where('next_due_date', '<=', now()->addDays(3))
                          ->orWhere('next_due_mileage', '<=', function ($subQuery) {
                              $subQuery->select('current_mileage')
                                       ->from('vehicles')
                                       ->whereColumn('vehicles.id', 'maintenance_schedules.vehicle_id')
                                       ->limit(1);
                          });
                })
                ->orderBy('next_due_date')
                ->limit(5)
                ->get()
                ->map(function ($schedule) {
                    return [
                        'id' => $schedule->vehicle->id ?? null,
                        'registration_number' => $schedule->vehicle->registration_number ?? 'Unknown',
                        'make_model' => $schedule->vehicle->make_model ?? 'Unknown',
                        'maintenance_type' => $schedule->maintenance_type,
                        'due_date' => $schedule->next_due_date,
                        'due_mileage' => $schedule->next_due_mileage,
                        'priority' => $schedule->next_due_date && $schedule->next_due_date < now() ? 'overdue' : 'due_soon',
                    ];
                });

            return [
                'maintenance_due' => $maintenanceDue,
                'overdue' => $overdue,
                'up_to_date' => max(0, $upToDate),
                'vehicles_requiring_maintenance' => $vehiclesRequiringMaintenance->toArray(),
            ];

        } catch (\Exception $e) {
            Log::warning('Dashboard maintenance overview error: ' . $e->getMessage());
            return [
                'maintenance_due' => 0,
                'overdue' => 0,
                'up_to_date' => Vehicle::count(),
                'vehicles_requiring_maintenance' => [],
            ];
        }
    }

    private function getMaintenanceSchedule(): Collection
    {
        try {
            // Check if maintenances table has vehicle_id column
            $hasVehicleId = DB::getSchemaBuilder()->hasColumn('maintenances', 'vehicle_id');
            
            if ($hasVehicleId) {
                return DB::table('maintenances')
                    ->join('vehicles', 'maintenances.vehicle_id', '=', 'vehicles.id')
                    ->whereIn('maintenances.status', ['pending', 'in_progress'])
                    ->where('maintenances.scheduled_date', '>=', now())
                    ->where('maintenances.scheduled_date', '<=', now()->addDays(14))
                    ->select('maintenances.*', 'vehicles.make_model', 'vehicles.registration_number')
                    ->orderBy('scheduled_date')
                    ->limit(10)
                    ->get();
            } else {
                // Return basic maintenance data without vehicle join
                return DB::table('maintenances')
                    ->whereIn('status', ['pending', 'in_progress'])
                    ->where('scheduled_date', '>=', now())
                    ->where('scheduled_date', '<=', now()->addDays(14))
                    ->orderBy('scheduled_date')
                    ->limit(10)
                    ->get()
                    ->map(fn($maintenance) => [
                        'id' => $maintenance->id,
                        'scheduled_date' => $maintenance->scheduled_date,
                        'priority' => $maintenance->priority ?? 'medium',
                        'service_provider' => $maintenance->service_provider ?? 'TBD',
                        'vehicle' => 'Vehicle TBD',
                    ]);
            }
        } catch (\Exception $e) {
            Log::warning('Dashboard maintenance schedule error: ' . $e->getMessage());
            return collect();
        }
    }

    // License alerts method removed - clean slate for future implementation

    private function getPoolUtilization(): Collection
    {
        return Pool::withCount(['vehicles'])
            ->get()
            ->map(function ($pool) {
                $assignedCount = Assignment::where('status', 'active')
                    ->whereHas('vehicle', fn($q) => $q->where('pool_id', $pool->id))
                    ->count();

                return [
                    'id' => $pool->id,
                    'name' => $pool->name,
                    'total_vehicles' => $pool->vehicles_count,
                    'assigned_vehicles' => $assignedCount,
                    'utilization_rate' => $pool->vehicles_count > 0 ?
                        ($assignedCount / $pool->vehicles_count) * 100 : 0,
                ];
            });
    }

    // Driver Helper Methods
    private function getDriverPersonalInfo(Driver $driver): array
    {
        return [
            'name' => $driver->name,
            'personal_number' => $driver->personal_number,
            'license_class' => $driver->license_class,
            'license_expiry' => $driver->license_expiry,
            'department' => $driver->department,
            'employment_type' => $driver->employment_type,
            'has_defensive_driving' => $driver->has_defensive_driving,
            'has_first_aid' => $driver->has_first_aid,
        ];
    }

    private function getCurrentAssignment(Driver $driver): ?array
    {
        $assignment = Assignment::where('driver_id', $driver->id)
            ->where('status', 'active')
            ->with('vehicle')
            ->first();

        if (!$assignment) {
            return null;
        }

        return [
            'id' => $assignment->id,
            'vehicle' => [
                'make_model' => $assignment->vehicle->make_model,
                'registration_number' => $assignment->vehicle->registration_number,
                'current_location' => $assignment->vehicle->current_location,
            ],
            'start_date' => $assignment->start_date,
            'end_date' => $assignment->end_date,
            'purpose' => $assignment->purpose,
        ];
    }

    private function getUpcomingAssignments(Driver $driver): Collection
    {
        return Assignment::where('driver_id', $driver->id)
            ->where('status', 'scheduled')
            ->where('start_date', '>', now())
            ->with('vehicle')
            ->orderBy('start_date')
            ->limit(5)
            ->get();
    }

    // Employee Helper Methods
    private function getMyRequests(User $user): Collection
    {
        try {
            return Request::where('type', Request::TYPE_VEHICLE_REQUEST)
                ->where('user_id', $user->id)
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn($request) => [
                    'id' => $request->id,
                    'title' => $request->title,
                    'status' => $request->status,
                    'priority' => $request->priority,
                    'start_date' => $request->payload['start_date'] ?? null,
                    'destination' => $request->payload['destination'] ?? null,
                    'created_at' => $request->created_at,
                ]);
        } catch (\Exception $e) {
            Log::error('Dashboard my requests error: ' . $e->getMessage());
            return collect();
        }
    }

    private function getRequestHistory(User $user): array
    {
        try {
            $requests = Request::where('type', Request::TYPE_VEHICLE_REQUEST)
                ->where('user_id', $user->id)
                ->get();

            return [
                'total_requests' => $requests->count(),
                'approved_requests' => $requests->where('status', 'approved')->count(),
                'pending_requests' => $requests->where('status', 'pending')->count(),
                'rejected_requests' => $requests->where('status', 'rejected')->count(),
            ];
        } catch (\Exception $e) {
            Log::error('Dashboard request history error: ' . $e->getMessage());
            return [
                'total_requests' => 0,
                'approved_requests' => 0,
                'pending_requests' => 0,
                'rejected_requests' => 0,
            ];
        }
    }

    private function getAvailableVehiclesForEmployee(): int
    {
        return Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
            ->whereDoesntHave('assignments', fn($q) => $q->where('status', 'active'))
            ->count();
    }

    // Common Helper Methods
    private function getRecentRequests(): array
    {
        try {
            return Request::where('type', Request::TYPE_VEHICLE_REQUEST)
                ->with('user')
                ->latest()
                ->limit(10)
                ->get()
                ->map(function ($request) {
                    return [
                        'id' => $request->id,
                        'title' => $request->title ?? "Request #{$request->id}",
                        'user_name' => $request->user->name ?? 'Unknown User',
                        'status' => $request->status ?? 'pending',
                        'created_at' => $request->created_at?->format('Y-m-d H:i') ?? 'Unknown',
                        'destination' => $request->destination ?? 'Not specified',
                        'date' => $request->requested_date?->format('Y-m-d') ?? 'TBD',
                    ];
                })
                ->toArray();
        } catch (\Exception $e) {
            Log::error('Dashboard recent requests error: ' . $e->getMessage());
            return [];
        }
    }

    private function getActiveConflicts(): Collection
    {
        try {
            return Conflict::where('status', 'detected')
                ->latest()
                ->limit(5)
                ->get();
        } catch (\Exception $e) {
            Log::warning('Dashboard active conflicts error (table may not exist): ' . $e->getMessage());
            return collect();
        }
    }

    private function getLoginTrends(): array
    {
        // This would typically come from session logs
        return [
            'today' => 45,
            'yesterday' => 52,
            'this_week' => 312,
            'last_week' => 298,
        ];
    }

    private function getSystemPerformanceSummary(): array
    {
        return [
            'avg_request_processing_time' => '2.3 hours',
            'approval_rate' => '87%',
            'vehicle_utilization' => '73%',
            'driver_satisfaction' => '4.2/5',
        ];
    }

    private function getFinancialOverview(): array
    {
        return [
            'total_fleet_value' => Vehicle::sum('amount') ?? 0,
            'monthly_depreciation' => Vehicle::sum('annual_depreciation') / 12 ?? 0,
            'maintenance_costs_ytd' => 0, // Would come from maintenance records
            'fuel_costs_ytd' => 0, // Would come from fuel logs
        ];
    }

    private function getComplianceOverview(): array
    {
        try {
            return [
                'compliant_drivers' => DriverCompliance::where('status', 'compliant')->count(),
                'non_compliant_drivers' => DriverCompliance::where('status', '!=', 'compliant')->count(),
                'expired_licenses' => Driver::where('license_expiry', '<', now())->count(),
                'expiring_soon' => Driver::whereBetween('license_expiry', [now(), now()->addDays(30)])->count(),
            ];
        } catch (\Exception $e) {
            Log::warning('Dashboard compliance overview error (table may not exist): ' . $e->getMessage());
            return [
                'compliant_drivers' => 0,
                'non_compliant_drivers' => 0,
                'expired_licenses' => 0,
                'expiring_soon' => 0,
            ];
        }
    }

    private function getNotificationStats(): array
    {
        try {
            $logs = NotificationLog::where('created_at', '>=', now()->subDays(30))->get();

            return [
                'total_sent' => $logs->count(),
                'successful_deliveries' => $logs->whereIn('status', ['sent', 'delivered'])->count(),
                'failed_deliveries' => $logs->whereIn('status', ['failed', 'bounced'])->count(),
                'delivery_rate' => $logs->count() > 0 ?
                    ($logs->whereIn('status', ['sent', 'delivered'])->count() / $logs->count()) * 100 : 0,
            ];
        } catch (\Exception $e) {
            Log::warning('Dashboard notification stats error (table may not exist): ' . $e->getMessage());
            return [
                'total_sent' => 0,
                'successful_deliveries' => 0,
                'failed_deliveries' => 0,
                'delivery_rate' => 0,
            ];
        }
    }

    private function getSecurityEvents(): array
    {
        try {
            // Get recent security events from the last 7 days
            $recentEvents = DB::table('security_events')
                ->where('created_at', '>=', now()->subDays(7))
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            $failedLogins = DB::table('security_events')
                ->where('event_type', 'failed_login')
                ->where('created_at', '>=', now()->subDay())
                ->count();

            return [
                'recent_events' => $recentEvents,
                'failed_logins_today' => $failedLogins,
                'suspicious_activity_count' => DB::table('security_events')
                    ->where('severity', 'high')
                    ->where('created_at', '>=', now()->subDays(7))
                    ->count(),
            ];
        } catch (\Exception $e) {
            Log::warning('Dashboard security events error (table may not exist): ' . $e->getMessage());
            return [
                'recent_events' => collect(),
                'failed_logins_today' => 0,
                'suspicious_activity_count' => 0,
            ];
        }
    }

    private function getSystemPerformanceMetrics(): array
    {
        try {
            return [
                'avg_response_time' => $this->getAverageResponseTime(),
                'error_rate' => $this->getErrorRate(),
                'concurrent_users' => $this->getConcurrentUsers(),
                'memory_usage' => $this->getMemoryUsage(),
                'disk_usage' => $this->getDiskUsage(),
            ];
        } catch (\Exception $e) {
            Log::warning('Dashboard performance metrics error: ' . $e->getMessage());
            return [
                'avg_response_time' => '0ms',
                'error_rate' => '0%',
                'concurrent_users' => 0,
                'memory_usage' => '0%',
                'disk_usage' => '0%',
            ];
        }
    }

    private function getDatabaseStats(): array
    {
        try {
            return [
                'total_tables' => $this->getDatabaseTableCount(),
                'database_size' => $this->getDatabaseSize(),
                'active_connections' => $this->getActiveConnections(),
                'slow_queries' => $this->getSlowQueryCount(),
                'backup_status' => $this->getBackupStatus(),
            ];
        } catch (\Exception $e) {
            Log::warning('Dashboard database stats error: ' . $e->getMessage());
            return [
                'total_tables' => 0,
                'database_size' => '0 MB',
                'active_connections' => 0,
                'slow_queries' => 0,
                'backup_status' => 'Unknown',
            ];
        }
    }

    // Helper methods for system metrics
    private function getAverageResponseTime(): string
    {
        // This would typically come from application monitoring
        return '150ms';
    }

    private function getErrorRate(): string
    {
        // This would typically come from error logs
        return '0.1%';
    }

    private function getConcurrentUsers(): int
    {
        try {
            return DB::table('user_sessions')
                ->where('last_activity', '>=', now()->subMinutes(5))
                ->distinct('user_id')
                ->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function getMemoryUsage(): string
    {
        // This would typically come from system monitoring
        return '65%';
    }

    private function getDiskUsage(): string
    {
        // This would typically come from system monitoring
        return '45%';
    }

    private function getDatabaseTableCount(): int
    {
        try {
            if (DB::getDriverName() === 'pgsql') {
                return DB::select("SELECT COUNT(*) as count FROM information_schema.tables WHERE table_schema = 'public'")[0]->count;
            }
            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function getDatabaseSize(): string
    {
        try {
            if (DB::getDriverName() === 'pgsql') {
                $result = DB::select("SELECT pg_size_pretty(pg_database_size(current_database())) as size")[0]->size;
                return $result;
            }
            return '0 MB';
        } catch (\Exception $e) {
            return '0 MB';
        }
    }

    private function getActiveConnections(): int
    {
        try {
            if (DB::getDriverName() === 'pgsql') {
                return DB::select("SELECT COUNT(*) as count FROM pg_stat_activity WHERE state = 'active'")[0]->count;
            }
            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function getSlowQueryCount(): int
    {
        // This would typically come from database logs
        return 0;
    }

    private function getBackupStatus(): string
    {
        // This would typically come from backup monitoring
        return 'Last backup: ' . now()->subHours(6)->format('Y-m-d H:i');
    }



    /**
     * Update user dashboard preferences
     */
    public function updateUserPreferences(User $user, array $preferences): void
    {
        $user->update(['dashboard_preferences' => $preferences]);
    }

    /**
     * Export dashboard data
     */
    public function exportDashboard(User $user, array $dashboardData, string $format): mixed
    {
        // Implementation would depend on export library (e.g., Laravel Excel, DomPDF)
        return response()->json(['message' => 'Export functionality to be implemented']);
    }

    /**
     * Get real-time notifications
     */
    public function getRealtimeNotifications(User $user, ?string $since): array
    {
        $query = $user->notifications();

        if ($since) {
            $query->where('created_at', '>', $since);
        }

        return $query->latest()->limit(10)->get()->toArray();
    }

    // Operational Admin Helper Methods
    private function getDailyOperations(): array
    {
        $today = now()->startOfDay();
        $tomorrow = now()->addDay()->startOfDay();

        return [
            'scheduled_assignments' => Assignment::whereBetween('start_date', [$today, $tomorrow])->count(),
            'completed_assignments' => Assignment::where('status', 'completed')
                ->whereBetween('end_date', [$today, $tomorrow])->count(),
            'active_requests' => Request::where('type', Request::TYPE_VEHICLE_REQUEST)->whereIn('status', ['pending', 'approved'])->count(),
            'vehicles_in_use' => Assignment::where('status', 'active')->distinct('vehicle_id')->count(),
            'drivers_on_duty' => Assignment::where('status', 'active')->distinct('driver_id')->count(),
            'maintenance_scheduled' => DB::table('maintenances')
                ->where('status', 'scheduled')
                ->whereBetween('scheduled_date', [$today, $tomorrow])
                ->count(),
        ];
    }

    private function getAssignmentOverview(): array
    {
        return [
            'total_active' => Assignment::where('status', 'active')->count(),
            'scheduled_today' => Assignment::where('status', 'scheduled')
                ->whereDate('start_date', now())->count(),
            'overdue_returns' => Assignment::where('status', 'active')
                ->where('end_date', '<', now())->count(),
            'upcoming_this_week' => Assignment::where('status', 'scheduled')
                ->whereBetween('start_date', [now(), now()->addWeek()])->count(),
        ];
    }

    private function getVehicleAvailability(): array
    {
        $totalVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count();
        $assignedVehicles = Assignment::where('status', 'active')->distinct('vehicle_id')->count();
        $maintenanceVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)->count();

        return [
            'total_serviceable' => $totalVehicles,
            'available' => $totalVehicles - $assignedVehicles,
            'assigned' => $assignedVehicles,
            'in_maintenance' => $maintenanceVehicles,
            'availability_rate' => $totalVehicles > 0 ? (($totalVehicles - $assignedVehicles) / $totalVehicles) * 100 : 0,
        ];
    }

    private function getDriverAvailability(): array
    {
        $totalDrivers = Driver::where('employment_type', '!=', 'terminated')->count();
        $assignedDrivers = Assignment::where('status', 'active')->distinct('driver_id')->count();

        return [
            'total_active' => $totalDrivers,
            'available' => $totalDrivers - $assignedDrivers,
            'on_assignment' => $assignedDrivers,
            'on_leave' => Driver::where('employment_type', 'contract')->count(), // Using contract as proxy for on_leave
            'availability_rate' => $totalDrivers > 0 ? (($totalDrivers - $assignedDrivers) / $totalDrivers) * 100 : 0,
        ];
    }

    private function getTodaySchedule(): Collection
    {
        return Assignment::where('status', 'scheduled')
            ->whereDate('start_date', now())
            ->with(['driver', 'vehicle', 'request'])
            ->orderBy('start_date')
            ->get()
            ->map(fn($assignment) => [
                'id' => $assignment->id,
                'driver_name' => $assignment->driver->name,
                'vehicle' => $assignment->vehicle->make_model . ' (' . $assignment->vehicle->registration_number . ')',
                'start_time' => $assignment->start_date->format('H:i'),
                'end_time' => $assignment->end_date->format('H:i'),
                'destination' => $assignment->request->destination ?? 'N/A',
                'purpose' => $assignment->purpose,
                'status' => $assignment->status,
            ]);
    }

    private function getUrgentRequests(): Collection
    {
        try {
            return Request::where('type', Request::TYPE_VEHICLE_REQUEST)
                ->where('priority', 'urgent')
                ->where('status', 'pending')
                ->with('user')
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn($request) => [
                    'id' => $request->id,
                    'title' => $request->title,
                    'requester' => $request->user->name ?? 'Unknown',
                    'start_date' => $request->payload['start_date'] ?? null,
                    'destination' => $request->payload['destination'] ?? null,
                    'created_at' => $request->created_at,
                    'time_since_request' => $request->created_at->diffForHumans(),
                ]);
        } catch (\Exception $e) {
            Log::error('Dashboard urgent requests error: ' . $e->getMessage());
            return collect();
        }
    }

    private function getMaintenanceDue(): Collection
    {
        try {
            // Check if maintenances table has vehicle_id column
            $hasVehicleId = DB::getSchemaBuilder()->hasColumn('maintenances', 'vehicle_id');
            
            if ($hasVehicleId) {
                return DB::table('maintenances')
                    ->join('vehicles', 'maintenances.vehicle_id', '=', 'vehicles.id')
                    ->where('maintenances.status', 'scheduled')
                    ->where('maintenances.scheduled_date', '<=', now()->addDays(7))
                    ->select(
                        'maintenances.*',
                        'vehicles.make_model',
                        'vehicles.registration_number',
                        'vehicles.current_location'
                    )
                    ->orderBy('scheduled_date')
                    ->get()
                    ->map(fn($maintenance) => [
                        'id' => $maintenance->id,
                        'vehicle' => $maintenance->make_model . ' (' . $maintenance->registration_number . ')',
                        'type' => $maintenance->maintenance_type ?? 'General Maintenance',
                        'scheduled_date' => Carbon::parse($maintenance->scheduled_date)->format('Y-m-d H:i'),
                        'priority' => $maintenance->priority ?? 'medium',
                    ]);
            } else {
                // Return basic maintenance data without vehicle join
                return DB::table('maintenances')
                    ->where('status', 'scheduled')
                    ->where('scheduled_date', '<=', now()->addDays(7))
                    ->orderBy('scheduled_date')
                    ->get()
                    ->map(fn($maintenance) => [
                        'id' => $maintenance->id,
                        'vehicle' => 'Vehicle TBD',
                        'type' => 'General Maintenance',
                        'scheduled_date' => Carbon::parse($maintenance->scheduled_date)->format('Y-m-d H:i'),
                        'priority' => $maintenance->priority ?? 'medium',
                    ]);
            }
        } catch (\Exception $e) {
            Log::warning('Dashboard maintenance due error: ' . $e->getMessage());
            return collect();
        }
    }

    private function getFuelConsumption(): array
    {
        // This would typically come from fuel log records
        return [
            'total_this_month' => 0, // Would be calculated from fuel logs
            'average_per_vehicle' => 0,
            'cost_this_month' => 0,
            'efficiency_trend' => 'stable', // up, down, stable
            'top_consumers' => [], // Array of vehicles with highest consumption
        ];
    }



    private function getOperationalAlerts(): Collection
    {
        $alerts = collect();

        // Vehicle-related alerts
        try {
            $overdueMaintenance = DB::table('maintenances')
                ->where('status', 'scheduled')
                ->where('scheduled_date', '<', now())
                ->count();
        } catch (\Exception $e) {
            $overdueMaintenance = 0;
        }

        if ($overdueMaintenance > 0) {
            $alerts->push([
                'type' => 'maintenance',
                'severity' => 'high',
                'message' => "{$overdueMaintenance} vehicle(s) have overdue maintenance",
                'action_url' => '/maintenance/overdue',
            ]);
        }

        // Assignment-related alerts
        $overdueReturns = Assignment::where('status', 'active')
            ->where('end_date', '<', now()->subHours(2))
            ->count();

        if ($overdueReturns > 0) {
            $alerts->push([
                'type' => 'assignment',
                'severity' => 'medium',
                'message' => "{$overdueReturns} vehicle(s) are overdue for return",
                'action_url' => '/assignments/overdue',
            ]);
        }

        // License expiry alerts
        $expiringLicenses = Driver::whereBetween('license_expiry', [now(), now()->addDays(30)])->count();

        if ($expiringLicenses > 0) {
            $alerts->push([
                'type' => 'compliance',
                'severity' => 'medium',
                'message' => "{$expiringLicenses} driver license(s) expiring within 30 days",
                'action_url' => '/drivers/license-alerts',
            ]);
        }

        return $alerts;
    }

    // Driver Helper Methods
    private function getAssignedVehicleStatus(Driver $driver): ?array
    {
        $assignment = Assignment::where('driver_id', $driver->id)
            ->where('status', 'active')
            ->with('vehicle')
            ->first();

        if (!$assignment) {
            return null;
        }

        $vehicle = $assignment->vehicle;

        return [
            'vehicle_id' => $vehicle->id,
            'make_model' => $vehicle->make_model,
            'registration_number' => $vehicle->registration_number,
            'fuel_level' => $vehicle->fuel_level ?? 'Unknown',
            'mileage' => $vehicle->mileage,
            'condition' => $vehicle->asset_condition,
            'last_service' => $vehicle->last_service_date,
            'next_service_due' => $vehicle->next_service_due,
            'current_location' => $vehicle->current_location,
            'insurance_expiry' => $vehicle->insurance_expiry,
        ];
    }

    private function getDriverPerformanceSummary(Driver $driver): array
    {
        $completedAssignments = Assignment::where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->count();

        $performanceRecords = PerformanceRecord::where('driver_id', $driver->id)
            ->where('created_at', '>=', now()->subMonths(6))
            ->get();

        return [
            'total_assignments' => $completedAssignments,
            'assignments_this_month' => Assignment::where('driver_id', $driver->id)
                ->where('status', 'completed')
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
            'average_rating' => $performanceRecords->avg('overall_score') ?? 0,
            'on_time_percentage' => $performanceRecords->where('on_time', true)->count() / max($performanceRecords->count(), 1) * 100,
            'incidents_count' => $performanceRecords->where('incidents', '>', 0)->count(),
            'fuel_efficiency_score' => $performanceRecords->avg('fuel_efficiency_score') ?? 0,
            'safety_score' => $performanceRecords->avg('safety_score') ?? 0,
        ];
    }

    private function getDriverLicenseStatus(Driver $driver): array
    {
        $expiryDate = Carbon::parse($driver->license_expiry);
        $daysUntilExpiry = $expiryDate->diffInDays(now(), false);

        return [
            'license_class' => $driver->license_class,
            'expiry_date' => $expiryDate->format('Y-m-d'),
            'days_until_expiry' => $daysUntilExpiry,
            'status' => $daysUntilExpiry < 0 ? 'expired' : ($daysUntilExpiry <= 30 ? 'expiring_soon' : 'valid'),
            'renewal_required' => $daysUntilExpiry <= 30,
            'restrictions' => $driver->license_restrictions ?? 'None',
        ];
    }

    private function getDriverTrainingRecords(Driver $driver): Collection
    {
        // This would come from a training records table
        return collect([
            [
                'course' => 'Defensive Driving',
                'completed_date' => $driver->defensive_driving_date,
                'expiry_date' => $driver->defensive_driving_date ?
                    Carbon::parse($driver->defensive_driving_date)->addYears(3) : null,
                'status' => $driver->has_defensive_driving ? 'completed' : 'required',
            ],
            [
                'course' => 'First Aid',
                'completed_date' => $driver->first_aid_date,
                'expiry_date' => $driver->first_aid_date ?
                    Carbon::parse($driver->first_aid_date)->addYears(2) : null,
                'status' => $driver->has_first_aid ? 'completed' : 'required',
            ],
        ]);
    }

    private function getDriverComplianceStatus(Driver $driver): array
    {
        try {
            $compliance = DriverCompliance::where('driver_id', $driver->id)->first();

            return [
                'overall_status' => $compliance->status ?? 'unknown',
                'license_valid' => Carbon::parse($driver->license_expiry)->isFuture(),
                'medical_clearance' => $compliance->medical_clearance ?? false,
                'training_current' => $driver->has_defensive_driving && $driver->has_first_aid,
                'background_check' => $compliance->background_check ?? false,
                'last_updated' => $compliance->updated_at ?? null,
                'next_review_date' => $compliance->next_review_date ?? null,
            ];
        } catch (\Exception $e) {
            Log::warning('Dashboard driver compliance status error (table may not exist): ' . $e->getMessage());
            return [
                'overall_status' => 'unknown',
                'license_valid' => false,
                'medical_clearance' => false,
                'training_current' => false,
                'background_check' => false,
                'last_updated' => null,
                'next_review_date' => null,
            ];
        }
    }

    private function getRecentTrips(Driver $driver): Collection
    {
        return Assignment::where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->with(['vehicle', 'request'])
            ->latest('end_date')
            ->limit(10)
            ->get()
            ->map(fn($assignment) => [
                'id' => $assignment->id,
                'vehicle' => $assignment->vehicle->make_model . ' (' . $assignment->vehicle->registration_number . ')',
                'destination' => $assignment->request->destination ?? 'N/A',
                'start_date' => $assignment->start_date,
                'end_date' => $assignment->end_date,
                'duration' => $assignment->start_date->diffForHumans($assignment->end_date, true),
                'distance' => $assignment->distance_traveled ?? 0,
                'fuel_consumed' => $assignment->fuel_consumed ?? 0,
                'purpose' => $assignment->purpose,
            ]);
    }

    private function getDriverNotifications(User $user): Collection
    {
        return $user->notifications()
            ->whereIn('type', [
                'App\\Notifications\\AssignmentCreated',
                'App\\Notifications\\AssignmentUpdated',
                'App\\Notifications\\VehicleMaintenanceReminder',
                'App\\Notifications\\LicenseExpiryReminder',
            ])
            ->latest()
            ->limit(10)
            ->get();
    }

    // Employee Helper Methods
    private function getQuickActions(User $user): array
    {
        return [
            [
                'name' => 'New Vehicle Request',
                'description' => 'Submit a new vehicle request',
                'url' => '/requests/create',
                'icon' => 'plus-circle',
                'color' => 'blue',
            ],
            [
                'name' => 'Check Request Status',
                'description' => 'View status of your requests',
                'url' => '/requests',
                'icon' => 'search',
                'color' => 'green',
            ],
            [
                'name' => 'Emergency Request',
                'description' => 'Submit urgent vehicle request',
                'url' => '/requests/create?priority=urgent',
                'icon' => 'exclamation-triangle',
                'color' => 'red',
            ],
            [
                'name' => 'Request History',
                'description' => 'View your request history',
                'url' => '/requests/history',
                'icon' => 'history',
                'color' => 'gray',
            ],
        ];
    }

    private function getAnnouncements(): Collection
    {
        // This would come from an announcements table
        return collect([
            [
                'id' => 1,
                'title' => 'Fleet Maintenance Schedule Update',
                'content' => 'Please note that vehicle maintenance will be conducted every Sunday from 6 AM to 12 PM.',
                'type' => 'maintenance',
                'priority' => 'medium',
                'created_at' => now()->subDays(2),
                'expires_at' => now()->addDays(28),
            ],
            [
                'id' => 2,
                'title' => 'New Request Submission Guidelines',
                'content' => 'All vehicle requests must now include detailed destination and passenger information.',
                'type' => 'policy',
                'priority' => 'high',
                'created_at' => now()->subDays(5),
                'expires_at' => now()->addDays(25),
            ],
        ]);
    }

    private function getEmployeeNotifications(User $user): Collection
    {
        return $user->notifications()
            ->whereIn('type', [
                'App\\Notifications\\RequestStatusChanged',
                'App\\Notifications\\RequestApprovalNeeded',
                'App\\Notifications\\SystemAnnouncement',
            ])
            ->latest()
            ->limit(10)
            ->get();
    }

    private function getRequestGuidelines(): array
    {
        return [
            'advance_notice' => '24 hours minimum for standard requests',
            'emergency_criteria' => 'Medical emergencies, urgent official business only',
            'required_information' => [
                'Destination address',
                'Purpose of travel',
                'Number of passengers',
                'Preferred departure time',
                'Expected return time',
            ],
            'approval_process' => 'Requests require supervisor and transport officer approval',
            'cancellation_policy' => 'Cancel at least 2 hours before scheduled departure',
        ];
    }

    private function getContactInfo(): array
    {
        return [
            'transport_office' => [
                'name' => 'Transport Office',
                'phone' => '+1-555-0123',
                'email' => 'transport@company.com',
                'hours' => 'Monday-Friday, 8:00 AM - 5:00 PM',
            ],
            'emergency_contact' => [
                'name' => 'Emergency Dispatch',
                'phone' => '+1-555-0911',
                'email' => 'emergency@company.com',
                'hours' => '24/7',
            ],
            'maintenance_office' => [
                'name' => 'Vehicle Maintenance',
                'phone' => '+1-555-0456',
                'email' => 'maintenance@company.com',
                'hours' => 'Monday-Saturday, 7:00 AM - 4:00 PM',
            ],
        ];
    }

    private function getPerformanceAlerts(): Collection
    {
        $alerts = collect();

        // Find drivers with average overall_score below a threshold (e.g., 3.0 out of 5)
        $driversWithAvg = Driver::withAvg('performanceReviews', 'overall_score')->get();
        $lowRatingDrivers = $driversWithAvg
            ->filter(function ($driver) {
                return $driver->performance_reviews_avg_overall_score !== null
                    && $driver->performance_reviews_avg_overall_score < 3.0;
            })
            ->take(5);

        foreach ($lowRatingDrivers as $driver) {
            $alerts->push([
                'type' => 'driver_performance',
                'severity' => 'medium',
                'message' => "Driver {$driver->name} has a low average performance rating.",
                'action_url' => route('performance.driver-profile', $driver->id),
                'driver_id' => $driver->id,
            ]);
        }

        // Find drivers with high incident counts in the last 30 days (e.g., more than 2 incidents)
        $highIncidentDrivers = Driver::whereHas('performanceRecords', function ($query) {
            $query->where('category', 'incident')
                ->where('created_at', '>=', now()->subDays(30))
                ->select(DB::raw('COUNT(id) as incident_count'))
                ->groupBy('driver_id')
                ->havingRaw('COUNT(id) > ?', [2]);
        })
        ->limit(5)
        ->get();

        foreach ($highIncidentDrivers as $driver) {
            $alerts->push([
                'type' => 'driver_incidents',
                'severity' => 'high',
                'message' => "Driver {$driver->name} has reported multiple incidents recently.",
                'action_url' => route('performance.driver-profile', $driver->id),
                'driver_id' => $driver->id,
            ]);
        }

        return $alerts;
    }

    /**
     * Get audit metrics for dashboard overview
     */
    private function getAuditMetrics(): array
    {
        try {
            $last24Hours = now()->subDay();

            // Get successful logins from user_sessions
            $successfulLogins = DB::table('user_sessions')
                ->where('action', 'login')
                ->where('created_at', '>=', $last24Hours)
                ->count();

            // Get failed logins from audit_logs
            $failedLogins = DB::table('audit_logs')
                ->where('action', 'login')
                ->where('success', false)
                ->where('created_at', '>=', $last24Hours)
                ->count();

            // Get active sessions (sessions with recent activity)
            $activeSessions = DB::table('user_sessions')
                ->where('action', '!=', 'logout')
                ->where('last_activity', '>=', now()->subMinutes(30))
                ->distinct('user_id')
                ->count();

            // Get unique IPs from last 24 hours
            $uniqueIPs = DB::table('user_sessions')
                ->where('created_at', '>=', $last24Hours)
                ->distinct('ip_address')
                ->count();

            return [
                'successful_logins' => $successfulLogins,
                'failed_logins' => $failedLogins,
                'active_sessions' => $activeSessions,
                'unique_ips' => $uniqueIPs,
            ];
        } catch (\Exception $e) {
            Log::warning('Dashboard audit metrics error: ' . $e->getMessage());
            return [
                'successful_logins' => 0,
                'failed_logins' => 0,
                'active_sessions' => 0,
                'unique_ips' => 0,
            ];
        }
    }

    /**
     * Get transport system metrics (admin-style overview for transport operations)
     */
    private function getTransportSystemMetrics(): array
    {
        try {
            return [
                'total_vehicles' => Vehicle::count(),
                'active_vehicles' => Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count(),
                'maintenance_vehicles' => Vehicle::where('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)->count(),
                'total_drivers' => Driver::count(),
                'active_drivers' => Driver::where('is_active', true)->count(),
                'assignments_today' => Assignment::whereDate('created_at', today())->count(),
                'assignments_week' => Assignment::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
                'pending_requests' => Request::where('status', 'pending')->count(),
                'completed_assignments_today' => Assignment::where('status', 'completed')->whereDate('updated_at', today())->count(),
            ];
        } catch (\Exception $e) {
            Log::error('Transport system metrics error: ' . $e->getMessage());
            return [
                'total_vehicles' => 0,
                'active_vehicles' => 0,
                'maintenance_vehicles' => 0,
                'total_drivers' => 0,
                'active_drivers' => 0,
                'assignments_today' => 0,
                'assignments_week' => 0,
                'pending_requests' => 0,
                'completed_assignments_today' => 0,
            ];
        }
    }

    /**
     * Get transport system health (admin-style health monitoring for fleet operations)
     */
    private function getTransportSystemHealth(): array
    {
        try {
            $totalVehicles = Vehicle::count();
            $serviceableVehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count();
            $fleetHealth = $totalVehicles > 0 ? ($serviceableVehicles / $totalVehicles) * 100 : 0;
            
            $totalDrivers = Driver::count();
            $activeDrivers = Driver::where('is_active', true)->count();
            $driverAvailability = $totalDrivers > 0 ? ($activeDrivers / $totalDrivers) * 100 : 0;
            
            return [
                'fleet_health_percentage' => round($fleetHealth, 1),
                'driver_availability_percentage' => round($driverAvailability, 1),
                'maintenance_backlog' => Maintenance::where('status', 'pending')->count(),
                'overdue_assignments' => Assignment::where('status', 'active')
                    ->where('end_date', '<', now())
                    ->count(),
                'compliance_issues' => $this->getComplianceIssuesCount(),
            ];
        } catch (\Exception $e) {
            Log::error('Transport system health error: ' . $e->getMessage());
            return [
                'fleet_health_percentage' => 0,
                'driver_availability_percentage' => 0,
                'maintenance_backlog' => 0,
                'overdue_assignments' => 0,
                'compliance_issues' => 0,
            ];
        }
    }

    /**
     * Get transport recent activity (admin-style activity monitoring for fleet operations)
     */
    private function getTransportRecentActivity(): array
    {
        try {
            return [
                'recent_assignments' => Assignment::with(['vehicle', 'driver'])
                    ->orderBy('created_at', 'desc')
                    ->limit(10)
                    ->get()
                    ->map(function ($assignment) {
                        return [
                            'id' => $assignment->id,
                            'type' => 'assignment',
                            'description' => "Assignment created: " . ($assignment->vehicle->registration_number ?? 'N/A') . " to " . ($assignment->driver->name ?? 'N/A'),
                            'created_at' => $assignment->created_at,
                            'status' => $assignment->status,
                        ];
                    }),
                'recent_maintenance' => Maintenance::with('vehicle')
                    ->orderBy('created_at', 'desc')
                    ->limit(10)
                    ->get()
                    ->map(function ($maintenance) {
                        return [
                            'id' => $maintenance->id,
                            'type' => 'maintenance',
                            'description' => "Maintenance scheduled: " . ($maintenance->vehicle->registration_number ?? 'N/A'),
                            'created_at' => $maintenance->created_at,
                            'status' => $maintenance->status,
                        ];
                    }),
            ];
        } catch (\Exception $e) {
            Log::error('Transport recent activity error: ' . $e->getMessage());
            return [
                'recent_assignments' => [],
                'recent_maintenance' => [],
            ];
        }
    }

    /**
     * Get transport security alerts (admin-style security monitoring for fleet operations)
     */
    private function getTransportSecurityAlerts(): array
    {
        try {
            return [
                'expired_licenses' => Driver::whereNotNull('license_expiry_date')
                    ->where('license_expiry_date', '<', now())
                    ->count(),
                'expiring_licenses_soon' => Driver::whereNotNull('license_expiry_date')
                    ->whereBetween('license_expiry_date', [now(), now()->addDays(30)])
                    ->count(),
                'overdue_maintenance' => Maintenance::where('status', 'pending')
                    ->where('scheduled_date', '<', now())
                    ->count(),
                'compliance_violations' => $this->getComplianceViolationsCount(),
                'fuel_card_issues' => $this->getFuelCardIssuesCount(),
            ];
        } catch (\Exception $e) {
            Log::error('Transport security alerts error: ' . $e->getMessage());
            return [
                'expired_licenses' => 0,
                'expiring_licenses_soon' => 0,
                'overdue_maintenance' => 0,
                'compliance_violations' => 0,
                'fuel_card_issues' => 0,
            ];
        }
    }

    /**
     * Get transport configuration status (admin-style configuration monitoring)
     */
    private function getTransportConfigurationStatus(): array
    {
        try {
            return [
                'fleet_size' => Vehicle::count(),
                'driver_pool_size' => Driver::where('is_active', true)->count(),
                'active_pools' => Pool::where('is_active', true)->count(),
                'maintenance_providers' => \App\Models\ServiceProvider::where('is_active', true)->count(),
                'fuel_card_providers' => \App\Models\FuelCard::distinct('provider')->count('provider'),
            ];
        } catch (\Exception $e) {
            Log::error('Transport configuration status error: ' . $e->getMessage());
            return [
                'fleet_size' => 0,
                'driver_pool_size' => 0,
                'active_pools' => 0,
                'maintenance_providers' => 0,
                'fuel_card_providers' => 0,
            ];
        }
    }

    /**
     * Get compliance issues count
     */
    private function getComplianceIssuesCount(): int
    {
        try {
            $complianceService = app(ComplianceMonitoringService::class);
            $violations = $complianceService->checkAllCompliance();
            
            return collect($violations)->flatten(1)->count();
        } catch (\Exception $e) {
            Log::error('Compliance issues count error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get compliance violations count
     */
    private function getComplianceViolationsCount(): int
    {
        try {
            $complianceService = app(ComplianceMonitoringService::class);
            $violations = $complianceService->checkAllCompliance();
            
            return collect($violations)->flatten(1)->where('severity', 'critical')->count();
        } catch (\Exception $e) {
            Log::error('Compliance violations count error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get fuel card issues count
     */
    private function getFuelCardIssuesCount(): int
    {
        try {
            return \App\Models\FuelCard::whereIn('status', ['suspended', 'lost', 'stolen', 'expired'])->count();
        } catch (\Exception $e) {
            Log::error('Fuel card issues count error: ' . $e->getMessage());
            return 0;
        }
    }
}
