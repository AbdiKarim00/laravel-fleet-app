<?php

namespace App\Http\Controllers\AssignmentManagement;

use App\Http\Controllers\Controller;
use App\Services\AssignmentManagement\AssignmentAnalyticsService;
use App\Services\AssignmentManagement\AssignmentReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;

/**
 * Assignment Reports & Analytics Controller
 * 
 * Handles the Assignment Reports & Analytics component (Component 6)
 * Following the driver page template pattern with SAP UI components.
 */
class AssignmentReportsController extends Controller
{
    public function __construct(
        private AssignmentAnalyticsService $analyticsService,
        private AssignmentReportService $reportService
    ) {}

    /**
     * Display the reports and analytics dashboard
     */
    public function index(Request $request): Response
    {
        // Get date range for analytics
        $dateRange = $this->getDateRange($request);

        // Get comprehensive analytics data
        $analyticsData = $this->analyticsService->getComprehensiveAnalytics([
            'start_date' => $dateRange['start_date'],
            'end_date' => $dateRange['end_date']
        ]);

        // Convert date strings to Carbon objects for service methods
        $startDate = Carbon::parse($dateRange['start_date']);
        $endDate = Carbon::parse($dateRange['end_date']);

        // Get key performance indicators
        $kpiMetrics = $this->analyticsService->getKPIMetrics($startDate, $endDate);

        // Get trend analysis
        $trendAnalysis = $this->analyticsService->getTrendAnalysis($startDate, $endDate);

        // Get departmental performance
        $departmentalData = $this->analyticsService->getDepartmentalPerformance($startDate, $endDate);

        // Get executive summary
        $executiveSummary = $this->reportService->getExecutiveSummary($dateRange);

        // Get available report templates
        $reportTemplates = $this->reportService->getAvailableReportTemplates();

        return Inertia::render('Assignment/Reports/Index', [
            'analyticsData' => $analyticsData,
            'kpiMetrics' => $kpiMetrics,
            'trendAnalysis' => $trendAnalysis,
            'departmentalData' => $departmentalData,
            'executiveSummary' => $executiveSummary,
            'reportTemplates' => $reportTemplates,
            'dateRange' => $dateRange,
            'filters' => $request->only(['period', 'department_id', 'report_type'])
        ]);
    }

