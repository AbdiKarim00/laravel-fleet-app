<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportExportService;
use App\Models\LoginAttempt;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SecurityAuditController extends Controller
{
    public function __construct(
        private ReportExportService $exportService
    ) {
        // Middleware is already applied at the route level
    }

    /**
     * Display the security audit dashboard
     */
    public function index(): Response
    {
        try {
            $auditData = $this->getAuditData();
            
            return Inertia::render('Admin/Security/Audit', [
                'auditData' => $auditData,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Admin/Security/Audit', [
                'auditData' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load audit data: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Get audit data via API (for refresh functionality)
     */
    public function api(): JsonResponse
    {
        try {
            $auditData = $this->getAuditData();
            
            return response()->json([
                'success' => true,
                'data' => $auditData,
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve audit data',
                'error' => app()->environment('local') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Export security audit report
     */
    public function export(Request $request)
    {
        $request->validate([
            'format' => 'required|string|in:excel,pdf,csv,json',
            'sections' => 'sometimes|array',
            'sections.*' => 'string|in:login_attempts,access_changes,system_events,user_activities,security_alerts',
            'date_range' => 'sometimes|string|in:7d,30d,90d,1y',
            'severity' => 'sometimes|string|in:low,medium,high,critical',
        ]);

        try {
            $auditData = $this->getAuditData();
            $format = $request->get('format');
            $sections = $request->get('sections', []);
            $dateRange = $request->get('date_range', '30d');
            $severity = $request->get('severity');
            
            // Filter data based on requested sections
            if (!empty($sections)) {
                $filteredData = [];
                foreach ($sections as $section) {
                    if (isset($auditData[$section])) {
                        $filteredData[$section] = $auditData[$section];
                    }
                }
                $auditData = $filteredData;
            }
            
            // Filter by severity if specified
            if ($severity) {
                $auditData = $this->filterBySeverity($auditData, $severity);
            }
            
            // Check if there's data to export
            if (empty($auditData)) {
                return back()->withErrors([
                    'export' => 'No audit data available for the selected criteria. Please adjust your filters and try again.',
                ]);
            }
            
            $exportOptions = [
                'sections' => $sections,
                'date_range' => $dateRange,
                'severity' => $severity,
            ];

            // Export based on format using ReportExportService
            $downloadUrl = match($format) {
                'excel' => $this->exportService->exportToExcel($auditData, 'security-audit', $exportOptions),
                'pdf' => $this->exportService->exportToPdf($auditData, 'security-audit', $exportOptions),
                'csv' => $this->exportService->exportToCsv($auditData, 'security-audit', $exportOptions),
                'json' => $this->exportService->exportToJson($auditData, 'security-audit', $exportOptions),
            };

            return back()->with([
                'success' => true,
                'download_url' => $downloadUrl,
                'format' => $format,
                'timestamp' => now()->toISOString(),
                'filename' => basename(parse_url($downloadUrl, PHP_URL_PATH)),
                'message' => 'Security audit report generated successfully.',
            ]);
        } catch (\Exception $e) {
            return back()->withErrors([
                'export' => 'Failed to export security audit report: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Get comprehensive audit data
     */
    private function getAuditData(): array
    {
        return [
            'summary' => $this->getAuditSummary(),
            'login_attempts' => $this->getLoginAttempts(),
            'security_alerts' => $this->getSecurityAlerts(),
            'access_changes' => [], // Placeholder for now
            'user_activities' => [], // Placeholder for now
        ];
    }

    /**
     * Get audit summary statistics
     */
    private function getAuditSummary(): array
    {
        $today = Carbon::today();

        return [
            'total_events_today' => SecurityEvent::whereDate('created_at', $today)->count(),
            'total_events_week' => SecurityEvent::where('created_at', '>=', Carbon::today()->subWeek())->count(),
            'total_events_month' => SecurityEvent::where('created_at', '>=', Carbon::today()->subMonth())->count(),
            'failed_logins_today' => $this->getFailedLoginCount($today),
            'security_alerts_active' => $this->getActiveSecurityAlerts(),
            'high_risk_events' => $this->getHighRiskEventCount(),
        ];
    }

    /**
     * Get recent login attempts
     */
    private function getLoginAttempts(): array
    {
        return LoginAttempt::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($attempt) {
                return [
                    'id' => $attempt->id,
                    'user_email' => $attempt->email,
                    'user_name' => $attempt->user?->name,
                    'ip_address' => $attempt->ip_address,
                    'status' => $attempt->status,
                    'failure_reason' => $attempt->failure_reason,
                    'timestamp' => $attempt->created_at->toISOString(),
                    'user_agent' => $attempt->user_agent,
                    'session_id' => $attempt->session_id,
                    'metadata' => $attempt->metadata,
                ];
            })
            ->toArray();
    }



    /**
     * Get active security alerts
     */
    private function getSecurityAlerts(): array
    {
        return SecurityEvent::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'type' => $event->event_type,
                    'event_type_label' => $event->event_type_label,
                    'severity' => $event->severity,
                    'severity_color' => $event->severity_color,
                    'title' => $event->event_type_label,
                    'description' => $event->details['description'] ?? 'Security event detected',
                    'user_id' => $event->user_id,
                    'user_name' => $event->user?->name,
                    'user_email' => $event->user?->email,
                    'ip_address' => $event->ip_address,
                    'user_agent' => $event->user_agent,
                    'status' => $event->resolved ? 'resolved' : 'active',
                    'resolved' => $event->resolved,
                    'resolved_at' => $event->resolved_at?->toISOString(),
                    'resolved_by' => $event->resolvedBy?->name,
                    'details' => $event->details,
                    'created_at' => $event->created_at->toISOString(),
                ];
            })
            ->toArray();
    }

    /**
     * Helper methods for statistics
     */
    private function getEventCount(Carbon $since): int
    {
        return SecurityEvent::where('created_at', '>=', $since)->count();
    }

    private function getFailedLoginCount(Carbon $since): int
    {
        return LoginAttempt::failed()
            ->where('created_at', '>=', $since)
            ->count();
    }

    private function getActiveSecurityAlerts(): int
    {
        return SecurityEvent::unresolved()->count();
    }

    private function getHighRiskEventCount(): int
    {
        return SecurityEvent::unresolved()
            ->whereIn('severity', ['high', 'critical'])
            ->count();
    }

    /**
     * Filter audit data by severity level
     */
    private function filterBySeverity(array $data, string $severity): array
    {
        $filtered = [];
        
        foreach ($data as $section => $items) {
            if (is_array($items)) {
                $filtered[$section] = array_filter($items, function ($item) use ($severity) {
                    return isset($item['severity']) && $item['severity'] === $severity;
                });
            }
        }
        
        return $filtered;
    }
}