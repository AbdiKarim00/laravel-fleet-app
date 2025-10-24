<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemReportsService;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class SystemReportsController extends Controller
{
    public function __construct(
        private SystemReportsService $systemReportsService,
        private ReportExportService $exportService
    ) {
        // Middleware is already applied at the route level
    }

    /**
     * Display the system reports dashboard
     */
    public function index(): Response
    {
        try {
            $reportsSummary = $this->systemReportsService->getReportsSummary();
            
            return Inertia::render('Admin/Reports/Index', [
                'reportsSummary' => $reportsSummary,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/Reports/Index', [
                'reportsSummary' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load reports summary: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display usage analytics report
     */
    public function usage(): Response
    {
        try {
            $usageData = $this->systemReportsService->getUsageAnalytics();
            
            return Inertia::render('Admin/Reports/Usage/Index', [
                'usageData' => $usageData,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/Reports/Usage/Index', [
                'usageData' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load usage analytics: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display error reports
     */
    public function errors(): Response
    {
        try {
            $errorData = $this->systemReportsService->getErrorReports();
            
            return Inertia::render('Admin/Reports/Errors/Index', [
                'errorData' => $errorData,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/Reports/Errors/Index', [
                'errorData' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load error reports: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display performance reports
     */
    public function performance(): Response
    {
        try {
            $performanceData = $this->systemReportsService->getPerformanceReports();
            
            return Inertia::render('Admin/Reports/Performance/Index', [
                'performanceData' => $performanceData,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/Reports/Performance/Index', [
                'performanceData' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load performance reports: ' . $e->getMessage(),
            ]);
        }
    }
    
    /**
     * Get user growth chart data
     */
    public function getUserGrowthChart(): JsonResponse
    {
        try {
            $chartData = $this->systemReportsService->getUserGrowthChartData();
            
            return response()->json([
                'success' => true,
                'data' => $chartData,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load user growth chart data: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    /**
     * Get security events chart data
     */
    public function getSecurityEventsChart(): JsonResponse
    {
        try {
            $chartData = $this->systemReportsService->getSecurityEventsChartData();
            
            return response()->json([
                'success' => true,
                'data' => $chartData,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load security events chart data: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    /**
     * Get memory usage chart data
     */
    public function getMemoryUsageChart(): JsonResponse
    {
        try {
            $chartData = $this->systemReportsService->getMemoryUsageChartData();
            
            return response()->json([
                'success' => true,
                'data' => $chartData,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load memory usage chart data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display security reports
     */
    public function security(): Response
    {
        try {
            $securityData = $this->systemReportsService->getSecurityReports();
            
            return Inertia::render('Admin/Reports/Security/Index', [
                'securityData' => $securityData,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/Reports/Security/Index', [
                'securityData' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load security reports: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle export with standardized response
     */
    private function handleExport(Request $request, array $data, string $reportType, array $customValidation = [])
    {
        $defaultRules = [
            'format' => 'required|string|in:excel,pdf,csv,json',
            'sections' => 'sometimes|array',
            'date_range' => 'sometimes|string|in:7d,30d,90d,1y',
        ];

        $rules = array_merge($defaultRules, $customValidation);
        $request->validate($rules);

        try {
            $format = $request->get('format');
            $sections = $request->get('sections', []);
            $dateRange = $request->get('date_range', '30d');
            
            $exportOptions = [
                'sections' => $sections,
                'date_range' => $dateRange,
            ];

            // Filter data based on requested sections if provided
            if (!empty($sections)) {
                $filteredData = [];
                foreach ($sections as $section) {
                    if (isset($data[$section])) {
                        $filteredData[$section] = $data[$section];
                    }
                }
                $data = $filteredData;
            }

            // Export based on format
            $downloadUrl = match($format) {
                'excel' => $this->exportService->exportToExcel($data, $reportType, $exportOptions),
                'pdf' => $this->exportService->exportToPdf($data, $reportType, $exportOptions),
                'csv' => $this->exportService->exportToCsv($data, $reportType, $exportOptions),
                'json' => $this->exportService->exportToJson($data, $reportType, $exportOptions),
            };



            return back()->with('flash', [
                'success' => true,
                'download_url' => $downloadUrl,
                'format' => $format,
                'timestamp' => now()->toISOString(),
                'filename' => basename(parse_url($downloadUrl, PHP_URL_PATH)),
                'message' => "Export completed successfully",
                'file_size' => $this->getFileSize($downloadUrl),
                'record_count' => $this->getRecordCount($data),
            ]);
        } catch (\Exception $e) {
            return back()->withErrors([
                'export' => "Failed to export {$reportType}: " . $e->getMessage(),
            ]);
        }
    }

    /**
     * Get file size for export
     */
    private function getFileSize(string $downloadUrl): string
    {
        try {
            $path = parse_url($downloadUrl, PHP_URL_PATH);
            $filename = basename($path);
            $fullPath = storage_path('app/public/' . $filename);
            
            if (file_exists($fullPath)) {
                $bytes = filesize($fullPath);
                return $this->formatBytes($bytes);
            }
        } catch (\Exception $e) {
            // Ignore errors
        }
        
        return 'Unknown';
    }

    /**
     * Get record count from data
     */
    private function getRecordCount(array $data): int
    {
        $count = 0;
        
        foreach ($data as $section) {
            if (is_array($section)) {
                $count += count($section);
            }
        }
        
        return $count;
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Export performance report
     */
    public function exportPerformance(Request $request)
    {
        $performanceData = $this->systemReportsService->getPerformanceReports();
        
        return $this->handleExport(
            $request,
            $performanceData,
            'performance',
            ['sections.*' => 'string|in:response_times,database_performance,memory_usage,cpu_utilization']
        );
    }

    /**
     * Export usage analytics report
     */
    public function exportUsage(Request $request)
    {
        $usageData = $this->systemReportsService->getUsageAnalytics();
        
        return $this->handleExport(
            $request,
            $usageData,
            'usage'
        );
    }

    /**
     * Export error reports
     */
    public function exportErrors(Request $request)
    {
        $errorData = $this->systemReportsService->getErrorReports();
        
        return $this->handleExport(
            $request,
            $errorData,
            'errors',
            ['severity' => 'sometimes|string|in:low,medium,high,critical']
        );
    }

    /**
     * Export security reports
     */
    public function exportSecurity(Request $request)
    {
        $securityData = $this->systemReportsService->getSecurityReports();
        
        return $this->handleExport(
            $request,
            $securityData,
            'security'
        );
    }

    /**
     * Get real-time usage metrics
     */
    public function usageMetrics(): JsonResponse
    {
        try {
            $metrics = $this->systemReportsService->getRealTimeUsageMetrics();
            
            return response()->json([
                'success' => true,
                'data' => $metrics,
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve usage metrics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get historical user growth data for charts.
     */
    public function getUserGrowthData(Request $request): JsonResponse
    {
        $days = $request->query('days', 7);
        try {
            $data = $this->systemReportsService->getHistoricalUserGrowth((int)$days);
            return response()->json(['success' => true, 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to retrieve user growth data: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get historical security events data for charts.
     */
    public function getSecurityEventsData(Request $request): JsonResponse
    {
        $days = $request->query('days', 7);
        try {
            $data = $this->systemReportsService->getHistoricalSecurityEvents((int)$days);
            return response()->json(['success' => true, 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to retrieve security events data: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get historical memory usage data for charts.
     */
    public function getMemoryUsageData(Request $request): JsonResponse
    {
        $days = $request->query('days', 7);
        try {
            $data = $this->systemReportsService->getHistoricalMemoryUsage((int)$days);
            return response()->json(['success' => true, 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to retrieve memory usage data: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get budget tracking data for charts.
     */
    public function getBudgetTrackingData(Request $request): JsonResponse
    {
        try {
            $data = $this->systemReportsService->getBudgetTrackingData();
            return response()->json(['success' => true, 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to retrieve budget tracking data: ' . $e->getMessage()], 500);
        }
    }
}