    /**
     * Get analytics data for specific period
     */
    public function getAnalyticsData(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'metrics' => 'array',
            'department_id' => 'nullable|exists:departments,id',
            'granularity' => 'in:daily,weekly,monthly'
        ]);

        try {
            $analytics = $this->analyticsService->getAnalyticsData($validated);

            return response()->json([
                'success' => true,
                'analytics' => $analytics
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get analytics data: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Generate custom report
     */
    public function generateReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'template_id' => 'required|string',
            'parameters' => 'required|array',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'format' => 'required|in:pdf,excel,csv',
            'department_ids' => 'array',
            'include_charts' => 'boolean',
            'include_details' => 'boolean'
        ]);

        try {
            $report = $this->reportService->generateCustomReport($validated);

            return response()->json([
                'success' => true,
                'report' => $report,
                'download_url' => $report['download_url']
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get KPI dashboard data
     */
    public function getKPIDashboard(Request $request): JsonResponse
    {
        $dateRange = $this->getDateRange($request);

        try {
            $startDate = Carbon::parse($dateRange['start_date']);
            $endDate = Carbon::parse($dateRange['end_date']);
            $kpiData = $this->analyticsService->getKPIDashboard($startDate, $endDate);

            return response()->json([
                'success' => true,
                'kpi_data' => $kpiData
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get KPI data: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get performance benchmarks
     */
    public function getPerformanceBenchmarks(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'benchmark_type' => 'required|in:industry,historical,departmental',
            'metrics' => 'array',
            'period' => 'in:monthly,quarterly,yearly'
        ]);

        try {
            $benchmarks = $this->analyticsService->getPerformanceBenchmarks($validated);

            return response()->json([
                'success' => true,
                'benchmarks' => $benchmarks
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get benchmarks: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get trend analysis data
     */
    public function getTrendAnalysis(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'metric_type' => 'required|in:assignments,quality,efficiency,cost',
            'period' => 'required|in:30_days,90_days,6_months,1_year',
            'comparison_period' => 'nullable|in:previous_period,same_period_last_year'
        ]);

        try {
            $trendData = $this->analyticsService->getTrendAnalysisData($validated);

            return response()->json([
                'success' => true,
                'trend_data' => $trendData
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get trend analysis: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Export analytics data
     */
    public function exportAnalytics(Request $request)
    {
        $validated = $request->validate([
            'export_type' => 'required|in:full_analytics,kpi_summary,trend_report,executive_summary',
            'format' => 'required|in:pdf,excel,csv',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'include_charts' => 'boolean',
            'department_ids' => 'array'
        ]);

        try {
            $export = $this->reportService->exportAnalytics($validated);

            return response()->download($export['path'], $export['filename'])
                ->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get scheduled reports
     */
    public function getScheduledReports(Request $request): JsonResponse
    {
        try {
            $scheduledReports = $this->reportService->getScheduledReports();

            return response()->json([
                'success' => true,
                'scheduled_reports' => $scheduledReports
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get scheduled reports: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Create scheduled report
     */
    public function createScheduledReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'template_id' => 'required|string',
            'schedule_frequency' => 'required|in:daily,weekly,monthly,quarterly',
            'recipients' => 'required|array',
            'recipients.*' => 'email',
            'parameters' => 'required|array',
            'format' => 'required|in:pdf,excel',
            'is_active' => 'boolean'
        ]);

        try {
            $scheduledReport = $this->reportService->createScheduledReport($validated);

            return response()->json([
                'success' => true,
                'message' => 'Scheduled report created successfully',
                'scheduled_report' => $scheduledReport
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create scheduled report: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get cost analysis data
     */
    public function getCostAnalysis(Request $request): JsonResponse
    {
        $dateRange = $this->getDateRange($request);

        try {
            $startDate = Carbon::parse($dateRange['start_date']);
            $endDate = Carbon::parse($dateRange['end_date']);
            $costAnalysis = $this->analyticsService->getCostAnalysis($startDate, $endDate);

            return response()->json([
                'success' => true,
                'cost_analysis' => $costAnalysis
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get cost analysis: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get efficiency metrics
     */
    public function getEfficiencyMetrics(Request $request): JsonResponse
    {
        $dateRange = $this->getDateRange($request);

        try {
            $startDate = Carbon::parse($dateRange['start_date']);
            $endDate = Carbon::parse($dateRange['end_date']);
            $efficiency = $this->analyticsService->getEfficiencyMetrics($startDate, $endDate);

            return response()->json([
                'success' => true,
                'efficiency_metrics' => $efficiency
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get efficiency metrics: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Helper method to get date range from request
     */
    private function getDateRange(Request $request): array
    {
        $period = $request->get('period', '30_days');

        return match($period) {
            '7_days' => [
                'start_date' => Carbon::now()->subDays(7)->toDateString(),
                'end_date' => Carbon::now()->toDateString(),
                'period' => '7_days'
            ],
            '30_days' => [
                'start_date' => Carbon::now()->subDays(30)->toDateString(),
                'end_date' => Carbon::now()->toDateString(),
                'period' => '30_days'
            ],
            '90_days' => [
                'start_date' => Carbon::now()->subDays(90)->toDateString(),
                'end_date' => Carbon::now()->toDateString(),
                'period' => '90_days'
            ],
            '1_year' => [
                'start_date' => Carbon::now()->subYear()->toDateString(),
                'end_date' => Carbon::now()->toDateString(),
                'period' => '1_year'
            ],
            'custom' => [
                'start_date' => $request->get('start_date', Carbon::now()->subDays(30)->toDateString()),
                'end_date' => $request->get('end_date', Carbon::now()->toDateString()),
                'period' => 'custom'
            ],
            default => [
                'start_date' => Carbon::now()->subDays(30)->toDateString(),
                'end_date' => Carbon::now()->toDateString(),
                'period' => '30_days'
            ]
        };
    }
}