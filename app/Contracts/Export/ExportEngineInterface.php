<?php

namespace App\Contracts\Export;

use App\DataTransferObjects\Export\ExportRequest;
use App\DataTransferObjects\Export\ExportResult;
use App\DataTransferObjects\Export\ProgressStatus;

interface ExportEngineInterface
{
    /**
     * Process an export request and return the result
     */
    public function export(ExportRequest $request): ExportResult;

    /**
     * Get the current progress status of an export
     */
    public function getProgress(string $exportId): ProgressStatus;

    /**
     * Cancel a running export
     */
    public function cancel(string $exportId): bool;

    /**
     * Check if the engine supports a specific format
     */
    public function supportsFormat(string $format): bool;

    /**
     * Get engine metadata and capabilities
     */
    public function getMetadata(): array;
}