<?php

namespace App\Http\Controllers;

use App\Services\VehicleSearchReportingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class VehicleSearchReportingController extends Controller
{
    public function __construct(
        private VehicleSearchReportingService $searchReportingService
    ) {}

    /**
     * Show advanced search interface
     */
    public function index(Request $request)
    {
        $filters = $request->all();
        $filterOptions = $this->searchReportingService->getSearchFiltersOptions();
        
        // Perform search if filters are provided
        $vehicles = null;
        if (!empty($filters)) {
            $query = $this->searchReportingService->advancedSearch($filters);
            $vehicles = $query->paginate(20)->withQueryString();
        }

        return Inertia::render('Vehicles/Search/Index', [
            'vehicles' => $vehicles,
            'filters' => $filters,
            'filterOptions' => $filterOptions,
        ]);
    }

    /**
     * Export search results
     */
    public function exportSearch(Request $request)
    {
        $filters = $request->all();
        $query = $this->searchReportingService->advancedSearch($filters);
        $exportData = $this->searchReportingService->exportSearchResults($query);

        $filename = 'vehicle_search_results_' . now()->format('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($exportData) {
            $file = fopen('php://output', 'w');
            
            if (!empty($exportData)) {
                // CSV headers
                fputcsv($file, array_keys($exportData[0]));
                
                // CSV data
                foreach ($exportData as $row) {
                    fputcsv($file, $row);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Show utilization report
     */
    public function utilizationReport(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $filters = $request->only(['start_date', 'end_date']);
        $report = $this->searchReportingService->generateUtilizationReport($filters);

        return Inertia::render('Vehicles/Reports/Utilization', [
            'report' => $report,
            'filters' => $filters,
        ]);
    }

    /**
     * Export utilization report
     */
    public function exportUtilizationReport(Request $request)
    {
        $filters = $request->only(['start_date', 'end_date']);
        $report = $this->searchReportingService->generateUtilizationReport($filters);

        $filename = 'vehicle_utilization_report_' . now()->format('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($report) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, [
                'Registration Number', 'Make/Model', 'Pool', 'Project',
                'Total Days', 'Assigned Days', 'Utilization Rate (%)', 'Assignments Count'
            ]);

            // CSV data
            foreach ($report['vehicles'] as $data) {
                fputcsv($file, [
                    $data['vehicle']->registration_number,
                    $data['vehicle']->make_model,
                    $data['vehicle']->pool?->name ?? 'No Pool',
                    $data['vehicle']->project?->name ?? 'No Project',
                    $data['total_days'],
                    $data['assigned_days'],
                    $data['utilization_rate'],
                    $data['assignments_count'],
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Show cost analysis report
     */
    public function costAnalysisReport(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'vehicle_ids' => 'nullable|array',
            'vehicle_ids.*' => 'exists:vehicles,id',
            'pool_id' => 'nullable|exists:pools,id',
            'condition' => 'nullable|in:' . implode(',', array_keys(\App\Models\Vehicle::CONDITIONS)),
        ]);

        $filters = $request->only(['start_date', 'end_date', 'vehicle_ids', 'pool_id', 'condition']);
        $report = $this->searchReportingService->generateCostAnalysisReport($filters);
        $filterOptions = $this->searchReportingService->getSearchFiltersOptions();

        return Inertia::render('Vehicles/Reports/CostAnalysis', [
            'report' => $report,
            'filters' => $filters,
            'filterOptions' => $filterOptions,
        ]);
    }

    /**
     * Export cost analysis report
     */
    public function exportCostAnalysisReport(Request $request)
    {
        $filters = $request->only(['start_date', 'end_date', 'vehicle_ids', 'pool_id', 'condition']);
        $report = $this->searchReportingService->generateCostAnalysisReport($filters);

        $filename = 'vehicle_cost_analysis_' . now()->format('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($report) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, [
                'Registration Number', 'Make/Model', 'Pool', 'Depreciation Cost',
                'Maintenance Cost', 'Fuel Cost', 'Total Cost', 'Total Kilometers', 'Cost per KM'
            ]);

            // CSV data
            foreach ($report['vehicles'] as $data) {
                fputcsv($file, [
                    $data['vehicle']->registration_number,
                    $data['vehicle']->make_model,
                    $data['vehicle']->pool?->name ?? 'No Pool',
                    $data['depreciation_cost'],
                    $data['maintenance_cost'],
                    $data['fuel_cost'],
                    $data['total_cost'],
                    $data['total_kilometers'],
                    $data['cost_per_km'],
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Show fleet overview report
     */
    public function fleetOverviewReport()
    {
        $report = $this->searchReportingService->generateFleetOverviewReport();

        return Inertia::render('Vehicles/Reports/FleetOverview', [
            'report' => $report,
        ]);
    }

    /**
     * Export fleet overview report
     */
    public function exportFleetOverviewReport()
    {
        $report = $this->searchReportingService->generateFleetOverviewReport();

        $filename = 'fleet_overview_report_' . now()->format('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($report) {
            $file = fopen('php://output', 'w');
            
            // Fleet Size Summary
            fputcsv($file, ['Fleet Size Summary']);
            fputcsv($file, ['Total Vehicles', $report['fleet_size']['total']]);
            fputcsv($file, ['Active Vehicles', $report['fleet_size']['active']]);
            fputcsv($file, ['Disposed Vehicles', $report['fleet_size']['disposed']]);
            fputcsv($file, []);

            // Condition Breakdown
            fputcsv($file, ['Condition Breakdown']);
            fputcsv($file, ['Condition', 'Count', 'Percentage']);
            foreach ($report['condition_breakdown'] as $condition => $data) {
                fputcsv($file, [$data['label'], $data['count'], $data['percentage'] . '%']);
            }
            fputcsv($file, []);

            // Age Distribution
            fputcsv($file, ['Age Distribution']);
            fputcsv($file, ['Age Group', 'Count']);
            foreach ($report['age_distribution'] as $ageGroup => $count) {
                fputcsv($file, [$ageGroup, $count]);
            }
            fputcsv($file, []);

            // Financial Summary
            fputcsv($file, ['Financial Summary']);
            fputcsv($file, ['Total Value', $report['financial_summary']['total_value']]);
            fputcsv($file, ['Current Value', $report['financial_summary']['current_value']]);
            fputcsv($file, ['Total Depreciation', $report['financial_summary']['total_depreciation']]);
            fputcsv($file, ['Depreciation Rate', $report['financial_summary']['depreciation_rate'] . '%']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Show reports dashboard
     */
    public function reportsDashboard()
    {
        $fleetOverview = $this->searchReportingService->generateFleetOverviewReport();
        
        // Get quick stats for dashboard
        $quickStats = [
            'total_vehicles' => $fleetOverview['fleet_size']['total'],
            'active_vehicles' => $fleetOverview['fleet_size']['active'],
            'assignment_rate' => $fleetOverview['assignment_status']['assignment_rate'],
            'total_value' => $fleetOverview['financial_summary']['total_value'],
        ];

        return Inertia::render('Vehicles/Reports/Dashboard', [
            'quickStats' => $quickStats,
            'fleetOverview' => $fleetOverview,
        ]);
    }

    /**
     * Get search suggestions (AJAX)
     */
    public function searchSuggestions(Request $request)
    {
        $query = $request->get('q', '');
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $suggestions = \App\Models\Vehicle::where('registration_number', 'ILIKE', "%{$query}%")
            ->orWhere('make_model', 'ILIKE', "%{$query}%")
            ->limit(10)
            ->get(['id', 'registration_number', 'make_model'])
            ->map(function($vehicle) {
                return [
                    'id' => $vehicle->id,
                    'label' => "{$vehicle->registration_number} - {$vehicle->make_model}",
                    'registration' => $vehicle->registration_number,
                    'model' => $vehicle->make_model,
                ];
            });

        return response()->json($suggestions);
    }
}