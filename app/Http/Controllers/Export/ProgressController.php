<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Services\Export\ProgressTracker;
use App\Services\Export\RealTimeNotificationService;
use App\Models\Export;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class ProgressController extends Controller
{
    protected ProgressTracker $progressTracker;
    protected RealTimeNotificationService $notificationService;

    public function __construct(
        ProgressTracker $progressTracker,
        RealTimeNotificationService $notificationService
    ) {
        $this->progressTracker = $progressTracker;
        $this->notificationService = $notificationService;
    }

    /**
     * Get current progress status for an export
     */
    public function getStatus(Request $request, string $exportId): JsonResponse
    {
        // Verify user has access to this export
        $export = Export::where('id', $exportId)
            ->where('user_id', Auth::id())
            ->first();

        if (!$export) {
            return response()->json([
                'error' => 'Export not found or access denied',
            ], 404);
        }

        $status = $this->progressTracker->getStatus($exportId);

        if (!$status) {
            return response()->json([
                'error' => 'Progress information not available',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'progress' => $status->toArray(),
        ]);
    }

    /**
     * Establish Server-Sent Events connection for real-time progress updates
     */
    public function streamProgress(Request $request, string $exportId): Response
    {
        // Verify user has access to this export
        $export = Export::where('id', $exportId)
            ->where('user_id', Auth::id())
            ->first();

        if (!$export) {
            return response()->json([
                'error' => 'Export not found or access denied',
            ], 404);
        }

        return $this->notificationService->handleSSEConnection(
            $exportId,
            (string) Auth::id()
        );
    }

    /**
     * Cancel an export
     */
    public function cancel(Request $request, string $exportId): JsonResponse
    {
        // Verify user has access to this export
        $export = Export::where('id', $exportId)
            ->where('user_id', Auth::id())
            ->whereIn('status', ['pending', 'processing'])
            ->first();

        if (!$export) {
            return response()->json([
                'error' => 'Export not found, access denied, or cannot be cancelled',
            ], 404);
        }

        // Cancel the progress tracking
        $this->progressTracker->cancel($exportId);

        // Update export record
        $export->update([
            'status' => 'cancelled',
            'error_message' => 'Cancelled by user',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Export cancelled successfully',
        ]);
    }

    /**
     * Get progress statistics for user's exports
     */
    public function getStatistics(Request $request): JsonResponse
    {
        $userId = Auth::id();
        
        $stats = [
            'active_exports' => Export::where('user_id', $userId)
                ->whereIn('status', ['pending', 'processing'])
                ->count(),
            'completed_today' => Export::where('user_id', $userId)
                ->where('status', 'completed')
                ->whereDate('completed_at', today())
                ->count(),
            'failed_today' => Export::where('user_id', $userId)
                ->where('status', 'failed')
                ->whereDate('updated_at', today())
                ->count(),
            'total_exports' => Export::where('user_id', $userId)->count(),
        ];

        return response()->json([
            'success' => true,
            'statistics' => $stats,
        ]);
    }

    /**
     * Get recent export history with progress information
     */
    public function getHistory(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $limit = min($request->get('limit', 10), 50); // Max 50 records
        
        $exports = Export::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($export) {
                $exportData = $export->toArray();
                
                // Add current progress if available
                if (in_array($export->status, ['pending', 'processing'])) {
                    $progress = $this->progressTracker->getStatus($export->id);
                    $exportData['progress'] = $progress?->toArray();
                }
                
                return $exportData;
            });

        return response()->json([
            'success' => true,
            'exports' => $exports,
        ]);
    }

    /**
     * Health check for progress tracking system
     */
    public function healthCheck(Request $request): JsonResponse
    {
        try {
            // Test Redis connection
            $testKey = 'health_check_' . uniqid();
            $this->progressTracker->start($testKey, ['test' => true]);
            $status = $this->progressTracker->getStatus($testKey);
            
            $isHealthy = $status !== null;
            
            // Clean up test data
            if ($isHealthy) {
                $this->progressTracker->cancel($testKey);
            }

            return response()->json([
                'success' => true,
                'healthy' => $isHealthy,
                'active_connections' => $this->notificationService->getActiveConnectionsCount(),
                'timestamp' => now()->toISOString(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'healthy' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ], 500);
        }
    }
}