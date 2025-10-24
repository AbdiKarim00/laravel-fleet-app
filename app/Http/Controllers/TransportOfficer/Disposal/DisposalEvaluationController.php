<?php

namespace App\Http\Controllers\TransportOfficer\Disposal;

use App\Http\Controllers\Controller;
use App\Models\DisposalEvaluation;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class DisposalEvaluationController extends Controller
{
    /**
     * Display a listing of disposal evaluations
     */
    public function index(Request $request)
    {
        $evaluations = DisposalEvaluation::query()
            ->with(['vehicle', 'evaluator'])
            ->when($request->search, fn($query, $search) =>
                $query->whereHas('vehicle', fn($q) =>
                    $q->where('registration_number', 'ILIKE', "%{$search}%")
                      ->orWhere('make_model', 'ILIKE', "%{$search}%")
                )
            )
            ->when($request->status, fn($query, $status) =>
                $query->where('status', $status)
            )
            ->when($request->recommendation, fn($query, $recommendation) =>
                $query->where('recommendation', $recommendation)
            )
            ->orderBy($request->sort ?? 'evaluation_date', $request->direction ?? 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('TransportOfficer/Disposal/Evaluation/Index', [
            'evaluations' => $evaluations,
            'filters' => $request->only(['search', 'status', 'recommendation', 'sort', 'direction']),
            'evaluationTypes' => DisposalEvaluation::EVALUATION_TYPES,
            'recommendations' => DisposalEvaluation::RECOMMENDATIONS,
            'statuses' => DisposalEvaluation::STATUSES,
            'stats' => [
                'total' => DisposalEvaluation::count(),
                'pending' => DisposalEvaluation::where('status', 'pending')->count(),
                'dispose_recommended' => DisposalEvaluation::where('recommendation', 'dispose')->count(),
                'overdue' => DisposalEvaluation::overdue()->count(),
            ]
        ]);
    }

    /**
     * Show the form for creating a new evaluation
     */
    public function create(Request $request)
    {
        $vehicle = null;
        if ($request->vehicle_id) {
            $vehicle = Vehicle::with(['maintenances' => fn($q) => $q->latest()->limit(5)])
                ->find($request->vehicle_id);
        }

        $candidateVehicles = Vehicle::select('id', 'registration_number', 'make_model', 'year_of_purchase', 'asset_condition', 'mileage')
            ->where(function ($query) {
                $query->where('asset_condition', 'unserviceable')
                      ->orWhere('year_of_purchase', '<', now()->subYears(8)->year)
                      ->orWhereRaw('mileage > 200000');
            })
            ->orderBy('year_of_purchase')
            ->get();

        return Inertia::render('TransportOfficer/Disposal/Evaluation/Create', [
            'candidateVehicles' => $candidateVehicles,
            'selectedVehicle' => $vehicle,
            'evaluationTypes' => DisposalEvaluation::EVALUATION_TYPES,
            'recommendations' => DisposalEvaluation::RECOMMENDATIONS,
        ]);
    }

    /**
     * Store a newly created evaluation
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'evaluation_type' => ['required', Rule::in(array_keys(DisposalEvaluation::EVALUATION_TYPES))],
            'inspection_notes' => 'required|string',
            'condition_assessment' => 'required|array',
            'condition_assessment.*' => 'numeric|min:1|max:10',
            'estimated_repair_cost' => 'nullable|numeric|min:0',
            'current_market_value' => 'nullable|numeric|min:0',
            'recommendation' => ['required', Rule::in(array_keys(DisposalEvaluation::RECOMMENDATIONS))],
            'recommendation_reason' => 'required|string',
            'supporting_documents' => 'nullable|array',
            'evaluation_date' => 'required|date',
            'next_evaluation_due' => 'nullable|date|after:evaluation_date',
        ]);

        $validated['evaluator_id'] = auth()->id();
        $validated['status'] = 'pending';

        $evaluation = DisposalEvaluation::create($validated);

        return redirect()->route('transport.disposal.evaluation.show', $evaluation)
            ->with('success', 'Disposal evaluation created successfully.');
    }

    /**
     * Display the specified evaluation
     */
    public function show(DisposalEvaluation $evaluation)
    {
        $evaluation->load(['vehicle.maintenances', 'evaluator']);

        return Inertia::render('TransportOfficer/Disposal/Evaluation/Show', [
            'evaluation' => $evaluation,
            'vehicle' => $evaluation->vehicle,
            'vehicleHistory' => [
                'maintenances' => $evaluation->vehicle->maintenances()
                    ->latest()
                    ->limit(10)
                    ->get(),
                'assignments' => $evaluation->vehicle->assignments()
                    ->with('driver')
                    ->latest()
                    ->limit(5)
                    ->get(),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified evaluation
     */
    public function edit(DisposalEvaluation $evaluation)
    {
        $evaluation->load('vehicle');

        return Inertia::render('TransportOfficer/Disposal/Evaluation/Edit', [
            'evaluation' => $evaluation,
            'evaluationTypes' => DisposalEvaluation::EVALUATION_TYPES,
            'recommendations' => DisposalEvaluation::RECOMMENDATIONS,
            'statuses' => DisposalEvaluation::STATUSES,
        ]);
    }

    /**
     * Update the specified evaluation
     */
    public function update(Request $request, DisposalEvaluation $evaluation)
    {
        $validated = $request->validate([
            'evaluation_type' => ['required', Rule::in(array_keys(DisposalEvaluation::EVALUATION_TYPES))],
            'inspection_notes' => 'required|string',
            'condition_assessment' => 'required|array',
            'condition_assessment.*' => 'numeric|min:1|max:10',
            'estimated_repair_cost' => 'nullable|numeric|min:0',
            'current_market_value' => 'nullable|numeric|min:0',
            'recommendation' => ['required', Rule::in(array_keys(DisposalEvaluation::RECOMMENDATIONS))],
            'recommendation_reason' => 'required|string',
            'supporting_documents' => 'nullable|array',
            'status' => ['required', Rule::in(array_keys(DisposalEvaluation::STATUSES))],
            'evaluation_date' => 'required|date',
            'next_evaluation_due' => 'nullable|date|after:evaluation_date',
        ]);

        $evaluation->update($validated);

        return redirect()->route('transport.disposal.evaluation.show', $evaluation)
            ->with('success', 'Disposal evaluation updated successfully.');
    }

    /**
     * Remove the specified evaluation
     */
    public function destroy(DisposalEvaluation $evaluation)
    {
        if ($evaluation->status === 'approved') {
            return back()->withErrors([
                'evaluation' => 'Cannot delete approved evaluations.'
            ]);
        }

        $evaluation->delete();

        return redirect()->route('transport.disposal.evaluation.index')
            ->with('success', 'Disposal evaluation deleted successfully.');
    }

    /**
     * Approve evaluation
     */
    public function approve(Request $request, DisposalEvaluation $evaluation)
    {
        $evaluation->update([
            'status' => 'approved',
        ]);

        return back()->with('success', 'Disposal evaluation approved successfully.');
    }

    /**
     * Reject evaluation
     */
    public function reject(Request $request, DisposalEvaluation $evaluation)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string',
        ]);

        $evaluation->update([
            'status' => 'rejected',
            'recommendation_reason' => $evaluation->recommendation_reason . "\n\nRejection: " . $validated['rejection_reason'],
        ]);

        return back()->with('success', 'Disposal evaluation rejected.');
    }

    /**
     * Get evaluation analytics
     */
    public function analytics()
    {
        $analytics = [
            'summary' => [
                'total_evaluations' => DisposalEvaluation::count(),
                'pending_evaluations' => DisposalEvaluation::where('status', 'pending')->count(),
                'dispose_recommendations' => DisposalEvaluation::where('recommendation', 'dispose')->count(),
                'overdue_evaluations' => DisposalEvaluation::overdue()->count(),
            ],
            'recommendations' => DisposalEvaluation::selectRaw('recommendation, COUNT(*) as count')
                ->groupBy('recommendation')
                ->get(),
            'condition_trends' => DisposalEvaluation::selectRaw('DATE_TRUNC(\'month\', evaluation_date) as month, AVG(
                (condition_assessment->>\'engine\')::numeric +
                (condition_assessment->>\'transmission\')::numeric +
                (condition_assessment->>\'brakes\')::numeric +
                (condition_assessment->>\'tires\')::numeric
            ) / 4 as avg_condition')
                ->whereNotNull('condition_assessment')
                ->groupBy('month')
                ->orderBy('month')
                ->get(),
        ];

        return response()->json($analytics);
    }
}