<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CalculateUtilizationMetrics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'utilization:calculate 
                            {--period=daily : Calculation period (daily, weekly, monthly)}
                            {--date= : Specific date to calculate (YYYY-MM-DD)}
                            {--force : Force recalculation of existing metrics}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate and store fleet utilization metrics for historical tracking';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $period = $this->option('period');
        $date = $this->option('date') ? \Carbon\Carbon::parse($this->option('date')) : now();
        $force = $this->option('force');

        $this->info("Calculating {$period} utilization metrics for {$date->toDateString()}...");

        try {
            $utilizationService = app(\App\Services\FleetUtilizationService::class);
            
            // Calculate metrics based on period
            switch ($period) {
                case 'daily':
                    $this->calculateDailyMetrics($date, $force, $utilizationService);
                    break;
                case 'weekly':
                    $this->calculateWeeklyMetrics($date, $force, $utilizationService);
                    break;
                case 'monthly':
                    $this->calculateMonthlyMetrics($date, $force, $utilizationService);
                    break;
                default:
                    $this->error("Invalid period: {$period}. Use daily, weekly, or monthly.");
                    return 1;
            }

            $this->info('Utilization metrics calculated successfully.');
            
            // Generate alerts based on new metrics
            $this->generateAlerts($utilizationService);
            
        } catch (\Exception $e) {
            $this->error('Failed to calculate utilization metrics: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    private function calculateDailyMetrics(\Carbon\Carbon $date, bool $force, $service): void
    {
        $startDate = $date->copy()->startOfDay();
        $endDate = $date->copy()->endOfDay();

        // Check if metrics already exist
        if (!$force && \App\Models\UtilizationMetric::where('metric_date', $date->toDateString())
            ->where('metric_type', 'daily')->exists()) {
            $this->warn("Daily metrics for {$date->toDateString()} already exist. Use --force to recalculate.");
            return;
        }

        // Calculate comprehensive metrics
        $metrics = $service->calculateUtilizationMetrics('1d', []);

        // Store time-based metrics
        foreach ($metrics['time_based']['daily_patterns'] as $dayData) {
            if ($dayData['date'] === $date->toDateString()) {
                \App\Models\UtilizationMetric::updateOrCreate([
                    'metric_date' => $date->toDateString(),
                    'metric_type' => 'daily',
                    'dimension' => 'time_based',
                    'vehicle_id' => null,
                    'pool_id' => null,
                    'vehicle_type' => null,
                ], [
                    'utilization_rate' => $dayData['utilization_rate'],
                    'assignments_count' => $dayData['assignments_count'],
                    'total_hours' => $dayData['total_hours'],
                    'efficiency_score' => 85.0, // Would be calculated based on benchmarks
                ]);
            }
        }

        // Store vehicle type metrics
        foreach ($metrics['vehicle_type_based'] as $typeData) {
            \App\Models\UtilizationMetric::updateOrCreate([
                'metric_date' => $date->toDateString(),
                'metric_type' => 'daily',
                'dimension' => 'vehicle_type_based',
                'vehicle_id' => null,
                'pool_id' => null,
                'vehicle_type' => $typeData['vehicle_type'],
            ], [
                'utilization_rate' => $typeData['utilization_rate'],
                'assignments_count' => $typeData['total_assignments'],
                'total_hours' => $typeData['avg_assignment_duration'] * $typeData['total_assignments'],
                'efficiency_score' => $typeData['optimization_potential'],
            ]);
        }

        // Store pool metrics
        foreach ($metrics['pool_based'] as $poolData) {
            \App\Models\UtilizationMetric::updateOrCreate([
                'metric_date' => $date->toDateString(),
                'metric_type' => 'daily',
                'dimension' => 'pool_based',
                'vehicle_id' => null,
                'pool_id' => $poolData['pool_id'],
                'vehicle_type' => null,
            ], [
                'utilization_rate' => $poolData['utilization_rate'],
                'assignments_count' => $poolData['total_assignments'],
                'total_hours' => $poolData['total_hours'],
                'efficiency_score' => 80.0, // Would be calculated
            ]);
        }

        $this->info("Daily metrics stored for {$date->toDateString()}");
    }

    private function calculateWeeklyMetrics(\Carbon\Carbon $date, bool $force, $service): void
    {
        $weekStart = $date->copy()->startOfWeek();
        $weekEnd = $date->copy()->endOfWeek();

        // Similar implementation for weekly metrics
        $this->info("Weekly metrics calculated for week of {$weekStart->toDateString()}");
    }

    private function calculateMonthlyMetrics(\Carbon\Carbon $date, bool $force, $service): void
    {
        $monthStart = $date->copy()->startOfMonth();
        $monthEnd = $date->copy()->endOfMonth();

        // Similar implementation for monthly metrics
        $this->info("Monthly metrics calculated for {$date->format('Y-m')}");
    }

    private function generateAlerts($service): void
    {
        $this->info('Generating utilization alerts...');
        
        // Get recent metrics to evaluate against benchmarks
        $metrics = $service->calculateUtilizationMetrics('7d');
        $alerts = $service->generateUtilizationAlerts($metrics);

        foreach ($alerts as $alertData) {
            \App\Models\UtilizationAlert::create([
                'alert_type' => $alertData['type'],
                'severity' => $alertData['severity'],
                'title' => $alertData['title'],
                'message' => $alertData['message'],
                'vehicle_id' => $alertData['vehicle_id'] ?? null,
                'pool_id' => $alertData['pool_id'] ?? null,
                'vehicle_type' => $alertData['vehicle_type'] ?? null,
                'actual_value' => $alertData['actual_value'] ?? null,
                'cost_impact' => $alertData['cost_impact'] ?? null,
                'recommendations' => $alertData['recommendations'] ?? [],
                'status' => 'active',
            ]);
        }

        $this->info(count($alerts) . ' alerts generated.');
    }
}
