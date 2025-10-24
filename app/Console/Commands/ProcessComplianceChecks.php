<?php

namespace App\Console\Commands;

use App\Services\DriverComplianceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessComplianceChecks extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'compliance:check 
                          {--generate-alerts : Generate compliance alerts}
                          {--days=30 : Days ahead to check for expiring requirements}';

    /**
     * The console command description.
     */
    protected $description = 'Process driver compliance checks and generate alerts for expired or expiring requirements';

    protected DriverComplianceService $complianceService;

    public function __construct(DriverComplianceService $complianceService)
    {
        parent::__construct();
        $this->complianceService = $complianceService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting compliance checks...');

        try {
            // Generate compliance alerts
            if ($this->option('generate-alerts')) {
                $results = $this->complianceService->generateComplianceAlerts();

                $this->info("Compliance alerts processed:");
                $this->line("- Alerts created: {$results['alerts_created']}");
                $this->line("- Notifications sent: {$results['notifications_sent']}");

                if (!empty($results['errors'])) {
                    $this->error("Errors encountered:");
                    foreach ($results['errors'] as $error) {
                        $this->error("- {$error}");
                    }
                }
            }

            // Display compliance summary
            $this->displayComplianceSummary();

            Log::info('Compliance checks completed successfully');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to process compliance checks: {$e->getMessage()}");
            Log::error('Compliance checks failed', ['error' => $e->getMessage()]);
            
            return Command::FAILURE;
        }
    }

    /**
     * Display current compliance summary
     */
    private function displayComplianceSummary(): void
    {
        $dashboardData = $this->complianceService->getComplianceDashboard();
        $overview = $dashboardData['compliance_overview'];

        $this->newLine();
        $this->info('Current Compliance Status:');
        $this->table(
            ['Status', 'Count', 'Percentage'],
            [
                ['Total Drivers', $overview['total'], '100%'],
                ['Compliant', $overview['compliant'], $overview['compliance_rate'] . '%'],
                ['Expiring Soon', $overview['expiring_soon'], round(($overview['expiring_soon'] / $overview['total']) * 100, 1) . '%'],
                ['Expired', $overview['expired'], round(($overview['expired'] / $overview['total']) * 100, 1) . '%'],
                ['Pending', $overview['pending'], round(($overview['pending'] / $overview['total']) * 100, 1) . '%'],
                ['Non-Compliant', $overview['non_compliant'], round(($overview['non_compliant'] / $overview['total']) * 100, 1) . '%'],
            ]
        );

        // Show critical alerts
        if ($overview['expired'] > 0) {
            $this->warn("⚠️  {$overview['expired']} drivers have expired compliance requirements!");
        }

        if ($overview['expiring_soon'] > 0) {
            $this->warn("⚠️  {$overview['expiring_soon']} drivers have requirements expiring soon!");
        }

        if ($overview['non_compliant'] > 0) {
            $this->warn("⚠️  {$overview['non_compliant']} drivers are non-compliant!");
        }

        // Show active alerts count
        $activeAlerts = count($dashboardData['active_alerts']);
        if ($activeAlerts > 0) {
            $this->warn("📋 {$activeAlerts} active compliance alerts require attention");
        }

        // Show overdue training count
        $overdueTraining = count($dashboardData['overdue_training']);
        if ($overdueTraining > 0) {
            $this->warn("🎓 {$overdueTraining} drivers have overdue training");
        }

        // Show compliance rate
        $complianceRate = $overview['compliance_rate'];
        if ($complianceRate >= 90) {
            $this->info("✅ Fleet compliance rate: {$complianceRate}% (Excellent)");
        } elseif ($complianceRate >= 80) {
            $this->line("✅ Fleet compliance rate: {$complianceRate}% (Good)");
        } elseif ($complianceRate >= 70) {
            $this->warn("⚠️  Fleet compliance rate: {$complianceRate}% (Needs Improvement)");
        } else {
            $this->error("❌ Fleet compliance rate: {$complianceRate}% (Critical)");
        }
    }
}