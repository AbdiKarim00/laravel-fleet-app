<?php

namespace App\Jobs;

use App\Contracts\Export\ExportEngineInterface;
use App\Contracts\Export\ProgressTrackerInterface;
use App\DataTransferObjects\Export\ExportRequest;
use App\DataTransferObjects\Export\ExportResult;
use App\Exceptions\Export\ExportException;
use App\Models\Export;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $maxExceptions = 3;
    public int $timeout = 3600; // 1 hour timeout
    public int $backoff = 60; // Start with 60 seconds backoff

    protected ExportRequest $exportRequest;

    public function __construct(ExportRequest $exportRequest)
    {
        $this->exportRequest = $exportRequest;
        
        // Set queue based on priority and complexity
        $this->onQueue($this->determineQueue());
        
        // Set delay based on system load (could be enhanced with actual load checking)
        $this->delay($this->calculateDelay());
    }

    /**
     * Execute the job
     */
    public function handle(
        ExportEngineInterface $exportEngine,
        ProgressTrackerInterface $progressTracker
    ): void {
        $exportId = $this->exportRequest->id;
        
        try {
            // Update export status to processing
            $this->updateExportStatus('processing');
            
            // Start progress tracking
            $progressTracker->start($exportId, [
                'user_id' => $this->exportRequest->userId,
                'report_type' => $this->exportRequest->reportType,
                'format' => $this->exportRequest->format,
                'complexity_score' => $this->exportRequest->getComplexityScore(),
                'started_at' => now()->toISOString(),
            ]);

            Log::info('Starting export job', [
                'export_id' => $exportId,
                'user_id' => $this->exportRequest->userId,
                'report_type' => $this->exportRequest->reportType,
                'format' => $this->exportRequest->format,
                'attempt' => $this->attempts(),
            ]);

            // Process the export
            $result = $exportEngine->export($this->exportRequest);

            if ($result->success) {
                // Update export record with success
                $this->updateExportRecord($result);
                
                // Complete progress tracking
                $progressTracker->complete($exportId, $result);
                
                Log::info('Export job completed successfully', [
                    'export_id' => $exportId,
                    'file_size' => $result->fileSize,
                    'record_count' => $result->recordCount,
                    'processing_duration' => $result->getProcessingDuration(),
                ]);
            } else {
                throw new \Exception($result->error ?? 'Export failed without specific error');
            }

        } catch (Throwable $exception) {
            $this->handleJobFailure($exception, $progressTracker);
            throw $exception; // Re-throw to trigger Laravel's retry mechanism
        }
    }

    /**
     * Handle job failure
     */
    public function failed(Throwable $exception): void
    {
        $exportId = $this->exportRequest->id;
        
        Log::error('Export job failed permanently', [
            'export_id' => $exportId,
            'user_id' => $this->exportRequest->userId,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);

        // Update export record with failure
        $this->updateExportStatus('failed', $exception->getMessage());

        // Mark progress as failed
        $progressTracker = app(ProgressTrackerInterface::class);
        $progressTracker->fail($exportId, $exception->getMessage(), [
            'attempts' => $this->attempts(),
            'failed_at' => now()->toISOString(),
        ]);
    }

    /**
     * Calculate the number of seconds to wait before retrying the job
     */
    public function backoff(): array
    {
        // Exponential backoff: 60s, 300s (5min), 900s (15min)
        return [60, 300, 900];
    }

    /**
     * Determine if the job should be retried based on the exception
     */
    public function retryUntil(): \DateTime
    {
        // Allow retries for up to 2 hours
        return now()->addHours(2);
    }

    /**
     * Determine which queue to use based on priority and complexity
     */
    protected function determineQueue(): string
    {
        $priority = $this->exportRequest->priority;
        $complexity = $this->exportRequest->getComplexityScore();

        // High priority or low complexity -> high priority queue
        if ($priority <= 3 || $complexity <= 3) {
            return 'exports-high';
        }

        // Medium priority and complexity -> default queue
        if ($priority <= 6 && $complexity <= 6) {
            return 'exports-default';
        }

        // Low priority or high complexity -> low priority queue
        return 'exports-low';
    }

    /**
     * Calculate delay before job execution
     */
    protected function calculateDelay(): int
    {
        // No delay for high priority
        if ($this->exportRequest->priority <= 3) {
            return 0;
        }

        // Small delay for medium priority
        if ($this->exportRequest->priority <= 6) {
            return 5; // 5 seconds
        }

        // Longer delay for low priority
        return 30; // 30 seconds
    }

    /**
     * Handle job failure during execution
     */
    protected function handleJobFailure(Throwable $exception, ProgressTrackerInterface $progressTracker): void
    {
        $exportId = $this->exportRequest->id;
        $isRetryable = $this->shouldRetry($exception);
        
        Log::warning('Export job failed', [
            'export_id' => $exportId,
            'error' => $exception->getMessage(),
            'attempt' => $this->attempts(),
            'is_retryable' => $isRetryable,
            'will_retry' => $isRetryable && $this->attempts() < $this->tries,
        ]);

        if ($isRetryable && $this->attempts() < $this->tries) {
            // Update status to indicate retry
            $this->updateExportStatus('pending', "Retrying after error: {$exception->getMessage()}");
            
            // Update progress with retry information
            $progressTracker->update($exportId, 0, "Retrying export (attempt {$this->attempts()})...", [
                'retry_attempt' => $this->attempts(),
                'error' => $exception->getMessage(),
            ]);
        } else {
            // Final failure
            $this->updateExportStatus('failed', $exception->getMessage());
            
            $progressTracker->fail($exportId, $exception->getMessage(), [
                'final_attempt' => $this->attempts(),
                'failed_at' => now()->toISOString(),
            ]);
        }
    }

    /**
     * Determine if job should be retried based on exception type
     */
    protected function shouldRetry(Throwable $exception): bool
    {
        // If it's an ExportException, check if it's retryable
        if ($exception instanceof ExportException) {
            return $exception->isRetryable();
        }

        // For other exceptions, retry common retryable errors
        $retryableMessages = [
            'connection',
            'timeout',
            'temporary',
            'unavailable',
            'overload',
            'memory',
            'disk space',
        ];

        $message = strtolower($exception->getMessage());
        
        foreach ($retryableMessages as $retryableMessage) {
            if (str_contains($message, $retryableMessage)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Update export record status
     */
    protected function updateExportStatus(string $status, ?string $errorMessage = null): void
    {
        $updateData = [
            'status' => $status,
            'retry_count' => $this->attempts() - 1,
        ];

        if ($status === 'processing') {
            $updateData['started_at'] = now();
        } elseif ($status === 'failed') {
            $updateData['error_message'] = $errorMessage;
        }

        Export::where('id', $this->exportRequest->id)->update($updateData);
    }

    /**
     * Update export record with successful result
     */
    protected function updateExportRecord(ExportResult $result): void
    {
        Export::where('id', $this->exportRequest->id)->update([
            'status' => 'completed',
            'file_path' => $result->filePath,
            'download_url' => $result->downloadUrl,
            'file_size' => $result->fileSize,
            'record_count' => $result->recordCount,
            'completed_at' => $result->completedAt,
            'error_message' => null,
        ]);
    }

    /**
     * Get unique job identifier for deduplication
     */
    public function uniqueId(): string
    {
        return $this->exportRequest->id;
    }

    /**
     * Get tags for job monitoring
     */
    public function tags(): array
    {
        return [
            'export',
            'user:' . $this->exportRequest->userId,
            'type:' . $this->exportRequest->reportType,
            'format:' . $this->exportRequest->format,
            'priority:' . $this->exportRequest->priority,
        ];
    }
}