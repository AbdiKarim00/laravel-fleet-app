<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SupportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Log;

class SupportController extends Controller
{
    public function __construct(
        private SupportService $supportService
    ) {
        // Middleware is already applied at the route level
    }

    /**
     * Display the support dashboard
     */
    public function index(): Response
    {
        try {
            $supportSummary = $this->supportService->getSupportSummary();
            
            return Inertia::render('Admin/Support/Index', [
                'supportSummary' => $supportSummary,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load support summary', ['error' => $e->getMessage()]);
            
            return Inertia::render('Admin/Support/Index', [
                'supportSummary' => null,
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load support summary: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display system logs with filtering and resolution options
     */
    public function logs(Request $request): Response
    {
        try {
            $filters = $request->only(['level', 'date', 'search', 'limit']);
            $logsData = $this->supportService->getSystemLogs($filters);
            
            return Inertia::render('Admin/Support/Logs/Index', [
                'logsData' => $logsData,
                'filters' => $filters,
                'resolutionActions' => $this->supportService->getLogResolutionActions(),
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load system logs', ['error' => $e->getMessage()]);
            
            return Inertia::render('Admin/Support/Logs/Index', [
                'logsData' => null,
                'filters' => $filters ?? [],
                'resolutionActions' => [],
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load system logs: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display error tracking with resolution workflows
     */
    public function errors(): Response
    {
        try {
            $errorData = $this->supportService->getErrorTracking();
            $resolutionWorkflows = $this->supportService->getErrorResolutionWorkflows();
            
            return Inertia::render('Admin/Support/Errors/Index', [
                'errorData' => $errorData,
                'resolutionWorkflows' => $resolutionWorkflows,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load error tracking', ['error' => $e->getMessage()]);
            
            return Inertia::render('Admin/Support/Errors/Index', [
                'errorData' => null,
                'resolutionWorkflows' => [],
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load error tracking: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display support tickets with resolution tracking
     */
    public function tickets(): Response
    {
        try {
            $ticketsData = $this->supportService->getSupportTickets();
            $resolutionTemplates = $this->supportService->getResolutionTemplates();
            
            return Inertia::render('Admin/Support/Tickets/Index', [
                'ticketsData' => $ticketsData,
                'resolutionTemplates' => $resolutionTemplates,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load support tickets', ['error' => $e->getMessage()]);
            
            return Inertia::render('Admin/Support/Tickets/Index', [
                'ticketsData' => null,
                'resolutionTemplates' => [],
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load support tickets: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display system diagnostics with automated resolution
     */
    public function diagnostics(): Response
    {
        try {
            $diagnosticsData = $this->supportService->getSystemDiagnostics();
            $autoFixOptions = $this->supportService->getAutoFixOptions();
            
            return Inertia::render('Admin/Support/Diagnostics/Index', [
                'diagnosticsData' => $diagnosticsData,
                'autoFixOptions' => $autoFixOptions,
                'lastUpdated' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load system diagnostics', ['error' => $e->getMessage()]);
            
            return Inertia::render('Admin/Support/Diagnostics/Index', [
                'diagnosticsData' => null,
                'autoFixOptions' => [],
                'lastUpdated' => now()->toISOString(),
                'error' => 'Failed to load system diagnostics: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Execute resolution action for logs
     */
    public function executeLogResolution(Request $request)
    {
        $request->validate([
            'action' => 'required|string|in:clear_logs,rotate_logs,fix_permissions,restart_services',
            'parameters' => 'sometimes|array',
        ]);

        try {
            $result = $this->supportService->executeLogResolution(
                $request->action,
                $request->parameters ?? []
            );
            
            return redirect()->back()->with('success', 'Resolution action executed successfully');
        } catch (\Exception $e) {
            Log::error('Failed to execute log resolution', [
                'action' => $request->action,
                'error' => $e->getMessage()
            ]);
            
            return redirect()->back()->with('error', 'Failed to execute resolution action: ' . $e->getMessage());
        }
    }

    /**
     * Execute error resolution workflow
     */
    public function executeErrorResolution(Request $request): JsonResponse
    {
        $request->validate([
            'workflow_id' => 'required|string',
            'error_id' => 'sometimes|string',
            'parameters' => 'sometimes|array',
        ]);

        try {
            $result = $this->supportService->executeErrorResolution(
                $request->workflow_id,
                $request->error_id,
                $request->parameters ?? []
            );
            
            return response()->json([
                'success' => true,
                'message' => 'Error resolution workflow executed successfully',
                'result' => $result,
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to execute error resolution', [
                'workflow_id' => $request->workflow_id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to execute error resolution workflow',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Run automated system diagnostics and fixes
     */
    public function runDiagnostics(Request $request)
    {
        $request->validate([
            'tests' => 'sometimes|array',
            'tests.*' => 'string|in:database,cache,storage,mail,queue,permissions,performance',
            'auto_fix' => 'sometimes|boolean',
        ]);

        try {
            $results = $this->supportService->runDiagnostics(
                $request->tests ?? [],
                $request->boolean('auto_fix', false)
            );
            
            // Count results
            $totalTests = count($results);
            $passedTests = count(array_filter($results, fn($result) => $result['status'] === 'passed'));
            $failedTests = $totalTests - $passedTests;
            $autoFixedCount = count(array_filter($results, fn($result) => $result['auto_fixed'] ?? false));
            
            // Create success message
            $message = "Diagnostics completed: {$passedTests}/{$totalTests} tests passed";
            if ($autoFixedCount > 0) {
                $message .= ", {$autoFixedCount} issues auto-fixed";
            }
            if ($failedTests > 0) {
                $message .= ", {$failedTests} issues require attention";
            }
            
            return redirect()->back()->with([
                'success' => $message,
                'diagnostic_results' => $results,
                'diagnostic_timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to run diagnostics', ['error' => $e->getMessage()]);
            
            return redirect()->back()->with('error', 'Failed to run diagnostics: ' . $e->getMessage());
        }
    }

    /**
     * Create support ticket with resolution tracking
     */
    public function createTicket(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|string|in:low,medium,high,critical',
            'category' => 'required|string|in:bug,feature,support,maintenance,security',
            'affected_system' => 'sometimes|string',
            'steps_to_reproduce' => 'sometimes|string',
        ]);

        try {
            $ticket = $this->supportService->createSupportTicket([
                'title' => $request->title,
                'description' => $request->description,
                'priority' => $request->priority,
                'category' => $request->category,
                'affected_system' => $request->affected_system,
                'steps_to_reproduce' => $request->steps_to_reproduce,
                'user_id' => auth()->id(),
                'status' => 'open',
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Support ticket created successfully',
                'ticket' => $ticket,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create support ticket', ['error' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create support ticket',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update support ticket with resolution progress
     */
    public function updateTicket(Request $request, int $ticketId): JsonResponse
    {
        $request->validate([
            'status' => 'sometimes|string|in:open,in_progress,resolved,closed',
            'priority' => 'sometimes|string|in:low,medium,high,critical',
            'resolution_notes' => 'sometimes|string',
            'resolution_steps' => 'sometimes|array',
            'time_spent' => 'sometimes|integer|min:0',
        ]);

        try {
            $ticket = $this->supportService->updateSupportTicket($ticketId, [
                'status' => $request->status,
                'priority' => $request->priority,
                'resolution_notes' => $request->resolution_notes,
                'resolution_steps' => $request->resolution_steps,
                'time_spent' => $request->time_spent,
                'updated_by' => auth()->id(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Support ticket updated successfully',
                'ticket' => $ticket,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update support ticket', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update support ticket',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download log files
     */
    public function downloadLog(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse|JsonResponse
    {
        $request->validate([
            'file' => 'required|string',
            'date' => 'sometimes|date',
        ]);

        try {
            $logFile = $this->supportService->getLogFile($request->file, $request->date);
            
            if (!$logFile || !file_exists($logFile)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Log file not found',
                ], 404);
            }

            return response()->download($logFile);
        } catch (\Exception $e) {
            Log::error('Failed to download log file', ['error' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to download log file',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Clear log files with safety checks
     */
    public function clearLogs(Request $request)
    {
        $request->validate([
            'level' => 'sometimes|string|in:emergency,alert,critical,error,warning,notice,info,debug',
            'older_than_days' => 'sometimes|integer|min:1|max:365',
            'backup_before_clear' => 'sometimes|boolean',
        ]);

        try {
            $result = $this->supportService->clearLogs(
                $request->level,
                $request->older_than_days ?? 30,
                $request->boolean('backup_before_clear', true)
            );
            
            $message = "Logs cleared successfully. Files cleared: {$result['files_cleared']}, Space freed: {$result['space_freed']}";
            if ($result['backup_created']) {
                $message .= " (Backup created)";
            }
            
            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Failed to clear logs', ['error' => $e->getMessage()]);
            
            return redirect()->back()->with('error', 'Failed to clear logs: ' . $e->getMessage());
        }
    }

    /**
     * Export system information for support
     */
    public function exportSystemInfo(): JsonResponse
    {
        try {
            $systemInfo = $this->supportService->exportSystemInformation();
            
            return response()->json([
                'success' => true,
                'system_info' => $systemInfo,
                'exported_at' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to export system information', ['error' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to export system information',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}