<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\VehicleBooking;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use App\Models\Pool;
use App\Services\ActivityLoggingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class FleetManagementController extends Controller
{
    public function __construct(
        private ActivityLoggingService $activityService
    ) {}

    /**
     * Display the fleet management dashboard.
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();

        // Check if user has permission to view fleet management
        if (!$user->hasRole(['transport_officer', 'admin'])) {
            abort(403, 'You do not have permission to access fleet management');
        }

        // Get date range for analytics
        $dateFrom = $request->date_from ? Carbon::parse($request->date_from) : now()->subDays(30);
        $dateTo = $request->date_to ? Carbon::parse($request->date_to) : now();

        // Get dashboard data
        $bookingStats = $this->getBookingStats($dateFrom, $dateTo);
        $vehicleStats = $this->getVehicleStats();
        $driverStats = $this->getDriverStats();
        $activityStats = $this->activityService->getActivityStats([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);

        // Get recent activities
        $recentActivities = Activity::getRecentActivities(15);

        // Get pending approvals count
        $pendingApprovals = \DB::table('vehicle_booking_approvals')
            ->where('status', 'pending')
            ->count();

        // Get overdue bookings
        $overdueBookings = VehicleBooking::where('status', 'approved')
            ->where('start_datetime', '<', now())
            ->whereNull('dispatched_at')
            ->count();

        // Get vehicles needing maintenance
        $vehiclesNeedingMaintenance = Vehicle::where('status', '!=', 'disposed')
            ->where(function ($query) {
                $query->where('next_service_due', '<', now()->addDays(30))
                      ->orWhere('insurance_expiry', '<', now()->addDays(30))
                      ->orWhere('road_tax_expiry', '<', now()->addDays(30));
            })
            ->count();

        return Inertia::render('FleetManagement/Dashboard', [
            'bookingStats' => $bookingStats,
            'vehicleStats' => $vehicleStats,
            'driverStats' => $driverStats,
            'activityStats' => $activityStats,
            'recentActivities' => $recentActivities,
            'pendingApprovals' => $pendingApprovals,
            'overdueBookings' => $overdueBookings,
            'vehiclesNeedingMaintenance' => $vehiclesNeedingMaintenance,
            'dateRange' => [
                'from' => $dateFrom->toDateString(),
                'to' => $dateTo->toDateString(),
            ],
            'filters' => $request->only(['date_from', 'date_to']),
        ]);
    }

    /**
     * Display activity logs.
     */
    public function activities(Request $request): Response
    {
        $query = Activity::with(['user'])->latest();

        // Apply filters
        if ($request->filled('activity_type')) {
            $query->where('activity_type', $request->activity_type);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('model_type')) {
            $query->where('model_type', $request->model_type);
        }

        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'LIKE', "%{$search}%")
                  ->orWhere('activity_type', 'LIKE', "%{$search}%")
                  ->orWhere('user_name', 'LIKE', "%{$search}%")
                  ->orWhere('reference_id', 'LIKE', "%{$search}%");
            });
        }

        $activities = $query->paginate(25)->withQueryString();

        // Get filter options
        $activityTypes = Activity::select('activity_type')
            ->distinct()
            ->pluck('activity_type')
            ->filter()
            ->values();

        $severities = ['low', 'medium', 'high', 'critical'];
        $statuses = ['success', 'failed', 'warning'];
        $users = User::select('id', 'name')->get();

        return Inertia::render('FleetManagement/Activities', [
            'activities' => $activities,
            'activityTypes' => $activityTypes,
            'severities' => $severities,
            'statuses' => $statuses,
            'users' => $users,
            'filters' => $request->only([
                'activity_type', 'severity', 'status', 'user_id',
                'model_type', 'date_from', 'date_to', 'search'
            ])
        ]);
    }

    /**
     * Show detailed activity information.
     */
    public function showActivity(Activity $activity): Response
    {
        $activity->load(['user', 'reviewer']);

        // Get related activities
        $relatedActivities = Activity::where('reference_id', $activity->reference_id)
            ->where('id', '!=', $activity->id)
            ->with(['user'])
            ->latest()
            ->limit(10)
            ->get();

        return Inertia::render('FleetManagement/ActivityDetail', [
            'activity' => $activity,
            'relatedActivities' => $relatedActivities,
        ]);
    }

    /**
     * Review and mark activity as reviewed.
     */
    public function reviewActivity(Request $request, Activity $activity): JsonResponse
    {
        $validated = $request->validate([
            'review_notes' => 'nullable|string|max:1000',
        ]);

        $activity->markAsReviewed(Auth::user(), $validated['review_notes'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Activity marked as reviewed',
            'activity' => $activity->load(['reviewer']),
        ]);
    }

    /**
     * Get activity analytics data.
     */
    public function analytics(Request $request): JsonResponse
    {
        $days = $request->get('days', 30);
        $dateFrom = $request->date_from ? Carbon::parse($request->date_from) : now()->subDays($days);
        $dateTo = $request->date_to ? Carbon::parse($request->date_to) : now();

        $activityTrends = $this->activityService->getActivityTrends($days);

        return response()->json([
            'trends' => $activityTrends,
            'stats' => $this->activityService->getActivityStats([
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ]),
        ]);
    }

    /**
     * Export activity logs.
     */
    public function exportActivities(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'format' => 'required|in:csv,excel,pdf',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'activity_type' => 'nullable|string',
            'severity' => 'nullable|in:low,medium,high,critical',
        ]);

        try {
            $exportPath = $this->activityService->logDataExported(
                'activity_logs',
                [
                    'format' => $validated['format'],
                    'filters' => $validated,
                    'date_range' => [
                        'from' => $validated['date_from'] ?? now()->subDays(30)->toDateString(),
                        'to' => $validated['date_to'] ?? now()->toDateString(),
                    ],
                ],
                Auth::user()
            );

            return response()->json([
                'success' => true,
                'message' => 'Activity logs export initiated',
                'export_id' => $exportPath,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Archive old activities.
     */
    public function archiveActivities(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'days_old' => 'required|integer|min:30|max:365',
        ]);

        $archivedCount = $this->activityService->archiveOldActivities($validated['days_old']);

        return response()->json([
            'success' => true,
            'message' => "{$archivedCount} activities archived successfully",
            'archived_count' => $archivedCount,
        ]);
    }

    /**
     * Get booking statistics.
     */
    private function getBookingStats(Carbon $dateFrom, Carbon $dateTo): array
    {
        $totalBookings = VehicleBooking::whereBetween('created_at', [$dateFrom, $dateTo])->count();

        $statusCounts = VehicleBooking::whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $priorityCounts = VehicleBooking::whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('priority_level, COUNT(*) as count')
            ->groupBy('priority_level')
            ->pluck('count', 'priority_level')
            ->toArray();

        $avgApprovalTime = VehicleBooking::whereBetween('created_at', [$dateFrom, $dateTo])
            ->whereNotNull('approved_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, approved_at)) as avg_hours')
            ->first()
            ->avg_hours ?? 0;

        return [
            'total_bookings' => $totalBookings,
            'by_status' => $statusCounts,
            'by_priority' => $priorityCounts,
            'avg_approval_time_hours' => round($avgApprovalTime, 2),
            'pending_approvals' => $statusCounts['pending'] ?? 0,
            'approved_bookings' => $statusCounts['approved'] ?? 0,
            'completed_bookings' => $statusCounts['completed'] ?? 0,
        ];
    }

    /**
     * Get vehicle statistics.
     */
    private function getVehicleStats(): array
    {
        $totalVehicles = Vehicle::count();
        $serviceableVehicles = Vehicle::serviceable()->count();
        $vehiclesInUse = Vehicle::where('status', 'in_use')->count();
        $vehiclesUnderMaintenance = Vehicle::where('status', 'maintenance')->count();

        $poolDistribution = Vehicle::selectRaw('pool_id, COUNT(*) as count')
            ->with('pool:id,name')
            ->groupBy('pool_id')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->pool->name ?? 'Unassigned' => $item->count];
            })
            ->toArray();

        return [
            'total_vehicles' => $totalVehicles,
            'serviceable_vehicles' => $serviceableVehicles,
            'vehicles_in_use' => $vehiclesInUse,
            'vehicles_under_maintenance' => $vehiclesUnderMaintenance,
            'utilization_rate' => $totalVehicles > 0 ? round(($vehiclesInUse / $totalVehicles) * 100, 2) : 0,
            'pool_distribution' => $poolDistribution,
        ];
    }

    /**
     * Get driver statistics.
     */
    private function getDriverStats(): array
    {
        $totalDrivers = Driver::count();
        $activeDrivers = Driver::active()->count();
        $driversOnDuty = Driver::where('status', 'on_duty')->count();
        $driversAvailable = Driver::where('status', 'available')->count();

        $certificationStats = Driver::selectRaw('
            COUNT(CASE WHEN license_expiry > NOW() THEN 1 END) as valid_licenses,
            COUNT(CASE WHEN license_expiry <= NOW() THEN 1 END) as expired_licenses,
            COUNT(CASE WHEN medical_expiry > NOW() THEN 1 END) as valid_medical,
            COUNT(CASE WHEN medical_expiry <= NOW() THEN 1 END) as expired_medical
        ')->first();

        return [
            'total_drivers' => $totalDrivers,
            'active_drivers' => $activeDrivers,
            'drivers_on_duty' => $driversOnDuty,
            'drivers_available' => $driversAvailable,
            'license_compliance' => [
                'valid' => $certificationStats->valid_licenses ?? 0,
                'expired' => $certificationStats->expired_licenses ?? 0,
            ],
            'medical_compliance' => [
                'valid' => $certificationStats->valid_medical ?? 0,
                'expired' => $certificationStats->expired_medical ?? 0,
            ],
        ];
    }
}
