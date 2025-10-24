<?php

namespace App\Http\Controllers;

use App\Models\Pool;
use App\Models\VehicleBooking;
use App\Models\VehicleBookingSlot;
use App\Models\Vehicle;
use App\Services\VehicleBookingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class PoolAnalyticsController extends Controller
{
    // Removed VehicleBookingService dependency injection
    // Use direct model access or create service instance when needed

    /**
     * Display pool analytics dashboard.
     */
    public function index(Request $request): Response
    {
        $pools = Pool::bookingEnabled()
            ->withCount(['vehicles', 'activeBookings', 'pendingBookings'])
            ->get();

        // Get default date range (last 30 days)
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : now()->subDays(30);
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : now();

        $selectedPool = $request->pool_id ? Pool::find($request->pool_id) : null;

        return Inertia::render('PoolAnalytics/Index', [
            'pools' => $pools,
            'selectedPool' => $selectedPool,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'dateRange' => $this->generateDateRange($startDate, $endDate),
        ]);
    }

    /**
     * Get utilization metrics for pools.
     */
    public function getUtilizationMetrics(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'nullable|exists:pools,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'period' => 'nullable|in:daily,weekly,monthly',
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);
        $period = $validated['period'] ?? 'daily';

        if ($validated['pool_id']) {
            $metrics = $this->getPoolUtilizationMetrics($validated['pool_id'], $startDate, $endDate, $period);
        } else {
            $metrics = $this->getAllPoolsUtilizationMetrics($startDate, $endDate, $period);
        }

        return response()->json($metrics);
    }

    /**
     * Get booking trends and patterns.
     */
    public function getBookingTrends(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'nullable|exists:pools,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'metric' => 'nullable|in:bookings_count,utilization_rate,avg_duration',
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);
        $metric = $validated['metric'] ?? 'bookings_count';

        $trends = $this->calculateBookingTrends($startDate, $endDate, $metric, $validated['pool_id']);

        return response()->json([
            'trends' => $trends,
            'summary' => $this->calculateTrendSummary($trends),
        ]);
    }

    /**
     * Get vehicle utilization breakdown.
     */
    public function getVehicleUtilization(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'nullable|exists:pools,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);

        if ($validated['pool_id']) {
            $utilization = $this->getPoolVehicleUtilization($validated['pool_id'], $startDate, $endDate);
        } else {
            $utilization = $this->getAllVehiclesUtilization($startDate, $endDate);
        }

        return response()->json([
            'utilization' => $utilization,
            'summary' => $this->calculateVehicleUtilizationSummary($utilization),
        ]);
    }

    /**
     * Get department booking statistics.
     */
    public function getDepartmentStats(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'nullable|exists:pools,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);

        $stats = $this->calculateDepartmentBookingStats($startDate, $endDate, $validated['pool_id']);

        return response()->json([
            'department_stats' => $stats,
            'top_departments' => array_slice($stats, 0, 10),
        ]);
    }

    /**
     * Get approval workflow analytics.
     */
    public function getApprovalAnalytics(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'nullable|exists:pools,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);

        $analytics = $this->calculateApprovalAnalytics($startDate, $endDate, $validated['pool_id']);

        return response()->json($analytics);
    }

    /**
     * Export analytics data.
     */
    public function export(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'nullable|exists:pools,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'report_type' => 'required|in:utilization,bookings,vehicles,departments,approvals',
            'format' => 'required|in:csv,json,pdf',
        ]);

        try {
            $data = $this->generateReportData($validated);

            // Here you would implement the actual export logic
            // For now, return the data
            return response()->json([
                'success' => true,
                'data' => $data,
                'filename' => $this->generateReportFilename($validated),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get real-time pool status.
     */
    public function getRealtimeStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'nullable|exists:pools,id',
        ]);

        $status = $this->calculateRealtimePoolStatus($validated['pool_id']);

        return response()->json($status);
    }

    /**
     * Get pool utilization metrics for a specific pool.
     */
    private function getPoolUtilizationMetrics(int $poolId, Carbon $startDate, Carbon $endDate, string $period): array
    {
        $pool = Pool::findOrFail($poolId);

        $metrics = [];
        $currentDate = $startDate->copy();

        while ($currentDate <= $endDate) {
            $periodStart = $currentDate->copy();
            $periodEnd = $this->getPeriodEnd($currentDate, $period);

            $bookings = $this->getBookingsInPeriod($poolId, $periodStart, $periodEnd);

            $totalBookingHours = $bookings->sum(function ($booking) {
                return $booking->start_datetime->diffInHours($booking->end_datetime);
            });

            $metrics[] = [
                'period' => $periodStart->format($this->getPeriodFormat($period)),
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'total_bookings' => $bookings->count(),
                'total_booking_hours' => $totalBookingHours,
                'unique_vehicles_used' => $bookings->pluck('vehicle_id')->unique()->count(),
                'utilization_rate' => $this->calculateUtilizationRate($pool, $totalBookingHours, $periodStart, $periodEnd),
            ];

            $currentDate = $this->getNextPeriod($currentDate, $period);
        }

        return [
            'pool' => $pool->only(['id', 'name', 'location']),
            'metrics' => $metrics,
            'summary' => $this->calculateMetricsSummary($metrics),
        ];
    }

    /**
     * Get utilization metrics for all pools.
     */
    private function getAllPoolsUtilizationMetrics(Carbon $startDate, Carbon $endDate, string $period): array
    {
        $pools = Pool::bookingEnabled()->get();

        $allMetrics = [];

        foreach ($pools as $pool) {
            $poolMetrics = $this->getPoolUtilizationMetrics($pool->id, $startDate, $endDate, $period);
            $allMetrics[$pool->id] = $poolMetrics;
        }

        return [
            'pools' => $allMetrics,
            'summary' => $this->calculateAllPoolsSummary($allMetrics),
        ];
    }

    /**
     * Calculate booking trends.
     */
    private function calculateBookingTrends(Carbon $startDate, Carbon $endDate, string $metric, ?int $poolId = null): array
    {
        $trends = [];
        $currentDate = $startDate->copy();

        while ($currentDate <= $endDate) {
            $dayEnd = $currentDate->copy()->endOfDay();

            $query = VehicleBooking::whereBetween('start_datetime', [$currentDate, $dayEnd]);

            if ($poolId) {
                $query->where('pool_id', $poolId);
            }

            $value = match($metric) {
                'utilization_rate' => $this->calculateDailyUtilizationRate($query->get()),
                'avg_duration' => $this->calculateAverageBookingDuration($query->get()),
                default => $query->count(), // bookings_count
            };

            $trends[] = [
                'date' => $currentDate->toDateString(),
                'value' => $value,
                'formatted_date' => $currentDate->format('M j'),
            ];

            $currentDate->addDay();
        }

        return $trends;
    }

    /**
     * Calculate vehicle utilization for a pool.
     */
    private function getPoolVehicleUtilization(int $poolId, Carbon $startDate, Carbon $endDate): array
    {
        $pool = Pool::findOrFail($poolId);
        $vehicles = $pool->vehicles;

        $utilization = [];

        foreach ($vehicles as $vehicle) {
            $bookings = $vehicle->bookings()
                ->whereBetween('start_datetime', [$startDate, $endDate])
                ->whereIn('status', ['approved', 'dispatched', 'in_progress', 'completed'])
                ->get();

            $totalBookingHours = $bookings->sum(function ($booking) {
                return $booking->start_datetime->diffInHours($booking->end_datetime);
            });

            $totalAvailableHours = $startDate->diffInHours($endDate);

            $utilization[] = [
                'vehicle_id' => $vehicle->id,
                'registration_number' => $vehicle->registration_number,
                'make_model' => $vehicle->make_model,
                'total_booking_hours' => $totalBookingHours,
                'total_available_hours' => $totalAvailableHours,
                'utilization_rate' => $totalAvailableHours > 0 ? ($totalBookingHours / $totalAvailableHours) * 100 : 0,
                'booking_count' => $bookings->count(),
                'average_booking_duration' => $bookings->count() > 0 ? $totalBookingHours / $bookings->count() : 0,
            ];
        }

        // Sort by utilization rate (highest first)
        usort($utilization, fn($a, $b) => $b['utilization_rate'] <=> $a['utilization_rate']);

        return $utilization;
    }

    /**
     * Calculate department booking statistics.
     */
    private function calculateDepartmentBookingStats(Carbon $startDate, Carbon $endDate, ?int $poolId = null): array
    {
        $query = VehicleBooking::select('department_id', DB::raw('COUNT(*) as booking_count'))
            ->selectRaw('SUM(TIMESTAMPDIFF(HOUR, start_datetime, end_datetime)) as total_hours')
            ->whereBetween('start_datetime', [$startDate, $endDate])
            ->whereIn('status', ['approved', 'dispatched', 'in_progress', 'completed']);

        if ($poolId) {
            $query->where('pool_id', $poolId);
        }

        $stats = $query->groupBy('department_id')
            ->with('department')
            ->get()
            ->map(function ($stat) {
                return [
                    'department_id' => $stat->department_id,
                    'department_name' => $stat->department?->name ?? 'Unknown',
                    'booking_count' => $stat->booking_count,
                    'total_hours' => $stat->total_hours ?? 0,
                    'average_booking_duration' => $stat->booking_count > 0 ? ($stat->total_hours ?? 0) / $stat->booking_count : 0,
                ];
            })
            ->sortByDesc('booking_count')
            ->values()
            ->toArray();

        return $stats;
    }

    /**
     * Calculate approval workflow analytics.
     */
    private function calculateApprovalAnalytics(Carbon $startDate, Carbon $endDate, ?int $poolId = null): array
    {
        $query = VehicleBooking::whereBetween('created_at', [$startDate, $endDate]);

        if ($poolId) {
            $query->where('pool_id', $poolId);
        }

        $bookings = $query->get();

        $totalBookings = $bookings->count();
        $approvedBookings = $bookings->where('status', VehicleBooking::STATUS_APPROVED)->count();
        $rejectedBookings = $bookings->where('status', VehicleBooking::STATUS_REJECTED)->count();
        $pendingBookings = $bookings->where('status', VehicleBooking::STATUS_PENDING)->count();

        $avgApprovalTime = $bookings->whereNotNull('approved_at')
            ->avg(function ($booking) {
                return $booking->created_at->diffInHours($booking->approved_at);
            });

        $rejectionReasons = $bookings->where('status', VehicleBooking::STATUS_REJECTED)
            ->whereNotNull('rejection_reason')
            ->groupBy('rejection_reason')
            ->map->count()
            ->sortDesc()
            ->take(10);

        return [
            'total_bookings' => $totalBookings,
            'approved_bookings' => $approvedBookings,
            'rejected_bookings' => $rejectedBookings,
            'pending_bookings' => $pendingBookings,
            'approval_rate' => $totalBookings > 0 ? ($approvedBookings / $totalBookings) * 100 : 0,
            'rejection_rate' => $totalBookings > 0 ? ($rejectedBookings / $totalBookings) * 100 : 0,
            'average_approval_time_hours' => round($avgApprovalTime ?? 0, 2),
            'rejection_reasons' => $rejectionReasons,
        ];
    }

    /**
     * Generate report data based on type.
     */
    private function generateReportData(array $params): array
    {
        return match($params['report_type']) {
            'utilization' => $this->getPoolUtilizationMetrics($params['pool_id'], Carbon::parse($params['start_date']), Carbon::parse($params['end_date']), 'daily'),
            'bookings' => $this->calculateBookingTrends(Carbon::parse($params['start_date']), Carbon::parse($params['end_date']), 'bookings_count', $params['pool_id']),
            'vehicles' => $this->getPoolVehicleUtilization($params['pool_id'], Carbon::parse($params['start_date']), Carbon::parse($params['end_date'])),
            'departments' => $this->calculateDepartmentBookingStats(Carbon::parse($params['start_date']), Carbon::parse($params['end_date']), $params['pool_id']),
            'approvals' => $this->calculateApprovalAnalytics(Carbon::parse($params['start_date']), Carbon::parse($params['end_date']), $params['pool_id']),
            default => [],
        };
    }

    /**
     * Generate report filename.
     */
    private function generateReportFilename(array $params): string
    {
        $poolName = $params['pool_id'] ? Pool::find($params['pool_id'])->name : 'all_pools';
        $reportType = $params['report_type'];
        $startDate = Carbon::parse($params['start_date'])->format('Y-m-d');
        $endDate = Carbon::parse($params['end_date'])->format('Y-m-d');
        $format = $params['format'];

        return "pool_{$reportType}_{$poolName}_{$startDate}_to_{$endDate}.{$format}";
    }

    /**
     * Calculate real-time pool status.
     */
    private function calculateRealtimePoolStatus(?int $poolId = null): array
    {
        $query = Pool::bookingEnabled();

        if ($poolId) {
            $query->where('id', $poolId);
        }

        $pools = $query->with(['vehicles', 'activeBookings'])->get();

        $status = [];

        foreach ($pools as $pool) {
            $status[] = [
                'pool_id' => $pool->id,
                'pool_name' => $pool->name,
                'total_vehicles' => $pool->vehicle_count,
                'available_vehicles' => $pool->available_vehicles_count,
                'active_bookings' => $pool->active_booking_count,
                'pending_bookings' => $pool->pending_booking_count,
                'utilization_rate' => $pool->booking_utilization_rate,
                'last_updated' => now()->toISOString(),
            ];
        }

        return [
            'pools' => $status,
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Helper methods for date/period calculations.
     */
    private function getPeriodEnd(Carbon $date, string $period): Carbon
    {
        return match($period) {
            'daily' => $date->copy()->endOfDay(),
            'weekly' => $date->copy()->endOfWeek(),
            'monthly' => $date->copy()->endOfMonth(),
            default => $date->copy()->endOfDay(),
        };
    }

    private function getNextPeriod(Carbon $date, string $period): Carbon
    {
        return match($period) {
            'daily' => $date->copy()->addDay(),
            'weekly' => $date->copy()->addWeek(),
            'monthly' => $date->copy()->addMonth(),
            default => $date->copy()->addDay(),
        };
    }

    private function getPeriodFormat(string $period): string
    {
        return match($period) {
            'daily' => 'Y-m-d',
            'weekly' => 'Y-W',
            'monthly' => 'Y-m',
            default => 'Y-m-d',
        };
    }

    private function generateDateRange(Carbon $start, Carbon $end): array
    {
        $dates = [];
        $current = $start->copy();

        while ($current <= $end) {
            $dates[] = $current->toDateString();
            $current->addDay();
        }

        return $dates;
    }

    private function getBookingsInPeriod(int $poolId, Carbon $start, Carbon $end): \Illuminate\Database\Eloquent\Collection
    {
        return VehicleBooking::where('pool_id', $poolId)
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('start_datetime', [$start, $end])
                      ->orWhereBetween('end_datetime', [$start, $end]);
            })
            ->get();
    }

    private function calculateUtilizationRate(Pool $pool, float $bookingHours, Carbon $start, Carbon $end): float
    {
        $totalHours = $start->diffInHours($end);
        return $totalHours > 0 ? ($bookingHours / $totalHours) * 100 : 0;
    }

    private function calculateDailyUtilizationRate($bookings): float
    {
        $totalHours = $bookings->sum(function ($booking) {
            return $booking->start_datetime->diffInHours($booking->end_datetime);
        });

        return $totalHours / 24 * 100; // Assuming 24-hour day
    }

    private function calculateAverageBookingDuration($bookings): float
    {
        if ($bookings->isEmpty()) {
            return 0;
        }

        $totalHours = $bookings->sum(function ($booking) {
            return $booking->start_datetime->diffInHours($booking->end_datetime);
        });

        return round($totalHours / $bookings->count(), 2);
    }

    private function calculateMetricsSummary(array $metrics): array
    {
        if (empty($metrics)) {
            return [];
        }

        $totalBookings = array_sum(array_column($metrics, 'total_bookings'));
        $totalHours = array_sum(array_column($metrics, 'total_booking_hours'));
        $avgUtilization = array_sum(array_column($metrics, 'utilization_rate')) / count($metrics);

        return [
            'total_bookings' => $totalBookings,
            'total_booking_hours' => $totalHours,
            'average_utilization_rate' => round($avgUtilization, 2),
            'periods_count' => count($metrics),
        ];
    }

    private function calculateAllPoolsSummary(array $allMetrics): array
    {
        $summary = [
            'total_bookings' => 0,
            'total_booking_hours' => 0,
            'average_utilization_rate' => 0,
        ];

        $poolCount = count($allMetrics);

        foreach ($allMetrics as $poolMetrics) {
            $poolSummary = $poolMetrics['summary'] ?? [];
            $summary['total_bookings'] += $poolSummary['total_bookings'] ?? 0;
            $summary['total_booking_hours'] += $poolSummary['total_booking_hours'] ?? 0;
        }

        $summary['average_utilization_rate'] = $poolCount > 0
            ? array_sum(array_column($allMetrics, 'summary.average_utilization_rate')) / $poolCount
            : 0;

        return $summary;
    }

    private function calculateTrendSummary(array $trends): array
    {
        if (empty($trends)) {
            return [];
        }

        $values = array_column($trends, 'value');
        $min = min($values);
        $max = max($values);
        $avg = array_sum($values) / count($values);

        return [
            'min_value' => round($min, 2),
            'max_value' => round($max, 2),
            'average_value' => round($avg, 2),
            'trend_direction' => $this->calculateTrendDirection($trends),
        ];
    }

    private function calculateTrendDirection(array $trends): string
    {
        if (count($trends) < 2) {
            return 'stable';
        }

        $firstHalf = array_slice($trends, 0, intval(count($trends) / 2));
        $secondHalf = array_slice($trends, intval(count($trends) / 2));

        $firstAvg = array_sum(array_column($firstHalf, 'value')) / count($firstHalf);
        $secondAvg = array_sum(array_column($secondHalf, 'value')) / count($secondHalf);

        $diff = $secondAvg - $firstAvg;

        if ($diff > 5) return 'increasing';
        if ($diff < -5) return 'decreasing';
        return 'stable';
    }

    private function calculateVehicleUtilizationSummary(array $utilization): array
    {
        if (empty($utilization)) {
            return [];
        }

        $utilizationRates = array_column($utilization, 'utilization_rate');
        $bookingCounts = array_column($utilization, 'booking_count');

        return [
            'average_utilization_rate' => round(array_sum($utilizationRates) / count($utilizationRates), 2),
            'max_utilization_rate' => round(max($utilizationRates), 2),
            'min_utilization_rate' => round(min($utilizationRates), 2),
            'total_bookings' => array_sum($bookingCounts),
            'vehicles_count' => count($utilization),
        ];
    }

    private function getAllVehiclesUtilization(Carbon $startDate, Carbon $endDate): array
    {
        $vehicles = Vehicle::serviceable()->get();

        $utilization = [];

        foreach ($vehicles as $vehicle) {
            $bookings = $vehicle->bookings()
                ->whereBetween('start_datetime', [$startDate, $endDate])
                ->whereIn('status', ['approved', 'dispatched', 'in_progress', 'completed'])
                ->get();

            $totalBookingHours = $bookings->sum(function ($booking) {
                return $booking->start_datetime->diffInHours($booking->end_datetime);
            });

            $totalAvailableHours = $startDate->diffInHours($endDate);

            $utilization[] = [
                'vehicle_id' => $vehicle->id,
                'registration_number' => $vehicle->registration_number,
                'make_model' => $vehicle->make_model,
                'pool_name' => $vehicle->pool?->name,
                'total_booking_hours' => $totalBookingHours,
                'total_available_hours' => $totalAvailableHours,
                'utilization_rate' => $totalAvailableHours > 0 ? ($totalBookingHours / $totalAvailableHours) * 100 : 0,
                'booking_count' => $bookings->count(),
            ];
        }

        // Sort by utilization rate
        usort($utilization, fn($a, $b) => $b['utilization_rate'] <=> $a['utilization_rate']);

        return $utilization;
    }
}
