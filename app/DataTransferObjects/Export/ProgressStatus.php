<?php

namespace App\DataTransferObjects\Export;

use Carbon\Carbon;

class ProgressStatus
{
    public readonly string $exportId;
    public readonly string $stage;
    public readonly int $percentage;
    public readonly string $message;
    public readonly ?Carbon $estimatedCompletion;
    public readonly array $statistics;
    public readonly Carbon $lastUpdated;

    public function __construct(
        string $exportId,
        string $stage,
        int $percentage,
        string $message,
        ?Carbon $estimatedCompletion = null,
        array $statistics = []
    ) {
        $this->exportId = $exportId;
        $this->stage = $stage;
        $this->percentage = max(0, min(100, $percentage)); // Ensure 0-100 range
        $this->message = $message;
        $this->estimatedCompletion = $estimatedCompletion;
        $this->statistics = $statistics;
        $this->lastUpdated = Carbon::now();
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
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
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'export_id' => $this->exportId,
            'stage' => $this->stage,
            'percentage' => $this->percentage,
            'message' => $this->message,
            'estimated_completion' => $this->estimatedCompletion?->toISOString(),
            'statistics' => $this->statistics,
            'last_updated' => $this->lastUpdated->toISOString(),
        ];
    }

    /**
     * Check if export is completed
     */
    public function isCompleted(): bool
    {
        return $this->percentage >= 100 || $this->stage === 'completed';
    }

    /**
     * Check if export has failed
     */
    public function hasFailed(): bool
    {
        return $this->stage === 'failed' || $this->stage === 'error';
    }

    /**
     * Check if export is in progress
     */
    public function isInProgress(): bool
    {
        return !$this->isCompleted() && !$this->hasFailed() && $this->stage !== 'cancelled';
    }

    /**
     * Get time remaining estimate
     */
    public function getTimeRemaining(): ?string
    {
        if (!$this->estimatedCompletion) {
            return null;
        }

        $now = Carbon::now();
        if ($this->estimatedCompletion->isPast()) {
            return 'Completing...';
        }

        return $this->estimatedCompletion->diffForHumans($now);
    }

    /**
     * Get stage display name
     */
    public function getStageDisplayName(): string
    {
        return match($this->stage) {
            'queued' => 'Queued',
            'preparing' => 'Preparing Data',
            'extracting' => 'Extracting Data',
            'processing' => 'Processing Data',
            'generating' => 'Generating File',
            'applying_branding' => 'Applying Branding',
            'finalizing' => 'Finalizing',
            'completed' => 'Completed',
            'failed' => 'Failed',
            'error' => 'Error',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->stage),
        };
    }

    /**
     * Get progress bar color based on stage and percentage
     */
    public function getProgressColor(): string
    {
        if ($this->hasFailed()) {
            return 'red';
        }

        if ($this->isCompleted()) {
            return 'green';
        }

        if ($this->percentage < 25) {
            return 'blue';
        }

        if ($this->percentage < 75) {
            return 'yellow';
        }

        return 'green';
    }
}