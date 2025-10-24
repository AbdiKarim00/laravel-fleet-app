<?php

namespace App\Http\Controllers;

use App\Services\FleetUtilizationService;
use App\Models\UtilizationMetric;
use App\Models\UtilizationAlert;
use App\Models\UtilizationBenchmark;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class FleetUtilizationController extends Controller
{
    public function __construct(
        private FleetUtilizationService $utilizationService
    ) {}

    /**
     * Display the fleet utilization dashboard
     */
    public function index(Request $request): Response
    {
        $period = $request->input('period', '30d');
        $filters = $request->input('filters', []);

        $metrics = $this->utilizationService->calculateUtilizationMetrics($period, $filters);
        $recommendations = $this->utilizationService->generateOptimizationRecommendations($metrics);
        $alerts = $this->utilizationService->generateUtilizationAlerts($metrics);

        $activeAlerts = UtilizationAlert::where('status', 'active')
            ->with(['vehicle', 'pool'])
            ->orderBy('severity', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $benchmarks = UtilizationBenchmark::where('is_active', true)
            ->orderBy('benchmark_type')
            ->orderBy('category')
            ->get();

        return Inertia::render('FleetUtilization/Index', [
            'metrics' => $metrics,
            'recommendations' => $recommendations,
            'alerts' => $alerts,
            'activeAlerts' => $activeAlerts,
            'benchmarks' => $benchmarks,
            'period' => $period,
            'filters' => $filters,
        ]);
    }

    /**
     * Get utilization metrics for specific period
     */
    public function getMetrics(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period' => 'required|string|in:7d,30d,3m,6m,12m,1y',
            'filters' => 'array',
            'filters.vehicle_types' => 'array',
            'filters.pools' => 'array',
            'filters.departments' => 'array',
        ]);

        $metrics = $this->utilizationService->calculateUtilizationMetrics(
            $validated['period'],
            $validated['filters'] ?? []
        );

        return response()->json([
            'metrics' => $metrics,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get optimization recommendations
     */
    public function getRecommendations(Request $request): JsonResponse
    {
        $period = $request->input('period', '30d');
        $filters = $request->input('filters', []);

        $metrics = $this->utilizationService->calculateUtilizationMetrics($period, $filters);
        $recommendations = $this->utilizationService->generateOptimizationRecommendations($metrics);

        return response()->json([
            'recommendations' => $recommendations,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get utilization alerts
     */
    public function getAlerts(Request $request): JsonResponse
    {
        $query = UtilizationAlert::with(['vehicle', 'pool', 'acknowledgedBy']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->has('alert_type')) {
            $query->where('alert_type', $request->alert_type);
        }

        $alerts = $query->orderBy('severity', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json($alerts);
    }

    /**
     * Acknowledge an alert
     */
    public function acknowledgeAlert(Request $request, UtilizationAlert $alert): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $alert->update([
            'status' => 'acknowledged',
            'acknowledged_by' => auth()->id(),
            'acknowledged_at' => now(),
            'resolution_notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Alert acknowledged successfully',
            'alert' => $alert->load(['acknowledgedBy']),
        ]);
    }

    /**
     * Resolve an alert
     */
    public function resolveAlert(Request $request, UtilizationAlert $alert): JsonResponse
    {
        $validated = $request->validate([
            'resolution_notes' => 'required|string|max:1000',
        ]);

        $alert->update([
            'status' => 'resolved',
            'resolution_notes' => $validated['resolution_notes'],
            'resolved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Alert resolved successfully',
            'alert' => $alert,
        ]);
    }

    /**
     * Dismiss an alert
     */
    public function dismissAlert(UtilizationAlert $alert): JsonResponse
    {
        $alert->update([
            'status' => 'dismissed',
            'resolved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Alert dismissed successfully',
        ]);
    }

    /**
     * Get utilization benchmarks
     */
    public function getBenchmarks(): JsonResponse
    {
        $benchmarks = UtilizationBenchmark::where('is_active', true)
            ->with('createdBy')
            ->orderBy('benchmark_type')
            ->orderBy('category')
            ->get();

        return response()->json([
            'benchmarks' => $benchmarks,
        ]);
    }

    /**
     * Create or update benchmark
     */
    public function storeBenchmark(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'benchmark_type' => 'required|string|in:industry,internal,target',
            'category' => 'required|string|in:vehicle_type,pool,overall',
            'category_value' => 'nullable|string',
            'target_utilization_min' => 'required|numeric|min:0|max:100',
            'target_utilization_max' => 'required|numeric|min:0|max:100|gte:target_utilization_min',
            'warning_threshold_low' => 'required|numeric|min:0|max:100|lt:target_utilization_min',
            'warning_threshold_high' => 'required|numeric|min:0|max:100|gt:target_utilization_max',
            'critical_threshold_low' => 'required|numeric|min:0|max:100|lt:warning_threshold_low',
            'critical_threshold_high' => 'required|numeric|min:0|max:100|gt:warning_threshold_high',
            'industry_average' => 'nullable|numeric|min:0|max:100',
            'best_practice' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        $benchmark = UtilizationBenchmark::create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Benchmark created successfully',
            'benchmark' => $benchmark->load('createdBy'),
        ]);
    }

    /**
     * Update benchmark
     */
    public function updateBenchmark(Request $request, UtilizationBenchmark $benchmark): JsonResponse
    {
        $validated = $request->validate([
            'target_utilization_min' => 'required|numeric|min:0|max:100',
            'target_utilization_max' => 'required|numeric|min:0|max:100|gte:target_utilization_min',
            'warning_threshold_low' => 'required|numeric|min:0|max:100|lt:target_utilization_min',
            'warning_threshold_high' => 'required|numeric|min:0|max:100|gt:target_utilization_max',
            'critical_threshold_low' => 'required|numeric|min:0|max:100|lt:warning_threshold_low',
            'critical_threshold_high' => 'required|numeric|min:0|max:100|gt:warning_threshold_high',
            'industry_average' => 'nullable|numeric|min:0|max:100',
            'best_practice' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $benchmark->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Benchmark updated successfully',
            'benchmark' => $benchmark,
        ]);
    }

    /**
     * Get historical utilization trends
     */
    public function getHistoricalTrends(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period' => 'required|string|in:3m,6m,12m,2y',
            'metric_type' => 'string|in:daily,weekly,monthly',
            'dimension' => 'string|in:time_based,distance_based,purpose_based,vehicle_type_based,pool_based',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'pool_id' => 'nullable|exists:pools,id',
            'vehicle_type' => 'nullable|string',
        ]);

        $query = UtilizationMetric::query();

        // Apply filters
        if (isset($validated['metric_type'])) {
            $query->where('metric_type', $validated['metric_type']);
        }

        if (isset($validated['dimension'])) {
            $query->where('dimension', $validated['dimension']);
        }

        if (isset($validated['vehicle_id'])) {
            $query->where('vehicle_id', $validated['vehicle_id']);
        }

        if (isset($validated['pool_id'])) {
            $query->where('pool_id', $validated['pool_id']);
        }

        if (isset($validated['vehicle_type'])) {
            $query->where('vehicle_type', $validated['vehicle_type']);
        }

        // Apply date range
        $startDate = match($validated['period']) {
            '3m' => now()->subMonths(3),
            '6m' => now()->subMonths(6),
            '12m' => now()->subMonths(12),
            '2y' => now()->subYears(2),
            default => now()->subMonths(6),
        };

        $trends = $query->where('metric_date', '>=', $startDate)
            ->orderBy('metric_date')
            ->get();

        return response()->json([
            'trends' => $trends,
            'period' => $validated['period'],
            'filters' => array_filter($validated, fn($key) => $key !== 'period', ARRAY_FILTER_USE_KEY),
        ]);
    }

    /**
     * Export utilization data
     */
    public function exportData(Request $request)
    {
        $validated = $request->validate([
            'period' => 'required|string|in:7d,30d,3m,6m,12m,1y',
            'format' => 'required|string|in:csv,excel',
            'include_recommendations' => 'boolean',
            'include_alerts' => 'boolean',
        ]);

        $metrics = $this->utilizationService->calculateUtilizationMetrics($validated['period']);
        
        $data = collect();
        
        // Add time-based metrics
        foreach ($metrics['time_based']['daily_patterns'] as $day) {
            $data->push([
                'Date' => $day['date'],
                'Day of Week' => $day['day_of_week'],
                'Vehicles Used' => $day['vehicles_used'],
                'Utilization Rate (%)' => $day['utilization_rate'],
                'Assignments Count' => $day['assignments_count'],
                'Total Hours' => $day['total_hours'],
            ]);
        }

        $filename = 'fleet-utilization-' . $validated['period'] . '-' . now()->format('Y-m-d');

        if ($validated['format'] === 'csv') {
            return response()->streamDownload(function () use ($data) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, array_keys($data->first()));
                
                foreach ($data as $row) {
                    fputcsv($handle, $row);
                }
                
                fclose($handle);
            }, $filename . '.csv');
        }

        // Excel export would be implemented here
        return response()->json(['message' => 'Excel export not yet implemented']);
    }

    /**
     * Get utilization summary for dashboard widgets
     */
    public function getSummary(Request $request): JsonResponse
    {
        $period = $request->input('period', '30d');
        $metrics = $this->utilizationService->calculateUtilizationMetrics($period);

        $summary = [
            'overall_utilization' => $metrics['efficiency_metrics']['overall_utilization_rate'],
            'time_efficiency' => $metrics['efficiency_metrics']['time_efficiency'],
            'fleet_productivity' => $metrics['efficiency_metrics']['fleet_productivity'],
            'active_alerts_count' => UtilizationAlert::where('status', 'active')->count(),
            'critical_alerts_count' => UtilizationAlert::where('status', 'active')
                ->where('severity', 'critical')->count(),
            'underutilized_vehicles' => collect($metrics['vehicle_type_based'])
                ->where('utilization_status', 'underutilized')->count(),
            'optimization_opportunities' => count($this->utilizationService
                ->generateOptimizationRecommendations($metrics)),
        ];

        return response()->json([
            'summary' => $summary,
            'period' => $period,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Bulk acknowledge alerts
     */
    public function bulkAcknowledgeAlerts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'alert_ids' => 'required|array',
            'alert_ids.*' => 'integer|exists:utilization_alerts,id',
            'notes' => 'nullable|string|max:1000',
        ]);

        $updated = UtilizationAlert::whereIn('id', $validated['alert_ids'])
            ->where('status', 'active')
            ->update([
                'status' => 'acknowledged',
                'acknowledged_by' => auth()->id(),
                'acknowledged_at' => now(),
                'resolution_notes' => $validated['notes'] ?? null,
            ]);

        return response()->json([
            'success' => true,
            'message' => "{$updated} alerts acknowledged successfully",
        ]);
    }
}