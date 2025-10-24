<?php

namespace App\Http\Controllers\TransportOfficer\Disposal;

use App\Http\Controllers\Controller;
use App\Models\DisposalApproval;
use App\Models\AssetDisposal;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class DisposalApprovalController extends Controller
{
    /**
     * Display a listing of disposal approvals
     */
    public function index(Request $request)
    {
        $approvals = DisposalApproval::query()
            ->with(['assetDisposal.vehicle', 'approver'])
            ->when($request->search, fn($query, $search) =>
                $query->whereHas('assetDisposal.vehicle', fn($q) =>
                    $q->where('registration_number', 'ILIKE', "%{$search}%")
                      ->orWhere('make_model', 'ILIKE', "%{$search}%")
                )
            )
            ->when($request->status, fn($query, $status) =>
                $query->where('status', $status)
            )
            ->when($request->level, fn($query, $level) =>
                $query->where('approval_level', $level)
            )
            ->when($request->approver_id, fn($query, $approverId) =>
                $query->where('approver_id', $approverId)
            )
            ->orderBy($request->sort ?? 'due_date', $request->direction ?? 'asc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('TransportOfficer/Disposal/Approval/Index', [
            'approvals' => $approvals,
            'filters' => $request->only(['search', 'status', 'level', 'approver_id', 'sort', 'direction']),
            'approvalLevels' => DisposalApproval::APPROVAL_LEVELS,
            'statuses' => DisposalApproval::STATUSES,
            'approvers' => User::whereHas('roles', fn($q) => 
                $q->whereIn('name', ['transport_officer', 'department_head', 'system_admin'])
            )->select('id', 'name')->get(),
            'stats' => [
                'total' => DisposalApproval::count(),
                'pending' => DisposalApproval::where('status', 'pending')->count(),
                'overdue' => DisposalApproval::overdue()->count(),
                'my_pending' => DisposalApproval::where('approver_id', auth()->id())
                    ->where('status', 'pending')->count(),
            ]
        ]);
    }

    /**
     * Show the form for creating a new approval workflow
     */
    public function create(Request $request)
    {
        $assetDisposal = null;
        if ($request->asset_disposal_id) {
            $assetDisposal = AssetDisposal::with('vehicle')->find($request->asset_disposal_id);
        }

        $pendingDisposals = AssetDisposal::with('vehicle')
            ->where('status', 'pending')
            ->whereDoesntHave('approvals')
            ->get();

        $approvers = User::whereHas('roles', fn($q) => 
            $q->whereIn('name', ['transport_officer', 'department_head', 'system_admin'])
        )->select('id', 'name')->get();

        return Inertia::render('TransportOfficer/Disposal/Approval/Create', [
            'pendingDisposals' => $pendingDisposals,
            'selectedDisposal' => $assetDisposal,
            'approvalLevels' => DisposalApproval::APPROVAL_LEVELS,
            'approvers' => $approvers,
        ]);
    }

    /**
     * Store a newly created approval workflow
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'asset_disposal_id' => 'required|exists:asset_disposals,id',
            'approvals' => 'required|array|min:1',
            'approvals.*.approval_level' => ['required', Rule::in(array_keys(DisposalApproval::APPROVAL_LEVELS))],
            'approvals.*.approver_id' => 'required|exists:users,id',
            'approvals.*.due_date' => 'required|date|after:today',
            'approvals.*.conditions' => 'nullable|array',
        ]);

        // Create approval workflow
        foreach ($validated['approvals'] as $index => $approvalData) {
            DisposalApproval::create([
                'asset_disposal_id' => $validated['asset_disposal_id'],
                'approval_level' => $approvalData['approval_level'],
                'approver_id' => $approvalData['approver_id'],
                'due_date' => $approvalData['due_date'],
                'conditions' => $approvalData['conditions'] ?? [],
                'sequence_order' => $index + 1,
                'status' => $index === 0 ? 'pending' : 'pending', // All start as pending for parallel approval
            ]);
        }

        return redirect()->route('transport.disposal.approval.index')
            ->with('success', 'Approval workflow created successfully.');
    }

    /**
     * Display the specified approval
     */
    public function show(DisposalApproval $approval)
    {
        $approval->load(['assetDisposal.vehicle', 'approver']);

        // Get related approvals in the same workflow
        $relatedApprovals = DisposalApproval::where('asset_disposal_id', $approval->asset_disposal_id)
            ->with('approver')
            ->orderBy('sequence_order')
            ->get();

        return Inertia::render('TransportOfficer/Disposal/Approval/Show', [
            'approval' => $approval,
            'relatedApprovals' => $relatedApprovals,
            'assetDisposal' => $approval->assetDisposal,
            'vehicle' => $approval->assetDisposal->vehicle,
        ]);
    }

    /**
     * Show the form for editing the specified approval
     */
    public function edit(DisposalApproval $approval)
    {
        $approval->load(['assetDisposal.vehicle', 'approver']);

        $approvers = User::whereHas('roles', fn($q) => 
            $q->whereIn('name', ['transport_officer', 'department_head', 'system_admin'])
        )->select('id', 'name')->get();

        return Inertia::render('TransportOfficer/Disposal/Approval/Edit', [
            'approval' => $approval,
            'approvalLevels' => DisposalApproval::APPROVAL_LEVELS,
            'statuses' => DisposalApproval::STATUSES,
            'approvers' => $approvers,
        ]);
    }

    /**
     * Update the specified approval
     */
    public function update(Request $request, DisposalApproval $approval)
    {
        $validated = $request->validate([
            'approval_level' => ['required', Rule::in(array_keys(DisposalApproval::APPROVAL_LEVELS))],
            'approver_id' => 'required|exists:users,id',
            'due_date' => 'required|date',
            'conditions' => 'nullable|array',
            'comments' => 'nullable|string',
        ]);

        $approval->update($validated);

        return redirect()->route('transport.disposal.approval.show', $approval)
            ->with('success', 'Approval updated successfully.');
    }

    /**
     * Approve disposal
     */
    public function approve(Request $request, DisposalApproval $approval)
    {
        $validated = $request->validate([
            'comments' => 'nullable|string',
        ]);

        $approval->update([
            'status' => 'approved',
            'comments' => $validated['comments'],
            'reviewed_at' => now(),
        ]);

        // Check if all approvals in workflow are complete
        $this->checkWorkflowCompletion($approval->asset_disposal_id);

        return back()->with('success', 'Disposal approved successfully.');
    }

    /**
     * Reject disposal
     */
    public function reject(Request $request, DisposalApproval $approval)
    {
        $validated = $request->validate([
            'comments' => 'required|string',
        ]);

        $approval->update([
            'status' => 'rejected',
            'comments' => $validated['comments'],
            'reviewed_at' => now(),
        ]);

        // Update asset disposal status
        $approval->assetDisposal->update(['status' => 'rejected']);

        return back()->with('success', 'Disposal rejected.');
    }

    /**
     * Escalate approval
     */
    public function escalate(Request $request, DisposalApproval $approval)
    {
        $validated = $request->validate([
            'escalation_reason' => 'required|string',
            'new_approver_id' => 'required|exists:users,id',
        ]);

        $approval->update([
            'status' => 'escalated',
            'comments' => ($approval->comments ?? '') . "\n\nEscalated: " . $validated['escalation_reason'],
            'approver_id' => $validated['new_approver_id'],
            'due_date' => now()->addDays(3), // Reset due date
        ]);

        return back()->with('success', 'Approval escalated successfully.');
    }

    /**
     * Check if workflow is complete and update asset disposal status
     */
    private function checkWorkflowCompletion($assetDisposalId)
    {
        $approvals = DisposalApproval::where('asset_disposal_id', $assetDisposalId)->get();
        
        $allApproved = $approvals->every(fn($approval) => $approval->status === 'approved');
        $anyRejected = $approvals->contains(fn($approval) => $approval->status === 'rejected');

        if ($allApproved) {
            AssetDisposal::find($assetDisposalId)->update(['status' => 'approved']);
        } elseif ($anyRejected) {
            AssetDisposal::find($assetDisposalId)->update(['status' => 'rejected']);
        }
    }

    /**
     * Get approval analytics
     */
    public function analytics()
    {
        $analytics = [
            'summary' => [
                'total_approvals' => DisposalApproval::count(),
                'pending_approvals' => DisposalApproval::where('status', 'pending')->count(),
                'overdue_approvals' => DisposalApproval::overdue()->count(),
                'avg_approval_time' => DisposalApproval::where('status', 'approved')
                    ->whereNotNull('reviewed_at')
                    ->selectRaw('AVG(EXTRACT(EPOCH FROM (reviewed_at - created_at))/86400) as avg_days')
                    ->value('avg_days') ?? 0,
            ],
            'by_level' => DisposalApproval::selectRaw('approval_level, COUNT(*) as count, 
                COUNT(CASE WHEN status = \'approved\' THEN 1 END) as approved_count')
                ->groupBy('approval_level')
                ->get(),
            'by_approver' => DisposalApproval::with('approver:id,name')
                ->selectRaw('approver_id, COUNT(*) as total, 
                    COUNT(CASE WHEN status = \'approved\' THEN 1 END) as approved,
                    COUNT(CASE WHEN status = \'pending\' THEN 1 END) as pending')
                ->groupBy('approver_id')
                ->get(),
        ];

        return response()->json($analytics);
    }
}