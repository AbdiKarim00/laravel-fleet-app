<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class EmailFailureMonitoringService
{
    const CACHE_KEY_EMAIL_FAILURES = 'email_failures';
    const CACHE_TTL = 3600; // 1 hour

    /**
     * Record an email failure
     * Note: Access request functionality has been removed
     */
    public function recordEmailFailure(string $type, string $recipientEmail, string $recipientName, string $error): void
    {
        $failure = [
            'id' => uniqid(),
            'type' => $type,
            'recipient_email' => $recipientEmail,
            'recipient_name' => $recipientName,
            'error' => $error,
            'timestamp' => now()->toISOString(),
            'retry_count' => 0,
            'resolved' => false,
        ];

        $failures = $this->getEmailFailures();
        $failures->push($failure);

        Cache::put(self::CACHE_KEY_EMAIL_FAILURES, $failures->toArray(), self::CACHE_TTL);

        Log::error('Email delivery failure recorded', $failure);
    }

    /**
     * Get all email failures
     */
    public function getEmailFailures(): Collection
    {
        $failures = Cache::get(self::CACHE_KEY_EMAIL_FAILURES, []);
        return collect($failures);
    }

    /**
     * Get unresolved email failures
     */
    public function getUnresolvedFailures(): Collection
    {
        return $this->getEmailFailures()->where('resolved', false);
    }

    /**
     * Get recent email failures (last 24 hours)
     */
    public function getRecentFailures(): Collection
    {
        $cutoff = now()->subDay();
        
        return $this->getEmailFailures()
            ->filter(function ($failure) use ($cutoff) {
                return $cutoff->lt($failure['timestamp']);
            });
    }

    /**
     * Mark an email failure as resolved
     */
    public function markFailureAsResolved(string $failureId): bool
    {
        $failures = $this->getEmailFailures();
        
        $updated = $failures->map(function ($failure) use ($failureId) {
            if ($failure['id'] === $failureId) {
                $failure['resolved'] = true;
                $failure['resolved_at'] = now()->toISOString();
            }
            return $failure;
        });

        Cache::put(self::CACHE_KEY_EMAIL_FAILURES, $updated->toArray(), self::CACHE_TTL);

        return true;
    }

    /**
     * Increment retry count for a failure
     */
    public function incrementRetryCount(string $failureId): void
    {
        $failures = $this->getEmailFailures();
        
        $updated = $failures->map(function ($failure) use ($failureId) {
            if ($failure['id'] === $failureId) {
                $failure['retry_count'] = ($failure['retry_count'] ?? 0) + 1;
                $failure['last_retry_at'] = now()->toISOString();
            }
            return $failure;
        });

        Cache::put(self::CACHE_KEY_EMAIL_FAILURES, $updated->toArray(), self::CACHE_TTL);
    }

    /**
     * Get failure statistics
     */
    public function getFailureStatistics(): array
    {
        $failures = $this->getEmailFailures();
        $recent = $this->getRecentFailures();
        $unresolved = $this->getUnresolvedFailures();

        return [
            'total_failures' => $failures->count(),
            'recent_failures' => $recent->count(),
            'unresolved_failures' => $unresolved->count(),
            'failure_rate_24h' => $this->calculateFailureRate($recent),
            'most_common_errors' => $this->getMostCommonErrors($failures),
            'failures_by_type' => $failures->groupBy('type')->map->count(),
        ];
    }

    /**
     * Calculate failure rate for given failures
     */
    protected function calculateFailureRate(Collection $failures): float
    {
        if ($failures->isEmpty()) {
            return 0.0;
        }

        // Estimate based on typical email volume
        $estimatedEmailVolume = 50; // Adjust based on your system
        return ($failures->count() / $estimatedEmailVolume) * 100;
    }

    /**
     * Get most common error messages
     */
    protected function getMostCommonErrors(Collection $failures): array
    {
        return $failures
            ->groupBy('error')
            ->map->count()
            ->sortDesc()
            ->take(5)
            ->toArray();
    }

    /**
     * Clean up old resolved failures
     */
    public function cleanupOldFailures(): void
    {
        $cutoff = now()->subDays(7);
        
        $failures = $this->getEmailFailures()
            ->filter(function ($failure) use ($cutoff) {
                // Keep unresolved failures and recent resolved ones
                if (!$failure['resolved']) {
                    return true;
                }
                
                $resolvedAt = isset($failure['resolved_at']) 
                    ? \Carbon\Carbon::parse($failure['resolved_at'])
                    : \Carbon\Carbon::parse($failure['timestamp']);
                    
                return $cutoff->lt($resolvedAt);
            });

        Cache::put(self::CACHE_KEY_EMAIL_FAILURES, $failures->values()->toArray(), self::CACHE_TTL);
    }
}