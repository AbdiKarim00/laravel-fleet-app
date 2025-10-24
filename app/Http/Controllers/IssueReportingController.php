<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Vehicle;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class IssueReportingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display the issue reporting dashboard for Transport Officers
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();
        
        // Get incidents based on user role
        $query = Incident::with([
            'reporter', 
            'vehicle', 
            'assignment', 
            'transportOfficer', 
            'maintenanceOfficer',
            'backupVehicle'
        ]);

        // Filter based on user role
        if ($user->hasRole('Transport Officer')) {
            $query->where(function($q) use ($user) {
                $q->where('transport_officer_id', $user->id)
                  ->orWhereNull('transport_officer_id');
            });
        } elseif ($user->hasRole('Driver')) {
            $query->where('user_id', $user->id);
        }

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        $incidents = $query->latest()->paginate(15);

        // Get summary statistics for Transport Officer dashboard
        $stats = [
            'total' => Incident::count(),
            'reported' => Incident::where('status', Incident::STATUS_REPORTED)->count(),
            'in_progress' => Incident::where('status', Incident::STATUS_IN_PROGRESS)->count(),
            'under_repair' => Incident::underRepair()->count(),
            'requiring_attention' => Incident::requiringAttention()->count(),
            'mechanical_issues' => Incident::mechanicalIssues()->count(),
        ];

        return Inertia::render('IssueReporting/Index', [
            'incidents' => $incidents,
            'stats' => $stats,
            'filters' => $request->only(['status', 'category', 'priority']),
            'categories' => Incident::CATEGORIES,
            'statuses' => Incident::STATUSES,
            'priorities' => Incident::PRIORITIES,
        ]);
    }

    /**
     * Show form for creating a new incident report
     */
    public function create(): Response
    {
        $vehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)
                          ->select('id', 'registration_number', 'make_model')
                          ->get();

        $assignments = Assignment::active()
                                ->with(['vehicle', 'driver'])
                                ->get();

        return Inertia::render('IssueReporting/Create', [
            'vehicles' => $vehicles,
            'assignments' => $assignments,
            'categories' => Incident::CATEGORIES,
            'priorities' => Incident::PRIORITIES,
            'impactLevels' => Incident::IMPACT_LEVELS,
        ]);
    }

    /**
     * Store a new incident report
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'assignment_id' => 'nullable|exists:assignments,id',
            'category' => 'required|in:' . implode(',', array_keys(Incident::CATEGORIES)),
            'description' => 'required|string|max:1000',
            'location' => 'nullable|string|max:255',
            'priority' => 'required|in:' . implode(',', array_keys(Incident::PRIORITIES)),
            'impact_level' => 'required|in:' . implode(',', array_keys(Incident::IMPACT_LEVELS)),
        ]);

        DB::beginTransaction();
        try {
            // Create the incident
            $incident = Incident::create([
                'user_id' => Auth::id(),
                'vehicle_id' => $validated['vehicle_id'],
                'assignment_id' => $validated['assignment_id'],
                'category' => $validated['category'],
                'description' => $validated['description'],
                'location' => $validated['location'],
                'status' => Incident::STATUS_REPORTED,
                'priority' => $validated['priority'],
                'impact_level' => $validated['impact_level'],
            ]);

            // Automatic workflow actions based on Kenyan Government scenario
            $this->performAutomaticActions($incident);

            DB::commit();

            return response()->json([
                'message' => 'Issue reported successfully',
                'incident' => $incident->load(['vehicle', 'assignment']),
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'message' => 'Failed to report issue',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display a specific incident
     */
    public function show(Incident $incident): Response
    {
        $incident->load([
            'reporter', 
            'vehicle', 
            'assignment.driver', 
            'transportOfficer', 
            'maintenanceOfficer',
            'backupVehicle'
        ]);

        // Get available backup vehicles if needed
        $availableBackupVehicles = [];
        if ($incident->isMechanicalIssue() && !$incident->hasBackupVehicle()) {
            $availableBackupVehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)
                                             ->whereNull('driver_id')
                                             ->select('id', 'registration_number', 'make_model')
                                             ->get();
        }

        // Get available maintenance officers
        $maintenanceOfficers = User::role('Maintenance Officer')
                                  ->select('id', 'name')
                                  ->get();

        return Inertia::render('IssueReporting/Show', [
            'incident' => $incident,
            'availableBackupVehicles' => $availableBackupVehicles,
            'maintenanceOfficers' => $maintenanceOfficers,
        ]);
    }

    /**
     * Transport Officer acknowledges an incident
     */
    public function acknowledge(Incident $incident): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->hasRole('Transport Officer')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($incident->status !== Incident::STATUS_REPORTED) {
            return response()->json(['message' => 'Incident cannot be acknowledged'], 400);
        }

        $incident->acknowledge($user);

        return response()->json([
            'message' => 'Incident acknowledged successfully',
            'incident' => $incident->fresh(['transportOfficer']),
        ]);
    }

    /**
     * Assign backup vehicle to an incident
     */
    public function assignBackupVehicle(Request $request, Incident $incident): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->hasRole('Transport Officer')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'backup_vehicle_id' => 'required|exists:vehicles,id',
        ]);

        $backupVehicle = Vehicle::findOrFail($validated['backup_vehicle_id']);

        if ($backupVehicle->status !== Vehicle::STATUS_ACTIVE) {
            return response()->json(['message' => 'Selected vehicle is not available'], 400);
        }

        $incident->assignBackupVehicle($backupVehicle, $user);

        return response()->json([
            'message' => 'Backup vehicle assigned successfully',
            'incident' => $incident->fresh(['backupVehicle', 'assignment']),
        ]);
    }

    /**
     * Escalate incident to maintenance
     */
    public function escalateToMaintenance(Request $request, Incident $incident): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->hasRole('Transport Officer')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'maintenance_officer_id' => 'required|exists:users,id',
            'transport_officer_notes' => 'nullable|string|max:500',
        ]);

        $maintenanceOfficer = User::findOrFail($validated['maintenance_officer_id']);

        if (!$maintenanceOfficer->hasRole('Maintenance Officer')) {
            return response()->json(['message' => 'Selected user is not a maintenance officer'], 400);
        }

        // Update notes if provided
        if ($validated['transport_officer_notes']) {
            $incident->update(['transport_officer_notes' => $validated['transport_officer_notes']]);
        }

        $incident->escalateToMaintenance($maintenanceOfficer);

        return response()->json([
            'message' => 'Incident escalated to maintenance successfully',
            'incident' => $incident->fresh(['maintenanceOfficer', 'vehicle']),
        ]);
    }

    /**
     * Start repair process (for Maintenance Officers)
     */
    public function startRepair(Request $request, Incident $incident): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->hasRole('Maintenance Officer')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'estimated_cost' => 'nullable|numeric|min:0',
            'maintenance_notes' => 'nullable|string|max:500',
        ]);

        // Update notes if provided
        if ($validated['maintenance_notes']) {
            $incident->update(['maintenance_notes' => $validated['maintenance_notes']]);
        }

        $incident->startRepair($user, $validated['estimated_cost']);

        return response()->json([
            'message' => 'Repair started successfully',
            'incident' => $incident->fresh(),
        ]);
    }

    /**
     * Complete repair process
     */
    public function completeRepair(Request $request, Incident $incident): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->hasRole('Maintenance Officer')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'actual_cost' => 'required|numeric|min:0',
            'resolution_notes' => 'required|string|max:1000',
        ]);

        $incident->completeRepair($user, $validated['actual_cost'], $validated['resolution_notes']);

        return response()->json([
            'message' => 'Repair completed successfully',
            'incident' => $incident->fresh(['vehicle', 'assignment']),
        ]);
    }

    /**
     * Close an incident
     */
    public function close(Request $request, Incident $incident): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->hasAnyRole(['Transport Officer', 'System Admin'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'closure_notes' => 'nullable|string|max:500',
        ]);

        $incident->closeIncident($user, $validated['closure_notes']);

        return response()->json([
            'message' => 'Incident closed successfully',
            'incident' => $incident->fresh(),
        ]);
    }

    /**
     * Perform automatic actions when an incident is reported
     * Based on the Kenyan Government scenario
     */
    protected function performAutomaticActions(Incident $incident): void
    {
        // 1. Update assignment status to "On Hold" if linked to assignment
        if ($incident->assignment) {
            $incident->assignment->update([
                'status' => Assignment::STATUS_CANCELLED, // Using cancelled as "On Hold"
                'end_reason' => "On hold due to incident #{$incident->id}",
                'end_notes' => "Assignment suspended due to {$incident->category_label}: {$incident->description}",
            ]);
            
            $incident->update(['auto_updated_assignment' => true]);
        }

        // 2. Update vehicle status if mechanical issue
        if ($incident->isMechanicalIssue() && $incident->vehicle) {
            $incident->vehicle->update(['status' => Vehicle::STATUS_OUT_OF_SERVICE]);
            $incident->update(['auto_updated_vehicle_status' => true]);
        }

        // 3. Auto-assign to Transport Officer if high priority
        if ($incident->requiresImmediateAttention()) {
            $transportOfficer = User::role('Transport Officer')->first();
            if ($transportOfficer) {
                $incident->update(['transport_officer_id' => $transportOfficer->id]);
            }
        }

        // 4. Create repair ticket for mechanical issues
        if ($incident->isMechanicalIssue()) {
            $incident->update(['requires_backup_vehicle' => true]);
        }

        // Record all automated actions
        $incident->recordAutomatedAction('initial_processing_complete', [
            'assignment_updated' => $incident->auto_updated_assignment,
            'vehicle_status_updated' => $incident->auto_updated_vehicle_status,
            'transport_officer_assigned' => !is_null($incident->transport_officer_id),
            'backup_vehicle_required' => $incident->requires_backup_vehicle,
            'timestamp' => now(),
        ]);
    }
}