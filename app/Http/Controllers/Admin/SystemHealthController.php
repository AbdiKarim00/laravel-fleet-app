<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemHealthService;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class SystemHealthController extends Controller
{
    public function __construct(
        private SystemHealthService $systemHealthService,
        private ReportExportService $exportService
    ) {
        // Middleware is already applied at the route level
    }

    /**
     * Display the system health dashboard
     */
    public function index(): Response
    {
        try {
            $healthData = $this->systemHealthService->getSystemHealth();
            
            return Inertia::render('Admin/System/Health/Index', [
                'healthData' => $healthData,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/System/Health/Index', [
                'healthData' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load system health data: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Get current system health status (API endpoint)
     */
    public function health(): JsonResponse
    {
        try {
            $healthData = $this->systemHealthService->getSystemHealth();
            
            return response()->json([
                'success' => true,
                'data' => $healthData,
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve system health data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get system diagnostics information
     */
    public function diagnostics(): JsonResponse
    {
        try {
            $diagnostics = $this->systemHealthService->getSystemDiagnostics();
            
            return response()->json([
                'success' => true,
                'data' => $diagnostics,
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve system diagnostics',
                'error' => app()->environment('local') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Get real-time system metrics
     */
    public function metrics(Request $request): JsonResponse
    {
        try {
            $healthData = $this->systemHealthService->getSystemHealth();
            
            // Extract only the metrics requested
            $requestedMetrics = $request->get('metrics', []);
            if (!empty($requestedMetrics)) {
                $healthData = array_intersect_key($healthData, array_flip($requestedMetrics));
            }
            
            return response()->json([
                'success' => true,
                'data' => $healthData,
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve system metrics',
                'error' => app()->environment('local') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Perform system health check
     */
    public function check(): JsonResponse
    {
        try {
            $healthData = $this->systemHealthService->getSystemHealth();
            $overallStatus = $healthData['overall_status']['status'];
            
            $statusCode = match($overallStatus) {
                'healthy' => 200,
                'warning' => 200,
                'critical' => 503,
                default => 500,
            };
            
            return response()->json([
                'success' => $overallStatus !== 'critical',
                'status' => $overallStatus,
                'message' => $this->getStatusMessage($overallStatus),
                'data' => $healthData,
                'timestamp' => now()->toISOString(),
            ], $statusCode);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'status' => 'critical',
                'message' => 'System health check failed',
                'error' => app()->environment('local') ? $e->getMessage() : 'Internal server error',
                'timestamp' => now()->toISOString(),
            ], 500);
        }
    }

    /**
     * Get historical health data
     */
    public function history(Request $request): JsonResponse
    {
        $request->validate([
            'period' => 'sometimes|string|in:1h,6h,24h,7d,30d',
            'metric' => 'sometimes|string',
        ]);

        try {
            // This would typically fetch from a time-series database
            // For now, we'll return simulated historical data
            $period = $request->get('period', '24h');
            $metric = $request->get('metric', 'overall');
            
            $historicalData = $this->generateHistoricalData($period, $metric);
            
            return response()->json([
                'success' => true,
                'data' => $historicalData,
                'period' => $period,
                'metric' => $metric,
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve historical data',
                'error' => app()->environment('local') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Export system health report
     */
    public function export(Request $request)
    {
        $request->validate([
            'format' => 'required|string|in:excel,pdf,csv,json',
            'sections' => 'sometimes|array',
            'sections.*' => 'string|in:system_status,database,memory,cache,storage,performance,security,services',
            'date_range' => 'sometimes|string|in:7d,30d,90d,1y',
            'include_diagnostics' => 'sometimes|boolean',
        ]);

        try {
            $healthData = $this->systemHealthService->getSystemHealth();
            $format = $request->get('format');
            $sections = $request->get('sections', []);
            $includeDiagnostics = $request->boolean('include_diagnostics', false);
            
            // Add diagnostics if requested
            if ($includeDiagnostics) {
                $healthData['diagnostics'] = $this->systemHealthService->getSystemDiagnostics();
            }
            
            // Filter data based on requested sections
            if (!empty($sections)) {
                $filteredData = [];
                foreach ($sections as $section) {
                    if (isset($healthData[$section])) {
                        $filteredData[$section] = $healthData[$section];
                    }
                }
                $healthData = $filteredData;
            }
            
            // Check if there's data to export
            if (empty($healthData)) {
                return back()->withErrors([
                    'export' => 'No data available for the selected sections. Please select different sections or try again later.',
                ]);
            }
            
            $exportOptions = [
                'sections' => $sections,
                'date_range' => $request->get('date_range', '30d'),
                'include_diagnostics' => $includeDiagnostics,
            ];

            // Export based on format using ReportExportService
            $downloadUrl = match($format) {
                'excel' => $this->exportService->exportToExcel($healthData, 'system-health', $exportOptions),
                'pdf' => $this->exportService->exportToPdf($healthData, 'system-health', $exportOptions),
                'csv' => $this->exportService->exportToCsv($healthData, 'system-health', $exportOptions),
                'json' => $this->exportService->exportToJson($healthData, 'system-health', $exportOptions),
            };

            return back()->with([
                'success' => true,
                'download_url' => $downloadUrl,
                'format' => $format,
                'timestamp' => now()->toISOString(),
                'filename' => basename(parse_url($downloadUrl, PHP_URL_PATH)),
                'message' => 'System health report generated successfully.',
            ]);
        } catch (\Exception $e) {
            return back()->withErrors([
                'export' => 'Failed to export system health report: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Get status message based on overall status
     */
    private function getStatusMessage(string $status): string
    {
        return match($status) {
            'healthy' => 'All systems are operating normally',
            'warning' => 'Some systems require attention',
            'critical' => 'Critical issues detected - immediate attention required',
            default => 'Unknown system status',
        };
    }

    /**
     * Generate simulated historical data
     */
    private function generateHistoricalData(string $period, string $metric): array
    {
        $intervals = match($period) {
            '1h' => 12,   // 5-minute intervals
            '6h' => 36,   // 10-minute intervals
            '24h' => 48,  // 30-minute intervals
            '7d' => 168,  // 1-hour intervals
            '30d' => 120, // 6-hour intervals
            default => 24,
        };

        $data = [];
        $now = now();
        
        for ($i = $intervals; $i >= 0; $i--) {
            $timestamp = match($period) {
                '1h' => $now->copy()->subMinutes($i * 5),
                '6h' => $now->copy()->subMinutes($i * 10),
                '24h' => $now->copy()->subMinutes($i * 30),
                '7d' => $now->copy()->subHours($i),
                '30d' => $now->copy()->subHours($i * 6),
                default => $now->copy()->subHours($i),
            };
            
            $data[] = [
                'timestamp' => $timestamp->toISOString(),
                'value' => $this->generateMetricValue($metric),
                'status' => $this->generateRandomStatus(),
            ];
        }
        
        return $data;
    }

    /**
     * Get real system metric value
     */
    private function generateMetricValue(string $metric): float
    {
        return match($metric) {
            'cpu' => $this->getCpuUsage(),
            'memory' => $this->getMemoryUsage(),
            'disk' => $this->getDiskUsage(),
            'response_time' => $this->getAverageResponseTime(),
            default => 0,
        };
    }

    /**
     * Get real CPU usage percentage
     */
    private function getCpuUsage(): float
    {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return min(round($load[0] * 100 / 4, 2), 100); // Assuming 4 cores
        }
        return 0;
    }

    /**
     * Get real memory usage percentage
     */
    private function getMemoryUsage(): float
    {
        $memoryLimit = ini_get('memory_limit');
        if ($memoryLimit == -1) {
            return 0; // No limit
        }
        
        $memoryLimitBytes = $this->convertToBytes($memoryLimit);
        $memoryUsage = memory_get_usage(true);
        
        return round(($memoryUsage / $memoryLimitBytes) * 100, 2);
    }

    /**
     * Get real disk usage percentage
     */
    private function getDiskUsage(): float
    {
        try {
            $bytes = disk_free_space('/');
            $total = disk_total_space('/');
            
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
     * Get average response time from recent requests
     */
    private function getAverageResponseTime(): float
    {
        // Get from UserActivity table if available
        $avgDuration = \App\Models\UserActivity::where('created_at', '>=', now()->subHour())
            ->whereNotNull('duration_ms')
            ->avg('duration_ms');
        
        return $avgDuration ? round($avgDuration, 2) : 150; // Default fallback
    }

    /**
     * Convert memory limit string to bytes
     */
    private function convertToBytes($value): int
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
     * Generate random status for historical data
     */
    private function generateRandomStatus(): string
    {
        $statuses = ['healthy', 'healthy', 'healthy', 'warning', 'healthy'];
        return $statuses[array_rand($statuses)];
    }

    /**
     * Format export data based on requested format
     */
    private function formatExportData(array $data, string $format): array
    {
        switch ($format) {
            case 'csv':
                return $this->formatCsvData($data);
            case 'pdf':
                return $this->formatPdfData($data);
            default:
                return $data;
        }
    }

    /**
     * Format data for CSV export
     */
    private function formatCsvData(array $data): array
    {
        $csvData = [];
        $csvData[] = ['Component', 'Status', 'Details', 'Last Check'];
        
        foreach ($data as $component => $details) {
            if (is_array($details) && isset($details['status'])) {
                $csvData[] = [
                    ucfirst(str_replace('_', ' ', $component)),
                    $details['status'],
                    json_encode($details),
                    $details['last_check'] ?? 'N/A',
                ];
            }
        }
        
        return $csvData;
    }

    /**
     * Display database monitoring dashboard
     */
    public function database(): Response
    {
        try {
            $databaseMetrics = $this->systemHealthService->getDatabaseMetrics();
            
            return Inertia::render('Admin/System/Database/Index', [
                'databaseMetrics' => $databaseMetrics,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/System/Database/Index', [
                'databaseMetrics' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load database metrics: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Get database overview (API endpoint)
     */
    public function databaseOverview(): JsonResponse
    {
        try {
            $databaseMetrics = $this->systemHealthService->getDatabaseMetrics();
            
            return response()->json([
                'success' => true,
                'data' => $databaseMetrics,
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve database metrics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display system resources monitoring dashboard
     */
    public function resources(): Response
    {
        try {
            $resourceMetrics = $this->systemHealthService->getResourceMetrics();
            
            return Inertia::render('Admin/System/Resources/Index', [
                'resourceMetrics' => $resourceMetrics,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/System/Resources/Index', [
                'resourceMetrics' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load resource metrics: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display database query performance page
     */
    public function queries(): Response
    {
        try {
            $queryMetrics = $this->systemHealthService->getQueryMetrics();
            
            return Inertia::render('Admin/Database/Queries/Index', [
                'queryMetrics' => $queryMetrics,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/Database/Queries/Index', [
                'queryMetrics' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load query metrics: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display database backup management page
     */
    public function backups(): Response
    {
        try {
            $backupMetrics = $this->systemHealthService->getBackupMetrics();
            
            return Inertia::render('Admin/Database/Backups/Index', [
                'backupMetrics' => $backupMetrics,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/Database/Backups/Index', [
                'backupMetrics' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load backup metrics: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display database migration status page
     */
    public function migrations(): Response
    {
        try {
            $migrationStatus = $this->systemHealthService->getMigrationStatus();
            
            return Inertia::render('Admin/Database/Migrations/Index', [
                'migrationStatus' => $migrationStatus,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/Database/Migrations/Index', [
                'migrationStatus' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load migration status: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Format data for PDF export
     */
    private function formatPdfData(array $data): array
    {
        return [
            'title' => 'System Health Report',
            'generated_at' => now()->toDateTimeString(),
            'data' => $data,
        ];
    }
}