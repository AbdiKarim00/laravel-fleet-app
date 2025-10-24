<?php

namespace App\Http\Controllers\TransportOfficer\Disposal;

use App\Http\Controllers\Controller;
use App\Models\AssetValuation;
use App\Models\AssetDisposal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class AssetValuationController extends Controller
{
    /**
     * Display a listing of asset valuations
     */
    public function index(Request $request)
    {
        $valuations = AssetValuation::query()
            ->with(['assetDisposal.vehicle', 'valuator'])
            ->when($request->search, fn($query, $search) =>
                $query->whereHas('assetDisposal.vehicle', fn($q) =>
                    $q->where('registration_number', 'ILIKE', "%{$search}%")
                      ->orWhere('make_model', 'ILIKE', "%{$search}%")
                )
            )
            ->when($request->status, fn($query, $status) =>
                $query->where('status', $status)
            )
            ->when($request->method, fn($query, $method) =>
                $query->where('valuation_method', $method)
            )
            ->when($request->confidence, fn($query, $confidence) =>
                $query->where('confidence_level', $confidence)
            )
            ->orderBy($request->sort ?? 'valuation_date', $request->direction ?? 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('TransportOfficer/Disposal/Valuation/Index', [
            'valuations' => $valuations,
            'filters' => $request->only(['search', 'status', 'method', 'confidence', 'sort', 'direction']),
            'valuationMethods' => AssetValuation::VALUATION_METHODS,
            'confidenceLevels' => AssetValuation::CONFIDENCE_LEVELS,
            'statuses' => AssetValuation::STATUSES,
            'stats' => [
                'total' => AssetValuation::count(),
                'final' => AssetValuation::where('status', 'final')->count(),
                'expired' => AssetValuation::where('status', 'expired')->count(),
                'avg_recovery_rate' => AssetValuation::final()->avg('recovery_rate') ?? 0,
            ]
        ]);
    }

    /**
     * Show the form for creating a new valuation
     */
    public function create(Request $request)
    {
        $assetDisposal = null;
        if ($request->asset_disposal_id) {
            $assetDisposal = AssetDisposal::with('vehicle')->find($request->asset_disposal_id);
        }

        $pendingDisposals = AssetDisposal::with('vehicle')
            ->whereIn('status', ['pending', 'approved'])
            ->whereDoesntHave('valuations', fn($q) => $q->where('status', 'final'))
            ->get();

        return Inertia::render('TransportOfficer/Disposal/Valuation/Create', [
            'pendingDisposals' => $pendingDisposals,
            'selectedDisposal' => $assetDisposal,
            'valuationMethods' => AssetValuation::VALUATION_METHODS,
            'confidenceLevels' => AssetValuation::CONFIDENCE_LEVELS,
        ]);
    }

    /**
     * Store a newly created valuation
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'asset_disposal_id' => 'required|exists:asset_disposals,id',
            'valuation_method' => ['required', Rule::in(array_keys(AssetValuation::VALUATION_METHODS))],
            'book_value' => 'required|numeric|min:0',
            'market_value' => 'required|numeric|min:0',
            'salvage_value' => 'nullable|numeric|min:0',
            'scrap_value' => 'nullable|numeric|min:0',
            'market_comparisons' => 'nullable|array',
            'market_comparisons.*.make_model' => 'required_with:market_comparisons|string',
            'market_comparisons.*.year' => 'required_with:market_comparisons|integer',
            'market_comparisons.*.mileage' => 'required_with:market_comparisons|integer',
            'market_comparisons.*.price' => 'required_with:market_comparisons|numeric',
            'market_comparisons.*.source' => 'required_with:market_comparisons|string',
            'depreciation_factors' => 'nullable|array',
            'valuation_notes' => 'nullable|string',
            'confidence_level' => ['required', Rule::in(array_keys(AssetValuation::CONFIDENCE_LEVELS))],
            'valuation_date' => 'required|date',
            'valid_until' => 'required|date|after:valuation_date',
        ]);

        $validated['valuator_id'] = auth()->id();
        $validated['status'] = 'draft';

        $valuation = AssetValuation::create($validated);

        return redirect()->route('transport.disposal.valuation.show', $valuation)
            ->with('success', 'Asset valuation created successfully.');
    }

    /**
     * Display the specified valuation
     */
    public function show(AssetValuation $valuation)
    {
        $valuation->load(['assetDisposal.vehicle', 'valuator']);

        return Inertia::render('TransportOfficer/Disposal/Valuation/Show', [
            'valuation' => $valuation,
            'assetDisposal' => $valuation->assetDisposal,
            'vehicle' => $valuation->assetDisposal->vehicle,
            'valuationSummary' => $valuation->valuation_summary,
        ]);
    }

    /**
     * Show the form for editing the specified valuation
     */
    public function edit(AssetValuation $valuation)
    {
        $valuation->load(['assetDisposal.vehicle']);

        return Inertia::render('TransportOfficer/Disposal/Valuation/Edit', [
            'valuation' => $valuation,
            'valuationMethods' => AssetValuation::VALUATION_METHODS,
            'confidenceLevels' => AssetValuation::CONFIDENCE_LEVELS,
            'statuses' => AssetValuation::STATUSES,
        ]);
    }

    /**
     * Update the specified valuation
     */
    public function update(Request $request, AssetValuation $valuation)
    {
        $validated = $request->validate([
            'valuation_method' => ['required', Rule::in(array_keys(AssetValuation::VALUATION_METHODS))],
            'book_value' => 'required|numeric|min:0',
            'market_value' => 'required|numeric|min:0',
            'salvage_value' => 'nullable|numeric|min:0',
            'scrap_value' => 'nullable|numeric|min:0',
            'market_comparisons' => 'nullable|array',
            'depreciation_factors' => 'nullable|array',
            'valuation_notes' => 'nullable|string',
            'confidence_level' => ['required', Rule::in(array_keys(AssetValuation::CONFIDENCE_LEVELS))],
            'status' => ['required', Rule::in(array_keys(AssetValuation::STATUSES))],
            'valuation_date' => 'required|date',
            'valid_until' => 'required|date|after:valuation_date',
        ]);

        $valuation->update($validated);

        return redirect()->route('transport.disposal.valuation.show', $valuation)
            ->with('success', 'Asset valuation updated successfully.');
    }

    /**
     * Remove the specified valuation
     */
    public function destroy(AssetValuation $valuation)
    {
        if ($valuation->status === 'final') {
            return back()->withErrors([
                'valuation' => 'Cannot delete final valuations.'
            ]);
        }

        $valuation->delete();

        return redirect()->route('transport.disposal.valuation.index')
            ->with('success', 'Asset valuation deleted successfully.');
    }

    /**
     * Finalize valuation
     */
    public function finalize(Request $request, AssetValuation $valuation)
    {
        $validated = $request->validate([
            'final_notes' => 'nullable|string',
        ]);

        $valuation->update([
            'status' => 'final',
            'valuation_notes' => $valuation->valuation_notes . "\n\nFinalized: " . ($validated['final_notes'] ?? ''),
        ]);

        // Update the asset disposal with the valuation
        $valuation->assetDisposal->update([
            'estimated_disposal_value' => $valuation->market_value,
        ]);

        return back()->with('success', 'Asset valuation finalized successfully.');
    }

    /**
     * Generate market comparison report
     */
    public function marketComparison(Request $request)
    {
        $validated = $request->validate([
            'make_model' => 'required|string',
            'year_from' => 'required|integer',
            'year_to' => 'required|integer',
            'mileage_max' => 'nullable|integer',
        ]);

        // This would typically integrate with external APIs or databases
        // For now, we'll return mock data structure
        $comparisons = [
            'average_price' => 45000,
            'price_range' => ['min' => 35000, 'max' => 55000],
            'listings' => [
                [
                    'make_model' => $validated['make_model'],
                    'year' => 2018,
                    'mileage' => 85000,
                    'price' => 42000,
                    'source' => 'AutoTrader',
                    'condition' => 'Good',
                ],
                // More listings...
            ],
            'depreciation_rate' => 15.5, // Annual percentage
            'market_trend' => 'stable',
        ];

        return response()->json($comparisons);
    }

    /**
     * Get valuation analytics
     */
    public function analytics()
    {
        $analytics = [
            'summary' => [
                'total_valuations' => AssetValuation::count(),
                'final_valuations' => AssetValuation::where('status', 'final')->count(),
                'avg_recovery_rate' => AssetValuation::final()->avg('recovery_rate') ?? 0,
                'total_estimated_value' => AssetValuation::final()->sum('market_value'),
            ],
            'by_method' => AssetValuation::selectRaw('valuation_method, COUNT(*) as count, AVG(market_value) as avg_value')
                ->groupBy('valuation_method')
                ->get(),
            'confidence_distribution' => AssetValuation::selectRaw('confidence_level, COUNT(*) as count')
                ->groupBy('confidence_level')
                ->get(),
            'monthly_trends' => AssetValuation::selectRaw('DATE_TRUNC(\'month\', valuation_date) as month, 
                COUNT(*) as count, AVG(market_value) as avg_value, AVG(recovery_rate) as avg_recovery')
                ->groupBy('month')
                ->orderBy('month')
                ->get(),
        ];

        return response()->json($analytics);
    }
}