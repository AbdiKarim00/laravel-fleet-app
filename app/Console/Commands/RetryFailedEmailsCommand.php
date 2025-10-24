<?php

namespace App\Console\Commands;

use App\Services\EmailRetryService;
use App\Services\EmailFailureMonitoringService;
use Illuminate\Console\Command;

class RetryFailedEmailsCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'emails:retry-failed 
                            {--force : Force retry all failed emails regardless of retry count}
                            {--type= : Only retry specific email type (confirmation, admin_notification, approval, rejection)}
                            {--cleanup : Clean up old resolved failures}';

    /**
     * The console command description.
     */
    protected $description = 'Retry failed email notifications with exponential backoff';

    protected EmailRetryService $retryService;
    protected EmailFailureMonitoringService $monitoringService;

    public function __construct(
        EmailRetryService $retryService,
        EmailFailureMonitoringService $monitoringService
    ) {
        parent::__construct();
        $this->retryService = $retryService;
        $this->monitoringService = $monitoringService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting failed email retry process...');

        // Clean up old failures if requested
        if ($this->option('cleanup')) {
            $this->info('Cleaning up old resolved failures...');
            $this->monitoringService->cleanupOldFailures();
            $this->info('Cleanup completed.');
        }

        // Get unresolved failures
        $failures = $this->monitoringService->getUnresolvedFailures();
        
        if ($this->option('type')) {
            $failures = $failures->where('type', $this->option('type'));
        }

        if ($failures->isEmpty()) {
            $this->info('No failed emails to retry.');
            return self::SUCCESS;
        }

        $this->info("Found {$failures->count()} failed emails to process.");

        $retried = 0;
        $skipped = 0;
        $successful = 0;
        $failed = 0;

        foreach ($failures as $failure) {
            $retryCount = $failure['retry_count'] ?? 0;
            
            // Skip if max retries reached (unless forced)
            if (!$this->option('force') && $retryCount >= 3) {
                $skipped++;
                continue;
            }

            // Check if enough time has passed for retry (unless forced)
            if (!$this->option('force')) {
                $lastRetry = isset($failure['last_retry_at']) 
                    ? \Carbon\Carbon::parse($failure['last_retry_at'])
                    : \Carbon\Carbon::parse($failure['timestamp']);

                $delayMinutes = pow(2, $retryCount) * 5; // 5, 10, 20 minutes
                
                if (now()->diffInMinutes($lastRetry) < $delayMinutes) {
                    $skipped++;
                    continue;
                }
            }

            $this->line("Retrying {$failure['type']} email for request #{$failure['access_request_id']}...");
            
            $result = $this->retryService->retryFailedEmail($failure['id']);
            $retried++;

            if ($result['success']) {
                $successful++;
                $this->info("  ✓ Success");
            } else {
                $failed++;
                $this->error("  ✗ Failed: {$result['message']}");
            }
        }

        // Display summary
        $this->newLine();
        $this->info('Email retry process completed:');
        $this->table(
            ['Status', 'Count'],
            [
                ['Total failures found', $failures->count()],
                ['Retried', $retried],
                ['Successful', $successful],
                ['Failed', $failed],
                ['Skipped', $skipped],
            ]
        );

        // Show retry statistics
        $stats = $this->retryService->getRetryStatistics();
        $this->newLine();
        $this->info('Overall retry statistics:');
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total retries performed', $stats['total_retries']],
                ['Successful retries', $stats['successful_retries']],
                ['Failed retries', $stats['failed_retries']],
                ['Retry success rate', number_format($stats['retry_success_rate'], 1) . '%'],
            ]
        );

        return self::SUCCESS;
    }
}