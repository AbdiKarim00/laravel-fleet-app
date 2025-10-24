<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WorkflowMonitoringService;
use Illuminate\Http\Request;

class WorkflowMonitoringController extends Controller
{
    protected WorkflowMonitoringService $monitoringService;

    public function __construct(WorkflowMonitoringService $monitoringService)
    {
        $this->middleware('auth');
        $this->middleware('admin');
        $this->monitoringService = $monitoringService;
    }

    /**
     * Show workflow monitoring dashboard
     */
    public function index()
    {
        $healthStatus = $this->monitoringService->monitorWorkflowHealth();
        $alerts = $this->monitoringService->getUnresolvedAlerts();
        $healthReport = $this->monitoringService->generateHealthReport();

        return view('admin.workflow-monitoring.index', compact(
            'healthStatus',
            'alerts',
            'healthReport'
        ));
    }

    /**
     * Get workflow health data for AJAX
     */
    public function getHealthData()
    {
        return response()->json([
            'health' => $this->monitoringService->monitorWorkflowHealth(),
            'alerts' => $this->monitoringService->getUnresolvedAlerts(),
        ]);
    }

    /**
     * Acknowledge an alert
     */
    public function acknowledgeAlert(Request $request)
    {
        $request->validate([
            'alert_id' => 'required|string',
        ]);

        $this->monitoringService->acknowledgeAlert($request->alert_id);

        return response()->json(['success' => true]);
    }

    /**
     * Resolve an alert
     */
    public function resolveAlert(Request $request)
    {
        $request->validate([
            'alert_id' => 'required|string',
        ]);

        $this->monitoringService->resolveAlert($request->alert_id);

        return response()->json(['success' => true]);
    }

    /**
     * Generate and download health report
     */
    public function downloadHealthReport()
    {
        $report = $this->monitoringService->generateHealthReport();
        
        $filename = 'workflow-health-report-' . now()->format('Y-m-d-H-i-s') . '.json';
        
        return response()->json($report)
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }
}