<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AssignmentWorkflowState extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'workflow_stage',
        'stage_status',
        'stage_entered_at',
        'stage_completed_at',
        'processed_by',
        'stage_notes',
        'stage_data',
    ];

    protected function casts(): array
    {
        return [
            'stage_entered_at' => 'datetime',
            'stage_completed_at' => 'datetime',
            'stage_data' => 'array',
        ];
    }

    // Workflow stage constants
    public const STAGE_REQUEST_SUBMITTED = 'request_submitted';
    public const STAGE_REQUEST_REVIEWED = 'request_reviewed';
    public const STAGE_PLANNING_STAGE = 'planning_stage';
    public const STAGE_ALLOCATION_PENDING = 'allocation_pending';
    public const STAGE_ALLOCATION_COMPLETE = 'allocation_complete';
    public const STAGE_TRACKING_ACTIVE = 'tracking_active';
    public const STAGE_COMPLETION_PENDING = 'completion_pending';
    public const STAGE_VERIFICATION_REQUIRED = 'verification_required';
    public const STAGE_COMPLETED = 'completed';
    public const STAGE_CANCELLED = 'cancelled';

    public const WORKFLOW_STAGES = [
        self::STAGE_REQUEST_SUBMITTED => 'Request Submitted',
        self::STAGE_REQUEST_REVIEWED => 'Request Reviewed',
        self::STAGE_PLANNING_STAGE => 'Planning Stage',
        self::STAGE_ALLOCATION_PENDING => 'Allocation Pending',
        self::STAGE_ALLOCATION_COMPLETE => 'Allocation Complete',
        self::STAGE_TRACKING_ACTIVE => 'Tracking Active',
        self::STAGE_COMPLETION_PENDING => 'Completion Pending',
        self::STAGE_VERIFICATION_REQUIRED => 'Verification Required',
        self::STAGE_COMPLETED => 'Completed',
        self::STAGE_CANCELLED => 'Cancelled',
    ];

    // Stage status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_FAILED = 'failed';

    public const STAGE_STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_SKIPPED => 'Skipped',
        self::STATUS_FAILED => 'Failed',
    ];

    // Relationships
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    // Scopes
    public function scopeByStage($query, string $stage)
    {
        return $query->where('workflow_stage', $stage);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('stage_status', $status);
    }

    public function scopePending($query)
    {
        return $query->where('stage_status', self::STATUS_PENDING);
    }

    public function scopeInProgress($query)
    {
        return $query->where('stage_status', self::STATUS_IN_PROGRESS);
    }

    public function scopeCompleted($query)
    {
        return $query->where('stage_status', self::STATUS_COMPLETED);
    }

    public function scopeRecent($query, int $days = 7)
    {
        return $query->where('stage_entered_at', '>=', now()->subDays($days));
    }

    // Accessors
    public function getWorkflowStageLabelAttribute(): string
    {
        return self::WORKFLOW_STAGES[$this->workflow_stage] ?? 'Unknown';
    }

    public function getStageStatusLabelAttribute(): string
    {
        return self::STAGE_STATUSES[$this->stage_status] ?? 'Unknown';
    }

    public function getStageDurationAttribute(): ?int
    {
        if (!$this->stage_entered_at) {
            return null;
        }

        $endDate = $this->stage_completed_at ?? now();
        return $this->stage_entered_at->diffInMinutes($endDate);
    }

    // Helper methods
    public function isPending(): bool
    {
        return $this->stage_status === self::STATUS_PENDING;
    }

    public function isInProgress(): bool
    {
        return $this->stage_status === self::STATUS_IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->stage_status === self::STATUS_COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->stage_status === self::STATUS_FAILED;
    }

    public function complete(User $user = null, string $notes = null): void
    {
        $this->update([
            'stage_status' => self::STATUS_COMPLETED,
            'stage_completed_at' => now(),
            'processed_by' => $user?->id,
            'stage_notes' => $notes,
        ]);
    }

    public function fail(string $reason, User $user = null): void
    {
        $this->update([
            'stage_status' => self::STATUS_FAILED,
            'stage_completed_at' => now(),
            'processed_by' => $user?->id,
            'stage_notes' => $reason,
        ]);
    }
}
