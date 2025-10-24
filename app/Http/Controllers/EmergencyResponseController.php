<?php

namespace App\Http\Controllers;

use App\Services\EmergencyResponseService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Models\Incident;
use Inertia\Inertia;
use Inertia\Response;

class EmergencyResponseController extends Controller
{
    public function __construct(
        private EmergencyResponseService $emergencyResponseService
    ) {}

    /**
     * Display a listing of incidents.
     */
    public function index(): Response
    {
        $incidents = $this->emergencyResponseService->getAllIncidents();

        // Return an Inertia page for the web route
        return Inertia::render('TransportOfficer/EmergencyResponse/Index', [
            'incidents' => $incidents,
        ]);
    }

    /**
     * Store a newly created incident in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|string|max:255',
            'description' => 'required|string|max:500',
            'location' => 'required|string|max:255',
            'priority' => 'nullable|string|in:low,medium,high,critical',
        ]);

        $user = Auth::user();
        if (!$user) {
            throw ValidationException::withMessages(['user' => 'Authentication required to report an incident.']);
        }

        try {
            $incident = $this->emergencyResponseService->reportIncident($request->all(), $user);
            return response()->json($incident, 201);
        } catch (\Exception $e) {
            Log::error('Failed to report incident', ['error' => $e->getMessage(), 'user_id' => $user->id]);
            return response()->json(['message' => 'Failed to report incident.'], 500);
        }
    }

    /**
     * Display the specified incident.
     */
    public function show(string $id): JsonResponse
    {
        $incident = $this->emergencyResponseService->getIncidentById($id);
        if (!$incident) {
            return response()->json(['message' => 'Incident not found.'], 404);
        }
        return response()->json($incident);
    }

    /**
     * Update the specified incident in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $incident = $this->emergencyResponseService->getIncidentById($id);
        if (!$incident) {
            return response()->json(['message' => 'Incident not found.'], 404);
        }

        $request->validate([
            'status' => 'sometimes|string|in:reported,in_progress,resolved,closed',
            'priority' => 'sometimes|string|in:low,medium,high,critical',
            'resolution_notes' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        try {
            $assignee = null;
            if ($request->has('assigned_to')) {
                $assignee = User::find($request->input('assigned_to'));
            }
            
            $updatedIncident = $this->emergencyResponseService->trackIncidentFollowUp($incident, $request->except(['assigned_to']), $assignee);

            if ($request->input('status') === Incident::STATUS_RESOLVED && $request->has('resolution_notes')) {
                $updatedIncident = $this->emergencyResponseService->resolveIncident(
                    $updatedIncident, 
                    $request->input('resolution_notes'), 
                    Auth::user()
                );
            }

            return response()->json($updatedIncident);
        } catch (\Exception $e) {
            Log::error("Failed to update incident {$id}", ['error' => $e->getMessage(), 'user_id' => Auth::id()]);
            return response()->json(['message' => 'Failed to update incident.'], 500);
        }
    }

    /**
     * Remove the specified incident from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $incident = $this->emergencyResponseService->getIncidentById($id);
        if (!$incident) {
            return response()->json(['message' => 'Incident not found.'], 404);
        }

        try {
            $incident->delete();
            return response()->json(['message' => 'Incident deleted successfully.'], 200);
        } catch (\Exception $e) {
            Log::error("Failed to delete incident {$id}", ['error' => $e->getMessage(), 'user_id' => Auth::id()]);
            return response()->json(['message' => 'Failed to delete incident.'], 500);
        }
    }

    /**
     * Generate an emergency alert (example).
     */
    public function generateAlert(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|string',
            'details' => 'required|array',
        ]);

        try {
            $success = $this->emergencyResponseService->generateEmergencyAlert($request->input('type'), $request->input('details'));
            return response()->json(['success' => $success, 'message' => 'Alert generated.']);
        } catch (\Exception $e) {
            Log::error('Failed to generate alert', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to generate alert.'], 500);
        }
    }

    /**
     * Suggest alternative vehicles or drivers (example).
     */
    public function suggestAlternatives(Request $request): JsonResponse
    {
        $request->validate([
            'incident_details' => 'required|array',
        ]);

        try {
            $alternatives = $this->emergencyResponseService->suggestAlternatives($request->input('incident_details'));
            return response()->json($alternatives);
        } catch (\Exception $e) {
            Log::error('Failed to suggest alternatives', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to suggest alternatives.'], 500);
        }
    }
}
