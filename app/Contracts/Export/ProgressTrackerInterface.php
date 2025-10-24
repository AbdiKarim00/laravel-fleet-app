<?php

namespace App\Contracts\Export;

use App\DataTransferObjects\Export\ProgressStatus;
use App\DataTransferObjects\Export\ExportResult;

interface ProgressTrackerInterface
{
    /**
     * Start tracking progress for an export
     */
    public function start(string $exportId, array $metadata): void;

    /**
     * Update progress for an export
     */
    public function update(string $exportId, int $percentage, string $message, array $statistics = []): void;

    /**
     * Mark export as completed
     */
    public function complete(string $exportId, ExportResult $result): void;

    /**
     * Mark export as failed
     */
    public function fail(string $exportId, string $error, array $context = []): void;

    /**
     * Get current progress status
     */
    public function getStatus(string $exportId): ?ProgressStatus;

    /**
     * Cancel progress tracking
     */
    public function cancel(string $exportId): void;

    /**
     * Clean up old progress records
     */
    public function cleanup(int $olderThanHours = 24): int;

    /**
     * Subscribe to progress updates
     */
    public function subscribe(string $exportId, callable $callback): void;

    /**
     * Unsubscribe from progress updates
     */
    public function unsubscribe(string $exportId): void;
}