<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\VehicleRequest;
use App\Models\Assignment;
use App\Models\Report;
use App\Models\ReportTemplate;
use App\Models\ScheduledReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportGenerationService
{
    public function __construct(
        private AnalyticsService $analyticsService,
        private FuelCardIntegrationService $fuelCardIntegrationService,
        private TelematicsIntegrationService $telematicsIntegrationService
    ) {}

    /**
     * Generate report based on template and parameters
     */
    public function generateReport(array $parameters): array
    {
        $reportType = $parameters['type'];
        $format = $parameters['format'] ?? 'pdf';
        $period = $parameters['period'] ?? '30d';
        $filters = $parameters['filters'] ?? [];

        $reportData = match($reportType) {
            'fleet_utilization' => $this->generateFleetUtilizationReport($period, $filters),
            'cost_analysis' => $this->generateCostAnalysisReport($period, $filters),
            'driver_performance' => $this->generateDriverPerformanceReport($period, $filters),
            'vehicle_maintenance' => $this->generateVehicleMaintenanceReport($period, $filters),
            'request_summary' => $this->generateRequestSummaryReport($period, $filters),
            'compliance_report' => $this->generateComplianceReport($period, $filters),
            'financial_summary' => $this->generateFinancialSummaryReport($period, $filters),
            'operational_efficiency' => $this->generateOperationalEfficiencyReport($period, $filters),
            'fuel_card_usage' => $this->generateFuelCardUsageReport($period, $filters),
            'telematics_analysis' => $this->generateTelematicsAnalysisReport($period, $filters),
            default => throw new \InvalidArgumentException("Unknown report type: {$reportType}"),
        };

        // Store report record
        $report = Report::create([
            'type' => $reportType,
            'title' => $reportData['title'],
            'parameters' => $parameters,
            'generated_by' => auth()->id(),
            'generated_at' => now(),
            'status' => 'completed',
            'file_path' => null, // Will be set after file generation
        ]);

        // Generate file based on format
        $filePath = $this->generateReportFile($report, $reportData, $format);
        $report->update(['file_path' => $filePath]);

        return [
            'report' => $report,
            'data' => $reportData,
            'file_path' => $filePath,
        ];
    }

    /**
     * Generate fleet utilization report
     */
    private function generateFleetUtilizationReport(string $period, array $filters): array
    {
        $utilizationData = $this->analyticsService->getFleetUtilizationData($period);
        
        return [
            'title' => 'Fleet Utilization Report',
            'period' => $period,
            'generated_at' => now(),
            'summary' => [
                'total_vehicles' => $utilizationData['summary']['total_vehicles'],
                'average_utilization' => $utilizationData['summary']['average_utilization'],
                'peak_utilization' => $utilizationData['summary']['peak_utilization'],
                'total_assignments' => $utilizationData['summary']['total_assignments'],
            ],
            'daily_data' => $utilizationData['daily_utilization'],
            'insights' => $this->generateUtilizationInsights($utilizationData),
            'recommendations' => $this->generateUtilizationRecommendations($utilizationData),
        ];
    }

    /**
     * Generate cost analysis report
     */
    private function generateCostAnalysisReport(string $period, array $filters): array
    {
        $costData = $this->analyticsService->getCostAnalysisData($period);
        
        return [
            'title' => 'Cost Analysis Report',
            'period' => $period,
            'generated_at' => now(),
            'summary' => [
                'total_fleet_value' => $costData['cost_by_type']->sum('total_cost'),
                'total_depreciation' => $costData['cost_by_type']->sum('total_depreciation'),
                'monthly_costs' => $costData['monthly_costs'],
            ],
            'cost_breakdown' => $costData['cost_by_type'],
            'depreciation_trends' => $costData['depreciation_trends'],
            'insights' => $this->generateCostInsights($costData),
            'budget_recommendations' => $this->generateBudgetRecommendations($costData),
        ];
    }

    /**
     * Generate driver performance report
     */
    private function generateDriverPerformanceReport(string $period, array $filters): array
    {
        $performanceData = $this->analyticsService->getDriverPerformanceData($period);
        
        return [
            'title' => 'Driver Performance Report',
            'period' => $period,
            'generated_at' => now(),
            'summary' => [
                'total_drivers' => $performanceData['driver_statistics']->count(),
                'top_performers' => $performanceData['driver_statistics']->take(5),
                'average_completion_rate' => $performanceData['driver_statistics']->avg('completion_rate'),
            ],
            'driver_statistics' => $performanceData['driver_statistics'],
            'monthly_activity' => $performanceData['monthly_activity'],
            'performance_insights' => $this->generatePerformanceInsights($performanceData),
            'training_recommendations' => $this->generateTrainingRecommendations($performanceData),
        ];
    }

    /**
     * Generate vehicle maintenance report
     */
    private function generateVehicleMaintenanceReport(string $period, array $filters): array
    {
        $startDate = $this->getStartDate($period);
        
        $maintenanceData = DB::table('maintenances')
            ->join('vehicles', 'maintenances.vehicle_id', '=', 'vehicles.id')
            ->where('maintenances.created_at', '>=', $startDate)
            ->select(
                'vehicles.make_model',
                'vehicles.registration_number',
                'vehicles.vehicle_type',
                'maintenances.*'
            )
            ->get();

        $upcomingMaintenance = DB::table('maintenances')
            ->join('vehicles', 'maintenances.vehicle_id', '=', 'vehicles.id')
            ->where('maintenances.status', 'scheduled')
            ->where('maintenances.scheduled_date', '>=', now())
            ->where('maintenances.scheduled_date', '<=', now()->addDays(30))
            ->select(
                'vehicles.make_model',
                'vehicles.registration_number',
                'maintenances.*'
            )
            ->get();

        return [
            'title' => 'Vehicle Maintenance Report',
            'period' => $period,
            'generated_at' => now(),
            'summary' => [
                'total_maintenance_records' => $maintenanceData->count(),
                'completed_maintenance' => $maintenanceData->where('status', 'completed')->count(),
                'upcoming_maintenance' => $upcomingMaintenance->count(),
                'overdue_maintenance' => $maintenanceData->where('status', 'scheduled')
                    ->where('scheduled_date', '<', now())->count(),
            ],
            'maintenance_history' => $maintenanceData,
            'upcoming_maintenance' => $upcomingMaintenance,
            'maintenance_costs' => $this->calculateMaintenanceCosts($maintenanceData),
            'recommendations' => $this->generateMaintenanceRecommendations($maintenanceData),
        ];
    }

    /**
     * Generate request summary report
     */
    private function generateRequestSummaryReport(string $period, array $filters): array
    {
        $requestData = $this->analyticsService->getRequestTrendsData($period);
        
        return [
            'title' => 'Vehicle Request Summary Report',
            'period' => $period,
            'generated_at' => now(),
            'summary' => [
                'total_requests' => $requestData['daily_trends']->sum('total_requests'),
                'approved_requests' => $requestData['daily_trends']->sum('approved'),
                'rejected_requests' => $requestData['daily_trends']->sum('rejected'),
                'pending_requests' => $requestData['daily_trends']->sum('pending'),
                'approval_rate' => $requestData['daily_trends']->avg('approval_rate'),
            ],
            'daily_trends' => $requestData['daily_trends'],
            'status_distribution' => $requestData['status_distribution'],
            'priority_analysis' => $requestData['priority_distribution'],
            'processing_times' => $requestData['processing_times'],
            'insights' => $this->generateRequestInsights($requestData),
        ];
    }

    /**
     * Generate compliance report
     */
    private function generateComplianceReport(string $period, array $filters): array
    {
        $startDate = $this->getStartDate($period);
        
        $licenseData = Driver::select(
                'license_class',
                'license_expiry',
                'employment_type',
                DB::raw('CASE WHEN license_expiry < NOW() THEN \'expired\' 
                         WHEN license_expiry < NOW() + INTERVAL \'30 days\' THEN \'expiring_soon\' 
                         ELSE \'valid\' END as license_status')
            )
            ->where('created_at', '>=', $startDate)
            ->get();

        $complianceData = DB::table('driver_compliances')
            ->join('drivers', 'driver_compliances.driver_id', '=', 'drivers.id')
            ->where('driver_compliances.updated_at', '>=', $startDate)
            ->select('driver_compliances.*', 'drivers.name', 'drivers.personal_number')
            ->get();

        return [
            'title' => 'Driver Compliance Report',
            'period' => $period,
            'generated_at' => now(),
            'summary' => [
                'total_drivers' => $licenseData->count(),
                'compliant_drivers' => $complianceData->where('status', 'compliant')->count(),
                'expired_licenses' => $licenseData->where('license_status', 'expired')->count(),
                'expiring_soon' => $licenseData->where('license_status', 'expiring_soon')->count(),
            ],
            'license_status' => $licenseData->groupBy('license_status'),
            'compliance_breakdown' => $complianceData->groupBy('status'),
            'action_items' => $this->generateComplianceActionItems($licenseData, $complianceData),
        ];
    }

    /**
     * Generate financial summary report
     */
    private function generateFinancialSummaryReport(string $period, array $filters): array
    {
        $costData = $this->analyticsService->getCostAnalysisData($period);
        $utilizationData = $this->analyticsService->getFleetUtilizationData($period);
        
        return [
            'title' => 'Financial Summary Report',
            'period' => $period,
            'generated_at' => now(),
            'summary' => [
                'total_fleet_value' => $costData['cost_by_type']->sum('total_cost'),
                'total_depreciation' => $costData['cost_by_type']->sum('total_depreciation'),
                'current_fleet_value' => $costData['cost_by_type']->sum('total_cost') - 
                                       $costData['cost_by_type']->sum('total_depreciation'),
                'utilization_rate' => $utilizationData['summary']['average_utilization'],
            ],
            'cost_analysis' => $costData,
            'roi_analysis' => $this->calculateROIAnalysis($costData, $utilizationData),
            'budget_variance' => $this->calculateBudgetVariance($costData),
            'financial_recommendations' => $this->generateFinancialRecommendations($costData),
        ];
    }

    /**
     * Generate operational efficiency report
     */
    private function generateOperationalEfficiencyReport(string $period, array $filters): array
    {
        $utilizationData = $this->analyticsService->getFleetUtilizationData($period);
        $requestData = $this->analyticsService->getRequestTrendsData($period);
        $performanceData = $this->analyticsService->getDriverPerformanceData($period);
        
        return [
            'title' => 'Operational Efficiency Report',
            'period' => $period,
            'generated_at' => now(),
            'summary' => [
                'fleet_utilization' => $utilizationData['summary']['average_utilization'],
                'request_approval_rate' => $requestData['daily_trends']->avg('approval_rate'),
                'average_processing_time' => $requestData['processing_times']->avg('avg_hours'),
                'driver_efficiency' => $performanceData['driver_statistics']->avg('completion_rate'),
            ],
            'efficiency_metrics' => [
                'utilization' => $utilizationData,
                'requests' => $requestData,
                'performance' => $performanceData,
            ],
            'bottleneck_analysis' => $this->identifyBottlenecks($utilizationData, $requestData),
            'optimization_opportunities' => $this->identifyOptimizationOpportunities($utilizationData, $requestData),
        ];
    }

    /**
     * Generate fuel card usage report.
     */
    private function generateFuelCardUsageReport(string $period, array $filters): array
    {
        $filters['start_date'] = $this->getStartDate($period);
        $filters['end_date'] = now();
        $reportData = $this->fuelCardIntegrationService->getUsageReport($filters);

        return [
            'title' => 'Fuel Card Usage Report',
            'period' => $period,
            'generated_at' => now(),
            'summary' => [
                'total_volume_liters' => $reportData['total_volume_liters'],
                'total_cost' => $reportData['total_cost'],
                'transactions_count' => $reportData['transactions_count'],
                'average_transaction_cost' => $reportData['average_transaction_cost'],
            ],
            'cost_by_card' => $reportData['cost_by_card'],
            'cost_by_vehicle' => $reportData['cost_by_vehicle'],
            'cost_by_fuel_type' => $reportData['cost_by_fuel_type'],
            'recent_transactions' => $reportData['recent_transactions'],
        ];
    }

    /**
     * Generate telematics data analysis report.
     */
    private function generateTelematicsAnalysisReport(string $period, array $filters): array
    {
        $startDate = $this->getStartDate($period);
        $endDate = now();

        if (!isset($filters['vehicle_id'])) {
            throw new \InvalidArgumentException("Vehicle ID is required for telematics analysis report.");
        }

        $vehicle = Vehicle::findOrFail($filters['vehicle_id']);
        $analysis = $this->telematicsIntegrationService->analyzeTelematicsData($vehicle, $startDate, $endDate);

        return [
            'title' => 'Telematics Data Analysis Report',
            'period' => $period,
            'generated_at' => now(),
            'vehicle' => $vehicle->only(['id', 'registration_number', 'make_model']),
            'analysis_summary' => [
                'total_distance_km' => $analysis['total_distance_km'],
                'total_driving_time_hours' => $analysis['total_driving_time_hours'],
                'average_speed_kph' => $analysis['average_speed_kph'],
                'harsh_braking_events' => $analysis['harsh_braking_events'],
                'overspeed_events' => $analysis['overspeed_events'],
                'idle_time_minutes' => $analysis['idle_time_minutes'],
                'estimated_fuel_consumed_liters' => $analysis['estimated_fuel_consumed_liters'],
                'fuel_efficiency_km_l' => $analysis['fuel_efficiency_km_l'],
            ],
            'raw_analysis_data' => $analysis,
        ];
    }

    /**
     * Generate report file in specified format
     */
    private function generateReportFile(Report $report, array $data, string $format): string
    {
        $fileName = "report_{$report->id}_{$report->type}_" . now()->format('Y-m-d_H-i-s');
        
        switch ($format) {
            case 'pdf':
                return $this->generatePDFReport($report, $data, $fileName);
            case 'excel':
                return $this->generateExcelReport($report, $data, $fileName);
            case 'csv':
                return $this->generateCSVReport($report, $data, $fileName);
            default:
                throw new \InvalidArgumentException("Unsupported format: {$format}");
        }
    }

    /**
     * Generate PDF report
     */
    private function generatePDFReport(Report $report, array $data, string $fileName): string
    {
        $pdf = Pdf::loadView('reports.pdf.template', [
            'report' => $report,
            'data' => $data,
        ]);
        
        $filePath = "reports/pdf/{$fileName}.pdf";
        Storage::disk('public')->put($filePath, $pdf->output());
        
        return $filePath;
    }

    /**
     * Generate Excel report
     */
    private function generateExcelReport(Report $report, array $data, string $fileName): string
    {
        $filePath = "reports/excel/{$fileName}.xlsx";
        
        Excel::store(new ReportExport($report, $data), $filePath, 'public');
        
        return $filePath;
    }

    /**
     * Generate CSV report
     */
    private function generateCSVReport(Report $report, array $data, string $fileName): string
    {
        $filePath = "reports/csv/{$fileName}.csv";
        
        Excel::store(new ReportExport($report, $data), $filePath, 'public', \Maatwebsite\Excel\Excel::CSV);
        
        return $filePath;
    }

    /**
     * Schedule report generation
     */
    public function scheduleReport(array $parameters): ScheduledReport
    {
        return ScheduledReport::create([
            'name' => $parameters['name'],
            'type' => $parameters['type'],
            'parameters' => $parameters['report_parameters'] ?? [],
            'schedule' => $parameters['schedule'], // cron expression
            'format' => $parameters['format'] ?? 'pdf',
            'recipients' => $parameters['recipients'] ?? [],
            'created_by' => auth()->id(),
            'is_active' => true,
            'next_run_at' => $this->calculateNextRun($parameters['schedule']),
        ]);
    }

    /**
     * Process scheduled reports
     */
    public function processScheduledReports(): void
    {
        $dueReports = ScheduledReport::where('is_active', true)
            ->where('next_run_at', '<=', now())
            ->get();

        foreach ($dueReports as $scheduledReport) {
            try {
                $result = $this->generateReport($scheduledReport->parameters);
                
                // Send to recipients
                $this->sendReportToRecipients($result, $scheduledReport->recipients);
                
                // Update next run time
                $scheduledReport->update([
                    'last_run_at' => now(),
                    'next_run_at' => $this->calculateNextRun($scheduledReport->schedule),
                    'last_status' => 'success',
                ]);
                
            } catch (\Exception $e) {
                $scheduledReport->update([
                    'last_run_at' => now(),
                    'last_status' => 'failed',
                    'last_error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Get available report templates
     */
    public function getReportTemplates(): Collection
    {
        return collect([
            [
                'id' => 'fleet_utilization',
                'name' => 'Fleet Utilization Report',
                'description' => 'Comprehensive analysis of vehicle usage and availability',
                'category' => 'Operations',
                'parameters' => ['period', 'vehicle_types', 'pools'],
            ],
            [
                'id' => 'cost_analysis',
                'name' => 'Cost Analysis Report',
                'description' => 'Financial analysis including depreciation and operational costs',
                'category' => 'Financial',
                'parameters' => ['period', 'cost_categories', 'vehicle_types'],
            ],
            [
                'id' => 'driver_performance',
                'name' => 'Driver Performance Report',
                'description' => 'Driver productivity and performance metrics',
                'category' => 'HR',
                'parameters' => ['period', 'departments', 'performance_metrics'],
            ],
            [
                'id' => 'vehicle_maintenance',
                'name' => 'Vehicle Maintenance Report',
                'description' => 'Maintenance history and upcoming service requirements',
                'category' => 'Maintenance',
                'parameters' => ['period', 'maintenance_types', 'vehicle_types'],
            ],
            [
                'id' => 'request_summary',
                'name' => 'Request Summary Report',
                'description' => 'Analysis of vehicle requests and approval patterns',
                'category' => 'Operations',
                'parameters' => ['period', 'request_types', 'departments'],
            ],
            [
                'id' => 'compliance_report',
                'name' => 'Compliance Report',
                'description' => 'Driver compliance status and license tracking',
                'category' => 'Compliance',
                'parameters' => ['period', 'compliance_types', 'departments'],
            ],
            [
                'id' => 'financial_summary',
                'name' => 'Financial Summary Report',
                'description' => 'Comprehensive financial overview and budget analysis',
                'category' => 'Financial',
                'parameters' => ['period', 'budget_categories', 'cost_centers'],
            ],
            [
                'id' => 'operational_efficiency',
                'name' => 'Operational Efficiency Report',
                'description' => 'Overall operational performance and efficiency metrics',
                'category' => 'Operations',
                'parameters' => ['period', 'efficiency_metrics', 'departments'],
            ],
            [
                'id' => 'fuel_card_usage',
                'name' => 'Fuel Card Usage Report',
                'description' => 'Detailed report on fuel card transactions and consumption patterns',
                'category' => 'Financial',
                'parameters' => ['period', 'fuel_card_id', 'card_type', 'provider', 'vehicle_id', 'driver_id'],
            ],
            [
                'id' => 'telematics_analysis',
                'name' => 'Telematics Data Analysis Report',
                'description' => 'Analysis of telematics data including driving behavior and vehicle performance',
                'category' => 'Operations',
                'parameters' => ['period', 'vehicle_id', 'event_type'],
            ],
        ]);
    }

    // Helper methods for insights and recommendations
    private function generateUtilizationInsights(array $data): array
    {
        return [
            'peak_usage_days' => 'Analysis of highest utilization periods',
            'underutilized_vehicles' => 'Vehicles with low usage rates',
            'capacity_constraints' => 'Times when demand exceeds capacity',
        ];
    }

    private function generateUtilizationRecommendations(array $data): array
    {
        return [
            'fleet_optimization' => 'Recommendations for fleet size optimization',
            'scheduling_improvements' => 'Suggestions for better scheduling',
            'capacity_planning' => 'Future capacity requirements',
        ];
    }

    private function generateCostInsights(array $data): array
    {
        return [
            'cost_trends' => 'Analysis of cost patterns over time',
            'high_cost_vehicles' => 'Vehicles with highest operational costs',
            'depreciation_impact' => 'Impact of depreciation on fleet value',
        ];
    }

    private function generateBudgetRecommendations(array $data): array
    {
        return [
            'budget_allocation' => 'Optimal budget distribution recommendations',
            'cost_reduction' => 'Opportunities for cost savings',
            'investment_priorities' => 'Priority areas for fleet investment',
        ];
    }

    private function generatePerformanceInsights(array $data): array
    {
        return [
            'top_performers' => 'Highest performing drivers',
            'improvement_areas' => 'Areas needing attention',
            'performance_trends' => 'Performance patterns over time',
        ];
    }

    private function generateTrainingRecommendations(array $data): array
    {
        return [
            'training_needs' => 'Identified training requirements',
            'skill_gaps' => 'Areas where additional training is needed',
            'development_programs' => 'Recommended development initiatives',
        ];
    }

    private function calculateMaintenanceCosts(Collection $data): array
    {
        return [
            'total_cost' => $data->sum('cost'),
            'average_cost' => $data->avg('cost'),
            'cost_by_type' => $data->groupBy('maintenance_type')->map->sum('cost'),
        ];
    }

    private function generateMaintenanceRecommendations(Collection $data): array
    {
        return [
            'preventive_maintenance' => 'Preventive maintenance scheduling recommendations',
            'cost_optimization' => 'Maintenance cost optimization opportunities',
            'vendor_management' => 'Vendor performance and cost analysis',
        ];
    }

    private function generateRequestInsights(array $data): array
    {
        return [
            'request_patterns' => 'Common request patterns and trends',
            'approval_bottlenecks' => 'Areas causing approval delays',
            'demand_forecasting' => 'Predicted future request volumes',
        ];
    }

    private function generateComplianceActionItems(Collection $licenseData, Collection $complianceData): array
    {
        return [
            'immediate_actions' => 'Urgent compliance issues requiring attention',
            'upcoming_renewals' => 'Licenses and certifications due for renewal',
            'training_requirements' => 'Mandatory training requirements',
        ];
    }

    private function calculateROIAnalysis(array $costData, array $utilizationData): array
    {
        return [
            'fleet_roi' => 'Return on investment analysis for fleet',
            'utilization_efficiency' => 'Cost per utilization hour',
            'investment_recommendations' => 'ROI-based investment suggestions',
        ];
    }

    private function calculateBudgetVariance(array $costData): array
    {
        return [
            'budget_vs_actual' => 'Budget variance analysis',
            'cost_overruns' => 'Areas exceeding budget',
            'savings_opportunities' => 'Potential cost savings',
        ];
    }

    private function generateFinancialRecommendations(array $costData): array
    {
        return [
            'cost_control' => 'Cost control strategies',
            'budget_optimization' => 'Budget allocation optimization',
            'financial_planning' => 'Long-term financial planning recommendations',
        ];
    }

    private function identifyBottlenecks(array $utilizationData, array $requestData): array
    {
        return [
            'capacity_bottlenecks' => 'Fleet capacity constraints',
            'process_bottlenecks' => 'Process inefficiencies',
            'resource_bottlenecks' => 'Resource allocation issues',
        ];
    }

    private function identifyOptimizationOpportunities(array $utilizationData, array $requestData): array
    {
        return [
            'efficiency_improvements' => 'Operational efficiency opportunities',
            'process_optimization' => 'Process improvement recommendations',
            'technology_solutions' => 'Technology-based optimization opportunities',
        ];
    }

    private function sendReportToRecipients(array $result, array $recipients): void
    {
        // Implementation for sending reports via email
        // This would integrate with the notification system
    }

    private function calculateNextRun(string $schedule): Carbon
    {
        // Parse cron expression and calculate next run time
        // This is a simplified implementation
        return now()->addDay();
    }

    private function getStartDate(string $period): Carbon
    {
        return match($period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '3m' => now()->subMonths(3),
            '6m' => now()->subMonths(6),
            '12m' => now()->subMonths(12),
            '1y' => now()->subYear(),
            default => now()->subDays(30),
        };
    }
}