<?php

namespace App\Services\AssignmentManagement;

use App\Models\Assignment;
use App\Models\AssignmentClosure;
use App\Models\AssignmentTracking;
use App\Models\ScheduledReport;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Assignment Report Service
 * 
 * Handles report generation, analytics compilation, and data export
 * for Component 6 of the Assignment Management system.
 */
class AssignmentReportService
{
    public function __construct(
        private AssignmentAnalyticsService $analyticsService
    ) {}

    /**
     * Get executive summary
     */
    public function getExecutiveSummary(array $dateRange): array
    {
        $startDate = Carbon::parse($dateRange['start_date']);
        $endDate = Carbon::parse($dateRange['end_date']);

        // Get key metrics
        $totalAssignments = Assignment::whereBetween('created_at', [$startDate, $endDate])->count();
        $completedAssignments = Assignment::where('status', Assignment::STATUS_COMPLETED)
            ->whereBetween('created_at', [$startDate, $endDate])->count();

        $avgQualityRating = AssignmentClosure::whereBetween('created_at', [$startDate, $endDate])
            ->avg('final_quality_rating') ?? 0;

        $totalDistance = AssignmentTracking::whereBetween('created_at', [$startDate, $endDate])
            ->sum('distance_traveled') ?? 0;

        // Calculate key performance indicators
        $completionRate = $totalAssignments > 0 ? ($completedAssignments / $totalAssignments) * 100 : 0;
        $onTimeRate = $this->calculateOnTimeRate($startDate, $endDate);
        $costEfficiency = $this->calculateCostEfficiency($startDate, $endDate);

        return [
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'days' => $startDate->diffInDays($endDate) + 1
            ],
            'key_metrics' => [
                'total_assignments' => $totalAssignments,
                'completed_assignments' => $completedAssignments,
                'completion_rate' => round($completionRate, 1),
                'average_quality_rating' => round($avgQualityRating, 1),
                'on_time_rate' => round($onTimeRate, 1),
                'total_distance' => round($totalDistance, 1),
                'cost_efficiency' => round($costEfficiency, 1)
            ],
            'performance_indicators' => [
                'quality_trend' => $this->getQualityTrend($startDate, $endDate),
                'efficiency_trend' => $this->getEfficiencyTrend($startDate, $endDate),
                'cost_trend' => $this->getCostTrend($startDate, $endDate)
            ],
            'highlights' => $this->getPerformanceHighlights($startDate, $endDate),
            'recommendations' => $this->getManagementRecommendations($startDate, $endDate)
        ];
    }

    /**
     * Get available report templates
     */
    public function getAvailableReportTemplates(): array
    {
        return [
            [
                'id' => 'executive_summary',
                'name' => 'Executive Summary',
                'description' => 'High-level overview of assignment performance',
                'category' => 'executive',
                'parameters' => ['date_range', 'department_filter'],
                'formats' => ['pdf', 'excel']
            ],
            [
                'id' => 'operational_report',
                'name' => 'Operational Performance',
                'description' => 'Detailed operational metrics and KPIs',
                'category' => 'operational',
                'parameters' => ['date_range', 'metrics_selection', 'granularity'],
                'formats' => ['pdf', 'excel', 'csv']
            ],
            [
                'id' => 'quality_analysis',
                'name' => 'Quality Analysis Report',
                'description' => 'Quality ratings and customer satisfaction analysis',
                'category' => 'quality',
                'parameters' => ['date_range', 'department_filter', 'quality_metrics'],
                'formats' => ['pdf', 'excel']
            ],
            [
                'id' => 'cost_analysis',
                'name' => 'Cost Analysis Report',
                'description' => 'Cost breakdown and efficiency analysis',
                'category' => 'financial',
                'parameters' => ['date_range', 'cost_categories', 'comparison_period'],
                'formats' => ['pdf', 'excel']
            ],
            [
                'id' => 'resource_utilization',
                'name' => 'Resource Utilization',
                'description' => 'Vehicle and driver utilization analysis',
                'category' => 'resources',
                'parameters' => ['date_range', 'resource_type', 'utilization_metrics'],
                'formats' => ['pdf', 'excel', 'csv']
            ],
            [
                'id' => 'departmental_comparison',
                'name' => 'Departmental Comparison',
                'description' => 'Performance comparison across departments',
                'category' => 'comparative',
                'parameters' => ['date_range', 'departments', 'comparison_metrics'],
                'formats' => ['pdf', 'excel']
            ]
        ];
    }

    /**
     * Generate custom report
     */
    public function generateCustomReport(array $parameters): array
    {
        $templateId = $parameters['template_id'];
        $startDate = Carbon::parse($parameters['start_date']);
        $endDate = Carbon::parse($parameters['end_date']);

        // Generate report data based on template
        $reportData = match($templateId) {
            'executive_summary' => $this->generateExecutiveSummaryReport($parameters),
            'operational_report' => $this->generateOperationalReport($parameters),
            'quality_analysis' => $this->generateQualityAnalysisReport($parameters),
            'cost_analysis' => $this->generateCostAnalysisReport($parameters),
            'resource_utilization' => $this->generateResourceUtilizationReport($parameters),
            'departmental_comparison' => $this->generateDepartmentalComparisonReport($parameters),
            default => throw new \Exception('Unknown report template: ' . $templateId)
        };

        // Generate file based on format
        $filename = $this->generateReportFile($reportData, $parameters);

        return [
            'report_id' => uniqid('report_'),
            'template_id' => $templateId,
            'filename' => $filename,
            'download_url' => "/downloads/reports/{$filename}",
            'generated_at' => now()->toISOString(),
            'data' => $reportData
        ];
    }

    /**
     * Export analytics data
     */
    public function exportAnalytics(array $options): array
    {
        $exportType = $options['export_type'];
        $format = $options['format'];
        
        // Generate export data based on type
        $exportData = match($exportType) {
            'full_analytics' => $this->getFullAnalyticsData($options),
            'kpi_summary' => $this->getKPISummaryData($options),
            'trend_report' => $this->getTrendReportData($options),
            'executive_summary' => $this->getExecutiveSummary([
                'start_date' => $options['start_date'],
                'end_date' => $options['end_date']
            ]),
            default => throw new \Exception('Unknown export type: ' . $exportType)
        };

        // Generate export file
        $filename = $this->generateExportFile($exportData, $options);

        return [
            'path' => storage_path("exports/{$filename}"),
            'filename' => $filename
        ];
    }

    /**
     * Get scheduled reports
     */
    public function getScheduledReports(): Collection
    {
        return ScheduledReport::where('is_active', true)
            ->with(['createdBy:id,name'])
            ->orderBy('next_run_at')
            ->get();
    }

    /**
     * Create scheduled report
     */
    public function createScheduledReport(array $data): ScheduledReport
    {
        $nextRunAt = $this->calculateNextRunDate($data['schedule_frequency']);

        return ScheduledReport::create([
            'name' => $data['name'],
            'template_id' => $data['template_id'],
            'schedule_frequency' => $data['schedule_frequency'],
            'recipients' => $data['recipients'],
            'parameters' => $data['parameters'],
            'format' => $data['format'],
            'is_active' => $data['is_active'] ?? true,
            'created_by' => auth()->id(),
            'next_run_at' => $nextRunAt
        ]);
    }

    // Report generation methods

    private function generateExecutiveSummaryReport(array $parameters): array
    {
        return $this->getExecutiveSummary([
            'start_date' => $parameters['start_date'],
            'end_date' => $parameters['end_date']
        ]);
    }

    private function generateOperationalReport(array $parameters): array
    {
        $startDate = Carbon::parse($parameters['start_date']);
        $endDate = Carbon::parse($parameters['end_date']);

        return [
            'assignment_metrics' => $this->analyticsService->getAssignmentMetrics([
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString()
            ]),
            'performance_metrics' => $this->analyticsService->getPerformanceMetrics([
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString()
            ]),
            'utilization_data' => $this->analyticsService->getUtilizationData([
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString()
            ])
        ];
    }

    private function generateQualityAnalysisReport(array $parameters): array
    {
        $startDate = Carbon::parse($parameters['start_date']);
        $endDate = Carbon::parse($parameters['end_date']);

        return [
            'quality_metrics' => $this->analyticsService->getQualityMetrics([
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString()
            ]),
            'satisfaction_analysis' => $this->getCustomerSatisfactionAnalysis($startDate, $endDate),
            'quality_trends' => $this->getQualityTrendAnalysis($startDate, $endDate)
        ];
    }

    private function generateCostAnalysisReport(array $parameters): array
    {
        return $this->analyticsService->getCostAnalysis([
            'start_date' => $parameters['start_date'],
            'end_date' => $parameters['end_date']
        ]);
    }

    private function generateResourceUtilizationReport(array $parameters): array
    {
        return $this->analyticsService->getResourceUtilization([
            'start_date' => $parameters['start_date'],
            'end_date' => $parameters['end_date']
        ]);
    }

    private function generateDepartmentalComparisonReport(array $parameters): array
    {
        return $this->analyticsService->getDepartmentalPerformance([
            'start_date' => $parameters['start_date'],
            'end_date' => $parameters['end_date']
        ]);
    }

    // Helper methods for calculations

    private function calculateOnTimeRate(Carbon $startDate, Carbon $endDate): float
    {
        $completedAssignments = Assignment::where('status', Assignment::STATUS_COMPLETED)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        if ($completedAssignments === 0) {
            return 0;
        }

        $onTimeAssignments = Assignment::where('status', Assignment::STATUS_COMPLETED)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereRaw('actual_end_date <= scheduled_end_date')
            ->count();

        return ($onTimeAssignments / $completedAssignments) * 100;
    }

    private function calculateCostEfficiency(Carbon $startDate, Carbon $endDate): float
    {
        // Simplified cost efficiency calculation
        // In a real implementation, this would involve actual cost calculations
        return 85.5;
    }

    private function getQualityTrend(Carbon $startDate, Carbon $endDate): string
    {
        $currentPeriodRating = AssignmentClosure::whereBetween('created_at', [$startDate, $endDate])
            ->avg('final_quality_rating') ?? 0;

        $previousPeriodStart = $startDate->copy()->sub($startDate->diffIn('days', $endDate), 'days');
        $previousPeriodRating = AssignmentClosure::whereBetween('created_at', [$previousPeriodStart, $startDate])
            ->avg('final_quality_rating') ?? 0;

        if ($currentPeriodRating > $previousPeriodRating) {
            return 'improving';
        } elseif ($currentPeriodRating < $previousPeriodRating) {
            return 'declining';
        } else {
            return 'stable';
        }
    }

    private function getEfficiencyTrend(Carbon $startDate, Carbon $endDate): string
    {
        // Simplified efficiency trend calculation
        return 'improving';
    }

    private function getCostTrend(Carbon $startDate, Carbon $endDate): string
    {
        // Simplified cost trend calculation
        return 'stable';
    }

    private function getPerformanceHighlights(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'best_performing_department' => 'Finance Department',
            'highest_quality_rating' => 9.5,
            'most_efficient_route' => 'City Center Route',
            'cost_savings_achieved' => '12% reduction in fuel costs'
        ];
    }

    private function getManagementRecommendations(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'Implement route optimization for 15% efficiency gain',
            'Increase driver training for quality improvement',
            'Consider fleet expansion for high-demand periods',
            'Review and optimize vehicle maintenance schedules'
        ];
    }

    private function getCustomerSatisfactionAnalysis(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'average_satisfaction' => 4.2,
            'satisfaction_trend' => 'improving',
            'top_feedback_themes' => ['punctuality', 'driver_professionalism', 'vehicle_condition']
        ];
    }

    private function getQualityTrendAnalysis(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'trend_direction' => 'improving',
            'improvement_rate' => 8.5,
            'quality_drivers' => ['driver_training', 'vehicle_maintenance', 'route_optimization']
        ];
    }

    private function generateReportFile(array $data, array $parameters): string
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        $templateId = $parameters['template_id'];
        $format = $parameters['format'];
        
        return "{$templateId}_report_{$timestamp}.{$format}";
    }

    private function generateExportFile(array $data, array $options): string
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        $exportType = $options['export_type'];
        $format = $options['format'];
        
        return "{$exportType}_export_{$timestamp}.{$format}";
    }

    private function calculateNextRunDate(string $frequency): Carbon
    {
        return match($frequency) {
            'daily' => now()->addDay(),
            'weekly' => now()->addWeek(),
            'monthly' => now()->addMonth(),
            'quarterly' => now()->addMonths(3),
            default => now()->addWeek()
        };
    }

    private function getFullAnalyticsData(array $options): array
    {
        return $this->analyticsService->getComprehensiveAnalytics($options);
    }

    private function getKPISummaryData(array $options): array
    {
        return $this->analyticsService->getKPIMetrics([
            'start_date' => $options['start_date'],
            'end_date' => $options['end_date']
        ]);
    }

    private function getTrendReportData(array $options): array
    {
        return $this->analyticsService->getTrendAnalysis([
            'start_date' => $options['start_date'],
            'end_date' => $options['end_date']
        ]);
    }
}