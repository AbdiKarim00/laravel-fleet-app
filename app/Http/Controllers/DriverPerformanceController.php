<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\PerformanceRecord;
use App\Models\PerformanceReview;
use App\Models\PerformanceImprovement;
use App\Models\Vehicle;
use App\Services\DriverPerformanceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class DriverPerformanceController extends Controller
{
    protected DriverPerformanceService $performanceService;

    public function __construct(DriverPerformanceService $performanceService)
    {
        $this->performanceService = $performanceService;
    }

    /**
     * Display performance dashboard
     */
    public function index(Request $request)
    {
        $fleetStats = $this->performanceService->getFleetPerformanceStats();
        
        return Inertia::render('Performance/Dashboard', [
            'fleetStats' => $fleetStats,
            'performanceCategories' => DriverPerformanceService::PERFORMANCE_CATEGORIES,
            'severityLevels' => DriverPerformanceService::SEVERITY_LEVELS,
        ]);
    }

    /**
     * Display driver performance records
     */
    public function records(Request $request)
    {
        $query = PerformanceRecord::with(['driver', 'vehicle', 'recordedBy', 'resolvedBy']);

        // Apply filters
        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->where('incident_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('incident_date', '<=', $request->date_to);
        }

        $records = $query->orderBy('incident_date', 'desc')->paginate(20);

        $drivers = Driver::where('is_active', true)->select('id', 'name')->get();
        $vehicles = Vehicle::select('id', 'registration_number', 'make', 'model')->get();

        return Inertia::render('Performance/Records', [
            'records' => $records,
            'drivers' => $drivers,
            'vehicles' => $vehicles,
            'filters' => $request->only(['driver_id', 'category', 'severity', 'status', 'date_from', 'date_to']),
            'performanceCategories' => DriverPerformanceService::PERFORMANCE_CATEGORIES,
            'severityLevels' => DriverPerformanceService::SEVERITY_LEVELS,
        ]);
    }

    /**
     * Show create performance record form
     */
    public function createRecord(Request $request)
    {
        $drivers = Driver::where('is_active', true)->select('id', 'name', 'personal_number')->get();
        $vehicles = Vehicle::select('id', 'registration_number', 'make', 'model')->get();

        return Inertia::render('Performance/CreateRecord', [
            'drivers' => $drivers,
            'vehicles' => $vehicles,
            'performanceCategories' => DriverPerformanceService::PERFORMANCE_CATEGORIES,
            'severityLevels' => DriverPerformanceService::SEVERITY_LEVELS,
            'preselectedDriver' => $request->get('driver_id'),
        ]);
    }

    /**
     * Store performance record
     */
    public function storeRecord(Request $request)
    {
        $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'category' => 'required|string',
            'subcategory' => 'nullable|string',
            'type' => 'required|in:incident,commendation,observation,violation',
            'severity' => 'required|string',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'incident_date' => 'required|date',
            'location' => 'nullable|string|max:255',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'witness_names' => 'nullable|string',
            'police_report_number' => 'nullable|string|max:100',
            'insurance_claim_number' => 'nullable|string|max:100',
            'cost_impact' => 'nullable|numeric|min:0',
            'corrective_action' => 'nullable|string',
            'follow_up_required' => 'boolean',
            'follow_up_date' => 'nullable|date|after:today',
        ]);

        $driver = Driver::findOrFail($request->driver_id);
        
        $record = $this->performanceService->createPerformanceRecord($driver, $request->all());

        return redirect()->route('performance.records')
            ->with('success', 'Performance record created successfully.');
    }

    /**
     * Show performance record details
     */
    public function showRecord(PerformanceRecord $record)
    {
        $record->load(['driver', 'vehicle', 'recordedBy', 'resolvedBy']);

        return Inertia::render('Performance/ShowRecord', [
            'record' => $record,
            'performanceCategories' => DriverPerformanceService::PERFORMANCE_CATEGORIES,
            'severityLevels' => DriverPerformanceService::SEVERITY_LEVELS,
        ]);
    }

    /**
     * Update performance record
     */
    public function updateRecord(Request $request, PerformanceRecord $record)
    {
        $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
            'corrective_action' => 'nullable|string',
            'resolution_notes' => 'nullable|string',
            'follow_up_date' => 'nullable|date',
        ]);

        $updateData = $request->only(['status', 'corrective_action', 'resolution_notes', 'follow_up_date']);

        if ($request->status === 'resolved') {
            $updateData['resolved_at'] = Carbon::now();
            $updateData['resolved_by'] = auth()->id();
        }

        $record->update($updateData);

        return redirect()->back()->with('success', 'Performance record updated successfully.');
    }

    /**
     * Display driver performance profile
     */
    public function driverProfile(Driver $driver, Request $request)
    {
        $months = $request->get('months', 12);
        $performanceStats = $this->performanceService->getDriverPerformanceStats($driver, $months);

        $activeImprovementPlan = PerformanceImprovement::where('driver_id', $driver->id)
            ->where('status', 'active')
            ->with(['supervisor', 'createdBy'])
            ->first();

        $recentReviews = PerformanceReview::where('driver_id', $driver->id)
            ->with('reviewer')
            ->orderBy('review_period_end', 'desc')
            ->limit(3)
            ->get();

        return Inertia::render('Performance/DriverProfile', [
            'driver' => $driver,
            'performanceStats' => $performanceStats,
            'activeImprovementPlan' => $activeImprovementPlan,
            'recentReviews' => $recentReviews,
            'months' => $months,
            'performanceCategories' => DriverPerformanceService::PERFORMANCE_CATEGORIES,
            'severityLevels' => DriverPerformanceService::SEVERITY_LEVELS,
        ]);
    }

    /**
     * Display performance reviews
     */
    public function reviews(Request $request)
    {
        $query = PerformanceReview::with(['driver', 'reviewer']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }

        $reviews = $query->orderBy('review_period_end', 'desc')->paginate(20);

        $drivers = Driver::where('is_active', true)->select('id', 'name')->get();

        return Inertia::render('Performance/Reviews', [
            'reviews' => $reviews,
            'drivers' => $drivers,
            'filters' => $request->only(['status', 'driver_id']),
        ]);
    }

    /**
     * Create performance review
     */
    public function createReview(Request $request)
    {
        $drivers = Driver::where('is_active', true)->select('id', 'name', 'personal_number')->get();

        return Inertia::render('Performance/CreateReview', [
            'drivers' => $drivers,
            'preselectedDriver' => $request->get('driver_id'),
        ]);
    }

    /**
     * Store performance review
     */
    public function storeReview(Request $request)
    {
        $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'review_period_start' => 'required|date',
            'review_period_end' => 'required|date|after:review_period_start',
            'strengths' => 'required|array|min:1',
            'improvement_areas' => 'required|array|min:1',
            'goals' => 'required|array|min:1',
            'supervisor_comments' => 'required|string',
        ]);

        $driver = Driver::findOrFail($request->driver_id);
        
        $review = $this->performanceService->generatePerformanceReview($driver, $request->all());

        return redirect()->route('performance.reviews')
            ->with('success', 'Performance review created successfully.');
    }

    /**
     * Display improvement plans
     */
    public function improvementPlans(Request $request)
    {
        $query = PerformanceImprovement::with(['driver', 'supervisor', 'createdBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }

        if ($request->filled('supervisor_id')) {
            $query->where('assigned_supervisor', $request->supervisor_id);
        }

        $plans = $query->orderBy('target_completion_date')->paginate(20);

        $drivers = Driver::where('is_active', true)->select('id', 'name')->get();
        $supervisors = \App\Models\User::whereHas('roles', function($q) {
            $q->whereIn('name', ['transport_officer', 'operational_admin', 'system_admin']);
        })->select('id', 'name')->get();

        return Inertia::render('Performance/ImprovementPlans', [
            'plans' => $plans,
            'drivers' => $drivers,
            'supervisors' => $supervisors,
            'filters' => $request->only(['status', 'driver_id', 'supervisor_id']),
        ]);
    }

    /**
     * Create improvement plan
     */
    public function createImprovementPlan(Request $request)
    {
        $drivers = Driver::where('is_active', true)->select('id', 'name', 'personal_number')->get();
        $supervisors = \App\Models\User::whereHas('roles', function($q) {
            $q->whereIn('name', ['transport_officer', 'operational_admin', 'system_admin']);
        })->select('id', 'name')->get();

        return Inertia::render('Performance/CreateImprovementPlan', [
            'drivers' => $drivers,
            'supervisors' => $supervisors,
            'preselectedDriver' => $request->get('driver_id'),
            'performanceCategories' => DriverPerformanceService::PERFORMANCE_CATEGORIES,
        ]);
    }

    /**
     * Store improvement plan
     */
    public function storeImprovementPlan(Request $request)
    {
        $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'improvement_areas' => 'required|array|min:1',
            'goals' => 'required|array|min:1',
            'action_items' => 'required|array|min:1',
            'target_completion_date' => 'required|date|after:today',
            'assigned_supervisor' => 'required|exists:users,id',
        ]);

        $driver = Driver::findOrFail($request->driver_id);
        
        $plan = $this->performanceService->createImprovementPlan($driver, $request->all());

        return redirect()->route('performance.improvement-plans')
            ->with('success', 'Performance improvement plan created successfully.');
    }

    /**
     * Update improvement plan progress
     */
    public function updateImprovementPlan(Request $request, PerformanceImprovement $plan)
    {
        $request->validate([
            'action_items' => 'required|array',
            'progress_note' => 'nullable|string',
            'status' => 'required|in:active,completed,cancelled',
        ]);

        $plan->update(['action_items' => $request->action_items]);

        if ($request->filled('progress_note')) {
            $plan->addProgressNote($request->progress_note);
        }

        if ($request->status === 'completed') {
            $plan->markCompleted($request->completion_notes);
        } else {
            $plan->update(['status' => $request->status]);
        }

        return redirect()->back()->with('success', 'Improvement plan updated successfully.');
    }

    /**
     * Export performance data
     */
    public function export(Request $request)
    {
        $type = $request->get('type', 'records');
        $filename = 'performance_' . $type . '_' . Carbon::now()->format('Y-m-d') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($type, $request) {
            $file = fopen('php://output', 'w');
            
            if ($type === 'records') {
                $this->exportPerformanceRecords($file, $request);
            } elseif ($type === 'reviews') {
                $this->exportPerformanceReviews($file, $request);
            } elseif ($type === 'fleet-summary') {
                $this->exportFleetSummary($file, $request);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Private export methods
     */
    private function exportPerformanceRecords($file, Request $request): void
    {
        fputcsv($file, [
            'Driver Name',
            'Personal Number',
            'Category',
            'Subcategory',
            'Type',
            'Severity',
            'Title',
            'Incident Date',
            'Location',
            'Vehicle',
            'Performance Points',
            'Status',
            'Cost Impact',
            'Recorded By',
            'Recorded Date'
        ]);

        $query = PerformanceRecord::with(['driver', 'vehicle', 'recordedBy']);
        
        // Apply same filters as index
        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        $records = $query->orderBy('incident_date', 'desc')->get();

        foreach ($records as $record) {
            fputcsv($file, [
                $record->driver->name,
                $record->driver->personal_number,
                $record->category,
                $record->subcategory,
                $record->type,
                $record->severity,
                $record->title,
                $record->incident_date ? Carbon::parse($record->incident_date)->format('Y-m-d') : '',
                $record->location,
                $record->vehicle ? $record->vehicle->registration_number : '',
                $record->performance_points,
                $record->status,
                $record->cost_impact ?? 0,
                $record->recordedBy->name ?? '',
                $record->created_at->format('Y-m-d H:i')
            ]);
        }
    }

    private function exportPerformanceReviews($file, Request $request): void
    {
        fputcsv($file, [
            'Driver Name',
            'Review Period',
            'Overall Score',
            'Performance Grade',
            'Status',
            'Reviewer',
            'Completed Date'
        ]);

        $reviews = PerformanceReview::with(['driver', 'reviewer'])->get();

        foreach ($reviews as $review) {
            fputcsv($file, [
                $review->driver->name,
                $review->review_period,
                $review->overall_score,
                $review->performance_grade,
                $review->status,
                $review->reviewer->name,
                $review->completed_at ? $review->completed_at->format('Y-m-d') : ''
            ]);
        }
    }

    private function exportFleetSummary($file, Request $request): void
    {
        $fleetStats = $this->performanceService->getFleetPerformanceStats();

        fputcsv($file, ['Fleet Performance Summary']);
        fputcsv($file, ['Generated on: ' . Carbon::now()->format('Y-m-d H:i')]);
        fputcsv($file, []);

        fputcsv($file, ['Metric', 'Value']);
        fputcsv($file, ['Total Drivers', $fleetStats['total_drivers']]);
        fputcsv($file, ['Total Incidents', $fleetStats['total_incidents']]);
        fputcsv($file, ['Average Score', $fleetStats['average_score']]);
        fputcsv($file, ['Safety Score', $fleetStats['safety_metrics']['safety_score']]);
        fputcsv($file, ['Total Cost Impact', '$' . number_format($fleetStats['cost_impact'], 2)]);
        fputcsv($file, []);

        fputcsv($file, ['Top Performers']);
        fputcsv($file, ['Driver Name', 'Score']);
        foreach ($fleetStats['top_performers'] as $performer) {
            fputcsv($file, [$performer['driver']->name, $performer['score']]);
        }
    }
}