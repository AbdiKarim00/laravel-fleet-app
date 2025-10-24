<?php

namespace App\Http\Controllers\AssignmentManagement;

use App\Http\Controllers\Controller;
use App\Models\AssignmentIncident;
use App\Models\Assignment;
use App\Models\User;
use App\Services\AssignmentManagement\AssignmentIncidentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AssignmentIncidentController extends Controller
{
    private AssignmentIncidentService $incidentService;

    public function __construct()
    {
        $this->incidentService = new AssignmentIncidentService();
    }

    /**
     * Display a listing of assignment incidents.
     */
    public function index(Request $request): Response
    {
        $query = AssignmentIncident::with(['assignment', 'reportedBy', 'resolvedBy']);
        
        // Apply filters
        if ($request->filled('type')) {
            $query->byType($request->input('type'));
        }
        
        if ($request->filled('severity')) {
            $query->bySeverity($request->input('severity'));
        }
        
        if ($request->filled('status')) {
            $query->byStatus($request->input('status'));
        }
        
        if ($request->filled('requires_assistance')) {
            $query->requiresAssistance();
        }
        
        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', $request->input('date_from'));
        }
        
        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', $request->input('date_to'));
        }
        
        // Get incidents with pagination
        $incidents = $query->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();
            
        // Get statistics
        $statistics = $this->getIncidentStatistics();
        
        return Inertia::render('Assignment/Incidents/Index', [
            'incidents' => $incidents,
            'statistics' => $statistics,
            'filters' => $request->only(['type', 'severity', 'status', 'requires_assistance', 'date_from', 'date_to']),
            'incidentTypes' => AssignmentIncident::INCIDENT_TYPES,
            'severities' => AssignmentIncident::SEVERITIES,
            'statuses' => AssignmentIncident::STATUSES,
        ]);
    }

    /**
     * Show the form for creating a new incident.
     */
    public function create(Request $request): Response
    {
        $assignment = null;
        if ($request->filled('assignment_id')) {
            $assignment = Assignment::find($request->input('assignment_id'));
        }
        
        return Inertia::render('Assignment/Incidents/Create', [
            'assignment' => $assignment,
            'incidentTypes' => AssignmentIncident::INCIDENT_TYPES,
            'severities' => AssignmentIncident::SEVERITIES,
        ]);
    }

    /**
     * Store a newly created incident in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'incident_type' => 'required|in:' . implode(',', array_keys(AssignmentIncident::INCIDENT_TYPES)),
            'description' => 'required|string|max:1000',
            'severity' => 'required|in:' . implode(',', array_keys(AssignmentIncident::SEVERITIES)),
            'location_latitude' => 'nullable|numeric|between:-90,90',
            'location_longitude' => 'nullable|numeric|between:-180,180',
            'requires_assistance' => 'boolean',
            'metadata' => 'nullable|array',
        ]);

        try {
            $incident = $this->incidentService->createIncident($validated, Auth::user());

            return response()->json([
                'success' => 'Incident reported successfully',
                'incident' => $incident->load(['assignment', 'reportedBy'])
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to report incident', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
                'data' => $validated
            ]);
            
            return response()->json([
                'error' => 'Failed to report incident: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified incident.
     */
    public function show(AssignmentIncident $incident): Response
    {
        $incident->load(['assignment.vehicle', 'assignment.driver', 'reportedBy', 'resolvedBy']);
        
        return Inertia::render('Assignment/Incidents/Show', [
            'incident' => $incident,
        ]);
    }

    /**
     * Update the specified incident in storage.
     */
    public function update(Request $request, AssignmentIncident $incident): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'sometimes|in:' . implode(',', array_keys(AssignmentIncident::STATUSES)),
            'resolution_notes' => 'nullable|string|max:1000',
            'resolved_at' => 'nullable|date',
        ]);

        try {
            $incident->update($validated);
            
            if (isset($validated['status']) && $validated['status'] === AssignmentIncident::STATUS_RESOLVED) {
                $incident->resolved_at = now();
                $incident->resolved_by = Auth::id();
                $incident->save();
            }

            return response()->json([
                'success' => 'Incident updated successfully',
                'incident' => $incident->fresh()->load(['assignment', 'reportedBy', 'resolvedBy'])
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update incident', [
                'error' => $e->getMessage(),
                'incident_id' => $incident->id,
                'user_id' => Auth::id()
            ]);
            
            return response()->json([
                'error' => 'Failed to update incident: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Resolve the specified incident.
     */
    public function resolve(Request $request, AssignmentIncident $incident): JsonResponse
    {
        $validated = $request->validate([
            'resolution_notes' => 'required|string|max:1000',
        ]);

        try {
            $incident = $this->incidentService->resolveIncident($incident, Auth::user(), $validated['resolution_notes']);

            return response()->json([
                'success' => 'Incident resolved successfully',
                'incident' => $incident->fresh()->load(['assignment', 'reportedBy', 'resolvedBy'])
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to resolve incident', [
                'error' => $e->getMessage(),
                'incident_id' => $incident->id,
                'user_id' => Auth::id()
            ]);
            
            return response()->json([
                'error' => 'Failed to resolve incident: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Escalate the specified incident.
     */
    public function escalate(Request $request, AssignmentIncident $incident): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'required|string|max:1000',
        ]);

        try {
            $incident = $this->incidentService->escalateIncident($incident, Auth::user(), $validated['notes']);

            return response()->json([
                'success' => 'Incident escalated successfully',
                'incident' => $incident->fresh()->load(['assignment', 'reportedBy', 'resolvedBy'])
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to escalate incident', [
                'error' => $e->getMessage(),
                'incident_id' => $incident->id,
                'user_id' => Auth::id()
            ]);
            
            return response()->json([
                'error' => 'Failed to escalate incident: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get incident statistics for analytics.
     */
    public function getStatistics(): JsonResponse
    {
        $statistics = $this->getIncidentStatistics();
        
        return response()->json([
            'statistics' => $statistics
        ]);
    }

    /**
     * Get incident statistics.
     */
    private function getIncidentStatistics(): array
    {
        return [
            'total_incidents' => AssignmentIncident::count(),
            'active_incidents' => AssignmentIncident::active()->count(),
            'resolved_incidents' => AssignmentIncident::resolved()->count(),
            'critical_incidents' => AssignmentIncident::bySeverity(AssignmentIncident::SEVERITY_CRITICAL)->count(),
            'incidents_by_type' => AssignmentIncident::select('incident_type')
                ->selectRaw('count(*) as count')
                ->groupBy('incident_type')
                ->pluck('count', 'incident_type'),
            'incidents_by_severity' => AssignmentIncident::select('severity')
                ->selectRaw('count(*) as count')
                ->groupBy('severity')
                ->pluck('count', 'severity'),
            'incidents_by_status' => AssignmentIncident::select('status')
                ->selectRaw('count(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status'),
        ];
    }


}