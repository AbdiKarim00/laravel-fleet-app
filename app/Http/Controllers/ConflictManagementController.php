<?php

namespace App\Http\Controllers;

use App\Models\Conflict;
use App\Models\ConflictResolution;
use App\Services\ConflictResolutionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConflictManagementController extends Controller
{
    public function __construct(
        private ConflictResolutionService $conflictService
    ) {}

    public function index(Request $request): Response
    {
        $query = Conflict::with(['primaryRequest', 'secondaryRequest', 'vehicle', 'driver', 'pool', 'resolvedBy'])
            ->latest('detected_at');

        // Apply filters
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->active();
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('type')) {
            $query->where('conflict_type', $request->type);
        }

        $conflicts = $query->paginate(15)->withQueryString();

        return Inertia::render('ConflictManagement/Index', [
            'conflicts' => $conflicts->through(fn($conflict) => [
                'id' => $conflict->id,
                'conflict_type' => $conflict->conflict_type,
                'conflict_type_label' => Conflict::CONFLICT_TYPES[$conflict->conflict_type] ?? $conflict->conflict_type,
                'severity' => $conflict->severity,
                'severity_label' => Conflict::SEVERITIES[$conflict->severity] ?? $conflict->severity,
                'severity_color' => $conflict->getSeverityColor(),
                'status' => $conflict->status,
                'status_label' => Conflict::STATUSES[$conflict->status] ?? $conflict->status,
                'status_color' => $conflict->getStatusColor(),
                'title' => $conflict->title,
                'description' => $conflict->description,
                'age_hours' => $conflict->getAgeInHours(),
                'impact_score' => $conflict->getImpactScore(),
                'primary_request' => $conflict->primaryRequest ? [
                    'id' => $conflict->primaryRequest->id,
                    'title' => $conflict->primaryRequest->title,
                    'type' => $conflict->primaryRequest->type,
                ] : null,
                'secondary_request' => $conflict->secondaryRequest ? [
                    'id' => $conflict->secondaryRequest->id,
                    'title' => $conflict->secondaryRequest->title,
                    'type' => $conflict->secondaryRequest->type,
                ] : null,
                'vehicle' => $conflict->vehicle ? [
                    'id' => $conflict->vehicle->id,
                    'make_model' => $conflict->vehicle->make_model,
                    'registration_number' => $conflict->vehicle->registration_number,
                ] : null,
                'driver' => $conflict->driver ? [
                    'id' => $conflict->driver->id,
                    'name' => $conflict->driver->name,
                    'personal_number' => $conflict->driver->personal_number,
                ] : null,
                'detected_at' => $conflict->detected_at,
                'resolved_at' => $conflict->resolved_at,
                'was_preventable' => $conflict->was_preventable,
            ]),
            'filters' => $request->only(['status', 'severity', 'type']),
            'conflictTypes' => Conflict::CONFLICT_TYPES,
            'severities' => Conflict::SEVERITIES,
            'statuses' => Conflict::STATUSES,
        ]);
    }

    public function show(Conflict $conflict): Response
    {
        $conflict->load([
            'primaryRequest',
            'secondaryRequest', 
            'vehicle',
            'driver',
            'pool',
            'resolvedBy',
            'resolutions.proposedBy',
            'resolutions.approvedBy'
        ]);

        return Inertia::render('ConflictManagement/Show', [
            'conflict' => [
                'id' => $conflict->id,
                'conflict_type' => $conflict->conflict_type,
                'conflict_type_label' => Conflict::CONFLICT_TYPES[$conflict->conflict_type] ?? $conflict->conflict_type,
                'severity' => $conflict->severity,
                'severity_label' => Conflict::SEVERITIES[$conflict->severity] ?? $conflict->severity,
                'severity_color' => $conflict->getSeverityColor(),
                'status' => $conflict->status,
                'status_label' => Conflict::STATUSES[$conflict->status] ?? $conflict->status,
                'status_color' => $conflict->getStatusColor(),
                'title' => $conflict->title,
                'description' => $conflict->description,
                'conflict_data' => $conflict->conflict_data,
                'affected_entities' => $conflict->affected_entities,
                'resolution_method' => $conflict->resolution_method,
                'resolution_notes' => $conflict->resolution_notes,
                'age_hours' => $conflict->getAgeInHours(),
                'impact_score' => $conflict->getImpactScore(),
                'was_preventable' => $conflict->was_preventable,
                'prevention_suggestions' => $conflict->prevention_suggestions,
                'detected_at' => $conflict->detected_at,
                'acknowledged_at' => $conflict->acknowledged_at,
                'resolved_at' => $conflict->resolved_at,
                'primary_request' => $conflict->primaryRequest ? [
                    'id' => $conflict->primaryRequest->id,
                    'title' => $conflict->primaryRequest->title,
                    'type' => $conflict->primaryRequest->type,
                    'status' => $conflict->primaryRequest->status,
                    'priority' => $conflict->primaryRequest->priority,
                ] : null,
                'secondary_request' => $conflict->secondaryRequest ? [
                    'id' => $conflict->secondaryRequest->id,
                    'title' => $conflict->secondaryRequest->title,
                    'type' => $conflict->secondaryRequest->type,
                    'status' => $conflict->secondaryRequest->status,
                    'priority' => $conflict->secondaryRequest->priority,
                ] : null,
                'vehicle' => $conflict->vehicle ? [
                    'id' => $conflict->vehicle->id,
                    'make_model' => $conflict->vehicle->make_model,
                    'registration_number' => $conflict->vehicle->registration_number,
                    'current_location' => $conflict->vehicle->current_location,
                    'asset_condition' => $conflict->vehicle->asset_condition,
                ] : null,
                'driver' => $conflict->driver ? [
                    'id' => $conflict->driver->id,
                    'name' => $conflict->driver->name,
                    'personal_number' => $conflict->driver->personal_number,
                    'license_class' => $conflict->driver->license_class,
                    'license_expiry' => $conflict->driver->license_expiry,
                ] : null,
                'pool' => $conflict->pool ? [
                    'id' => $conflict->pool->id,
                    'name' => $conflict->pool->name,
                    'location' => $conflict->pool->location,
                    'capacity' => $conflict->pool->capacity,
                ] : null,
                'resolved_by' => $conflict->resolvedBy ? [
                    'id' => $conflict->resolvedBy->id,
                    'name' => $conflict->resolvedBy->name,
                ] : null,
            ],
            'resolutions' => $conflict->resolutions->map(fn($resolution) => [
                'id' => $resolution->id,
                'resolution_type' => $resolution->resolution_type,
                'resolution_type_label' => ConflictResolution::RESOLUTION_TYPES[$resolution->resolution_type] ?? $resolution->resolution_type,
                'resolution_data' => $resolution->resolution_data,
                'status' => $resolution->status,
                'status_label' => ConflictResolution::STATUSES[$resolution->status] ?? $resolution->status,
                'status_color' => $resolution->getStatusColor(),
                'priority_score' => $resolution->priority_score,
                'complexity_score' => $resolution->getComplexityScore(),
                'impact_assessment' => $resolution->impact_assessment,
                'affected_parties' => $resolution->affected_parties,
                'proposed_by' => $resolution->proposedBy ? [
                    'id' => $resolution->proposedBy->id,
                    'name' => $resolution->proposedBy->name,
                ] : null,
                'approved_by' => $resolution->approvedBy ? [
                    'id' => $resolution->approvedBy->id,
                    'name' => $resolution->approvedBy->name,
                ] : null,
                'proposed_at' => $resolution->proposed_at,
                'approved_at' => $resolution->approved_at,
                'implemented_at' => $resolution->implemented_at,
            ]),
            'resolutionTypes' => ConflictResolution::RESOLUTION_TYPES,
        ]);
    }

    public function acknowledge(Conflict $conflict)
    {
        if (!$conflict->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Conflict is not active',
            ], 422);
        }

        $conflict->acknowledge(auth()->id());

        return response()->json([
            'success' => true,
            'message' => 'Conflict acknowledged successfully',
        ]);
    }

    public function resolve(Request $request, Conflict $conflict)
    {
        $validated = $request->validate([
            'resolution_method' => 'required|in:' . implode(',', array_keys(Conflict::RESOLUTION_METHODS)),
            'notes' => 'required|string|max:1000',
        ]);

        if (!$conflict->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Conflict is not active',
            ], 422);
        }

        $conflict->resolve(
            $validated['resolution_method'],
            $validated['notes'],
            auth()->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'Conflict resolved successfully',
        ]);
    }

    public function ignore(Request $request, Conflict $conflict)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        if (!$conflict->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Conflict is not active',
            ], 422);
        }

        $conflict->ignore($validated['reason']);

        return response()->json([
            'success' => true,
            'message' => 'Conflict ignored successfully',
        ]);
    }

    public function generateResolutions(Conflict $conflict)
    {
        if (!$conflict->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Conflict is not active',
            ], 422);
        }

        $resolutions = $this->conflictService->generateResolutionOptions($conflict);

        return response()->json([
            'success' => true,
            'message' => 'Resolution options generated successfully',
            'resolutions_count' => $resolutions->count(),
        ]);
    }

    public function approveResolution(Request $request, ConflictResolution $resolution)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        if (!$resolution->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Resolution is not pending approval',
            ], 422);
        }

        $resolution->approve(auth()->id(), $validated['notes'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Resolution approved successfully',
        ]);
    }

    public function implementResolution(ConflictResolution $resolution)
    {
        if (!$resolution->isApproved()) {
            return response()->json([
                'success' => false,
                'message' => 'Resolution is not approved',
            ], 422);
        }

        // Here you would implement the actual resolution logic
        // For now, just mark as implemented
        $resolution->implement();

        // Also resolve the parent conflict
        $resolution->conflict->resolve('manual', 'Resolved via approved resolution plan', auth()->id());

        return response()->json([
            'success' => true,
            'message' => 'Resolution implemented successfully',
        ]);
    }

    public function dashboard(): Response
    {
        $analytics = $this->conflictService->getConflictAnalytics();

        // Get recent conflicts
        $recentConflicts = Conflict::with(['primaryRequest', 'vehicle', 'driver'])
            ->latest('detected_at')
            ->limit(10)
            ->get();

        // Get critical conflicts
        $criticalConflicts = Conflict::critical()
            ->active()
            ->with(['primaryRequest', 'vehicle', 'driver'])
            ->get();

        return Inertia::render('ConflictManagement/Dashboard', [
            'analytics' => $analytics,
            'recentConflicts' => $recentConflicts->map(fn($conflict) => [
                'id' => $conflict->id,
                'title' => $conflict->title,
                'conflict_type' => $conflict->conflict_type,
                'severity' => $conflict->severity,
                'status' => $conflict->status,
                'detected_at' => $conflict->detected_at,
                'age_hours' => $conflict->getAgeInHours(),
            ]),
            'criticalConflicts' => $criticalConflicts->map(fn($conflict) => [
                'id' => $conflict->id,
                'title' => $conflict->title,
                'description' => $conflict->description,
                'conflict_type' => $conflict->conflict_type,
                'detected_at' => $conflict->detected_at,
                'age_hours' => $conflict->getAgeInHours(),
                'impact_score' => $conflict->getImpactScore(),
            ]),
        ]);
    }

    public function runDetection()
    {
        $result = $this->conflictService->detectAllConflicts();

        return response()->json([
            'success' => true,
            'message' => 'Conflict detection completed',
            'total_detected' => $result['total_detected'],
            'by_type' => $result['by_type'],
        ]);
    }

    public function autoResolve()
    {
        $result = $this->conflictService->autoResolveConflicts();

        return response()->json([
            'success' => true,
            'message' => 'Auto-resolution completed',
            'total_resolved' => $result['total_resolved'],
            'resolutions' => $result['resolutions'],
        ]);
    }
}