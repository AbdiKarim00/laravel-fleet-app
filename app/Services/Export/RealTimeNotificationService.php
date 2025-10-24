<?php

namespace App\Services\Export;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;
use Illuminate\Http\Response;

class RealTimeNotificationService
{
    protected array $activeConnections = [];
    
    /**
     * Handle Server-Sent Events connection for export progress
     */
    public function handleSSEConnection(string $exportId, string $userId): Response
    {
        return response()->stream(
            function () use ($exportId, $userId) {
                // Set SSE headers
                echo "data: " . json_encode([
                    'type' => 'connection_established',
                    'export_id' => $exportId,
                    'timestamp' => now()->toISOString(),
                ]) . "\n\n";
                
                if (ob_get_level()) {
                    ob_flush();
                }
                flush();

                // Register connection
                $connectionId = $this->registerConnection($exportId, $userId);
                
                // Keep connection alive and listen for updates
                $this->maintainSSEConnection($exportId, $connectionId);
            },
            200,
            [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache',
                'Connection' => 'keep-alive',
                'X-Accel-Buffering' => 'no', // Disable nginx buffering
            ]
        );
    }

    /**
     * Send progress update via Server-Sent Events
     */
    public function sendProgressUpdate(string $exportId, array $progressData): void
    {
        $connections = $this->getConnectionsForExport($exportId);
        
        foreach ($connections as $connectionId => $connection) {
            try {
                $this->sendSSEMessage($connectionId, [
                    'type' => 'progress_update',
                    'export_id' => $exportId,
                    'progress' => $progressData,
                    'timestamp' => now()->toISOString(),
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to send SSE progress update', [
                    'export_id' => $exportId,
                    'connection_id' => $connectionId,
                    'error' => $e->getMessage(),
                ]);
                
                // Remove failed connection
                $this->removeConnection($connectionId);
            }
        }
    }

    /**
     * Send completion notification
     */
    public function sendCompletionNotification(string $exportId, array $result): void
    {
        $this->sendNotification($exportId, [
            'type' => 'export_completed',
            'export_id' => $exportId,
            'result' => $result,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Send failure notification
     */
    public function sendFailureNotification(string $exportId, string $error): void
    {
        $this->sendNotification($exportId, [
            'type' => 'export_failed',
            'export_id' => $exportId,
            'error' => $error,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Send cancellation notification
     */
    public function sendCancellationNotification(string $exportId): void
    {
        $this->sendNotification($exportId, [
            'type' => 'export_cancelled',
            'export_id' => $exportId,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get active connections count
     */
    public function getActiveConnectionsCount(): int
    {
        return count($this->activeConnections);
    }

    /**
     * Get connections for specific export
     */
    public function getConnectionsForExport(string $exportId): array
    {
        return array_filter($this->activeConnections, function ($connection) use ($exportId) {
            return $connection['export_id'] === $exportId;
        });
    }

    /**
     * Clean up inactive connections
     */
    public function cleanupInactiveConnections(): int
    {
        $cleanedCount = 0;
        $cutoffTime = now()->subMinutes(5);
        
        foreach ($this->activeConnections as $connectionId => $connection) {
            if ($connection['last_ping']->lt($cutoffTime)) {
                $this->removeConnection($connectionId);
                $cleanedCount++;
            }
        }
        
        Log::info('Cleaned up inactive SSE connections', [
            'cleaned_count' => $cleanedCount,
        ]);
        
        return $cleanedCount;
    }

    /**
     * Register a new SSE connection
     */
    protected function registerConnection(string $exportId, string $userId): string
    {
        $connectionId = uniqid('sse_', true);
        
        $this->activeConnections[$connectionId] = [
            'export_id' => $exportId,
            'user_id' => $userId,
            'connected_at' => now(),
            'last_ping' => now(),
        ];
        
        Log::info('SSE connection registered', [
            'connection_id' => $connectionId,
            'export_id' => $exportId,
            'user_id' => $userId,
        ]);
        
        return $connectionId;
    }

    /**
     * Maintain SSE connection with periodic pings
     */
    protected function maintainSSEConnection(string $exportId, string $connectionId): void
    {
        $maxDuration = 300; // 5 minutes max connection time
        $startTime = time();
        
        while (connection_status() === CONNECTION_NORMAL && 
               (time() - $startTime) < $maxDuration) {
            
            // Send periodic ping to keep connection alive
            $this->sendSSEMessage($connectionId, [
                'type' => 'ping',
                'timestamp' => now()->toISOString(),
            ]);
            
            // Update last ping time
            if (isset($this->activeConnections[$connectionId])) {
                $this->activeConnections[$connectionId]['last_ping'] = now();
            }
            
            // Sleep for 30 seconds before next ping
            sleep(30);
        }
        
        // Clean up connection when done
        $this->removeConnection($connectionId);
    }

    /**
     * Send SSE message to specific connection
     */
    protected function sendSSEMessage(string $connectionId, array $data): void
    {
        if (!isset($this->activeConnections[$connectionId])) {
            return;
        }
        
        $message = "data: " . json_encode($data) . "\n\n";
        echo $message;
        
        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }

    /**
     * Send notification to all connections for an export
     */
    protected function sendNotification(string $exportId, array $data): void
    {
        $connections = $this->getConnectionsForExport($exportId);
        
        foreach ($connections as $connectionId => $connection) {
            try {
                $this->sendSSEMessage($connectionId, $data);
            } catch (\Exception $e) {
                Log::warning('Failed to send SSE notification', [
                    'export_id' => $exportId,
                    'connection_id' => $connectionId,
                    'error' => $e->getMessage(),
                ]);
                
                $this->removeConnection($connectionId);
            }
        }
        
        // Also fire Laravel event for other listeners
        Event::dispatch('export.notification.sent', [
            'export_id' => $exportId,
            'data' => $data,
        ]);
    }

    /**
     * Remove connection
     */
    protected function removeConnection(string $connectionId): void
    {
        if (isset($this->activeConnections[$connectionId])) {
            Log::debug('SSE connection removed', [
                'connection_id' => $connectionId,
                'export_id' => $this->activeConnections[$connectionId]['export_id'],
            ]);
            
            unset($this->activeConnections[$connectionId]);
        }
    }
}