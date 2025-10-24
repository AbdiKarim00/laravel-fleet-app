<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ComplianceMonitoringService;

class RunComplianceCheck extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'compliance:check {--report : Generate and save compliance report}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run automatic compliance checks for drivers and vehicles';

    /**
     * Execute the console command.
     */
    public function handle(ComplianceMonitoringService $complianceService)
    {
        $this->info('Running compliance checks...');
        
        try {
            $violations = $complianceService->checkAllCompliance();
            
            $this->info('Compliance check completed successfully!');
            $this->line("Driver violations: " . count($violations['driver_violations']));
            $this->line("Vehicle violations: " . count($violations['vehicle_violations']));
            $this->line("Assignment violations: " . count($violations['assignment_violations']));
            
            // Show critical violations
            $criticalViolations = array_merge(
                array_filter($violations['driver_violations']->toArray(), fn($v) => $v['severity'] === 'critical'),
                array_filter($violations['vehicle_violations']->toArray(), fn($v) => $v['severity'] === 'critical'),
                array_filter($violations['assignment_violations']->toArray(), fn($v) => $v['severity'] === 'critical')
            );
            
            if (count($criticalViolations) > 0) {
                $this->error('Critical violations found:');
                foreach ($criticalViolations as $violation) {
                    $this->line("  - " . $violation['message']);
                }
            }
            
            // Generate report if requested
            if ($this->option('report')) {
                $report = $complianceService->generateComplianceReport();
                $filename = storage_path('reports/compliance_' . now()->format('Y-m-d_H-i-s') . '.json');
                
                if (!file_exists(storage_path('reports'))) {
                    mkdir(storage_path('reports'), 0755, true);
                }
                
                file_put_contents($filename, json_encode($report, JSON_PRETTY_PRINT));
                $this->info("Compliance report saved to: {$filename}");
            }
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Failed to run compliance check: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}