<?php

namespace App\DataTransferObjects\Export;

use Carbon\Carbon;

class ExportResult
{
    public readonly string $id;
    public readonly bool $success;
    public readonly ?string $filePath;
    public readonly ?string $downloadUrl;
    public readonly ?int $fileSize;
    public readonly ?int $recordCount;
    public readonly Carbon $completedAt;
    public readonly ?string $error;
    public readonly array $metadata;

    public function __construct(
        string $id,
        bool $success,
        ?string $filePath = null,
        ?string $downloadUrl = null,
        ?int $fileSize = null,
        ?int $recordCount = null,
        ?string $error = null,
        array $metadata = []
    ) {
        $this->id = $id;
        $this->success = $success;
        $this->filePath = $filePath;
        $this->downloadUrl = $downloadUrl;
        $this->fileSize = $fileSize;
        $this->recordCount = $recordCount;
        $this->completedAt = Carbon::now();
        $this->error = $error;
        $this->metadata = $metadata;
    }

    /**
     * Create successful result
     */
    public static function success(
        string $id,
        string $filePath,
        string $downloadUrl,
        int $fileSize,
        int $recordCount,
        array $metadata = []
    ): self {
        return new self(
            id: $id,
            success: true,
            filePath: $filePath,
            downloadUrl: $downloadUrl,
            fileSize: $fileSize,
            recordCount: $recordCount,
            metadata: $metadata
        );
    }

    /**
     * Create failed result
     */
    public static function failure(string $id, string $error, array $metadata = []): self
    {
        return new self(
            id: $id,
            success: false,
            error: $error,
            metadata: $metadata
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'success' => $this->success,
            'file_path' => $this->filePath,
            'download_url' => $this->downloadUrl,
            'file_size' => $this->fileSize,
            'record_count' => $this->recordCount,
            'completed_at' => $this->completedAt->toISOString(),
            'error' => $this->error,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Get human-readable file size
     */
    public function getFormattedFileSize(): ?string
    {
        if (!$this->fileSize) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->fileSize;
        $unitIndex = 0;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return round($size, 2) . ' ' . $units[$unitIndex];
    }

    /**
     * Get processing duration if available in metadata
     */
    public function getProcessingDuration(): ?int
    {
        return $this->metadata['processing_duration_ms'] ?? null;
    }

    /**
     * Get export statistics
     */
    public function getStatistics(): array
    {
        return [
            'success' => $this->success,
            'file_size' => $this->fileSize,
            'formatted_file_size' => $this->getFormattedFileSize(),
            'record_count' => $this->recordCount,
            'processing_duration_ms' => $this->getProcessingDuration(),
            'completed_at' => $this->completedAt->toISOString(),
        ];
    }
}