<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Assignment;
use App\Models\DriverAvailability;
use App\Models\AssignmentRequest;
use App\Services\DriverAssignmentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class DriverAssignmentManagementController extends Controller
{
    protected DriverAssignmentService $assignmentService;

    public function __construct(DriverAssignmentService $assignmentService)
    {
        $this->assignmentService = $assignmentService;
    }

    /**
     * Display assignment management dashboard
     */
    public function index(Request $request)
    {
        $query = Assignment::with(['driver', 'vehicle', 'assignedBy']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }

        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        if ($request->filled('date_from')) {
            $query->where('start_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('end_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('purpose', 'like', '%' . $search . '%')
                    ->orWhereHas('driver', fn($q) => $q->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('vehicle', fn($q) => $q->where('registration_number', 'like', '%' . $search . '%'));
            });
        }

        // Apply sorting
        $sortColumn = $request->get('sort', 'start_date');
        $sortDirection = $request->get('direction', 'desc');
        
        $validSortColumns = ['start_date', 'end_date', 'priority', 'status', 'driver_id', 'vehicle_id'];
        if (!in_array($sortColumn, $validSortColumns)) {
            $sortColumn = 'start_date';
        }

        $assignments = $query->orderBy($sortColumn, $sortDirection)->paginate(10);

        $dashboardData = $this->assignmentService->getAvailabilityDashboard();
        
        $drivers = Driver::select('id', 'name')->get();
        $vehicles = Vehicle::select('id', 'make_model', 'registration_number')->get();

        return Inertia::render('DriverAssignment/Dashboard', [
            'dashboardData' => $dashboardData,
            'assignments' => $assignments,
            'filters' => $request->only(['status', 'priority', 'driver_id', 'vehicle_id', 'date_from', 'date_to', 'search', 'sort', 'direction']),
            'availabilityStatuses' => DriverAssignmentService::AVAILABILITY_STATUSES,
            'assignmentPriorities' => DriverAssignmentService::ASSIGNMENT_PRIORITIES,
            'driversList' => $drivers,
            'vehiclesList' => $vehicles,
        ]);
    }

    /**
     * Display driver availability management
     */
    public function availability(Request $request)
    {
        $status = $request->get('status', 'all');
        
        if ($status === 'all') {
            $drivers = Driver::where('is_active', true)
                ->with(['driverAvailability' => function($query) {
                    $query->current()->latest();
                }])
                ->get();
        } else {
            $drivers = $this->assignmentService->getDriversByAvailabilityStatus($status);
        }

        $availabilityStats = [];
        foreach (DriverAssignmentService::AVAILABILITY_STATUSES as $statusKey => $config) {
            $count = $this->assignmentService->getDriversByAvailabilityStatus($statusKey)->count();
            $availabilityStats[$statusKey] = [
                'name' => $config['name'],
                'count' => $count,
                'color' => $config['color']
            ];
        }

        return Inertia::render('DriverAssignment/Availability', [
            'drivers' => $drivers,
            'availabilityStats' => $availabilityStats,
            'currentStatus' => $status,
            'availabilityStatuses' => DriverAssignmentService::AVAILABILITY_STATUSES,
        ]);
    }

    /**
     * Update driver availability
     */
    public function updateAvailability(Request $request, Driver $driver)
    {
        $request->validate([
            'status' => 'required|in:available,on_leave,sick_leave,suspended,training,inactive',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $this->assignmentService->updateDriverAvailability($driver, $request->status, $request->all());

        return redirect()->back()->with('success', 'Driver availability updated successfully.');
    }

    /**
     * Display current assignments
     */
    public function currentAssignments(Request $request)
    {
        $assignments = $this->assignmentService->getCurrentAssignments();

        // Apply filters
        if ($request->filled('driver_search')) {
            $search = $request->driver_search;
            $assignments = $assignments->filter(function($assignment) use ($search) {
                return stripos($assignment->driver->name, $search) !== false ||
                       stripos($assignment->driver->personal_number, $search) !== false;
            });
        }

        if ($request->filled('vehicle_search')) {
            $search = $request->vehicle_search;
            $assignments = $assignments->filter(function($assignment) use ($search) {
                return stripos($assignment->vehicle->registration_number, $search) !== false ||
                       stripos($assignment->vehicle->make . ' ' . $assignment->vehicle->model, $search) !== false;
            });
        }

        if ($request->filled('priority')) {
            $assignments = $assignments->where('priority', $request->priority);
        }

        return Inertia::render('DriverAssignment/CurrentAssignments', [
            'assignments' => $assignments->values(),
            'filters' => $request->only(['driver_search', 'vehicle_search', 'priority']),
            'assignmentPriorities' => DriverAssignmentService::ASSIGNMENT_PRIORITIES,
        ]);
    }

    /**
     * Display assignment history
     */
    public function history(Request $request)
    {
        $filters = $request->only(['driver_id', 'vehicle_id', 'status', 'date_from', 'date_to']);
        $historyData = $this->assignmentService->getAssignmentHistory($filters);

        $drivers = Driver::where('is_active', true)->select('id', 'name', 'personal_number')->get();
        $vehicles = Vehicle::select('id', 'registration_number', 'make_model')->get();

        return Inertia::render('DriverAssignment/History', [
            'historyData' => $historyData,
            'drivers' => $drivers,
            'vehicles' => $vehicles,
        ]);
    }

    /**
     * Display workload analytics
     */
    public function workloadAnalytics(Request $request)
    {
        $workloadData = $this->assignmentService->getDriverWorkloadAnalytics();

        return Inertia::render('DriverAssignment/WorkloadAnalytics', [
            'workloadData' => $workloadData,
        ]);
    }

    /**
     * Show create assignment form
     */
    public function createAssignment(Request $request)
    {
        $availableDrivers = $this->assignmentService->getDriversByAvailabilityStatus('available');
        $availableVehicles = Vehicle::whereDoesntHave('activeAssignments')->get();

        $preselectedDriver = $request->get('driver_id');
        $preselectedVehicle = $request->get('vehicle_id');

        // Get optimal driver suggestions if vehicle is preselected
        $driverSuggestions = [];
        if ($preselectedVehicle) {
            $vehicle = Vehicle::find($preselectedVehicle);
            if ($vehicle) {
                $driverSuggestions = $this->assignmentService->getOptimalDriverSuggestions($vehicle);
            }
        }

        return Inertia::render('DriverAssignment/CreateAssignment', [
            'availableDrivers' => $availableDrivers,
            'availableVehicles' => $availableVehicles,
            'driverSuggestions' => $driverSuggestions,
            'preselectedDriver' => $preselectedDriver,
            'preselectedVehicle' => $preselectedVehicle,
            'assignmentPriorities' => DriverAssignmentService::ASSIGNMENT_PRIORITIES,
        ]);
    }

    /**
     * Store new assignment
     */
    public function storeAssignment(Request $request)
    {
        $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'start_date' => 'required|date',
            'expected_end_date' => 'nullable|date|after:start_date',
            'purpose' => 'required|string|max:255',
            'priority' => 'required|in:low,normal,high,urgent,emergency',
            'notes' => 'nullable|string|max:1000',
            'initial_mileage' => 'nullable|integer|min:0',
            'fuel_level_start' => 'nullable|integer|min:0|max:100',
        ]);

        try {
            $assignment = $this->assignmentService->createAssignment($request->all());

            return redirect()->route('driver-assignment.current-assignments')
                ->with('success', 'Assignment created successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Show assignment details
     */
    public function showAssignment(Assignment $assignment)
    {
        $assignment->load([
            'driver' => function($query) {
                $query->with(['emergencyContacts' => function($q) {
                    $q->where('is_primary', true);
                }]);
            },
            'vehicle',
            'assignedBy',
            'endedBy'
        ]);

        return Inertia::render('DriverAssignment/ShowAssignment', [
            'assignment' => $assignment,
        ]);
    }

    /**
     * Show end assignment form
     */
    public function endAssignmentForm(Assignment $assignment)
    {
        $assignment->load(['driver', 'vehicle']);

        return Inertia::render('DriverAssignment/EndAssignment', [
            'assignment' => $assignment,
        ]);
    }

    /**
     * End assignment
     */
    public function endAssignment(Request $request, Assignment $assignment)
    {
        $request->validate([
            'end_date' => 'required|date|after_or_equal:' . $assignment->start_date,
            'end_reason' => 'required|string|max:255',
            'end_notes' => 'nullable|string|max:1000',
            'final_mileage' => 'nullable|integer|min:' . ($assignment->initial_mileage ?? 0),
            'fuel_level_end' => 'nullable|integer|min:0|max:100',
            'condition_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $this->assignmentService->endAssignment($assignment, $request->all());

            return redirect()->route('driver-assignment.current-assignments')
                ->with('success', 'Assignment ended successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Get driver suggestions for vehicle
     */
    public function getDriverSuggestions(Request $request, Vehicle $vehicle)
    {
        $criteria = $request->only(['priority', 'start_date', 'duration']);
        $suggestions = $this->assignmentService->getOptimalDriverSuggestions($vehicle, $criteria);

        return response()->json([
            'suggestions' => $suggestions->take(10),
        ]);
    }

    /**
     * Display assignment requests
     */
    public function requests(Request $request)
    {
        $query = AssignmentRequest::with(['requestedBy', 'driver', 'vehicle', 'approvedBy']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('requested_by')) {
            $query->where('requested_by', $request->requested_by);
        }

        $requests = $query->orderByRaw("CASE 
                WHEN priority = 'emergency' THEN 5 
                WHEN priority = 'urgent' THEN 4 
                WHEN priority = 'high' THEN 3 
                WHEN priority = 'normal' THEN 2 
                WHEN priority = 'low' THEN 1 
                ELSE 0 END DESC")
                         ->orderBy('created_at', 'desc')
                         ->paginate(20);

        $requesters = \App\Models\User::select('id', 'name')->get();

        return Inertia::render('DriverAssignment/Requests', [
            'requests' => $requests,
            'requesters' => $requesters,
            'filters' => $request->only(['status', 'priority', 'requested_by']),
            'assignmentPriorities' => DriverAssignmentService::ASSIGNMENT_PRIORITIES,
        ]);
    }

    /**
     * Approve assignment request
     */
    public function approveRequest(Request $request, AssignmentRequest $assignmentRequest)
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            // Create the assignment
            $assignment = $this->assignmentService->createAssignment([
                'driver_id' => $assignmentRequest->driver_id,
                'vehicle_id' => $assignmentRequest->vehicle_id,
                'start_date' => $assignmentRequest->requested_start_date,
                'expected_end_date' => $assignmentRequest->requested_end_date,
                'purpose' => $assignmentRequest->purpose,
                'priority' => $assignmentRequest->priority,
                'notes' => $request->notes,
            ]);

            // Update request status
            $assignmentRequest->approve(auth()->id(), $request->notes);
            $assignmentRequest->update(['assignment_id' => $assignment->id]);

            return redirect()->back()->with('success', 'Assignment request approved and assignment created.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Reject assignment request
     */
    public function rejectRequest(Request $request, AssignmentRequest $assignmentRequest)
    {
        $request->validate([
            'rejected_reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        $assignmentRequest->reject(auth()->id(), $request->rejected_reason, $request->notes);

        return redirect()->back()->with('success', 'Assignment request rejected.');
    }

    /**
     * Export assignment data
     */
    public function export(Request $request)
    {
        $type = $request->get('type', 'current');
        $filename = 'driver_assignments_' . $type . '_' . Carbon::now()->format('Y-m-d') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($type, $request) {
            $file = fopen('php://output', 'w');
            
            if ($type === 'current') {
                $this->exportCurrentAssignments($file);
            } elseif ($type === 'history') {
                $this->exportAssignmentHistory($file, $request);
            } elseif ($type === 'workload') {
                $this->exportWorkloadAnalytics($file);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Private export methods
     */
    private function exportCurrentAssignments($file): void
    {
        fputcsv($file, [
            'Driver Name',
            'Personal Number',
            'Vehicle',
            'Registration',
            'Start Date',
            'Duration (Days)',
            'Priority',
            'Purpose',
            'Assigned By',
            'Workload Score'
        ]);

        $assignments = $this->assignmentService->getCurrentAssignments();

        foreach ($assignments as $assignment) {
            fputcsv($file, [
                $assignment->driver->name,
                $assignment->driver->personal_number,
                $assignment->vehicle->make . ' ' . $assignment->vehicle->model,
                $assignment->vehicle->registration_number,
                Carbon::parse($assignment->start_date)->format('Y-m-d'),
                $assignment->duration_days,
                ucfirst($assignment->priority),
                $assignment->purpose,
                $assignment->assignedBy->name ?? '',
                $assignment->workload_score
            ]);
        }
    }

    private function exportAssignmentHistory($file, Request $request): void
    {
        fputcsv($file, [
            'Driver Name',
            'Vehicle',
            'Start Date',
            'End Date',
            'Duration (Days)',
            'Status',
            'Priority',
            'Purpose',
            'End Reason',
            'Assigned By'
        ]);

        $filters = $request->only(['driver_id', 'vehicle_id', 'status', 'date_from', 'date_to']);
        $historyData = $this->assignmentService->getAssignmentHistory($filters);

        foreach ($historyData['assignments'] as $assignment) {
            $duration = $assignment->end_date ? 
                Carbon::parse($assignment->start_date)->diffInDays($assignment->end_date) : 
                Carbon::parse($assignment->start_date)->diffInDays(Carbon::now());

            fputcsv($file, [
                $assignment->driver->name,
                $assignment->vehicle->make . ' ' . $assignment->vehicle->model,
                Carbon::parse($assignment->start_date)->format('Y-m-d'),
                $assignment->end_date ? Carbon::parse($assignment->end_date)->format('Y-m-d') : 'Ongoing',
                $duration,
                ucfirst($assignment->status),
                ucfirst($assignment->priority),
                $assignment->purpose,
                $assignment->end_reason ?? '',
                $assignment->assignedBy->name ?? ''
            ]);
        }
    }

    private function exportWorkloadAnalytics($file): void
    {
        fputcsv($file, [
            'Driver Name',
            'Personal Number',
            'Workload Score',
            'Utilization Rate (%)',
            'Performance Score',
            'Current Assignment',
            'Assignments This Month',
            'Average Duration (Days)',
            'Workload Category'
        ]);

        $workloadData = $this->assignmentService->getDriverWorkloadAnalytics();

        foreach ($workloadData['drivers'] as $driverData) {
            fputcsv($file, [
                $driverData['driver']->name,
                $driverData['driver']->personal_number,
                $driverData['workload_score'],
                $driverData['utilization_rate'],
                $driverData['performance_score'],
                $driverData['current_assignment'] ? 
                    $driverData['current_assignment']->vehicle->registration_number : 'None',
                $driverData['assignments_this_month'],
                $driverData['average_assignment_duration'],
                ucfirst($driverData['workload_category'])
            ]);
        }
    }
}