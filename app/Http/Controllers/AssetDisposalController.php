<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\AssetDisposal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class AssetDisposalController extends Controller
{
    /**
     * Display a listing of asset disposals
     */
    public function index(Request $request)
    {
        $disposals = AssetDisposal::query()
            ->with(['vehicle'])
            ->when($request->search, fn($query, $search) =>
                $query->whereHas('vehicle', fn($q) =>
                    $q->where('registration_number', 'ILIKE', "%{$search}%")
                      ->orWhere('make_model', 'ILIKE', "%{$search}%")
                )
                ->orWhere('disposal_method', 'ILIKE', "%{$search}%")
                ->orWhere('reason', 'ILIKE', "%{$search}%")
            )
            ->when($request->status, fn($query, $status) =>
                $query->where('status', $status)
            )
            ->when($request->method, fn($query, $method) =>
                $query->where('disposal_method', $method)
            )
            ->when($request->date_from, fn($query, $dateFrom) =>
                $query->where('disposal_date', '>=', $dateFrom)
            )
            ->when($request->date_to, fn($query, $dateTo) =>
                $query->where('disposal_date', '<=', $dateTo)
            )
            ->orderBy($request->sort ?? 'disposal_date', $request->direction ?? 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('AssetDisposal/Index', [
            'disposals' => $disposals,
            'filters' => $request->only([
                'search', 'status', 'method',
                'date_from', 'date_to', 'sort', 'direction'
            ]),
            'disposalMethods' => AssetDisposal::DISPOSAL_METHODS,
            'statuses' => AssetDisposal::STATUSES,
            'candidateVehicles' => $this->getCandidateVehicles(),
            'stats' => [
                'total' => AssetDisposal::count(),
                'pending' => AssetDisposal::where('status', 'pending')->count(),
                'approved' => AssetDisposal::where('status', 'approved')->count(),
                'completed' => AssetDisposal::where('status', 'completed')->count(),
                'total_disposal_value' => AssetDisposal::where('status', 'completed')->sum('disposal_value'),
                'total_book_value' => AssetDisposal::where('status', 'completed')->sum('book_value_at_disposal'),
            ]
        ]);
    }

    /**
     * Get vehicles that are candidates for disposal
     */
    private function getCandidateVehicles()
    {
        return Vehicle::select('id', 'registration_number', 'make_model', 'year_of_purchase', 'asset_condition', 'net_book_value')
            ->where(function ($query) {
                $query->where('asset_condition', 'unserviceable')
                      ->orWhere('year_of_purchase', '<', now()->subYears(10)->year)
                      ->orWhere('net_book_value', '<', 10000);
            })
            ->whereDoesntHave('disposals', function ($query) {
                $query->whereIn('status', ['pending', 'approved', 'completed']);
            })
            ->orderBy('year_of_purchase')
            ->get();
    }

    /**
     * Show the form for creating a new asset disposal
     */
    public function create(Request $request)
    {
        $vehicle = null;
        if ($request->vehicle_id) {
            $vehicle = Vehicle::find($request->vehicle_id);
        }

        return Inertia::render('AssetDisposal/Create', [
            'vehicles' => $this->getCandidateVehicles(),
            'selectedVehicle' => $vehicle,
            'disposalMethods' => AssetDisposal::DISPOSAL_METHODS,
            'reasons' => AssetDisposal::DISPOSAL_REASONS,
        ]);
    }

    /**
     * Store a newly created asset disposal
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'reason' => 'required|string|max:255',
            'disposal_method' => ['required', Rule::in(array_keys(AssetDisposal::DISPOSAL_METHODS))],
            'proposed_disposal_date' => 'required|date|after_or_equal:today',
            'estimated_disposal_value' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Get vehicle's current book value
        $vehicle = Vehicle::find($validated['vehicle_id']);
        $validated['book_value_at_disposal'] = $vehicle->net_book_value;
        $validated['status'] = 'pending';
        $validated['created_by'] = auth()->id();

        $disposal = AssetDisposal::create($validated);

        return redirect()->route('transport-officer.asset-disposal.show', $disposal)
            ->with('success', 'Asset disposal request created successfully.');
    }

    /**
     * Display the specified asset disposal
     */
    public function show(AssetDisposal $assetDisposal)
    {
        $assetDisposal->load(['vehicle', 'createdBy', 'approvedBy']);

        return Inertia::render('AssetDisposal/Show', [
            'disposal' => $assetDisposal,
            'vehicle' => $assetDisposal->vehicle,
            'vehicleHistory' => [
                'maintenances' => $assetDisposal->vehicle->maintenances()
                    ->latest()
                    ->limit(5)
                    ->get(),
                'assignments' => $assetDisposal->vehicle->assignments()
                    ->with('driver')
                    ->latest()
                    ->limit(5)
                    ->get(),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified asset disposal
     */
    public function edit(AssetDisposal $assetDisposal)
    {
        $assetDisposal->load('vehicle');

        return Inertia::render('AssetDisposal/Edit', [
            'disposal' => $assetDisposal,
            'vehicles' => $this->getCandidateVehicles(),
            'disposalMethods' => AssetDisposal::DISPOSAL_METHODS,
            'reasons' => AssetDisposal::DISPOSAL_REASONS,
            'statuses' => AssetDisposal::STATUSES,
        ]);
    }

    /**
     * Update the specified asset disposal
     */
    public function update(Request $request, AssetDisposal $assetDisposal)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'reason' => 'required|string|max:255',
            'disposal_method' => ['required', Rule::in(array_keys(AssetDisposal::DISPOSAL_METHODS))],
            'proposed_disposal_date' => 'required|date',
            'actual_disposal_date' => 'nullable|date',
            'estimated_disposal_value' => 'nullable|numeric|min:0',
            'disposal_value' => 'nullable|numeric|min:0',
            'status' => ['required', Rule::in(array_keys(AssetDisposal::STATUSES))],
            'description' => 'nullable|string',
            'notes' => 'nullable|string',
            'buyer_details' => 'nullable|string',
            'disposal_certificate' => 'nullable|string',
        ]);

        // If status is being changed to completed, require actual disposal date and value
        if ($validated['status'] === 'completed') {
            $request->validate([
                'actual_disposal_date' => 'required|date',
                'disposal_value' => 'required|numeric|min:0',
            ]);

            // Update the vehicle's disposal information
            $assetDisposal->vehicle->update([
                'date_of_disposal' => $validated['actual_disposal_date'],
                'disposal_value' => $validated['disposal_value'],
            ]);
        }

        $assetDisposal->update($validated);

        return redirect()->route('transport-officer.asset-disposal.show', $assetDisposal)
            ->with('success', 'Asset disposal updated successfully.');
    }

    /**
     * Remove the specified asset disposal
     */
    public function destroy(AssetDisposal $assetDisposal)
    {
        // Don't allow deletion of completed disposals
        if ($assetDisposal->status === 'completed') {
            return back()->withErrors([
                'disposal' => 'Cannot delete completed asset disposals.'
            ]);
        }

        $assetDisposal->delete();

        return redirect()->route('transport-officer.asset-disposal.index')
            ->with('success', 'Asset disposal deleted successfully.');
    }

    /**
     * Approve asset disposal
     */
    public function approve(Request $request, AssetDisposal $assetDisposal)
    {
        $validated = $request->validate([
            'approval_notes' => 'nullable|string',
        ]);

        $assetDisposal->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_notes' => $validated['approval_notes'],
        ]);

        return back()->with('success', 'Asset disposal approved successfully.');
    }

    /**
     * Reject asset disposal
     */
    public function reject(Request $request, AssetDisposal $assetDisposal)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string',
        ]);

        $assetDisposal->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return back()->with('success', 'Asset disposal rejected.');
    }

    /**
     * Complete asset disposal
     */
    public function complete(Request $request, AssetDisposal $assetDisposal)
    {
        $validated = $request->validate([
            'actual_disposal_date' => 'required|date',
            'disposal_value' => 'required|numeric|min:0',
            'buyer_details' => 'nullable|string',
            'disposal_certificate' => 'nullable|string',
            'completion_notes' => 'nullable|string',
        ]);

        $assetDisposal->update([
            'status' => 'completed',
            'actual_disposal_date' => $validated['actual_disposal_date'],
            'disposal_value' => $validated['disposal_value'],
            'buyer_details' => $validated['buyer_details'],
            'disposal_certificate' => $validated['disposal_certificate'],
            'notes' => $assetDisposal->notes . "\n\nCompletion Notes: " . ($validated['completion_notes'] ?? ''),
        ]);

        // Update the vehicle's disposal information
        $assetDisposal->vehicle->update([
            'date_of_disposal' => $validated['actual_disposal_date'],
            'disposal_value' => $validated['disposal_value'],
        ]);

        return back()->with('success', 'Asset disposal completed successfully.');
    }

    /**
     * Get disposal analytics for dashboard
     */
    public function analytics()
    {
        $currentYear = now()->year;

        $analytics = [
            'yearly_summary' => [
                'total_disposals' => AssetDisposal::whereYear('actual_disposal_date', $currentYear)->count(),
                'total_disposal_value' => AssetDisposal::whereYear('actual_disposal_date', $currentYear)->sum('disposal_value'),
                'total_book_value' => AssetDisposal::whereYear('actual_disposal_date', $currentYear)->sum('book_value_at_disposal'),
                'gain_loss' => AssetDisposal::whereYear('actual_disposal_date', $currentYear)
                    ->selectRaw('SUM(disposal_value - book_value_at_disposal) as gain_loss')
                    ->value('gain_loss') ?? 0,
            ],
            'monthly_trends' => AssetDisposal::where('status', 'completed')
                ->whereYear('actual_disposal_date', $currentYear)
                ->selectRaw('MONTH(actual_disposal_date) as month, COUNT(*) as count, SUM(disposal_value) as value')
                ->groupBy('month')
                ->orderBy('month')
                ->get(),
            'disposal_methods' => AssetDisposal::where('status', 'completed')
                ->selectRaw('disposal_method, COUNT(*) as count, SUM(disposal_value) as total_value')
                ->groupBy('disposal_method')
                ->get(),
            'pending_approvals' => AssetDisposal::where('status', 'pending')->count(),
        ];

        return response()->json($analytics);
    }

    /**
     * Export asset disposal data
     */
    public function export(Request $request)
    {
        $disposals = AssetDisposal::query()
            ->with(['vehicle', 'createdBy', 'approvedBy'])
            ->when($request->status, fn($query, $status) => $query->where('status', $status))
            ->when($request->method, fn($query, $method) => $query->where('disposal_method', $method))
            ->orderBy('disposal_date', 'desc')
            ->get();

        $disposalData = [
            'disposals' => $disposals->map(function ($disposal) {
                return [
                    'vehicle' => $disposal->vehicle->registration_number . ' - ' . $disposal->vehicle->make_model,
                    'year' => $disposal->vehicle->year_of_purchase,
                    'reason' => $disposal->reason,
                    'disposal_method' => $disposal->disposal_method_label,
                    'proposed_date' => $disposal->proposed_disposal_date->format('Y-m-d'),
                    'actual_date' => $disposal->actual_disposal_date?->format('Y-m-d') ?? 'N/A',
                    'book_value' => $disposal->book_value_at_disposal ?? 0,
                    'disposal_value' => $disposal->disposal_value ?? 0,
                    'gain_loss' => ($disposal->disposal_value ?? 0) - ($disposal->book_value_at_disposal ?? 0),
                    'status' => ucfirst($disposal->status),
                    'created_by' => $disposal->createdBy->name ?? 'System',
                    'approved_by' => $disposal->approvedBy->name ?? 'N/A',
                ];
            })->toArray(),
            'summary' => [
                'total_disposals' => $disposals->count(),
                'completed' => $disposals->where('status', 'completed')->count(),
                'pending' => $disposals->where('status', 'pending')->count(),
                'total_book_value' => $disposals->sum('book_value_at_disposal'),
                'total_disposal_value' => $disposals->sum('disposal_value'),
                'total_gain_loss' => $disposals->sum('disposal_value') - $disposals->sum('book_value_at_disposal'),
            ]
        ];

        return response()->json($disposalData);
    }
}
