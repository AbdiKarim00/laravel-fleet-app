<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ScheduledReport;
use App\Services\ReportGenerationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController extends Controller
{
    public function __construct(
        private ReportGenerationService $reportService
    ) {}

    /**
     * Display the reports dashboard
     */
    public function index(Request $request): Response
    {
        $reports = Report::with('generatedBy')
            ->where('generated_by', auth()->id())
            ->latest()
            ->paginate(10);

        $scheduledReports = ScheduledReport::where('created_by', auth()->id())
            ->latest()
            ->get();

        $templates = $this->reportService->getReportTemplates();

        return Inertia::render('Reports/Index', [
            'reports' => $reports,
            'scheduledReports' => $scheduledReports,
            'templates' => $templates,
        ]);
    }

    /**
     * Generate a new report
     */
    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|string',
            'format' => 'required|in:pdf,excel,csv',
            'period' => 'required|string',
            'filters' => 'array',
            'title' => 'string|max:255',
        ]);

        try {
            $result = $this->reportService->generateReport($validated);

            return response()->json([
                'success' => true,
                'report' => $result['report'],
                'download_url' => $result['report']->download_url,
                'message' => 'Report generated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download a report
     */
    public function download(Report $report)
    {
        if ($report->generated_by !== auth()->id()) {
            abort(403, 'Unauthorized access to report');
        }

        if (!$report->file_path || !Storage::disk('public')->exists($report->file_path)) {
            abort(404, 'Report file not found');
        }

        if ($report->isExpired()) {
            abort(410, 'Report has expired');
        }

        return Storage::disk('public')->download(
            $report->file_path,
            $report->title . '.' . $report->format
        );
    }

    /**
     * Delete a report
     */
    public function destroy(Report $report): JsonResponse
    {
        if ($report->generated_by !== auth()->id()) {
            abort(403, 'Unauthorized access to report');
        }

        // Delete file if exists
        if ($report->file_path && Storage::disk('public')->exists($report->file_path)) {
            Storage::disk('public')->delete($report->file_path);
        }

        $report->delete();

        return response()->json([
            'success' => true,
            'message' => 'Report deleted successfully',
        ]);
    }

    /**
     * Get report templates
     */
    public function templates(): JsonResponse
    {
        $templates = $this->reportService->getReportTemplates();

        return response()->json([
            'templates' => $templates,
        ]);
    }

    /**
     * Get template details
     */
    public function templateDetails(string $templateId): JsonResponse
    {
        $templates = $this->reportService->getReportTemplates();
        $template = $templates->firstWhere('id', $templateId);

        if (!$template) {
            return response()->json([
                'success' => false,
                'message' => 'Template not found',
            ], 404);
        }

        return response()->json([
            'template' => $template,
        ]);
    }

    /**
     * Schedule a report
     */
    public function schedule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'schedule' => 'required|string', // cron expression
            'format' => 'required|in:pdf,excel,csv',
            'recipients' => 'array',
            'recipients.*' => 'email',
            'report_parameters' => 'array',
        ]);

        try {
            $scheduledReport = $this->reportService->scheduleReport($validated);

            return response()->json([
                'success' => true,
                'scheduled_report' => $scheduledReport,
                'message' => 'Report scheduled successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to schedule report: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update scheduled report
     */
    public function updateScheduled(Request $request, ScheduledReport $scheduledReport): JsonResponse
    {
        if ($scheduledReport->created_by !== auth()->id()) {
            abort(403, 'Unauthorized access to scheduled report');
        }

        $validated = $request->validate([
            'name' => 'string|max:255',
            'schedule' => 'string',
            'format' => 'in:pdf,excel,csv',
            'recipients' => 'array',
            'recipients.*' => 'email',
            'is_active' => 'boolean',
            'report_parameters' => 'array',
        ]);

        $scheduledReport->update($validated);

        return response()->json([
            'success' => true,
            'scheduled_report' => $scheduledReport,
            'message' => 'Scheduled report updated successfully',
        ]);
    }

    /**
     * Delete scheduled report
     */
    public function destroyScheduled(ScheduledReport $scheduledReport): JsonResponse
    {
        if ($scheduledReport->created_by !== auth()->id()) {
            abort(403, 'Unauthorized access to scheduled report');
        }

        $scheduledReport->delete();

        return response()->json([
            'success' => true,
            'message' => 'Scheduled report deleted successfully',
        ]);
    }

    /**
     * Get report history
     */
    public function history(Request $request): JsonResponse
    {
        $query = Report::with('generatedBy')
            ->where('generated_by', auth()->id());

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from')) {
            $query->where('generated_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('generated_at', '<=', $request->date_to);
        }

        $reports = $query->latest('generated_at')
            ->paginate($request->per_page ?? 15);

        return response()->json($reports);
    }

    /**
     * Get report statistics
     */
    public function statistics(): JsonResponse
    {
        $stats = [
            'total_reports' => Report::where('generated_by', auth()->id())->count(),
            'reports_this_month' => Report::where('generated_by', auth()->id())
                ->whereMonth('generated_at', now()->month)
                ->count(),
            'scheduled_reports' => ScheduledReport::where('created_by', auth()->id())
                ->where('is_active', true)
                ->count(),
            'report_types' => Report::where('generated_by', auth()->id())
                ->selectRaw('type, COUNT(*) as count')
                ->groupBy('type')
                ->pluck('count', 'type'),
            'recent_activity' => Report::where('generated_by', auth()->id())
                ->latest('generated_at')
                ->limit(5)
                ->get(['id', 'title', 'type', 'status', 'generated_at']),
        ];

        return response()->json($stats);
    }

    /**
     * Preview report data (without generating file)
     */
    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|string',
            'period' => 'required|string',
            'filters' => 'array',
        ]);

        try {
            // Generate report data without creating file
            $parameters = array_merge($validated, ['format' => 'preview']);
            $result = $this->reportService->generateReport($parameters);

            return response()->json([
                'success' => true,
                'preview_data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate preview: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bulk delete reports
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'report_ids' => 'required|array',
            'report_ids.*' => 'integer|exists:reports,id',
        ]);

        $reports = Report::whereIn('id', $validated['report_ids'])
            ->where('generated_by', auth()->id())
            ->get();

        foreach ($reports as $report) {
            // Delete file if exists
            if ($report->file_path && Storage::disk('public')->exists($report->file_path)) {
                Storage::disk('public')->delete($report->file_path);
            }
            $report->delete();
        }

        return response()->json([
            'success' => true,
            'message' => count($reports) . ' reports deleted successfully',
        ]);
    }

    /**
     * Export report list
     */
    public function exportList(Request $request)
    {
        $reports = Report::with('generatedBy')
            ->where('generated_by', auth()->id())
            ->get();

        $data = $reports->map(function ($report) {
            return [
                'ID' => $report->id,
                'Title' => $report->title,
                'Type' => ucwords(str_replace('_', ' ', $report->type)),
                'Format' => strtoupper($report->format),
                'Status' => ucfirst($report->status),
                'Generated At' => $report->generated_at->format('Y-m-d H:i:s'),
                'File Size' => $report->file_size_human,
            ];
        });

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, array_keys($data->first()));
            
            foreach ($data as $row) {
                fputcsv($handle, $row);
            }
            
            fclose($handle);
        }, 'reports-list-' . now()->format('Y-m-d') . '.csv');
    }
}