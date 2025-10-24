<?php

namespace App\Console\Commands;

use App\Services\WorkflowMonitoringService;
use App\Services\EmailFailureMonitoringService;
use Illuminate\Console\Command;

class MonitorWorkflowHealthCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'workflow:monitor 
                            {--report : Generate and display detailed health report}
                            {--alerts-only : Only show active alerts}
                            {--critical-only : Only show critical issues}';

    /**
     * The console command description.
     */
    protected $description = 'Monitor access request workflow health and display status';

    protected WorkflowMonitoringService $workflowMonitoring;
    protected EmailFailureMonitoringService $emailMonitoring;

    public function __construct(
        WorkflowMonitoringService $workflowMonitoring,
        EmailFailureMonitoringService $emailMonitoring
    ) {
        parent::__construct();
        $this->workflowMonitoring = $workflowMonitoring;
        $this->emailMonitoring = $emailMonitoring;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Access Request Workflow Health Monitor');
        $this->newLine();

        // Get health status
        $health = $this->workflowMonitoring->monitorWorkflowHealth();
        $alerts = $this->workflowMonitoring->getUnresolvedAlerts();

        // Display overall status
        $statusColor = match ($health['overall_status']) {
            'healthy' => 'green',
            'warning' => 'yellow',
            'critical' => 'red',
            default => 'white'
        };

        $this->line("Overall Status: <fg={$statusColor}>" . strtoupper($health['overall_status']) . "</>");
        $this->newLine();

        // Display metrics
        $this->info('Key Metrics:');
        $this->table(
            ['Metric', 'Value'],
            [
                ['Pending Requests', $health['metrics']['pending_requests']],
                ['Approved Today', $health['metrics']['approved_today']],
                ['Rejected Today', $health['metrics']['rejected_today']],
                ['Email Failure Rate (24h)', number_format($health['metrics']['email_failure_rate'], 1) . '%'],
                ['Unresolved Email Failures', $health['metrics']['unresolved_email_failures']],
            ]
        );

        // Display issues
        if (!empty($health['issues'])) {
            $this->newLine();
            $this->warn('Current Issues:');
            
            foreach ($health['issues'] as $issue) {
                if ($this->option('critical-only') && $issue['severity'] !== 'high') {
                    continue;
                }

                $severityColor = $issue['severity'] === 'high' ? 'red' : 'yellow';
                $this->line("  <fg={$severityColor}>• {$issue['description']}</>");
                
                if (isset($issue['count'])) {
                    $this->line("    Count: {$issue['count']}");
                }
                if (isset($issue['rate'])) {
                    $this->line("    Rate: " . number_format($issue['rate'], 1) . '%');
                }
            }
        } else {
            $this->newLine();
            $this->info('✓ No issues detected');
        }

        // Display active alerts
        if (!$alerts->isEmpty()) {
            if (!$this->option('alerts-only') || $this->option('alerts-only')) {
                $this->newLine();
                $this->warn("Active Alerts ({$alerts->count()}):");
                
                foreach ($alerts as $alert) {
                    if ($this->option('critical-only') && $alert['severity'] !== 'high') {
                        continue;
                    }

                    $severityColor = $alert['severity'] === 'high' ? 'red' : 'yellow';
                    $timestamp = \Carbon\Carbon::parse($alert['timestamp'])->diffForHumans();
                    
                    $this->line("  <fg={$severityColor}>• {$alert['type']}</> ({$timestamp})");
                    
                    if ($alert['acknowledged']) {
                        $this->line("    Status: Acknowledged");
                    }
                }
            }
        } else if (!$this->option('alerts-only')) {
            $this->newLine();
            $this->info('✓ No active alerts');
        }

        // Generate detailed report if requested
        if ($this->option('report')) {
            $this->newLine();
            $this->info('Generating detailed health report...');
            
            $report = $this->workflowMonitoring->generateHealthReport();
            
            $this->newLine();
            $this->info('Health Report Summary:');
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Report Generated', $report['generated_at']],
                    ['Total Issues', $report['summary']['total_issues']],
                    ['Critical Issues', $report['summary']['critical_issues']],
                    ['Unresolved Alerts', $report['summary']['unresolved_alerts']],
                    ['Email Failure Rate', number_format($report['summary']['email_failure_rate'], 1) . '%'],
                ]
            );

            if (!empty($report['recommendations'])) {
                $this->newLine();
                $this->info('Recommendations:');
                foreach ($report['recommendations'] as $recommendation) {
                    $this->line("  • {$recommendation}");
                }
            }
        }

        // Return appropriate exit code
        return match ($health['overall_status']) {
            'healthy' => self::SUCCESS,
            'warning' => 1,
            'critical' => 2,
            default => self::SUCCESS
        };
    }
}