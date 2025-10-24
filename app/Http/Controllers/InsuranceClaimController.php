<?php

namespace App\Http\Controllers;

use App\Models\InsuranceClaim;
use App\Models\InsuranceClaimDocument;
use App\Models\InsuranceProvider;
use App\Models\Incident;
use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class InsuranceClaimController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display insurance claims dashboard
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();
        
        $query = InsuranceClaim::with([
            'incident',
            'vehicle',
            'driver',
            'reportedBy',
            'assignedTo',
            'adjuster',
            'insuranceProvider'
        ]);

        // Role-based filtering
        if ($user->hasRole('Insurance Officer')) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->hasRole('Driver')) {
            $query->where('reported_by', $user->id);
        }

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('claim_type')) {
            $query->where('claim_type', $request->claim_type);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('insurance_provider')) {
            $query->where('insurance_provider', $request->insurance_provider);
        }

        $claims = $query->latest()->paginate(15);

        // Statistics
        $stats = [
            'total' => InsuranceClaim::count(),
            'draft' => InsuranceClaim::where('status', InsuranceClaim::STATUS_DRAFT)->count(),
            'submitted' => InsuranceClaim::where('status', InsuranceClaim::STATUS_SUBMITTED)->count(),
            'under_review' => InsuranceClaim::where('status', InsuranceClaim::STATUS_UNDER_REVIEW)->count(),
            'approved' => InsuranceClaim::where('status', InsuranceClaim::STATUS_APPROVED)->count(),
            'settled' => InsuranceClaim::where('status', InsuranceClaim::STATUS_SETTLED)->count(),
            'total_settlement_amount' => InsuranceClaim::where('status', InsuranceClaim::STATUS_SETTLED)->sum('settlement_amount'),
            'pending_review' => InsuranceClaim::pendingReview()->count(),
            'overdue' => InsuranceClaim::overdue()->count(),
        ];

        return Inertia::render('InsuranceClaims/Index', [
            'claims' => $claims,
            'stats' => $stats,
            'filters' => $request->only(['status', 'claim_type', 'priority', 'insurance_provider']),
            'statuses' => InsuranceClaim::STATUSES,
            'claimTypes' => InsuranceClaim::CLAIM_TYPES,
            'priorities' => InsuranceClaim::PRIORITIES,
            'insuranceProviders' => InsuranceProvider::active()->get(['code', 'name']),
        ]);
    }

    /**
     * Show form for creating insurance claim from incident
     */
    public function createFromIncident(Incident $incident): Response
    {
        if ($incident->hasInsuranceClaim()) {
            return redirect()->route('insurance-claims.show', $incident->insuranceClaim->id)
                           ->with('error', 'Insurance claim already exists for this incident');
        }

        if (!$incident->requiresInsuranceClaim()) {
            return redirect()->back()
                           ->with('error', 'This incident does not require an insurance claim');
        }

        $insuranceProviders = InsuranceProvider::active()->get();
        
        // Get vehicle insurance details if available
        $vehicleInsurance = null;
        if ($incident->vehicle) {
            $vehicleInsurance = [
                'provider' => $incident->vehicle->insurance_provider,
                'policy_number' => $incident->vehicle->policy_number ?? null,
                'expiry_date' => $incident->vehicle->insurance_expiry_date,
            ];
        }

        return Inertia::render('InsuranceClaims/CreateFromIncident', [
            'incident' => $incident->load(['vehicle', 'assignment.driver']),
            'insuranceProviders' => $insuranceProviders,
            'vehicleInsurance' => $vehicleInsurance,
            'claimTypes' => InsuranceClaim::CLAIM_TYPES,
            'priorities' => InsuranceClaim::PRIORITIES,
        ]);
    }

    /**
     * Store insurance claim from incident
     */
    public function storeFromIncident(Request $request, Incident $incident): JsonResponse
    {
        if ($incident->hasInsuranceClaim()) {
            return response()->json(['message' => 'Insurance claim already exists'], 400);
        }

        $validated = $request->validate([
            'insurance_provider' => 'required|exists:insurance_providers,code',
            'policy_number' => 'required|string|max:100',
            'policy_expiry_date' => 'required|date|after:today',
            'policy_excess' => 'required|numeric|min:0',
            'claim_type' => 'required|in:' . implode(',', array_keys(InsuranceClaim::CLAIM_TYPES)),
            'priority' => 'required|in:' . implode(',', array_keys(InsuranceClaim::PRIORITIES)),
            'damage_description' => 'required|string|max:2000',
            'estimated_damage_cost' => 'required|numeric|min:0',
            'third_party_details' => 'nullable|array',
            'witnesses' => 'nullable|array',
            'police_report_number' => 'nullable|string|max:100',
            'police_report_date' => 'nullable|date',
            'police_station' => 'nullable|string|max:200',
        ]);

        DB::beginTransaction();
        try {
            $claim = $incident->createInsuranceClaim(Auth::user(), $validated);

            // Auto-assign to insurance team
            $insuranceOfficer = User::role('Insurance Officer')->first();
            if ($insuranceOfficer) {
                $claim->update(['assigned_to' => $insuranceOfficer->id]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Insurance claim created successfully',
                'claim' => $claim->load(['incident', 'vehicle']),
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'message' => 'Failed to create insurance claim',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display specific insurance claim
     */
    public function show(InsuranceClaim $insuranceClaim): Response
    {
        $insuranceClaim->load([
            'incident',
            'vehicle',
            'driver',
            'reportedBy',
            'assignedTo',
            'adjuster',
            'documents.uploadedBy',
            'documents.verifiedBy',
            'insuranceProvider'
        ]);

        // Get available adjusters
        $adjusters = User::role('Insurance Adjuster')->get(['id', 'name']);
        
        // Get available insurance officers
        $insuranceOfficers = User::role('Insurance Officer')->get(['id', 'name']);

        return Inertia::render('InsuranceClaims/Show', [
            'claim' => $insuranceClaim,
            'adjusters' => $adjusters,
            'insuranceOfficers' => $insuranceOfficers,
            'documentTypes' => InsuranceClaimDocument::DOCUMENT_TYPES,
            'canEdit' => $this->canEditClaim($insuranceClaim),
            'canApprove' => $this->canApproveClaim($insuranceClaim),
        ]);
    }

    /**
     * Submit claim for review
     */
    public function submit(InsuranceClaim $insuranceClaim): JsonResponse
    {
        $user = Auth::user();

        if (!$this->canEditClaim($insuranceClaim)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        try {
            $insuranceClaim->submit($user);

            return response()->json([
                'message' => 'Insurance claim submitted successfully',
                'claim' => $insuranceClaim->fresh(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to submit claim',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Approve insurance claim
     */
    public function approve(Request $request, InsuranceClaim $insuranceClaim): JsonResponse
    {
        $user = Auth::user();

        if (!$this->canApproveClaim($insuranceClaim)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $insuranceClaim->approve($user, $validated['notes']);

            return response()->json([
                'message' => 'Insurance claim approved successfully',
                'claim' => $insuranceClaim->fresh(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to approve claim',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Reject insurance claim
     */
    public function reject(Request $request, InsuranceClaim $insuranceClaim): JsonResponse
    {
        $user = Auth::user();

        if (!$this->canApproveClaim($insuranceClaim)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        try {
            $insuranceClaim->reject($user, $validated['reason']);

            return response()->json([
                'message' => 'Insurance claim rejected',
                'claim' => $insuranceClaim->fresh(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to reject claim',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Assign adjuster to claim
     */
    public function assignAdjuster(Request $request, InsuranceClaim $insuranceClaim): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasAnyRole(['Insurance Officer', 'System Admin'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'adjuster_id' => 'required|exists:users,id',
        ]);

        $adjuster = User::findOrFail($validated['adjuster_id']);

        if (!$adjuster->hasRole('Insurance Adjuster')) {
            return response()->json(['message' => 'Selected user is not an insurance adjuster'], 400);
        }

        $insuranceClaim->assignAdjuster($adjuster, $user);

        return response()->json([
            'message' => 'Adjuster assigned successfully',
            'claim' => $insuranceClaim->fresh(['adjuster']),
        ]);
    }

    /**
     * Schedule inspection
     */
    public function scheduleInspection(Request $request, InsuranceClaim $insuranceClaim): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasAnyRole(['Insurance Officer', 'Insurance Adjuster', 'System Admin'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'inspection_date' => 'required|date|after:now',
        ]);

        $inspectionDate = new \DateTime($validated['inspection_date']);
        $insuranceClaim->scheduleInspection($inspectionDate, $user);

        return response()->json([
            'message' => 'Inspection scheduled successfully',
            'claim' => $insuranceClaim->fresh(),
        ]);
    }

    /**
     * Complete inspection
     */
    public function completeInspection(Request $request, InsuranceClaim $insuranceClaim): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasRole('Insurance Adjuster')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'estimate' => 'required|numeric|min:0',
            'notes' => 'required|string|max:2000',
        ]);

        $insuranceClaim->completeInspection($user, $validated['estimate'], $validated['notes']);

        return response()->json([
            'message' => 'Inspection completed successfully',
            'claim' => $insuranceClaim->fresh(),
        ]);
    }

    /**
     * Record settlement
     */
    public function recordSettlement(Request $request, InsuranceClaim $insuranceClaim): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasAnyRole(['Insurance Officer', 'System Admin'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'settlement_amount' => 'required|numeric|min:0',
            'settlement_method' => 'required|string|in:bank_transfer,cheque,cash',
            'notes' => 'nullable|string|max:1000',
        ]);

        $insuranceClaim->recordSettlement(
            $validated['settlement_amount'],
            $validated['settlement_method'],
            $user,
            $validated['notes']
        );

        return response()->json([
            'message' => 'Settlement recorded successfully',
            'claim' => $insuranceClaim->fresh(),
        ]);
    }

    /**
     * Close insurance claim
     */
    public function close(Request $request, InsuranceClaim $insuranceClaim): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasAnyRole(['Insurance Officer', 'System Admin'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $insuranceClaim->closeClaim($user, $validated['reason']);

        return response()->json([
            'message' => 'Insurance claim closed successfully',
            'claim' => $insuranceClaim->fresh(),
        ]);
    }

    /**
     * Upload document
     */
    public function uploadDocument(Request $request, InsuranceClaim $insuranceClaim): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => 'required|in:' . implode(',', array_keys(InsuranceClaimDocument::DOCUMENT_TYPES)),
            'file' => 'required|file|max:10240', // 10MB max
            'is_required' => 'boolean',
        ]);

        $file = $request->file('file');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $filePath = $file->storeAs('insurance-claims/' . $insuranceClaim->id, $fileName, 'public');

        $document = InsuranceClaimDocument::create([
            'insurance_claim_id' => $insuranceClaim->id,
            'document_type' => $validated['document_type'],
            'document_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'file_type' => $file->getClientOriginalExtension(),
            'file_size' => $file->getSize(),
            'is_required' => $validated['is_required'] ?? false,
            'uploaded_by' => Auth::id(),
        ]);

        return response()->json([
            'message' => 'Document uploaded successfully',
            'document' => $document->load('uploadedBy'),
        ]);
    }

    /**
     * Verify document
     */
    public function verifyDocument(Request $request, InsuranceClaimDocument $document): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasAnyRole(['Insurance Officer', 'System Admin'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $document->verify($user, $validated['notes']);

        return response()->json([
            'message' => 'Document verified successfully',
            'document' => $document->fresh(['verifiedBy']),
        ]);
    }

    /**
     * Delete document
     */
    public function deleteDocument(InsuranceClaimDocument $document): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasAnyRole(['Insurance Officer', 'System Admin']) && 
            $document->uploaded_by !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Delete file from storage
        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        return response()->json([
            'message' => 'Document deleted successfully',
        ]);
    }

    /**
     * Get claim statistics for dashboard
     */
    public function getStatistics(): JsonResponse
    {
        $stats = [
            'total_claims' => InsuranceClaim::count(),
            'by_status' => InsuranceClaim::select('status', DB::raw('count(*) as count'))
                                        ->groupBy('status')
                                        ->pluck('count', 'status'),
            'by_priority' => InsuranceClaim::select('priority', DB::raw('count(*) as count'))
                                         ->groupBy('priority')
                                         ->pluck('count', 'priority'),
            'total_settlement_amount' => InsuranceClaim::where('status', InsuranceClaim::STATUS_SETTLED)
                                                     ->sum('settlement_amount'),
            'average_processing_time' => $this->calculateAverageProcessingTime(),
            'pending_review' => InsuranceClaim::pendingReview()->count(),
            'overdue_claims' => InsuranceClaim::overdue()->count(),
        ];

        return response()->json($stats);
    }

    // Helper Methods
    protected function canEditClaim(InsuranceClaim $claim): bool
    {
        $user = Auth::user();

        if ($user->hasAnyRole(['Insurance Officer', 'System Admin'])) {
            return true;
        }

        return $claim->reported_by === $user->id && 
               $claim->status === InsuranceClaim::STATUS_DRAFT;
    }

    protected function canApproveClaim(InsuranceClaim $claim): bool
    {
        return Auth::user()->hasAnyRole(['Insurance Officer', 'System Admin']);
    }

    protected function calculateAverageProcessingTime(): int
    {
        $settledClaims = InsuranceClaim::where('status', InsuranceClaim::STATUS_SETTLED)
                                     ->whereNotNull('submitted_at')
                                     ->whereNotNull('settlement_date')
                                     ->get();

        if ($settledClaims->isEmpty()) {
            return 0;
        }

        $totalDays = $settledClaims->sum(function ($claim) {
            return $claim->submitted_at->diffInDays($claim->settlement_date);
        });

        return round($totalDays / $settledClaims->count());
    }
}