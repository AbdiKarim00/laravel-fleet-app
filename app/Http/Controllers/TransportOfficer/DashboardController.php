<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService
    ) {}

    /**
     * Display the transport officer dashboard using admin-compatible layout structure
     */
    public function index(Request $request): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user()->load('role');

        // Ensure user is transport officer
        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            // Get dashboard data with error handling (following admin dashboard patterns)
            $dashboardData = $this->dashboardService->getDashboardData($user);

            // Add real-time data refresh capability (same as admin dashboard)
            $refreshInterval = $this->getRefreshInterval('transport_officer');

            // Transport officer specific preferences (admin-compatible format)
            $preferences = $this->getUserDashboardPreferences($user);

            // Transport officer contextual help (admin-compatible format)
            $helpContent = $this->getContextualHelp('transport_officer');

            // Add admin dashboard features support
            $canCustomize = $this->canCustomizeDashboard($user);
            $availableWidgets = $this->getAvailableWidgets('transport_officer');

            return Inertia::render('TransportOfficer/Dashboard', [
                'dashboardData' => $dashboardData,
                'refreshInterval' => $refreshInterval,
                'preferences' => $preferences,
                'helpContent' => $helpContent,
                'canCustomize' => $canCustomize,
                'availableWidgets' => $availableWidgets,
                'user' => $user,
            ]);

        } catch (\Exception $e) {
            // Error handling following admin dashboard patterns
            \Illuminate\Support\Facades\Log::error('Transport Dashboard Error: ' . $e->getMessage());

            // Return dashboard with fallback data structure (admin-compatible)
            $fallbackData = [
                'role' => 'transport_officer',
                'fleet_overview' => [
                    'total_vehicles' => 0,
                    'available_vehicles' => 0,
                    'in_use_vehicles' => 0,
                    'maintenance_vehicles' => 0,
                ],
                'vehicle_status' => [
                    'serviceable' => 0,
                    'maintenance' => 0,
                    'unserviceable' => 0,
                ],
                'driver_status' => [
                    'available' => 0,
                    'assigned' => 0,
                    'license_issues' => 0,
                ],
                'active_assignments' => [],
                'pending_approvals' => [],
                'recent_requests' => [],
            ];

            $refreshInterval = $this->getRefreshInterval('transport_officer');
            $preferences = $this->getUserDashboardPreferences($user);
            $helpContent = $this->getContextualHelp('transport_officer');
            $canCustomize = $this->canCustomizeDashboard($user);
            $availableWidgets = $this->getAvailableWidgets('transport_officer');

            return Inertia::render('TransportOfficer/Dashboard', [
                'dashboardData' => $fallbackData,
                'refreshInterval' => $refreshInterval,
                'preferences' => $preferences,
                'helpContent' => $helpContent,
                'canCustomize' => $canCustomize,
                'availableWidgets' => $availableWidgets,
                'user' => $user,
                'error' => 'Failed to load dashboard data: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Get dashboard widget data for AJAX updates (following admin dashboard patterns)
     */
    public function getWidgetData(Request $request, string $widget)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Ensure user is transport officer
        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Validate widget access based on transport officer role
        if (!$this->canAccessWidget($user, $widget)) {
            abort(403, 'Access denied to this widget');
        }

        try {
            $data = $this->dashboardService->getWidgetData($user, $widget);

            return response()->json([
                'widget' => $widget,
                'data' => $data,
                'lastUpdated' => now()->toISOString(),
                'success' => true,
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Transport Widget Error ({$widget}): " . $e->getMessage());

            return response()->json([
                'widget' => $widget,
                'data' => [],
                'lastUpdated' => now()->toISOString(),
                'success' => false,
                'error' => 'Failed to load widget data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get refresh interval based on user role (following admin dashboard patterns)
     */
    private function getRefreshInterval(string $role): int
    {
        return match($role) {
            'system_admin' => 60, // 1 minute for system admins
            'transport_officer' => 120, // 2 minutes for transport officers
            'operational_admin' => 90, // 1.5 minutes for operational admins
            'driver' => 300, // 5 minutes for drivers
            'employee' => 300, // 5 minutes for employees
            default => 300,
        };
    }

    /**
     * Get user dashboard preferences (admin-compatible format)
     */
    private function getUserDashboardPreferences($user): array
    {
        $preferences = $user->dashboard_preferences ?? [];

        // Default preferences for transport officer (following admin dashboard patterns)
        $defaults = [
            'layout' => 'columns',
            'widgets' => ['fleet_overview', 'pending_approvals', 'vehicle_status', 'driver_status'],
            'theme' => 'light',
            'auto_refresh' => true,
            'refresh_interval' => 120, // 2 minutes
            'notifications' => [
                'email' => true,
                'browser' => true,
                'mobile' => false,
            ],
        ];

        return array_merge($defaults, $preferences);
    }

    /**
     * Get contextual help content based on role (admin-compatible format)
     */
    private function getContextualHelp(string $role): array
    {
        return match($role) {
            'transport_officer' => [
                'title' => 'Transport Operations Dashboard',
                'description' => 'Manage fleet operations, approvals, and driver assignments.',
                'quick_tips' => [
                    'Process pending approvals to maintain workflow efficiency',
                    'Monitor vehicle utilization to optimize fleet usage',
                    'Check license alerts to ensure compliance',
                    'Review driver performance regularly',
                ],
            ],
            'system_admin' => [
                'title' => 'System Administration Dashboard',
                'description' => 'Monitor system health, security, performance, and technical infrastructure.',
                'quick_tips' => [
                    'Monitor system alerts and security events regularly',
                    'Check database performance and connection health',
                    'Review user activity patterns for security analysis',
                    'Ensure system backups and maintenance are current',
                ],
            ],
            default => [
                'title' => 'Dashboard',
                'description' => 'Welcome to the fleet management system.',
                'quick_tips' => ['Contact your administrator for role assignment'],
            ],
        };
    }

    /**
     * Check if user can customize dashboard (admin-compatible)
     */
    private function canCustomizeDashboard($user): bool
    {
        $roleName = $this->getRoleName($user) ?? 'employee';
        return in_array($roleName, [
            'system_admin',
            'transport_officer',
            'operational_admin'
        ]);
    }

    /**
     * Get available widgets based on role (admin-compatible format)
     */
    private function getAvailableWidgets(string $role): array
    {
        $allWidgets = [
            'system_overview' => ['roles' => ['system_admin'], 'name' => 'System Overview'],
            'fleet_metrics' => ['roles' => ['system_admin', 'transport_officer'], 'name' => 'Fleet Metrics'],
            'user_activity' => ['roles' => ['system_admin'], 'name' => 'User Activity'],
            'system_health' => ['roles' => ['system_admin'], 'name' => 'System Health'],
            'fleet_overview' => ['roles' => ['transport_officer', 'operational_admin'], 'name' => 'Fleet Overview'],
            'vehicle_status' => ['roles' => ['transport_officer', 'operational_admin'], 'name' => 'Vehicle Status'],
            'driver_status' => ['roles' => ['transport_officer', 'operational_admin'], 'name' => 'Driver Status'],
            'pending_approvals' => ['roles' => ['transport_officer'], 'name' => 'Pending Approvals'],
            'active_assignments' => ['roles' => ['transport_officer'], 'name' => 'Active Assignments'],
            'maintenance_schedule' => ['roles' => ['transport_officer'], 'name' => 'Maintenance Schedule'],
            'compliance_alerts' => ['roles' => ['transport_officer'], 'name' => 'Compliance Alerts'],
            'fuel_card_management' => ['roles' => ['transport_officer'], 'name' => 'Fuel Card Management'],
            'budget_tracking' => ['roles' => ['transport_officer'], 'name' => 'Budget Tracking'],
            'pool_utilization' => ['roles' => ['transport_officer'], 'name' => 'Pool Utilization'],
            'daily_operations' => ['roles' => ['operational_admin'], 'name' => 'Daily Operations'],
            'today_schedule' => ['roles' => ['operational_admin'], 'name' => 'Today\'s Schedule'],
            'current_assignment' => ['roles' => ['driver'], 'name' => 'Current Assignment'],
            'upcoming_assignments' => ['roles' => ['driver'], 'name' => 'Upcoming Assignments'],
            'my_requests' => ['roles' => ['employee'], 'name' => 'My Requests'],
            'quick_actions' => ['roles' => ['employee'], 'name' => 'Quick Actions'],
        ];

        return collect($allWidgets)
            ->filter(fn($widget) => in_array($role, $widget['roles']))
            ->map(fn($widget, $key) => ['id' => $key, 'name' => $widget['name']])
            ->values()
            ->toArray();
    }

    /**
     * Safely get the user's role name (admin-compatible method)
     */
    private function getRoleName($user): ?string
    {
        if (!$user) {
            return null;
        }
        
        // First try the role_id relationship (preferred method)
        if ($user->role_id && $user->role) {
            return $user->role->name ?? null;
        }
        
        // Fallback to string role column
        if (is_string($user->role)) {
            return $user->role;
        }
        
        // If role is a related model with a name property (loaded relationship)
        if (is_object($user->role) && isset($user->role->name)) {
            return $user->role->name;
        }
        
        return 'employee'; // Default fallback
    }

    /**
     * Check if user can access specific widget (following admin dashboard patterns)
     */
    private function canAccessWidget($user, string $widget): bool
    {
        $transportWidgets = [
            'fleet_overview',
            'vehicle_status',
            'driver_status',
            'pending_approvals',
            'active_assignments',
            'maintenance_schedule',
            'compliance_alerts',
            'fuel_card_management',
            'budget_tracking',
            'pool_utilization',
        ];

        return in_array($widget, $transportWidgets);
    }

    /**
     * Get fleet utilization chart data (admin-compatible endpoint)
     */
    public function getFleetUtilizationChart(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $days = $request->input('days', 7);
            $data = $this->dashboardService->getFleetUtilizationTrend($days);

            return response()->json([
                'success' => true,
                'data' => $data,
                'lastUpdated' => now()->toISOString(),
                'meta' => [
                    'period' => "{$days} days",
                    'data_points' => count($data),
                ],
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Fleet Utilization Chart Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'data' => [],
                'error' => 'Failed to load fleet utilization data',
                'lastUpdated' => now()->toISOString(),
            ], 500);
        }
    }

    /**
     * Get vehicle utilization chart data (admin-compatible endpoint)
     */
    public function getVehicleUtilizationChart(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $days = $request->input('days', 7);
            $data = $this->dashboardService->getVehicleUtilizationTrend($days);

            return response()->json([
                'success' => true,
                'data' => $data,
                'lastUpdated' => now()->toISOString(),
                'meta' => [
                    'period' => "{$days} days",
                    'data_points' => count($data),
                ],
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Vehicle Utilization Chart Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'data' => [],
                'error' => 'Failed to load vehicle utilization data',
                'lastUpdated' => now()->toISOString(),
            ], 500);
        }
    }

    /**
     * Get maintenance trends chart data (admin-compatible endpoint)
     */
    public function getMaintenanceTrendsChart(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $days = $request->input('days', 7);
            $data = $this->dashboardService->getMaintenanceTrends($days);

            return response()->json([
                'success' => true,
                'data' => $data,
                'lastUpdated' => now()->toISOString(),
                'meta' => [
                    'period' => "{$days} days",
                    'data_points' => count($data),
                ],
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Maintenance Trends Chart Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'data' => [],
                'error' => 'Failed to load maintenance trends data',
                'lastUpdated' => now()->toISOString(),
            ], 500);
        }
    }

    /**
     * Get assignment trends chart data (admin-compatible endpoint)
     */
    public function getAssignmentTrendsChart(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $days = $request->input('days', 7);
            
            // Generate assignment trends data
            $data = [];
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = now()->subDays($i)->startOfDay();
                $count = \App\Models\Assignment::whereDate('created_at', $date)->count();
                $data[] = ['value' => $count, 'date' => $date->format('Y-m-d')];
            }

            return response()->json([
                'success' => true,
                'data' => $data,
                'lastUpdated' => now()->toISOString(),
                'meta' => [
                    'period' => "{$days} days",
                    'data_points' => count($data),
                ],
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Assignment Trends Chart Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'data' => [],
                'error' => 'Failed to load assignment trends data',
                'lastUpdated' => now()->toISOString(),
            ], 500);
        }
    }

    /**
     * Get dashboard summary statistics (admin-compatible endpoint)
     */
    public function getSummaryStats(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $period = $request->input('period', 'today'); // today, week, month

            $stats = match($period) {
                'today' => $this->getTodayStats(),
                'week' => $this->getWeekStats(),
                'month' => $this->getMonthStats(),
                default => $this->getTodayStats(),
            };

            return response()->json([
                'success' => true,
                'data' => $stats,
                'period' => $period,
                'lastUpdated' => now()->toISOString(),
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Transport Dashboard Summary Stats Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'data' => [],
                'error' => 'Failed to load summary statistics',
                'lastUpdated' => now()->toISOString(),
            ], 500);
        }
    }

    /**
     * Get today's statistics
     */
    private function getTodayStats(): array
    {
        $today = now()->startOfDay();
        
        return [
            'requests_submitted' => \App\Models\Request::where('type', 'vehicle_request')
                ->whereDate('created_at', $today)
                ->count(),
            'requests_approved' => \App\Models\Request::where('type', 'vehicle_request')
                ->where('status', 'approved')
                ->whereDate('updated_at', $today)
                ->count(),
            'assignments_created' => \App\Models\Assignment::whereDate('created_at', $today)->count(),
            'assignments_completed' => \App\Models\Assignment::where('status', 'completed')
                ->whereDate('updated_at', $today)
                ->count(),
            'vehicles_in_maintenance' => \App\Models\Vehicle::where('asset_condition', 'unserviceable')
                ->whereDate('updated_at', $today)
                ->count(),
        ];
    }

    /**
     * Get week's statistics
     */
    private function getWeekStats(): array
    {
        $weekStart = now()->startOfWeek();
        
        return [
            'requests_submitted' => \App\Models\Request::where('type', 'vehicle_request')
                ->where('created_at', '>=', $weekStart)
                ->count(),
            'requests_approved' => \App\Models\Request::where('type', 'vehicle_request')
                ->where('status', 'approved')
                ->where('updated_at', '>=', $weekStart)
                ->count(),
            'assignments_created' => \App\Models\Assignment::where('created_at', '>=', $weekStart)->count(),
            'assignments_completed' => \App\Models\Assignment::where('status', 'completed')
                ->where('updated_at', '>=', $weekStart)
                ->count(),
            'vehicles_in_maintenance' => \App\Models\Vehicle::where('asset_condition', 'unserviceable')
                ->where('updated_at', '>=', $weekStart)
                ->count(),
        ];
    }

    /**
     * Get month's statistics
     */
    private function getMonthStats(): array
    {
        $monthStart = now()->startOfMonth();
        
        return [
            'requests_submitted' => \App\Models\Request::where('type', 'vehicle_request')
                ->where('created_at', '>=', $monthStart)
                ->count(),
            'requests_approved' => \App\Models\Request::where('type', 'vehicle_request')
                ->where('status', 'approved')
                ->where('updated_at', '>=', $monthStart)
                ->count(),
            'assignments_created' => \App\Models\Assignment::where('created_at', '>=', $monthStart)->count(),
            'assignments_completed' => \App\Models\Assignment::where('status', 'completed')
                ->where('updated_at', '>=', $monthStart)
                ->count(),
            'vehicles_in_maintenance' => \App\Models\Vehicle::where('asset_condition', 'unserviceable')
                ->where('updated_at', '>=', $monthStart)
                ->count(),
        ];
    }

    /**
     * Update dashboard preferences (admin-compatible format)
     */
    public function updatePreferences(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $validated = $request->validate([
                'layout' => 'required|string|in:columns,grid,mixed,simple',
                'widgets' => 'required|array',
                'widgets.*' => 'string|in:fleet_overview,pending_approvals,vehicle_status,driver_status,active_assignments,maintenance_schedule,compliance_alerts,fuel_card_management,budget_tracking,pool_utilization',
                'refresh_interval' => 'required|integer|min:30|max:300',
                'theme' => 'required|string|in:light,dark,auto',
                'auto_refresh' => 'required|boolean',
                'notifications' => 'sometimes|array',
                'notifications.email' => 'sometimes|boolean',
                'notifications.browser' => 'sometimes|boolean',
                'notifications.mobile' => 'sometimes|boolean',
            ]);

            // Update user preferences (admin-compatible format)
            $user->dashboard_preferences = array_merge($user->dashboard_preferences ?? [], $validated);
            $user->save();

            // Invalidate dashboard cache
            $this->dashboardService->invalidateDashboardCache($user);

            return response()->json([
                'success' => true,
                'message' => 'Dashboard preferences updated successfully',
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid preferences data',
                'errors' => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Transport Dashboard Preferences Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to update preferences: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Export dashboard data (admin-compatible feature)
     */
    public function export(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $format = $request->input('format', 'pdf');
            $dashboardData = $this->dashboardService->getDashboardData($user);

            // Use the same export service as admin dashboard
            return $this->dashboardService->exportDashboard($user, $dashboardData, $format);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Transport Dashboard Export Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to export dashboard data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Search functionality (admin-compatible feature)
     */
    public function search(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $query = $request->input('query', '');
            $type = $request->input('type', 'all'); // vehicles, drivers, requests, assignments

            if (empty($query)) {
                return response()->json([
                    'success' => true,
                    'results' => [],
                    'message' => 'Please enter a search query',
                ]);
            }

            $results = [];

            // Search vehicles
            if ($type === 'all' || $type === 'vehicles') {
                $vehicles = \App\Models\Vehicle::where('registration_number', 'ILIKE', "%{$query}%")
                    ->orWhere('make', 'ILIKE', "%{$query}%")
                    ->orWhere('model', 'ILIKE', "%{$query}%")
                    ->limit(5)
                    ->get()
                    ->map(fn($vehicle) => [
                        'type' => 'vehicle',
                        'id' => $vehicle->id,
                        'title' => $vehicle->registration_number,
                        'subtitle' => "{$vehicle->make} {$vehicle->model}",
                        'url' => "/transport/vehicles/{$vehicle->id}",
                        'icon' => 'Car',
                    ]);
                $results = array_merge($results, $vehicles->toArray());
            }

            // Search drivers
            if ($type === 'all' || $type === 'drivers') {
                $drivers = \App\Models\Driver::where('name', 'ILIKE', "%{$query}%")
                    ->orWhere('license_number', 'ILIKE', "%{$query}%")
                    ->limit(5)
                    ->get()
                    ->map(fn($driver) => [
                        'type' => 'driver',
                        'id' => $driver->id,
                        'title' => $driver->name,
                        'subtitle' => "License: {$driver->license_number}",
                        'url' => "/transport/drivers/{$driver->id}",
                        'icon' => 'User',
                    ]);
                $results = array_merge($results, $drivers->toArray());
            }

            // Search requests
            if ($type === 'all' || $type === 'requests') {
                $requests = \App\Models\Request::where('type', 'vehicle_request')
                    ->where(function($q) use ($query) {
                        $q->where('title', 'ILIKE', "%{$query}%")
                          ->orWhere('description', 'ILIKE', "%{$query}%");
                    })
                    ->with('user')
                    ->limit(5)
                    ->get()
                    ->map(fn($request) => [
                        'type' => 'request',
                        'id' => $request->id,
                        'title' => $request->title ?: "Request #{$request->id}",
                        'subtitle' => "By: " . ($request->user->name ?? 'Unknown'),
                        'url' => "/transport/approvals/{$request->id}",
                        'icon' => 'FileText',
                    ]);
                $results = array_merge($results, $requests->toArray());
            }

            // Search assignments
            if ($type === 'all' || $type === 'assignments') {
                $assignments = \App\Models\Assignment::where('status', 'active')
                    ->whereHas('vehicle', function($q) use ($query) {
                        $q->where('registration_number', 'ILIKE', "%{$query}%");
                    })
                    ->orWhereHas('driver', function($q) use ($query) {
                        $q->where('name', 'ILIKE', "%{$query}%");
                    })
                    ->with(['vehicle', 'driver'])
                    ->limit(5)
                    ->get()
                    ->map(fn($assignment) => [
                        'type' => 'assignment',
                        'id' => $assignment->id,
                        'title' => "Assignment #{$assignment->id}",
                        'subtitle' => ($assignment->vehicle->registration_number ?? 'N/A') . ' - ' . ($assignment->driver->name ?? 'N/A'),
                        'url' => "/transport/assignments/{$assignment->id}",
                        'icon' => 'BarChart3',
                    ]);
                $results = array_merge($results, $assignments->toArray());
            }

            return response()->json([
                'success' => true,
                'results' => array_slice($results, 0, 20), // Limit total results
                'total' => count($results),
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Transport Dashboard Search Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'results' => [],
                'message' => 'Search failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get notifications (admin-compatible feature)
     */
    public function getNotifications(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $limit = $request->input('limit', 10);
            $unreadOnly = $request->boolean('unread_only', false);

            $query = $user->notifications();

            if ($unreadOnly) {
                $query = $user->unreadNotifications();
            }

            $notifications = $query->limit($limit)
                ->get()
                ->map(function($notification) {
                    return [
                        'id' => $notification->id,
                        'type' => $notification->type,
                        'data' => $notification->data,
                        'read_at' => $notification->read_at,
                        'created_at' => $notification->created_at,
                        'formatted_time' => $notification->created_at->diffForHumans(),
                    ];
                });

            $unreadCount = $user->unreadNotifications()->count();

            return response()->json([
                'success' => true,
                'notifications' => $notifications,
                'unread_count' => $unreadCount,
                'total' => $user->notifications()->count(),
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Transport Dashboard Notifications Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'notifications' => [],
                'unread_count' => 0,
                'total' => 0,
                'message' => 'Failed to load notifications: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark notification as read (admin-compatible feature)
     */
    public function markNotificationRead(Request $request, string $notificationId)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $notification = $user->notifications()->where('id', $notificationId)->first();

            if (!$notification) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found',
                ], 404);
            }

            $notification->markAsRead();

            return response()->json([
                'success' => true,
                'message' => 'Notification marked as read',
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Transport Dashboard Mark Notification Read Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to mark notification as read: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get real-time dashboard metrics (following admin dashboard patterns)
     */
    public function getRealtimeMetrics(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            // Get fresh dashboard data using the same service
            $dashboardData = $this->dashboardService->getDashboardData($user);

            return response()->json([
                'success' => true,
                'data' => $dashboardData,
                'lastUpdated' => now()->toISOString(),
                'meta' => [
                    'refresh_source' => 'realtime_api',
                    'user_role' => 'transport_officer',
                ]
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Transport Realtime Metrics Error: ' . $e->getMessage());

            // Return fallback data structure matching the dashboard format
            $fallbackData = [
                'fleet_overview' => [
                    'total_vehicles' => 0,
                    'available_vehicles' => 0,
                    'in_use_vehicles' => 0,
                    'maintenance_vehicles' => 0,
                ],
                'vehicle_status' => [
                    'serviceable' => 0,
                    'maintenance' => 0,
                    'unserviceable' => 0,
                ],
                'driver_status' => [
                    'available' => 0,
                    'assigned' => 0,
                    'license_issues' => 0,
                ],
                'active_assignments' => [],
                'pending_approvals' => [],
                'recent_requests' => [],
            ];

            return response()->json([
                'success' => false,
                'data' => $fallbackData,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load real-time metrics',
            ], 500);
        }
    }
}