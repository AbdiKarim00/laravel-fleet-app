<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EmailFailureMonitoringService;
use App\Services\EmailRetryService;
use Illuminate\Http\Request;

class EmailMonitoringController extends Controller
{
    protected EmailFailureMonitoringService $monitoringService;
    protected EmailRetryService $retryService;

    public function __construct(
        EmailFailureMonitoringService $monitoringService,
        EmailRetryService $retryService
    ) {
        $this->middleware('auth');
        $this->middleware('admin');
        $this->monitoringService = $monitoringService;
        $this->retryService = $retryService;
    }

    /**
     * Show email failure dashboard
     */
    public function index()
    {
        $statistics = $this->monitoringService->getFailureStatistics();
        $recentFailures = $this->monitoringService->getRecentFailures();
        $unresolvedFailures = $this->monitoringService->getUnresolvedFailures();

        return view('admin.email-monitoring.index', compact(
            'statistics',
            'recentFailures',
            'unresolvedFailures'
        ));
    }

    /**
     * Get email failure data for AJAX requests
     */
    public function getFailureData()
    {
        return response()->json([
            'statistics' => $this->monitoringService->getFailureStatistics(),
            'recent_failures' => $this->monitoringService->getRecentFailures(),
            'unresolved_failures' => $this->monitoringService->getUnresolvedFailures(),
        ]);
    }

    /**
     * Mark a failure as resolved
     */
    public function resolveFailure(Request $request)
    {
        $request->validate([
            'failure_id' => 'required|string',
        ]);

        $this->monitoringService->markFailureAsResolved($request->failure_id);

        return response()->json(['success' => true]);
    }

    /**
     * Retry a failed email
     */
    public function retryEmail(Request $request)
    {
        $request->validate([
            'failure_id' => 'required|string',
        ]);

        $result = $this->retryService->retryFailedEmail($request->failure_id);

        return response()->json($result);
    }

    /**
     * Cleanup old failures
     */
    public function cleanup()
    {
        $this->monitoringService->cleanupOldFailures();

        return redirect()->route('admin.email-monitoring.index')
            ->with('success', 'Old email failures cleaned up successfully');
    }
}