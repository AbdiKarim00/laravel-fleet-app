<?php

namespace App\Services\Export;

use App\DataTransferObjects\Export\ExportRequest;
use App\Jobs\ExportJob;
use App\Models\Export;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

class ExportJobDispatcher
{
    /**
     * Dispatch an export job
     */
    public function dispatch(ExportRequest $request): string
    {
        // Create export record
        $export = $this->createExportRecord($request);
        
        // Dispatch the job
        $job = new ExportJob($request);
        
        // Add job metadata for monitoring
        $job->onConnection($this->getOptimalConnection())
            ->onQueue($this->determineQueue($request));
        
        Queue::push($job);
        
        Log::info('Export job dispatched', [
            'export_id' => $request->id,
            'user_id' => $request->userId,
            'queue' => $job->queue,
            'connection' => $job->connection,
        ]);
        
        return $request->id;
    }

    /**
     * Dispatch multiple export jobs as a batch
     */
    public function dispatchBatch(array $requests): array
    {
        $exportIds = [];
        
        foreach ($requests as $request) {
            $exportIds[] = $this->dispatch($request);
        }
        
        return $exportIds;
    }

    /**
     * Check if an export job is already queued or processing
     */
    public function isDuplicate(ExportRequest $request): bool
    {
        $cacheKey = $request->getCacheKey();
        
        // Check for existing export with same parameters in last 5 minutes
        $existingExport = Export::where('user_id', $request->userId)
            ->where('report_type', $request->reportType)
            ->where('format', $request->format)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->whereIn('status', ['pending', 'processing'])
            ->first();
            
        return $existingExport !== null;
    }

    /**
     * Cancel a queued export job
     */
    public function cancel(string $exportId): bool
    {
        try {
            // Update export record
            Export::where('id', $exportId)->update([
                'status' => 'cancelled',
                'error_message' => 'Cancelled by user',
            ]);
            
            // Note: Laravel doesn't provide built-in job cancellation
            // This would require a custom queue implementation or job checking
            
            Log::info('Export job cancelled', ['export_id' => $exportId]);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to cancel export job', [
                'export_id' => $exportId,
                'error' => $e->getMessage(),
            ]);
            
            return false;
        }
    }

    /**
     * Get queue statistics
     */
    public function getQueueStatistics(): array
    {
        // This would need to be implemented based on your queue driver
        // For Redis, you could use Redis commands to get queue sizes
        
        return [
            'exports-high' => $this->getQueueSize('exports-high'),
            'exports-default' => $this->getQueueSize('exports-default'),
            'exports-low' => $this->getQueueSize('exports-low'),
            'total_pending' => Export::where('status', 'pending')->count(),
            'total_processing' => Export::where('status', 'processing')->count(),
        ];
    }

    /**
     * Create export record in database
     */
    protected function createExportRecord(ExportRequest $request): Export
    {
        return Export::create([
            'id' => $request->id,
            'user_id' => $request->userId,
            'report_type' => $request->reportType,
            'format' => $request->format,
            'status' => 'pending',
            'options' => $request->options,
            'template_id' => $request->templateId,
            'priority' => $request->priority,
            'requested_at' => $request->requestedAt,
        ]);
    }

    /**
     * Determine optimal queue connection
     */
    protected function getOptimalConnection(): string
    {
        // Could implement load balancing logic here
        // For now, use default connection
        return config('queue.default');
    }

    /**
     * Determine queue based on request characteristics
     */
    protected function determineQueue(ExportRequest $request): string
    {
        $priority = $request->priority;
        $complexity = $request->getComplexityScore();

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
     * Get queue size (implementation depends on queue driver)
     */
    protected function getQueueSize(string $queueName): int
    {
        // This is a placeholder - actual implementation depends on queue driver
        // For Redis: Redis::llen("queues:{$queueName}")
        // For database: count records in jobs table
        
        try {
            if (config('queue.default') === 'redis') {
                return \Illuminate\Support\Facades\Redis::llen("queues:{$queueName}");
            }
            
            // Fallback for other drivers
            return 0;
        } catch (\Exception $e) {
            Log::warning('Could not get queue size', [
                'queue' => $queueName,
                'error' => $e->getMessage(),
            ]);
            
            return 0;
        }
    }

    /**
     * Get job priority configuration
     */
    public function getPriorityConfiguration(): array
    {
        return [
            'high' => [
                'queue' => 'exports-high',
                'priority_range' => [1, 3],
                'max_complexity' => 3,
                'timeout' => 1800, // 30 minutes
                'delay' => 0,
            ],
            'default' => [
                'queue' => 'exports-default',
                'priority_range' => [4, 6],
                'max_complexity' => 6,
                'timeout' => 3600, // 1 hour
                'delay' => 5,
            ],
            'low' => [
                'queue' => 'exports-low',
                'priority_range' => [7, 10],
                'max_complexity' => 10,
                'timeout' => 7200, // 2 hours
                'delay' => 30,
            ],
        ];
    }
}