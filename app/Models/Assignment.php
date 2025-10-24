<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Assignment extends Model
{
    use HasFactory;

    // Enhanced status constants for comprehensive workflow
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PLANNING = 'planning';
    public const STATUS_ALLOCATED = 'allocated';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_PENDING_CLOSURE = 'pending_closure';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_DISPUTED = 'disputed';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_REQUIRES_REVIEW = 'requires_review';

    public const STATUSES = [
        self::STATUS_REQUESTED => 'Requested',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_PLANNING => 'Planning',
        self::STATUS_ALLOCATED => 'Allocated',
        self::STATUS_SCHEDULED => 'Scheduled',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_PENDING_CLOSURE => 'Pending Closure',
        self::STATUS_VERIFIED => 'Verified',
        self::STATUS_CANCELLED => 'Cancelled',
        self::STATUS_DISPUTED => 'Disputed',
        self::STATUS_CLOSED => 'Closed',
        self::STATUS_REQUIRES_REVIEW => 'Requires Review',
    ];

    // Assignment type constants
    public const TYPE_REGULAR = 'regular';
    public const TYPE_EMERGENCY = 'emergency';
    public const TYPE_TEMPORARY = 'temporary';
    public const TYPE_RECURRING = 'recurring';
    public const TYPE_SPECIAL = 'special';

    public const TYPES = [
        self::TYPE_REGULAR => 'Regular',
        self::TYPE_EMERGENCY => 'Emergency',
        self::TYPE_TEMPORARY => 'Temporary',
        self::TYPE_RECURRING => 'Recurring',
        self::TYPE_SPECIAL => 'Special',
    ];

    // Priority constants
    public const PRIORITY_LOW = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';
    public const PRIORITY_EMERGENCY = 'emergency';

    public const PRIORITIES = [
        self::PRIORITY_LOW => 'Low',
        self::PRIORITY_NORMAL => 'Normal',
        self::PRIORITY_HIGH => 'High',
        self::PRIORITY_URGENT => 'Urgent',
        self::PRIORITY_EMERGENCY => 'Emergency',
    ];

    // Closure status constants
    public const CLOSURE_PENDING = 'pending';
    public const CLOSURE_COMPLETED = 'completed';
    public const CLOSURE_VERIFIED = 'verified';
    public const CLOSURE_DISPUTED = 'disputed';

    public const CLOSURE_STATUSES = [
        self::CLOSURE_PENDING => 'Pending',
        self::CLOSURE_COMPLETED => 'Completed',
        self::CLOSURE_VERIFIED => 'Verified',
        self::CLOSURE_DISPUTED => 'Disputed',
    ];

    protected $fillable = [
        'request_id',
        'vehicle_id',
        'pool_id',
        'driver_id',
        'assignment_type',
        'status',
        'priority',
        'start_date',
        'end_date',
        'scheduled_start_time',
        'scheduled_end_time',
        'expected_end_date',
        'estimated_duration_hours',
        'purpose',
        'pickup_location',
        'destination',
        'route_details',
        'special_requirements',
        'notes',
        'allocation_notes',
        'completion_notes',
        'end_reason',
        'end_notes',
        'initial_mileage',
        'final_mileage',
        'fuel_level_start',
        'fuel_level_end',
        'condition_notes',
        'closure_status',
        'verified_at',
        'verified_by',
        'requested_by',
        'approved_by',
        'approved_at',
        'assigned_by',
        'ended_by',
        'assigned_at',
        'unassigned_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'scheduled_start_time' => 'datetime',
            'scheduled_end_time' => 'datetime',
            'expected_end_date' => 'datetime',
            'estimated_duration_hours' => 'decimal:2',
            'assigned_at' => 'datetime',
            'unassigned_at' => 'datetime',
            'approved_at' => 'datetime',
            'verified_at' => 'datetime',
            'route_details' => 'array',
            'special_requirements' => 'array',
        ];
    }

    // Core Relationships
    public function request(): BelongsTo
    {
        return $this->belongsTo(AssignmentRequest::class, 'request_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Trip Relationship
    public function trip(): HasOne
    {
        return $this->hasOne(Trip::class);
    }

    // Enhanced Relationships for 6-Component System
    public function tracking(): HasMany
    {
        return $this->hasMany(AssignmentTracking::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(AssignmentAllocation::class);
    }

    public function workflowStates(): HasMany
    {
        return $this->hasMany(AssignmentWorkflowState::class);
    }

    public function conflicts(): HasMany
    {
        return $this->hasMany(AssignmentConflict::class);
    }

    public function analytics(): HasOne
    {
        return $this->hasOne(AssignmentAnalytic::class);
    }

    public function currentTracking(): HasOne
    {
        return $this->hasOne(AssignmentTracking::class)->latest('status_timestamp');
    }

    public function activeAllocation(): HasOne
    {
        return $this->hasOne(AssignmentAllocation::class)
                    ->whereNull('released_at')
                    ->latest('allocated_at');
    }

    public function currentWorkflowState(): HasOne
    {
        return $this->hasOne(AssignmentWorkflowState::class)
                    ->whereIn('stage_status', ['pending', 'in_progress'])
                    ->latest('stage_entered_at');
    }

    public function activeConflicts(): HasMany
    {
        return $this->hasMany(AssignmentConflict::class)
                    ->whereIn('status', ['detected', 'acknowledged', 'resolving']);
    }

    /**
     * Get the closure data for this assignment.
     */
    public function closure()
    {
        return $this->hasOne(AssignmentClosure::class, 'assignment_id');
    }

    // Enhanced Scopes
    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_ACTIVE, self::STATUS_IN_PROGRESS]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeVerified($query)
    {
        return $query->where('status', self::STATUS_VERIFIED);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('assignment_type', $type);
    }

    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeScheduledForToday($query)
    {
        return $query->whereDate('scheduled_start_time', today());
    }

    public function scopeOverdue($query)
    {
        return $query->where('expected_end_date', '<', now())
                    ->whereNotIn('status', [self::STATUS_COMPLETED, self::STATUS_VERIFIED, self::STATUS_CANCELLED]);
    }

    public function scopeEmergency($query)
    {
        return $query->where('priority', self::PRIORITY_EMERGENCY)
                    ->orWhere('assignment_type', self::TYPE_EMERGENCY);
    }

    public function scopeForVehicle($query, int $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeForDriver($query, int $driverId)
    {
        return $query->where('driver_id', $driverId);
    }

    public function scopeInProgress($query)
    {
        return $query->whereIn('status', [
            self::STATUS_ACTIVE, 
            self::STATUS_IN_PROGRESS
        ]);
    }

    public function scopeRequiringAction($query)
    {
        return $query->whereIn('status', [
            self::STATUS_REQUESTED,
            self::STATUS_APPROVED,
            self::STATUS_PLANNING,
            self::STATUS_ALLOCATED
        ]);
    }

    // Enhanced Accessors
    public function getIsActiveAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_IN_PROGRESS]);
    }

    public function getIsCompletedAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_VERIFIED]);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? 'Unknown';
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->assignment_type] ?? 'Unknown';
    }

    public function getPriorityLabelAttribute(): string
    {
        return self::PRIORITIES[$this->priority] ?? 'Unknown';
    }

    public function getDurationAttribute(): ?int
    {
        if (!$this->scheduled_start_time || !$this->scheduled_end_time) {
            return null;
        }

        return $this->scheduled_start_time->diffInHours($this->scheduled_end_time);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->expected_end_date && 
               $this->expected_end_date->isPast() && 
               !$this->is_completed;
    }

    public function getProgressPercentageAttribute(): float
    {
        if (!$this->scheduled_start_time || !$this->scheduled_end_time) {
            return 0;
        }

        $totalDuration = $this->scheduled_start_time->diffInMinutes($this->scheduled_end_time);
        $elapsedDuration = $this->scheduled_start_time->diffInMinutes(now());
        
        return min(100, max(0, ($elapsedDuration / $totalDuration) * 100));
    }

    // Helper Methods
    public function hasConflicts(): bool
    {
        return $this->activeConflicts()->exists();
    }

    public function isEmergency(): bool
    {
        return $this->priority === self::PRIORITY_EMERGENCY || 
               $this->assignment_type === self::TYPE_EMERGENCY;
    }

    public function requiresVerification(): bool
    {
        return $this->status === self::STATUS_COMPLETED && 
               $this->closure_status !== self::CLOSURE_VERIFIED;
    }

    public function canBeCompleted(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_IN_PROGRESS]);
    }

    public function canBeVerified(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    // Workflow Methods
    public function approve(User $user): void
    {
        $this->update([
            'status' => self::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $user->id,
        ]);
        $this->recordWorkflowState('approved', $user);
    }

    public function startPlanning(User $user): void
    {
        $this->update(['status' => self::STATUS_PLANNING]);
        $this->recordWorkflowState('planning_stage', $user);
    }

    public function allocateResources(User $user): void
    {
        $this->update(['status' => self::STATUS_ALLOCATED]);
        $this->recordWorkflowState('allocation_complete', $user);
    }

    public function schedule(User $user): void
    {
        $this->update(['status' => self::STATUS_SCHEDULED]);
        $this->recordWorkflowState('allocation_complete', $user);
    }

    public function activate(User $user): void
    {
        $this->update([
            'status' => self::STATUS_ACTIVE,
            'assigned_at' => now(),
            'assigned_by' => $user->id,
        ]);
        $this->recordWorkflowState('tracking_active', $user);
    }

    public function complete(User $user, array $completionData = []): void
    {
        $this->update(array_merge([
            'status' => self::STATUS_COMPLETED,
            'unassigned_at' => now(),
            'ended_by' => $user->id,
            'closure_status' => self::CLOSURE_COMPLETED,
        ], $completionData));
        $this->recordWorkflowState('completed', $user);
    }

    public function verify(User $user, ?string $notes = null): void
    {
        $this->update([
            'status' => self::STATUS_VERIFIED,
            'closure_status' => self::CLOSURE_VERIFIED,
            'verified_at' => now(),
            'verified_by' => $user->id,
        ]);
        
        if ($notes) {
            $this->update(['completion_notes' => $notes]);
        }
    }

    public function cancel(User $user, string $reason): void
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'unassigned_at' => now(),
            'ended_by' => $user->id,
            'end_reason' => $reason,
        ]);
        $this->recordWorkflowState('cancelled', $user);
    }

    protected function recordWorkflowState(string $stage, User $user): void
    {
        $this->workflowStates()->create([
            'workflow_stage' => $stage,
            'stage_status' => 'completed',
            'stage_entered_at' => now(),
            'stage_completed_at' => now(),
            'processed_by' => $user->id,
        ]);
    }
}
