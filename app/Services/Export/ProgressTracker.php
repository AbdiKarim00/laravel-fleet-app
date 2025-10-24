<?php

namespace App\Services\Export;

use App\Contracts\Export\ProgressTrackerInterface;
use App\DataTransferObjects\Export\ProgressStatus;
use App\DataTransferObjects\Export\ExportResult;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;
use Carbon\Carbon;

class ProgressTracker implements ProgressTrackerInterface
{
    protected string $keyPrefix = 'export_progress:';
    protected int $ttl = 86400; // 24 hours
    protected array $subscribers = [];

    /**
     * Start tracking progress for an export
     */
    public function start(string $exportId, array $metadata): void
    {
        $progressData = [
            'export_id' => $exportId,
            'stage' => 'queued',
            'percentage' => 0,
            'message' => 'Export queued for processing',
            'estimated_completion' => null,
            'statistics' => [],
            'metadata' => $metadata,
            'started_at' => now()->toISOString(),
            'last_updated' => now()->toISOString(),
        ];

        $this->storeProgress($exportId, $progressData);
        $this->broadcastUpdate($exportId, $progressData);

        Log::info('Progress tracking started', [
            'export_id' => $exportId,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Update progress for an export
     */
    public function update(string $exportId, int $percentage, string $message, array $statistics = []): void
    {
        $existingData = $this->getProgressData($exportId);
        
        if (!$existingData) {
            Log::warning('Attempted to update progress for non-existent export', [
                'export_id' => $exportId,
            ]);
            return;
        }

        // Calculate estimated completion time
        $estimatedCompletion = $this->calculateEstimatedCompletion(
            $existingData,
            $percentage
        );

        // Determine current stage based on percentage and message
        $stage = $this->determineStage($percentage, $message);

        $progressData = array_merge($existingData, [
            'stage' => $stage,
            'percentage' => max(0, min(100, $percentage)),
            'message' => $message,
            'estimated_completion' => $estimatedCompletion?->toISOString(),
            'statistics' => array_merge($existingData['statistics'] ?? [], $statistics),
            'last_updated' => now()->toISOString(),
        ]);

        $this->storeProgress($exportId, $progressData);
        $this->broadcastUpdate($exportId, $progressData);

        Log::debug('Progress updated', [
            'export_id' => $exportId,
            'stage' => $stage,
            'percentage' => $percentage,
            'message' => $message,
        ]);
    }

    /**
     * Mark export as completed
     */
    public function complete(string $exportId, ExportResult $result): void
    {
        $existingData = $this->getProgressData($exportId);
        
        $progressData = array_merge($existingData ?? [], [
            'stage' => 'completed',
            'percentage' => 100,
            'message' => 'Export completed successfully',
            'estimated_completion' => null,
            'statistics' => array_merge($existingData['statistics'] ?? [], [
                'file_size' => $result->fileSize,
                'record_count' => $result->recordCount,
                'processing_duration_ms' => $result->getProcessingDuration(),
            ]),
            'completed_at' => $result->completedAt->toISOString(),
            'last_updated' => now()->toISOString(),
            'result' => $result->toArray(),
        ]);

        $this->storeProgress($exportId, $progressData);
        $this->broadcastUpdate($exportId, $progressData);

        Log::info('Export completed', [
            'export_id' => $exportId,
            'file_size' => $result->fileSize,
            'record_count' => $result->recordCount,
        ]);
    }

    /**
     * Mark export as failed
     */
    public function fail(string $exportId, string $error, array $context = []): void
    {
        $existingData = $this->getProgressData($exportId);
        
        $progressData = array_merge($existingData ?? [], [
            'stage' => 'failed',
            'percentage' => $existingData['percentage'] ?? 0,
            'message' => "Export failed: {$error}",
            'estimated_completion' => null,
            'statistics' => array_merge($existingData['statistics'] ?? [], $context),
            'error' => $error,
            'failed_at' => now()->toISOString(),
            'last_updated' => now()->toISOString(),
        ]);

        $this->storeProgress($exportId, $progressData);
        $this->broadcastUpdate($exportId, $progressData);

        Log::error('Export failed', [
            'export_id' => $exportId,
            'error' => $error,
            'context' => $context,
        ]);
    }

    /**
     * Get current progress status
     */
    public function getStatus(string $exportId): ?ProgressStatus
    {
        $data = $this->getProgressData($exportId);
        
        if (!$data) {
            return null;
        }

        return new ProgressStatus(
            exportId: $data['export_id'],
            stage: $data['stage'],
            percentage: $data['percentage'],
            message: $data['message'],
            estimatedCompletion: isset($data['estimated_completion']) 
                ? Carbon::parse($data['estimated_completion']) 
                : null,
            statistics: $data['statistics'] ?? []
        );
    }

    /**
     * Cancel progress tracking
     */
    public function cancel(string $exportId): void
    {
        $existingData = $this->getProgressData($exportId);
        
        if (!$existingData) {
            return;
        }

        $progressData = array_merge($existingData, [
            'stage' => 'cancelled',
            'message' => 'Export cancelled by user',
            'estimated_completion' => null,
            'cancelled_at' => now()->toISOString(),
            'last_updated' => now()->toISOString(),
        ]);

        $this->storeProgress($exportId, $progressData);
        $this->broadcastUpdate($exportId, $progressData);

        Log::info('Export cancelled', ['export_id' => $exportId]);
    }

    /**
     * Clean up old progress records
     */
    public function cleanup(int $olderThanHours = 24): int
    {
        $cutoffTime = now()->subHours($olderThanHours);
        $pattern = $this->keyPrefix . '*';
        $deletedCount = 0;

        try {
            $keys = Redis::keys($pattern);
            
            foreach ($keys as $key) {
                $data = Redis::get($key);
                if ($data) {
                    $progressData = json_decode($data, true);
                    $lastUpdated = Carbon::parse($progressData['last_updated'] ?? now());
                    
                    if ($lastUpdated->lt($cutoffTime)) {
                        Redis::del($key);
                        $deletedCount++;
                    }
                }
            }

            Log::info('Progress tracking cleanup completed', [
                'deleted_count' => $deletedCount,
                'cutoff_time' => $cutoffTime->toISOString(),
            ]);

        } catch (\Exception $e) {
            Log::error('Progress tracking cleanup failed', [
                'error' => $e->getMessage(),
            ]);
        }

        return $deletedCount;
    }

    /**
     * Subscribe to progress updates
     */
    public function subscribe(string $exportId, callable $callback): void
    {
        if (!isset($this->subscribers[$exportId])) {
            $this->subscribers[$exportId] = [];
        }
        
        $this->subscribers[$exportId][] = $callback;
    }

    /**
     * Unsubscribe from progress updates
     */
    public function unsubscribe(string $exportId): void
    {
        unset($this->subscribers[$exportId]);
    }

    /**
     * Store progress data in Redis
     */
    protected function storeProgress(string $exportId, array $data): void
    {
        $key = $this->keyPrefix . $exportId;
        
        try {
            Redis::setex($key, $this->ttl, json_encode($data));
        } catch (\Exception $e) {
            Log::error('Failed to store progress data', [
                'export_id' => $exportId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get progress data from Redis
     */
    protected function getProgressData(string $exportId): ?array
    {
        $key = $this->keyPrefix . $exportId;
        
        try {
            $data = Redis::get($key);
            return $data ? json_decode($data, true) : null;
        } catch (\Exception $e) {
            Log::error('Failed to retrieve progress data', [
                'export_id' => $exportId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Broadcast progress update to subscribers and events
     */
    protected function broadcastUpdate(string $exportId, array $data): void
    {
        // Call registered callbacks
        if (isset($this->subscribers[$exportId])) {
            foreach ($this->subscribers[$exportId] as $callback) {
                try {
                    $callback($data);
                } catch (\Exception $e) {
                    Log::warning('Progress subscriber callback failed', [
                        'export_id' => $exportId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        // Fire Laravel event for WebSocket/SSE broadcasting
        Event::dispatch('export.progress.updated', [
            'export_id' => $exportId,
            'progress' => $data,
        ]);
    }

    /**
     * Calculate estimated completion time
     */
    protected function calculateEstimatedCompletion(array $existingData, int $currentPercentage): ?Carbon
    {
        if ($currentPercentage <= 0 || $currentPercentage >= 100) {
            return null;
        }

        $startedAt = isset($existingData['started_at']) 
            ? Carbon::parse($existingData['started_at'])
            : now();
            
        $elapsedSeconds = now()->diffInSeconds($startedAt);
        
        if ($elapsedSeconds < 10) {
            // Not enough data for accurate estimation
            return null;
        }

        // Calculate rate of progress
        $progressRate = $currentPercentage / $elapsedSeconds; // percentage per second
        
        if ($progressRate <= 0) {
            return null;
        }

        $remainingPercentage = 100 - $currentPercentage;
        $estimatedRemainingSeconds = $remainingPercentage / $progressRate;
        
        // Add some buffer time (20%) for safety
        $estimatedRemainingSeconds *= 1.2;
        
        return now()->addSeconds((int) $estimatedRemainingSeconds);
    }

    /**
     * Determine stage based on percentage and message
     */
    protected function determineStage(int $percentage, string $message): string
    {
        $message = strtolower($message);
        
        // Check for specific stage keywords in message
        if (str_contains($message, 'preparing') || str_contains($message, 'initializing')) {
            return 'preparing';
        }
        
        if (str_contains($message, 'extracting') || str_contains($message, 'querying')) {
            return 'extracting';
        }
        
        if (str_contains($message, 'processing') || str_contains($message, 'transforming')) {
            return 'processing';
        }
        
        if (str_contains($message, 'generating') || str_contains($message, 'creating')) {
            return 'generating';
        }
        
        if (str_contains($message, 'branding') || str_contains($message, 'styling')) {
            return 'applying_branding';
        }
        
        if (str_contains($message, 'finalizing') || str_contains($message, 'completing')) {
            return 'finalizing';
        }

        // Fallback to percentage-based stages
        if ($percentage < 10) {
            return 'preparing';
        } elseif ($percentage < 30) {
            return 'extracting';
        } elseif ($percentage < 70) {
            return 'processing';
        } elseif ($percentage < 90) {
            return 'generating';
        } else {
            return 'finalizing';
        }
    }
}