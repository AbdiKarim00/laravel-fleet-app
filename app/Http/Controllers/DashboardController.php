<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService
    ) {}

    /**
     * Display the role-based dashboard
     */
    public function index(Request $request): Response|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user()->load('role');

        // Redirect system admins to the specialized admin dashboard
        if ($user->isSystemAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Redirect transport officers to the specialized transport dashboard
        if ($user->isTransportOfficer()) {
            return redirect()->route('transport.dashboard');
        }


        $dashboardData = $this->dashboardService->getDashboardData($user);

        // Add real-time data refresh capability
        $refreshInterval = $this->getRefreshInterval($this->getRoleName($user));

        // Add user preferences for dashboard customization
        $preferences = $this->getUserDashboardPreferences($user);

        // Add contextual help based on role
        $helpContent = $this->getContextualHelp($this->getRoleName($user));

        return Inertia::render('Dashboard/Index', [
            'dashboardData' => $dashboardData,
            'refreshInterval' => $refreshInterval,
            'preferences' => $preferences,
            'helpContent' => $helpContent,
            'canCustomize' => $this->canCustomizeDashboard($user),
            'availableWidgets' => $this->getAvailableWidgets($this->getRoleName($user) ?? 'employee'),
        ]);
    }

    /**
     * Get dashboard widget data for AJAX updates
     */
    public function getWidgetData(Request $request, string $widget)
    {
        $user = Auth::user();

        // Validate widget access based on role
        if (!$this->canAccessWidget($user, $widget)) {
            abort(403, 'Access denied to this widget');
        }

        $data = $this->dashboardService->getWidgetData($user, $widget);

        return response()->json([
            'widget' => $widget,
            'data' => $data,
            'lastUpdated' => now()->toISOString(),
        ]);
    }

    /**
     * Update dashboard preferences
     */
    public function updatePreferences(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'layout' => 'required|array',
            'widgets' => 'required|array',
            'refresh_interval' => 'required|integer|min:30|max:300',
            'theme' => 'required|string|in:light,dark,auto',
            'notifications' => 'required|array',
        ]);

        $this->dashboardService->updateUserPreferences($user, $validated);

        return response()->json(['message' => 'Preferences updated successfully']);
    }

    /**
     * Export dashboard data
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $format = $request->input('format', 'pdf');

        $dashboardData = $this->dashboardService->getDashboardData($user);

        return $this->dashboardService->exportDashboard($user, $dashboardData, $format);
    }

    // getNotifications method removed - no longer needed

    /**
     * Get refresh interval based on user role
     */
    private function getRefreshInterval(?string $role): int
    {
        return match($role) {
            'system_admin' => 60, // 1 minute for system admins
            'transport_officer' => 120, // 2 minutes for transport officers
            'operational_admin' => 90, // 1.5 minutes for operational admins
            'driver' => 300, // 5 minutes for drivers
            'employee' => 300, // 5 minutes for employees
            null => 300, // Default for null role
            default => 300,
        };
    }

    /**
     * Get user dashboard preferences
     */
    private function getUserDashboardPreferences($user): array
    {
        $preferences = $user->dashboard_preferences ?? [];

        // Default preferences based on role
        $roleName = $this->getRoleName($user) ?? 'employee';
        $defaults = match($roleName) {
            'system_admin' => [
                'layout' => 'grid',
                'widgets' => ['system_overview', 'fleet_metrics', 'user_activity', 'alerts'],
                'theme' => 'dark',
                'auto_refresh' => true,
            ],
            'transport_officer' => [
                'layout' => 'columns',
                'widgets' => ['fleet_overview', 'pending_approvals', 'vehicle_status', 'driver_status'],
                'theme' => 'light',
                'auto_refresh' => true,
            ],
            'operational_admin' => [
                'layout' => 'mixed',
                'widgets' => ['daily_operations', 'today_schedule', 'urgent_requests', 'vehicle_availability'],
                'theme' => 'light',
                'auto_refresh' => true,
            ],
            'driver' => [
                'layout' => 'simple',
                'widgets' => ['current_assignment', 'upcoming_assignments', 'vehicle_status', 'notifications'],
                'theme' => 'auto',
                'auto_refresh' => false,
            ],
            'employee' => [
                'layout' => 'simple',
                'widgets' => ['my_requests', 'quick_actions', 'announcements'],
                'theme' => 'light',
                'auto_refresh' => false,
            ],
            default => [
                'layout' => 'simple',
                'widgets' => ['welcome'],
                'theme' => 'light',
                'auto_refresh' => false,
            ],
        };

        return array_merge($defaults, $preferences);
    }

    /**
     * Get contextual help content based on role
     */
    private function getContextualHelp(?string $role): array
    {
        return match($role) {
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
            'transport_officer' => [
                'title' => 'Transport Operations Dashboard',
                'description' => 'Manage fleet operations, approvals, and driver assignments.',
                'quick_tips' => [
                    'Process pending approvals to maintain workflow efficiency',
                    'Monitor vehicle utilization to optimize fleet usage',
                    'Check license alerts to ensure compliance',
                ],
            ],
            'operational_admin' => [
                'title' => 'Daily Operations Dashboard',
                'description' => 'Oversee daily fleet operations and resource allocation.',
                'quick_tips' => [
                    'Review today\'s schedule for potential conflicts',
                    'Monitor urgent requests for immediate attention',
                    'Check vehicle availability for last-minute requests',
                ],
            ],
            'driver' => [
                'title' => 'Driver Dashboard',
                'description' => 'View your assignments, vehicle status, and performance.',
                'quick_tips' => [
                    'Check your current assignment details before starting',
                    'Report vehicle issues immediately',
                    'Keep your license and certifications up to date',
                ],
            ],
            'employee' => [
                'title' => 'Employee Dashboard',
                'description' => 'Submit and track your vehicle requests.',
                'quick_tips' => [
                    'Submit requests at least 24 hours in advance',
                    'Provide detailed destination and purpose information',
                    'Check request status regularly for updates',
                ],
            ],
            null => [
                'title' => 'Dashboard',
                'description' => 'Welcome to the fleet management system.',
                'quick_tips' => ['Contact your administrator for role assignment'],
            ],
            default => [
                'title' => 'Dashboard',
                'description' => 'Welcome to the fleet management system.',
                'quick_tips' => ['Contact your administrator for role assignment'],
            ],
        };
    }

    /**
     * Check if user can customize dashboard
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
     * Get available widgets based on role
     */
    private function getAvailableWidgets(?string $role): array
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
            'daily_operations' => ['roles' => ['operational_admin'], 'name' => 'Daily Operations'],
            'today_schedule' => ['roles' => ['operational_admin'], 'name' => 'Today\'s Schedule'],
            'current_assignment' => ['roles' => ['driver'], 'name' => 'Current Assignment'],
            'upcoming_assignments' => ['roles' => ['driver'], 'name' => 'Upcoming Assignments'],
            'my_requests' => ['roles' => ['employee'], 'name' => 'My Requests'],
            'quick_actions' => ['roles' => ['employee'], 'name' => 'Quick Actions'],
        ];

        return collect($allWidgets)
            ->filter(fn($widget) => $role && in_array($role, $widget['roles']))
            ->map(fn($widget, $key) => ['id' => $key, 'name' => $widget['name']])
            ->values()
            ->toArray();
    }

    /**
     * Check if user can access specific widget
     */
    private function canAccessWidget($user, string $widget): bool
    {
        $roleName = $this->getRoleName($user) ?? 'employee';
        $availableWidgets = $this->getAvailableWidgets($roleName);
        return collect($availableWidgets)->pluck('id')->contains($widget);
    }

    /**
     * Safely get the user's role name whether `role` is a string column or a related model.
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
}
