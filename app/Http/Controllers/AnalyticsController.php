<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function __construct(
        private AnalyticsService $analyticsService
    ) {}

    /**
     * Display the analytics dashboard
     */
    public function index(Request $request): Response
    {
        $period = $request->input('period', '30d');
        
        return Inertia::render('Analytics/Index', [
            'initialData' => [
                'fleet_utilization' => $this->analyticsService->getFleetUtilizationData($period),
                'cost_analysis' => $this->analyticsService->getCostAnalysisData('12m'),
                'request_trends' => $this->analyticsService->getRequestTrendsData('6m'),
                'real_time' => $this->analyticsService->getRealTimeAnalytics(),
            ],
            'period' => $period,
        ]);
    }

    /**
     * Get fleet utilization data
     */
    public function getFleetUtilization(Request $request): JsonResponse
    {
        $period = $request->input('period', '30d');
        
        $data = $this->analyticsService->getFleetUtilizationData($period);
        
        return response()->json([
            'data' => $data,
            'period' => $period,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get cost analysis data
     */
    public function getCostAnalysis(Request $request): JsonResponse
    {
        $period = $request->input('period', '12m');
        
        $data = $this->analyticsService->getCostAnalysisData($period);
        
        return response()->json([
            'data' => $data,
            'period' => $period,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get request trends data
     */
    public function getRequestTrends(Request $request): JsonResponse
    {
        $period = $request->input('period', '6m');
        
        $data = $this->analyticsService->getRequestTrendsData($period);
        
        return response()->json([
            'data' => $data,
            'period' => $period,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get driver performance data
     */
    public function getDriverPerformance(Request $request): JsonResponse
    {
        $period = $request->input('period', '6m');
        
        $data = $this->analyticsService->getDriverPerformanceData($period);
        
        return response()->json([
            'data' => $data,
            'period' => $period,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get vehicle performance data
     */
    public function getVehiclePerformance(Request $request): JsonResponse
    {
        $period = $request->input('period', '12m');
        
        $data = $this->analyticsService->getVehiclePerformanceData($period);
        
        return response()->json([
            'data' => $data,
            'period' => $period,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get real-time analytics data
     */
    public function getRealTimeData(): JsonResponse
    {
        $data = $this->analyticsService->getRealTimeAnalytics();
        
        return response()->json([
            'data' => $data,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get comparative analytics
     */
    public function getComparativeAnalytics(Request $request): JsonResponse
    {
        $currentPeriod = $request->input('current_period', '30d');
        $previousPeriod = $request->input('previous_period', '30d');
        
        $data = $this->analyticsService->getComparativeAnalytics($currentPeriod, $previousPeriod);
        
        return response()->json([
            'data' => $data,
            'current_period' => $currentPeriod,
            'previous_period' => $previousPeriod,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get chart data for specific chart type
     */
    public function getChartData(Request $request, string $chartType): JsonResponse
    {
        $period = $request->input('period', '30d');
        
        $data = match($chartType) {
            'fleet-utilization' => $this->analyticsService->getFleetUtilizationData($period),
            'cost-analysis' => $this->analyticsService->getCostAnalysisData($period),
            'request-trends' => $this->analyticsService->getRequestTrendsData($period),
            'driver-performance' => $this->analyticsService->getDriverPerformanceData($period),
            'vehicle-performance' => $this->analyticsService->getVehiclePerformanceData($period),
            'real-time' => $this->analyticsService->getRealTimeAnalytics(),
            default => ['error' => 'Invalid chart type'],
        };
        
        return response()->json([
            'chart_type' => $chartType,
            'data' => $data,
            'period' => $period,
            'generated_at' => now()->toISOString(),
        ]);
    }

    /**
     * Export chart data
     */
    public function exportChartData(Request $request, string $chartType): JsonResponse
    {
        $format = $request->input('format', 'json');
        $period = $request->input('period', '30d');
        
        $data = match($chartType) {
            'fleet-utilization' => $this->analyticsService->getFleetUtilizationData($period),
            'cost-analysis' => $this->analyticsService->getCostAnalysisData($period),
            'request-trends' => $this->analyticsService->getRequestTrendsData($period),
            'driver-performance' => $this->analyticsService->getDriverPerformanceData($period),
            'vehicle-performance' => $this->analyticsService->getVehiclePerformanceData($period),
            default => ['error' => 'Invalid chart type'],
        };
        
        // For now, return JSON. In production, you might want to implement CSV/Excel export
        return response()->json([
            'chart_type' => $chartType,
            'format' => $format,
            'data' => $data,
            'exported_at' => now()->toISOString(),
        ]);
    }

    /**
     * Get analytics summary for dashboard widgets
     */
    public function getSummary(Request $request): JsonResponse
    {
        $period = $request->input('period', '30d');
        
        $fleetData = $this->analyticsService->getFleetUtilizationData($period);
        $requestData = $this->analyticsService->getRequestTrendsData($period);
        $realTimeData = $this->analyticsService->getRealTimeAnalytics();
        
        return response()->json([
            'summary' => [
                'fleet_utilization' => $fleetData['summary'],
                'request_trends' => [
                    'total_requests' => $requestData['daily_trends']->sum('total_requests'),
                    'approval_rate' => $requestData['daily_trends']->avg('approval_rate'),
                    'urgent_requests' => $requestData['daily_trends']->sum('urgent_requests'),
                ],
                'real_time' => $realTimeData,
            ],
            'period' => $period,
            'generated_at' => now()->toISOString(),
        ]);
    }
}