<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use App\Jobs\RetryFailedEmailJob;
use Exception;

class EmailRetryService
{
    protected EmailFailureMonitoringService $monitoringService;
    protected UserProvisioningService $userProvisioningService;

    public function __construct(
        EmailFailureMonitoringService $monitoringService,
        UserProvisioningService $userProvisioningService
    ) {
        $this->monitoringService = $monitoringService;
        $this->userProvisioningService = $userProvisioningService;
    }

    /**
     * Retry a failed email by failure ID
     * Note: Access request functionality has been removed
     */
    public function retryFailedEmail(string $failureId): array
    {
        return ['success' => false, 'message' => 'Access request functionality has been removed'];
    }

    /**
     * Retry email based on type
     * Note: Access request functionality has been removed
     */
    protected function retryEmailByType(string $type): array
    {
        return ['success' => false, 'message' => 'Access request functionality has been removed'];
    }

    /**
     * Queue retry for failed email
     */
    public function queueEmailRetry(string $failureId, int $delayMinutes = 5): void
    {
        Queue::later(
            now()->addMinutes($delayMinutes),
            new RetryFailedEmailJob($failureId)
        );

        Log::info('Email retry queued', [
            'failure_id' => $failureId,
            'delay_minutes' => $delayMinutes
        ]);
    }

    /**
     * Retry all failed emails for a specific access request
     * Note: Access request functionality has been removed
     */
    public function retryAllFailedEmailsForRequest(): array
    {
        return ['success' => false, 'message' => 'Access request functionality has been removed'];
    }

    /**
     * Auto-retry failed emails with exponential backoff
     */
    public function autoRetryFailedEmails(): void
    {
        $failures = $this->monitoringService->getUnresolvedFailures();

        foreach ($failures as $failure) {
            $retryCount = $failure['retry_count'] ?? 0;
            
            // Skip if max retries reached
            if ($retryCount >= 3) {
                continue;
            }

            // Calculate delay based on retry count (exponential backoff)
            $delayMinutes = pow(2, $retryCount) * 5; // 5, 10, 20 minutes
            
            // Check if enough time has passed since last retry
            $lastRetry = isset($failure['last_retry_at']) 
                ? \Carbon\Carbon::parse($failure['last_retry_at'])
                : \Carbon\Carbon::parse($failure['timestamp']);

            if (now()->diffInMinutes($lastRetry) >= $delayMinutes) {
                $this->queueEmailRetry($failure['id']);
            }
        }
    }

    /**
     * Get retry statistics
     */
    public function getRetryStatistics(): array
    {
        $failures = $this->monitoringService->getEmailFailures();
        
        $totalRetries = $failures->sum('retry_count');
        $successfulRetries = $failures->where('resolved', true)->where('retry_count', '>', 0)->count();
        $failedRetries = $failures->where('resolved', false)->where('retry_count', '>', 0)->count();

        return [
            'total_retries' => $totalRetries,
            'successful_retries' => $successfulRetries,
            'failed_retries' => $failedRetries,
            'retry_success_rate' => $totalRetries > 0 ? ($successfulRetries / $totalRetries) * 100 : 0,
        ];
    }
}