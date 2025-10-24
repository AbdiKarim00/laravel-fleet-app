<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleDisposal;
use App\Models\DisposalApproval;
use App\Models\AssetValuation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DisposalController extends Controller
{
    /**
     * Display disposal requests overview
     */
    public function index(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $disposals = VehicleDisposal::with([
            'vehicle:id,registration_number,make_model,year,current_mileage',
            'createdBy:id,name',
            'approvals.approver:id,name'
        ])
        ->orderByDesc('created_at')
        ->get()
        ->map(function ($disposal) {
            return [
                'id' => $disposal->id,
                'vehicle' => [
                    'id' => $disposal->vehicle->id,
                    'registration_number' => $disposal->vehicle->registration_number,
                    'make_model' => $disposal->vehicle->make_model,
                    'year' => $disposal->vehicle->year,
                    'current_mileage' => $disposal->vehicle->current_mileage,
                ],
                'disposal_reason' => $disposal->disposal_reason,
                'disposal_method' => $disposal->disposal_method,
                'estimated_value' => $disposal->estimated_value,
                'status' => $disposal->status,
                'created_by' => $disposal->createdBy->name,
                'created_at' => $disposal->created_at->toISOString(),
                'approval_status' => $this->getApprovalStatus($disposal),
                'can_approve' => $this->canUserApprove($disposal, $user),
            ];
        });

        $stats = [
            'total_requests' => VehicleDisposal::count(),
            'pending_approval' => VehicleDisposal::where('status', 'pending')->count(),
            'approved' => VehicleDisposal::where('status', 'approved')->count(),
            'completed' => VehicleDisposal::where('status', 'completed')->count(),
            'total_estimated_value' => VehicleDisposal::where('status', '!=', 'rejected')->sum('estimated_value'),
        ];

        return Inertia::render('TransportOfficer/Disposal/Index', [
            'disposals' => $disposals,
            'stats' => $stats,
            'disposalReasons' => VehicleDisposal::DISPOSAL_REASONS,
            'disposalMethods' => VehicleDisposal::DISPOSAL_METHODS,
            'statuses' => VehicleDisposal::STATUSES,
        ]);
    }

    /**
     * Show form for creating disposal request
     */
    public function create(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Get vehicles eligible for disposal (active vehicles with high mileage or old age)
        $eligibleVehicles = Vehicle::where('status', 'active')
            ->where(function ($query) {
                $query->where('current_mileage', '>', 200000) // High mileage
                      ->orWhere('year', '<', now()->year - 10); // Old vehicles
            })
            ->whereNotIn('id', function ($query) {
                $query->select('vehicle_id')
                      ->from('vehicle_disposals')
                      ->whereIn('status', ['pending', 'approved', 'in_progress']);
            })
            ->orderBy('year')
            ->orderByDesc('current_mileage')
            ->get(['id', 'registration_number', 'make_model', 'year', 'current_mileage', 'asset_condition']);

        return Inertia::render('TransportOfficer/Disposal/Create', [
            'eligibleVehicles' => $eligibleVehicles,
            'disposalReasons' => VehicleDisposal::DISPOSAL_REASONS,
            'disposalMethods' => VehicleDisposal::DISPOSAL_METHODS,
        ]);
    }

    /**
     * Store disposal request
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'disposal_reason' => 'required|string|in:' . implode(',', array_keys(VehicleDisposal::DISPOSAL_REASONS)),
            'disposal_method' => 'required|string|in:' . implode(',', array_keys(VehicleDisposal::DISPOSAL_METHODS)),
            'estimated_value' => 'required|numeric|min:0',
            'justification' => 'required|string|min:50',
            'condition_assessment' => 'required|string',
            'maintenance_cost_last_year' => 'nullable|numeric|min:0',
            'proposed_disposal_date' => 'required|date|after:today',
        ]);

        try {
            DB::beginTransaction();

            // Check if vehicle already has pending disposal
            $existingDisposal = VehicleDisposal::where('vehicle_id', $validated['vehicle_id'])
                ->whereIn('status', ['pending', 'approved', 'in_progress'])
                ->first();

            if ($existingDisposal) {
                return back()->withErrors(['vehicle_id' => 'This vehicle already has a pending disposal request.']);
            }

            // Create disposal request
            $disposal = VehicleDisposal::create([
                'vehicle_id' => $validated['vehicle_id'],
                'disposal_reason' => $validated['disposal_reason'],
                'disposal_method' => $validated['disposal_method'],
                'estimated_value' => $validated['estimated_value'],
                'justification' => $validated['justification'],
                'condition_assessment' => $validated['condition_assessment'],
                'maintenance_cost_last_year' => $validated['maintenance_cost_last_year'],
                'proposed_disposal_date' => $validated['proposed_disposal_date'],
                'status' => 'pending',
                'created_by' => $user->id,
            ]);

            // Create asset valuation record
            AssetValuation::create([
                'vehicle_id' => $validated['vehicle_id'],
                'valuation_type' => 'disposal_estimate',
                'estimated_value' => $validated['estimated_value'],
                'valuation_date' => now(),
                'valuation_method' => 'internal_assessment',
                'notes' => 'Initial disposal estimate - ' . $validated['justification'],
                'created_by' => $user->id,
            ]);

            // Initialize approval workflow
            $this->initializeApprovalWorkflow($disposal);

            DB::commit();

            return redirect()->route('transport.disposal.index')
                ->with('success', 'Disposal request created successfully and sent for approval.');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error creating disposal request: ' . $e->getMessage());
            
            return back()
                ->withErrors(['error' => 'Error creating disposal request. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Show approval workflow
     */
    public function approvals(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->hasRole(['operational_admin', 'system_admin'])) {
            abort(403, 'Access denied. Admin access required.');
        }

        $pendingApprovals = VehicleDisposal::with([
            'vehicle:id,registration_number,make_model,year,current_mileage',
            'createdBy:id,name',
            'approvals.approver:id,name'
        ])
        ->where('status', 'pending')
        ->orderBy('created_at')
        ->get()
        ->map(function ($disposal) use ($user) {
            return [
                'id' => $disposal->id,
                'vehicle' => $disposal->vehicle,
                'disposal_reason' => $disposal->disposal_reason,
                'disposal_method' => $disposal->disposal_method,
                'estimated_value' => $disposal->estimated_value,
                'justification' => $disposal->justification,
                'created_by' => $disposal->createdBy->name,
                'created_at' => $disposal->created_at->toISOString(),
                'approval_status' => $this->getApprovalStatus($disposal),
                'can_approve' => $this->canUserApprove($disposal, $user),
                'user_approval' => $this->getUserApproval($disposal, $user),
            ];
        });

        return Inertia::render('TransportOfficer/Disposal/Approvals', [
            'pendingApprovals' => $pendingApprovals,
            'disposalReasons' => VehicleDisposal::DISPOSAL_REASONS,
            'disposalMethods' => VehicleDisposal::DISPOSAL_METHODS,
        ]);
    }

    /**
     * Process approval decision
     */
    public function processApproval(Request $request, VehicleDisposal $disposal)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$this->canUserApprove($disposal, $user)) {
            abort(403, 'You are not authorized to approve this disposal request.');
        }

        $validated = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'comments' => 'nullable|string|max:1000',
        ]);

        try {
            DB::beginTransaction();

            // Record the approval decision
            DisposalApproval::updateOrCreate(
                [
                    'disposal_id' => $disposal->id,
                    'approver_id' => $user->id,
                ],
                [
                    'approval_level' => $this->getApprovalLevel($user),
                    'decision' => $validated['decision'],
                    'comments' => $validated['comments'],
                    'approved_at' => now(),
                ]
            );

            // Check if all required approvals are complete
            $this->updateDisposalStatus($disposal);

            DB::commit();

            $message = $validated['decision'] === 'approved' 
                ? 'Disposal request approved successfully.'
                : 'Disposal request rejected.';

            return back()->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error processing disposal approval: ' . $e->getMessage());
            
            return back()->withErrors(['error' => 'Error processing approval. Please try again.']);
        }
    }

    /**
     * Initialize approval workflow
     */
    private function initializeApprovalWorkflow(VehicleDisposal $disposal): void
    {
        // Create required approval records
        $approvalLevels = [
            ['level' => 'transport_officer', 'required' => true],
            ['level' => 'operational_admin', 'required' => true],
        ];

        // High-value disposals require additional approval
        if ($disposal->estimated_value > 500000) {
            $approvalLevels[] = ['level' => 'system_admin', 'required' => true];
        }

        foreach ($approvalLevels as $level) {
            DisposalApproval::create([
                'disposal_id' => $disposal->id,
                'approval_level' => $level['level'],
                'decision' => 'pending',
                'required' => $level['required'],
            ]);
        }
    }

    /**
     * Get approval status for disposal
     */
    private function getApprovalStatus(VehicleDisposal $disposal): array
    {
        $approvals = $disposal->approvals;
        
        $total = $approvals->where('required', true)->count();
        $approved = $approvals->where('required', true)->where('decision', 'approved')->count();
        $rejected = $approvals->where('decision', 'rejected')->count();

        return [
            'total_required' => $total,
            'approved_count' => $approved,
            'rejected_count' => $rejected,
            'pending_count' => $total - $approved,
            'is_fully_approved' => $approved === $total && $rejected === 0,
            'is_rejected' => $rejected > 0,
        ];
    }

    /**
     * Check if user can approve disposal
     */
    private function canUserApprove(VehicleDisposal $disposal, $user): bool
    {
        $userLevel = $this->getApprovalLevel($user);
        
        return $disposal->approvals()
            ->where('approval_level', $userLevel)
            ->where('decision', 'pending')
            ->exists();
    }

    /**
     * Get user's approval level
     */
    private function getApprovalLevel($user): string
    {
        if ($user->hasRole('system_admin')) {
            return 'system_admin';
        } elseif ($user->hasRole('operational_admin')) {
            return 'operational_admin';
        } else {
            return 'transport_officer';
        }
    }

    /**
     * Get user's approval for disposal
     */
    private function getUserApproval(VehicleDisposal $disposal, $user): ?array
    {
        $approval = $disposal->approvals()
            ->where('approver_id', $user->id)
            ->first();

        return $approval ? [
            'decision' => $approval->decision,
            'comments' => $approval->comments,
            'approved_at' => $approval->approved_at?->toISOString(),
        ] : null;
    }

    /**
     * Update disposal status based on approvals
     */
    private function updateDisposalStatus(VehicleDisposal $disposal): void
    {
        $approvalStatus = $this->getApprovalStatus($disposal);

        if ($approvalStatus['is_rejected']) {
            $disposal->update(['status' => 'rejected']);
        } elseif ($approvalStatus['is_fully_approved']) {
            $disposal->update(['status' => 'approved']);
        }
    }
}