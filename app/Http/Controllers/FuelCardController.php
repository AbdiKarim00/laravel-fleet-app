<?php

namespace App\Http\Controllers;

use App\Models\FuelCard;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Services\FuelCardIntegrationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\FuelCardsExport;
use App\Jobs\ExportFuelCardsJob;

class FuelCardController extends Controller
{
    public function __construct(
        private FuelCardIntegrationService $fuelCardIntegrationService
    ) {}

    /**
     * Display a listing of fuel cards.
     */
    public function index(Request $request): Response
    {
        $query = FuelCard::with(['assignedTo', 'creator'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->card_type, fn($q) => $q->where('card_type', $request->card_type))
            ->when($request->provider, fn($q) => $q->where('provider', $request->provider))
            ->when($request->search, function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('card_number', 'like', $term)
                        ->orWhere('provider', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            });

        $allowedSorts = [
            'card_number', 'provider', 'status', 'card_type', 'monthly_limit', 'expiry_date', 'created_at'
        ];
        $sort = in_array($request->get('sort'), $allowedSorts, true) ? $request->get('sort') : 'created_at';
        $direction = strtolower($request->get('direction')) === 'asc' ? 'asc' : 'desc';

        $fuelCards = $query->orderBy($sort, $direction)->paginate($request->per_page ?? 15)->withQueryString();

        // Return an Inertia page (placeholder component) for web navigation
        return Inertia::render('TransportOfficer/FuelCards/Index', [
            'fuelCards' => $fuelCards,
            'filters' => $request->only(['status', 'card_type', 'provider', 'per_page', 'search', 'sort', 'direction'])
        ]);
    }

    /**
     * Store a newly created fuel card.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'card_number' => 'required|string|unique:fuel_cards,card_number|max:255',
            'card_type' => 'required|in:vehicle,driver,pool',
            'monthly_limit' => 'nullable|numeric|min:0',
            'assigned_to_type' => 'nullable|string',
            'assigned_to_id' => 'nullable|integer',
            'issue_date' => 'required|date',
            'expiry_date' => 'nullable|date|after_or_equal:issue_date',
            'pin_number' => 'nullable|string|max:255',
            'provider' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);
        try {
            $user = Auth::user();
            $fuelCard = FuelCard::create(array_merge($validated, ['created_by' => $user->id]));

            if ($request->header('X-Inertia')) {
                return redirect()->route('transport-officer.fuel-cards.index')
                    ->with('success', 'Fuel card created successfully.');
            }

            return response()->json($fuelCard, 201);
        } catch (\Exception $e) {
            Log::error('Failed to create fuel card', ['error' => $e->getMessage(), 'data' => $request->all()]);
            if ($request->header('X-Inertia')) {
                return redirect()->back()->withErrors(['server' => 'Failed to create fuel card.']);
            }
            return response()->json(['message' => 'Failed to create fuel card.'], 500);
        }
    }

    /**
     * Display the specified fuel card.
     */
    public function show(FuelCard $fuelCard): Response
    {
        $fuelCard->load(['assignedTo', 'creator', 'transactions']);
        return Inertia::render('TransportOfficer/FuelCards/Show', [
            'fuelCard' => $fuelCard,
        ]);
    }

    /**
     * Update the specified fuel card.
     */
    public function update(Request $request, FuelCard $fuelCard)
    {
        $validated = $request->validate([
            'card_number' => 'sometimes|string|unique:fuel_cards,card_number,' . $fuelCard->id . '|max:255',
            'card_type' => 'sometimes|in:vehicle,driver,pool',
            'status' => 'sometimes|in:active,inactive,suspended,lost,stolen,expired',
            'monthly_limit' => 'nullable|numeric|min:0',
            'assigned_to_type' => 'nullable|string',
            'assigned_to_id' => 'nullable|integer',
            'issue_date' => 'sometimes|date',
            'expiry_date' => 'nullable|date|after_or_equal:issue_date',
            'pin_number' => 'nullable|string|max:255',
            'provider' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'deactivation_reason' => 'nullable|string',
        ]);

        try {
            $user = Auth::user();
            $data = $validated;

            // Handle deactivation logic
            if (isset($data['status']) && ($data['status'] !== FuelCard::STATUS_ACTIVE) && !$fuelCard->deactivated_at) {
                $fuelCard->deactivate($user, $data['deactivation_reason'] ?? 'Manually deactivated');
            } elseif (isset($data['status']) && ($data['status'] === FuelCard::STATUS_ACTIVE) && $fuelCard->deactivated_at) {
                // Reactivate logic (clear deactivated_at, deactivated_by, deactivation_reason)
                $fuelCard->update([
                    'status' => FuelCard::STATUS_ACTIVE,
                    'deactivated_by' => null,
                    'deactivated_at' => null,
                    'deactivation_reason' => null,
                ]);
                unset($data['deactivation_reason']); // Ensure it's not re-applied
            }

            $fuelCard->update($data);

            if ($request->header('X-Inertia')) {
                return redirect()->route('transport-officer.fuel-cards.show', $fuelCard->id)
                    ->with('success', 'Fuel card updated successfully.');
            }

            return response()->json($fuelCard);
        } catch (\Exception $e) {
            Log::error("Failed to update fuel card {$fuelCard->id}", ['error' => $e->getMessage(), 'data' => $request->all()]);
            if ($request->header('X-Inertia')) {
                return redirect()->back()->withErrors(['server' => 'Failed to update fuel card.']);
            }
            return response()->json(['message' => 'Failed to update fuel card.'], 500);
        }
    }

    /**
     * Remove the specified fuel card.
     */
    public function destroy(FuelCard $fuelCard): JsonResponse
    {
        try {
            $fuelCard->delete();
            return response()->json(['message' => 'Fuel card deleted successfully.'], 200);
        } catch (\Exception $e) {
            Log::error("Failed to delete fuel card {$fuelCard->id}", ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to delete fuel card.'], 500);
        }
    }

    /**
     * Sync transactions for a specific fuel card from external provider.
     */
    public function syncTransactions(FuelCard $fuelCard): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            throw ValidationException::withMessages(['user' => 'Authentication required.']);
        }

        try {
            $externalTransactions = $this->fuelCardIntegrationService->fetchExternalTransactions($fuelCard);
            $importResult = $this->fuelCardIntegrationService->importTransactions($fuelCard, $externalTransactions, $user);
            return response()->json(['message' => 'Transactions synchronized successfully.', 'result' => $importResult]);
        } catch (\Exception $e) {
            Log::error("Failed to sync transactions for fuel card {$fuelCard->id}", ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to sync transactions.'], 500);
        }
    }

    /**
     * Get usage report for fuel cards.
     */
    public function getUsageReport(Request $request): JsonResponse
    {
        try {
            $report = $this->fuelCardIntegrationService->getUsageReport($request->all());
            return response()->json($report);
        } catch (\Exception $e) {
            Log::error('Failed to generate fuel card usage report', ['error' => $e->getMessage(), 'filters' => $request->all()]);
            return response()->json(['message' => 'Failed to generate report.'], 500);
        }
    }

    /** Assign a fuel card to a vehicle or driver */
    public function assign(Request $request, FuelCard $fuelCard)
    {
        $this->authorize('update', $fuelCard);
        $validated = $request->validate([
            'assigned_to_type' => 'required|in:vehicle,driver',
            'assigned_to_id' => 'required|integer',
        ]);

        // Validate existence depending on type
        if ($validated['assigned_to_type'] === 'vehicle') {
            $exists = Vehicle::where('id', $validated['assigned_to_id'])->exists();
        } else {
            $exists = Driver::where('id', $validated['assigned_to_id'])->exists();
        }
        if (!$exists) {
            return back()->withErrors(['assigned_to_id' => 'Selected assignment target does not exist.']);
        }

        $fuelCard->update([
            'assigned_to_type' => $validated['assigned_to_type'],
            'assigned_to_id' => $validated['assigned_to_id'],
        ]);

        if ($request->header('X-Inertia')) {
            return redirect()->route('transport-officer.fuel-cards.show', $fuelCard->id)
                ->with('success', 'Fuel card assigned successfully.');
        }
        return response()->json($fuelCard->fresh());
    }

    /** Unassign a fuel card */
    public function unassign(Request $request, FuelCard $fuelCard)
    {
        $this->authorize('update', $fuelCard);
        $fuelCard->update([
            'assigned_to_type' => null,
            'assigned_to_id' => null,
        ]);

        if ($request->header('X-Inertia')) {
            return redirect()->route('transport-officer.fuel-cards.show', $fuelCard->id)
                ->with('success', 'Fuel card unassigned successfully.');
        }
        return response()->json(['message' => 'Unassigned']);
    }

    /** Export Excel (XLSX) */
    public function exportXlsx(Request $request)
    {
        $filename = 'fuel_cards_export_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(new FuelCardsExport($request->all()), $filename);
    }

    /** Trigger a background export (CSV or XLSX) */
    public function triggerBackgroundExport(Request $request)
    {
        $user = Auth::user();
        ExportFuelCardsJob::dispatch($user, $request->all(), $request->get('format', 'csv'));
        return back()->with('success', 'Export started. You will be notified when it is ready.');
    }

    /** Lookup vehicles for assignment */
    public function vehicleSearch(Request $request): JsonResponse
    {
        $term = trim((string) $request->get('term', ''));
        $results = \App\Models\Vehicle::query()
            ->when($term !== '', function ($q) use ($term) {
                $like = "%{$term}%";
                $q->where('registration_number', 'like', $like)
                  ->orWhere('make', 'like', $like)
                  ->orWhere('model', 'like', $like);
            })
            ->limit(20)
            ->get(['id', 'registration_number', 'make', 'model'])
            ->map(fn($v) => [
                'id' => $v->id,
                'label' => trim($v->registration_number . ' ' . $v->make . ' ' . $v->model)
            ]);
        return response()->json($results);
    }

    /** Lookup drivers for assignment */
    public function driverSearch(Request $request): JsonResponse
    {
        $term = trim((string) $request->get('term', ''));
        $results = \App\Models\Driver::query()
            ->when($term !== '', function ($q) use ($term) {
                $like = "%{$term}%";
                $q->where('name', 'like', $like)
                  ->orWhere('license_number', 'like', $like)
                  ->orWhere('personal_number', 'like', $like);
            })
            ->limit(20)
            ->get(['id', 'name', 'license_number'])
            ->map(fn($d) => [
                'id' => $d->id,
                'label' => trim($d->name . ' ' . ($d->license_number ?? ''))
            ]);
        return response()->json($results);
    }

    /**
     * Export fuel cards as CSV respecting filters and sorting.
     */
    public function exportCsv(Request $request)
    {
        $query = FuelCard::with(['assignedTo', 'creator'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->card_type, fn($q) => $q->where('card_type', $request->card_type))
            ->when($request->provider, fn($q) => $q->where('provider', $request->provider))
            ->when($request->search, function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('card_number', 'like', $term)
                        ->orWhere('provider', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            });

        $allowedSorts = [
            'card_number', 'provider', 'status', 'card_type', 'monthly_limit', 'expiry_date', 'created_at'
        ];
        $sort = in_array($request->get('sort'), $allowedSorts, true) ? $request->get('sort') : 'created_at';
        $direction = strtolower($request->get('direction')) === 'asc' ? 'asc' : 'desc';

        $cards = $query->orderBy($sort, $direction)->get();

        $filename = 'fuel_cards_export_' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $columns = [
            'card_number', 'provider', 'card_type', 'status', 'monthly_limit', 'current_balance',
            'issue_date', 'expiry_date', 'assigned_to_type', 'assigned_to_id', 'created_at'
        ];

        return response()->streamDownload(function () use ($cards, $columns) {
            $out = fopen('php://output', 'w');
            // Header row
            fputcsv($out, array_map('strtoupper', $columns));
            foreach ($cards as $c) {
                fputcsv($out, [
                    $c->card_number,
                    $c->provider,
                    $c->card_type,
                    $c->status,
                    $c->monthly_limit,
                    $c->current_balance,
                    optional($c->issue_date)->format('Y-m-d'),
                    optional($c->expiry_date)->format('Y-m-d'),
                    $c->assigned_to_type,
                    $c->assigned_to_id,
                    optional($c->created_at)->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, $filename, $headers);
    }
}
