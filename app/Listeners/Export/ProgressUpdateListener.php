<?php

namespace App\Listeners\Export;

use App\Services\Export\RealTimeNotificationService;
use Illuminate\Support\Facades\Log;

class ProgressUpdateListener
{
    protected RealTimeNotificationService $notificationService;

    public function __construct(RealTimeNotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle export progress update events
     */
    public function handle(string $event, array $data): void
    {
        if ($event !== 'export.progress.updated') {
            return;
        }

        $exportId = $data['export_id'] ?? null;
        $progress = $data['progress'] ?? null;

        if (!$exportId || !$progress) {
            Log::warning('Invalid progress update event data', $data);
            return;
        }

        try {
            // Determine notification type based on progress stage
            $stage = $progress['stage'] ?? 'unknown';
            
            switch ($stage) {
                case 'completed':
                    $this->notificationService->sendCompletionNotification(
                        $exportId,
                        $progress['result'] ?? []
                    );
                    break;
                    
                case 'failed':
                    $this->notificationService->sendFailureNotification(
                        $exportId,
                        $progress['error'] ?? 'Unknown error'
                    );
                    break;
                    
                case 'cancelled':
                    $this->notificationService->sendCancellationNotification($exportId);
                    break;
                    
                default:
                    $this->notificationService->sendProgressUpdate($exportId, $progress);
                    break;
            }

        } catch (\Exception $e) {
            Log::error('Failed to handle progress update event', [
                'export_id' => $exportId,
                'error' => $e->getMessage(),
                'progress' => $progress,
            ]);
        }
    }
}