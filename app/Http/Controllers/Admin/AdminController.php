<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\LoginAttempt;
use App\Models\SecurityEvent;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function __construct()
    {
        // Constructor can be empty now that branding service is removed
    }

    /**
     * System Admin Dashboard
     * Only accessible to system_admin role
     */
    public function dashboard()
    {
        $user = Auth::user()->load('role');
        
        // Allow specific admin users by email or system admin role
        $adminEmails = ['ADMIN002@your-domain.com'];
        $isAdminByEmail = in_array($user->email, $adminEmails);
        
        if (!$user || (!$user->hasRole('system_admin') && !$isAdminByEmail)) {
            abort(403, 'Access denied. System Administrator privileges required.');
        }

        try {
            // System Overview Metrics
            $systemMetrics = [
                'total_users' => User::withoutGlobalScopes()->withTrashed()->count(),
                'active_users' => User::where('is_active', true)->count(),
                'inactive_users' => User::where('is_active', false)->count(),
                'new_users_today' => User::whereDate('created_at', today())->count(),
                'new_users_week' => User::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            ];
            
            Log::info('Admin Dashboard - Total Users Count: ' . $systemMetrics['total_users']);

            // System Health Metrics
            $systemHealth = [
                'database_status' => $this->getDatabaseStatus(),
                'cache_status' => $this->getCacheStatus(),
                'storage_usage' => $this->getStorageUsage(),
                'memory_usage' => $this->getMemoryUsage(),
            ];

            // Recent Activity
            $recentActivity = [
                'recent_logins' => User::whereNotNull('last_login_at')
                    ->orderBy('last_login_at', 'desc')
                    ->limit(10)
                    ->get(['id', 'name', 'email', 'last_login_at']),
                'recent_registrations' => User::orderBy('created_at', 'desc')
                    ->limit(10)
                    ->get(['id', 'name', 'email', 'created_at']),
            ];

            // Security Alerts (real data from audit system)
            $securityAlerts = [
                'failed_login_attempts' => \App\Models\LoginAttempt::failed()
                    ->where('created_at', '>=', now()->subDay())
                    ->count(),
                'suspicious_activities' => \App\Models\SecurityEvent::unresolved()
                    ->whereIn('severity', ['high', 'critical'])
                    ->count(),
                'security_events_today' => \App\Models\SecurityEvent::whereDate('created_at', today())->count(),
                'active_sessions' => User::whereNotNull('last_login_at')
                    ->where('last_login_at', '>=', now()->subHours(24))
                    ->count(),
            ];

            // System Configuration Status
            $configurationStatus = [
                'maintenance_mode' => config('app.maintenance_mode', false),
                'debug_mode' => config('app.debug', false),
                'environment' => config('app.env', 'production'),
                'app_version' => config('app.version', '1.0.0'),
            ];

            // Branding information (simplified for single-tenant)
            $brandingStatus = ['status' => 'active', 'theme' => 'default'];
            $assetsSummary = ['total_assets' => 0, 'storage_used' => '0 MB'];
            $brandingData = ['theme' => 'default', 'colors' => []];

            return Inertia::render('Admin/Dashboard', [
                'systemMetrics' => $systemMetrics,
                'systemHealth' => $systemHealth,
                'recentActivity' => $recentActivity,
                'securityAlerts' => $securityAlerts,
                'configurationStatus' => $configurationStatus,
                'brandingStatus' => $brandingStatus,
                'assetsSummary' => $assetsSummary,
                'brandingData' => $brandingData,
            ]);

        } catch (\Exception $e) {
            return Inertia::render('Admin/Dashboard', [
                'systemMetrics' => [
                    'total_users' => 0,
                    'active_users' => 0,
                    'inactive_users' => 0,
                    'new_users_today' => 0,
                    'new_users_week' => 0,
                ],
                'systemHealth' => [
                    'database_status' => 'error',
                    'cache_status' => 'error',
                    'storage_usage' => 0,
                    'memory_usage' => 0,
                ],
                'recentActivity' => [
                    'recent_logins' => [],
                    'recent_registrations' => [],
                ],
                'securityAlerts' => [
                    'failed_login_attempts' => 0,
                    'suspicious_activities' => 0,
                    'security_events_today' => 0,
                    'active_sessions' => 0,
                ],
                'configurationStatus' => [
                    'maintenance_mode' => false,
                    'debug_mode' => false,
                    'environment' => 'unknown',
                    'app_version' => '1.0.0',
                ],
                'error' => 'Failed to load dashboard data: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get database connection status
     */
    private function getDatabaseStatus()
    {
        try {
            DB::connection()->getPdo();
            return 'connected';
        } catch (\Exception $e) {
            return 'error';
        }
    }

    /**
     * Get cache status
     */
    private function getCacheStatus()
    {
        try {
            Cache::put('health_check', 'ok', 60);
            $result = Cache::get('health_check');
            return $result === 'ok' ? 'working' : 'error';
        } catch (\Exception $e) {
            return 'error';
        }
    }

    /**
     * Get storage usage percentage
     */
    private function getStorageUsage()
    {
        try {
            $bytes = disk_free_space(storage_path());
            $total = disk_total_space(storage_path());
            
            if ($bytes === false || $total === false) {
                return 0;
            }
            
            $used = $total - $bytes;
            return round(($used / $total) * 100, 2);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get memory usage percentage
     */
    private function getMemoryUsage()
    {
        try {
            $memoryLimit = ini_get('memory_limit');
            if ($memoryLimit == -1) {
                return 0; // No limit
            }
            
            $memoryLimitBytes = $this->convertToBytes($memoryLimit);
            $memoryUsage = memory_get_usage(true);
            
            return round(($memoryUsage / $memoryLimitBytes) * 100, 2);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Convert memory limit string to bytes
     */
    private function convertToBytes($value)
    {
        $unit = strtolower(substr($value, -1));
        $value = (int) $value;
        
        switch ($unit) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }
        
        return $value;
    }

    /**
     * Recent Activity page
     */
    public function recents()
    {
        // Ensure only system admin can access
        if (!auth()->user()->hasRole('system_admin')) {
            abort(403, 'Access denied. System Administrator privileges required.');
        }

        try {
            // Recent Activity
            $recentActivity = [
                'recent_logins' => User::whereNotNull('last_login_at')
                    ->orderBy('last_login_at', 'desc')
                    ->limit(50)
                    ->get(['id', 'name', 'email', 'last_login_at']),
                'recent_registrations' => User::orderBy('created_at', 'desc')
                    ->limit(50)
                    ->get(['id', 'name', 'email', 'created_at']),
            ];

            return Inertia::render('Admin/Recents', [
                'recentActivity' => $recentActivity,
            ]);

        } catch (\Exception $e) {
            return Inertia::render('Admin/Recents', [
                'recentActivity' => [
                    'recent_logins' => [],
                    'recent_registrations' => [],
                ],
                'error' => 'Failed to load recent activity: ' . $e->getMessage()
            ]);
        }
    }
}