<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Services\VehicleFinancialService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class VehicleFinancialController extends Controller
{
    public function __construct(
        private VehicleFinancialService $financialService
    ) {}

    /**
     * Display financial overview
     */
    public function index(Request $request)
    {
        $fleetSummary = $this->financialService->getFleetFinancialSummary();
        
        // Get vehicles with financial data
        $vehicles = Vehicle::with(['pool', 'project'])
            ->whereNull('date_of_disposal')
            ->when($request->search, fn($query, $search) => 
                $query->where('registration_number', 'ILIKE', "%{$search}%")
                     ->orWhere('make_model', 'ILIKE', "%{$search}%")
            )
            ->when($request->condition, fn($query, $condition) => 
                $query->where('asset_condition', $condition)
            )
            ->orderBy($request->sort ?? 'net_book_value', $request->direction ?? 'desc')
            ->paginate(15)
            ->withQueryString();

        // Add financial calculations to each vehicle
        $vehicles->getCollection()->transform(function ($vehicle) {
            $financials = $this->financialService->calculateDepreciation($vehicle);
            $vehicle->financial_data = $financials;
            return $vehicle;
        });

        return Inertia::render('Vehicles/Financial/Index', [
            'vehicles' => $vehicles,
            'fleetSummary' => $fleetSummary,
            'filters' => $request->only(['search', 'condition', 'sort', 'direction']),
            'conditions' => Vehicle::CONDITIONS,
        ]);
    }

    /**
     * Show financial details for a specific vehicle
     */
    public function show(Vehicle $vehicle)
    {
        $financials = $this->financialService->calculateDepreciation($vehicle);
        $history = $this->financialService->getFinancialHistory($vehicle);
        $schedule = $this->financialService->generateDepreciationSchedule($vehicle);
        $totalCostOfOwnership = $this->financialService->calculateTotalCostOfOwnership($vehicle);
        
        // Calculate disposal analysis if disposed
        $disposalAnalysis = null;
        if ($vehicle->date_of_disposal && $vehicle->disposal_value) {
            $disposalAnalysis = $this->financialService->calculateDisposalGainLoss(
                $vehicle, 
                $vehicle->disposal_value
            );
        }

        return Inertia::render('Vehicles/Financial/Show', [
            'vehicle' => $vehicle->load(['pool', 'project', 'driver']),
            'financials' => $financials,
            'history' => $history,
            'schedule' => $schedule,
            'totalCostOfOwnership' => $totalCostOfOwnership,
            'disposalAnalysis' => $disposalAnalysis,
        ]);
    }

    /**
     * Update financial calculations for a vehicle
     */
    public function update(Vehicle $vehicle)
    {
        $this->financialService->updateVehicleFinancials($vehicle);

        return back()->with('success', 'Financial calculations updated successfully.');
    }

    /**
     * Bulk update all vehicle financials
     */
    public function bulkUpdate()
    {
        $result = $this->financialService->bulkUpdateFinancials();

        $message = "Updated {$result['updated']} out of {$result['total']} vehicles.";
        if (!empty($result['errors'])) {
            $message .= " " . count($result['errors']) . " errors occurred.";
        }

        return back()->with('success', $message);
    }

    /**
     * Generate financial report
     */
    public function report(Request $request)
    {
        $request->validate([
            'report_type' => 'required|in:depreciation,disposal,cost_analysis,fleet_summary',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'vehicle_ids' => 'nullable|array',
            'vehicle_ids.*' => 'exists:vehicles,id',
        ]);

        $reportType = $request->report_type;
        $dateFrom = $request->date_from ? Carbon::parse($request->date_from) : null;
        $dateTo = $request->date_to ? Carbon::parse($request->date_to) : null;
        $vehicleIds = $request->vehicle_ids;

        switch ($reportType) {
            case 'depreciation':
                return $this->generateDepreciationReport($vehicleIds, $dateFrom, $dateTo);
            
            case 'disposal':
                return $this->generateDisposalReport($dateFrom, $dateTo);
            
            case 'cost_analysis':
                return $this->generateCostAnalysisReport($vehicleIds);
            
            case 'fleet_summary':
                return $this->generateFleetSummaryReport();
        }
    }

    /**
     * Generate depreciation report
     */
    private function generateDepreciationReport(?array $vehicleIds, ?Carbon $dateFrom, ?Carbon $dateTo)
    {
        $vehicles = Vehicle::query()
            ->when($vehicleIds, fn($query) => $query->whereIn('id', $vehicleIds))
            ->when($dateFrom, fn($query) => $query->where('created_at', '>=', $dateFrom))
            ->when($dateTo, fn($query) => $query->where('created_at', '<=', $dateTo))
            ->get();

        $reportData = [];
        $totals = [
            'original_value' => 0,
            'accumulated_depreciation' => 0,
            'net_book_value' => 0,
        ];

        foreach ($vehicles as $vehicle) {
            $financials = $this->financialService->calculateDepreciation($vehicle);
            
            $reportData[] = [
                'vehicle' => $vehicle,
                'financials' => $financials,
            ];
            
            $totals['original_value'] += $vehicle->amount ?? 0;
            $totals['accumulated_depreciation'] += $financials['accumulated_depreciation'];
            $totals['net_book_value'] += $financials['net_book_value'];
        }

        return Inertia::render('Vehicles/Financial/Reports/Depreciation', [
            'reportData' => $reportData,
            'totals' => $totals,
            'filters' => compact('vehicleIds', 'dateFrom', 'dateTo'),
        ]);
    }

    /**
     * Generate disposal report
     */
    private function generateDisposalReport(?Carbon $dateFrom, ?Carbon $dateTo)
    {
        $vehicles = Vehicle::query()
            ->whereNotNull('date_of_disposal')
            ->when($dateFrom, fn($query) => $query->where('date_of_disposal', '>=', $dateFrom))
            ->when($dateTo, fn($query) => $query->where('date_of_disposal', '<=', $dateTo))
            ->get();

        $reportData = [];
        $totals = [
            'disposal_value' => 0,
            'net_book_value' => 0,
            'total_gain_loss' => 0,
        ];

        foreach ($vehicles as $vehicle) {
            if ($vehicle->disposal_value) {
                $analysis = $this->financialService->calculateDisposalGainLoss(
                    $vehicle, 
                    $vehicle->disposal_value
                );
                
                $reportData[] = [
                    'vehicle' => $vehicle,
                    'analysis' => $analysis,
                ];
                
                $totals['disposal_value'] += $analysis['disposal_value'];
                $totals['net_book_value'] += $analysis['net_book_value'];
                $totals['total_gain_loss'] += $analysis['gain_loss'];
            }
        }

        return Inertia::render('Vehicles/Financial/Reports/Disposal', [
            'reportData' => $reportData,
            'totals' => $totals,
            'filters' => compact('dateFrom', 'dateTo'),
        ]);
    }

    /**
     * Generate cost analysis report
     */
    private function generateCostAnalysisReport(?array $vehicleIds)
    {
        $vehicles = Vehicle::query()
            ->with(['maintenances', 'fuelLogs'])
            ->when($vehicleIds, fn($query) => $query->whereIn('id', $vehicleIds))
            ->get();

        $reportData = [];
        $totals = [
            'depreciation' => 0,
            'maintenance' => 0,
            'fuel' => 0,
            'total_cost' => 0,
        ];

        foreach ($vehicles as $vehicle) {
            $costAnalysis = $this->financialService->calculateTotalCostOfOwnership($vehicle);
            
            $reportData[] = [
                'vehicle' => $vehicle,
                'costs' => $costAnalysis,
            ];
            
            $totals['depreciation'] += $costAnalysis['depreciation'];
            $totals['maintenance'] += $costAnalysis['maintenance'];
            $totals['fuel'] += $costAnalysis['fuel'];
            $totals['total_cost'] += $costAnalysis['total_cost'];
        }

        return Inertia::render('Vehicles/Financial/Reports/CostAnalysis', [
            'reportData' => $reportData,
            'totals' => $totals,
            'filters' => compact('vehicleIds'),
        ]);
    }

    /**
     * Generate fleet summary report
     */
    private function generateFleetSummaryReport()
    {
        $fleetSummary = $this->financialService->getFleetFinancialSummary();

        return Inertia::render('Vehicles/Financial/Reports/FleetSummary', [
            'fleetSummary' => $fleetSummary,
        ]);
    }

    /**
     * Export financial data
     */
    public function export(Request $request)
    {
        $request->validate([
            'export_type' => 'required|in:depreciation,disposal,cost_analysis',
            'vehicle_ids' => 'nullable|array',
            'vehicle_ids.*' => 'exists:vehicles,id',
        ]);

        $vehicles = Vehicle::query()
            ->when($request->vehicle_ids, fn($query) => $query->whereIn('id', $request->vehicle_ids))
            ->get();

        $filename = "vehicle_financial_{$request->export_type}_" . now()->format('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($vehicles, $request) {
            $file = fopen('php://output', 'w');
            
            switch ($request->export_type) {
                case 'depreciation':
                    $this->exportDepreciationData($file, $vehicles);
                    break;
                case 'disposal':
                    $this->exportDisposalData($file, $vehicles);
                    break;
                case 'cost_analysis':
                    $this->exportCostAnalysisData($file, $vehicles);
                    break;
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportDepreciationData($file, $vehicles)
    {
        fputcsv($file, [
            'Registration', 'Make/Model', 'Year', 'Original Value', 
            'Depreciation Rate', 'Annual Depreciation', 'Accumulated Depreciation', 
            'Net Book Value', 'Years Owned'
        ]);

        foreach ($vehicles as $vehicle) {
            $financials = $this->financialService->calculateDepreciation($vehicle);
            fputcsv($file, [
                $vehicle->registration_number,
                $vehicle->make_model,
                $vehicle->year_of_purchase,
                $vehicle->amount,
                $vehicle->depreciation_rate,
                $financials['annual_depreciation'],
                $financials['accumulated_depreciation'],
                $financials['net_book_value'],
                $financials['years_owned'],
            ]);
        }
    }

    private function exportDisposalData($file, $vehicles)
    {
        fputcsv($file, [
            'Registration', 'Make/Model', 'Disposal Date', 'Disposal Value', 
            'Net Book Value', 'Gain/Loss', 'Percentage'
        ]);

        foreach ($vehicles->where('date_of_disposal') as $vehicle) {
            if ($vehicle->disposal_value) {
                $analysis = $this->financialService->calculateDisposalGainLoss(
                    $vehicle, 
                    $vehicle->disposal_value
                );
                
                fputcsv($file, [
                    $vehicle->registration_number,
                    $vehicle->make_model,
                    $vehicle->date_of_disposal?->format('Y-m-d'),
                    $analysis['disposal_value'],
                    $analysis['net_book_value'],
                    $analysis['gain_loss'],
                    $analysis['percentage'] . '%',
                ]);
            }
        }
    }

    private function exportCostAnalysisData($file, $vehicles)
    {
        fputcsv($file, [
            'Registration', 'Make/Model', 'Depreciation', 'Maintenance', 
            'Fuel', 'Total Cost', 'Cost Per Year'
        ]);

        foreach ($vehicles as $vehicle) {
            $costs = $this->financialService->calculateTotalCostOfOwnership($vehicle);
            fputcsv($file, [
                $vehicle->registration_number,
                $vehicle->make_model,
                $costs['depreciation'],
                $costs['maintenance'],
                $costs['fuel'],
                $costs['total_cost'],
                $costs['cost_per_year'],
            ]);
        }
    }
}