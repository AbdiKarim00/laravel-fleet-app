<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AssignmentRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'purpose',
        'priority',
        'request_type',
        'urgency_level',
        'requested_start_date',
        'requested_end_date',
        'requested_end_time',
        'passenger_count',
        'luggage_required',
        'pickup_address',
        'destination_address',
        'route_stops',
        'special_instructions',
        'business_justification',
        'cost_center',
        'requested_by',
        'department_id',
        'driver_id',
        'vehicle_id',
        'status',
        'approval_status',
        'approved_by',
        'approved_at',
        'reviewed_by',
        'reviewed_at',
        'rejected_reason',
        'notes',
        'auto_create_assignment',
        'assignment_id',
    ];

    protected function casts(): array
    {
        return [
            'requested_start_date' => 'datetime',
            'requested_end_date' => 'datetime',
            'approved_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'luggage_required' => 'boolean',
            'route_stops' => 'array',
            'auto_create_assignment' => 'boolean',
        ];
    }

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_APPROVED => 'Approved',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_CANCELLED => 'Cancelled',
        self::STATUS_ARCHIVED => 'Archived',
    ];

    // Priority constants
    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    public const PRIORITIES = [
        self::PRIORITY_LOW => 'Low',
        self::PRIORITY_MEDIUM => 'Medium',
        self::PRIORITY_HIGH => 'High',
        self::PRIORITY_URGENT => 'Urgent',
    ];

    // Request type constants
    public const TYPE_BUSINESS = 'business';
    public const TYPE_PERSONAL = 'personal';
    public const TYPE_EMERGENCY = 'emergency';
    public const TYPE_MAINTENANCE = 'maintenance';

    public const REQUEST_TYPES = [
        self::TYPE_BUSINESS => 'Business',
        self::TYPE_PERSONAL => 'Personal',
        self::TYPE_EMERGENCY => 'Emergency',
        self::TYPE_MAINTENANCE => 'Maintenance',
    ];

    // Urgency level constants
    public const URGENCY_LOW = 'low';
    public const URGENCY_MEDIUM = 'medium';
    public const URGENCY_HIGH = 'high';
    public const URGENCY_CRITICAL = 'critical';

    public const URGENCY_LEVELS = [
        self::URGENCY_LOW => 'Low',
        self::URGENCY_MEDIUM => 'Medium',
        self::URGENCY_HIGH => 'High',
        self::URGENCY_CRITICAL => 'Critical',
    ];

    // Approval status constants
    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_REJECTED = 'rejected';
    public const APPROVAL_NEEDS_REVIEW = 'needs_review';

    public const APPROVAL_STATUSES = [
        self::APPROVAL_PENDING => 'Pending',
        self::APPROVAL_APPROVED => 'Approved',
        self::APPROVAL_REJECTED => 'Rejected',
        self::APPROVAL_NEEDS_REVIEW => 'Needs Review',
    ];

    // Relationships
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(Assignment::class, 'request_id');
    }

    // Validation methods
    public function canBeApproved(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function canBeRejected(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function canBeMarkedForReview(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function canBeCancelled(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    // Action methods
    public function approve(User $approver, ?string $notes = null): self
    {
        // Check if request can be approved
        if (!$this->canBeApproved()) {
            throw new \InvalidArgumentException('Request cannot be approved in its current state.');
        }

        $this->update([
            'status' => self::STATUS_APPROVED,
            'approval_status' => self::APPROVAL_APPROVED,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'notes' => $notes ? ($this->notes ? $this->notes . '\n' . $notes : $notes) : $this->notes,
        ]);
        
        return $this->fresh();
    }

    public function reject(User $rejector, string $reason, ?string $notes = null): self
    {
        // Check if request can be rejected
        if (!$this->canBeRejected()) {
            throw new \InvalidArgumentException('Request cannot be rejected in its current state.');
        }

        $this->update([
            'status' => self::STATUS_REJECTED,
            'approval_status' => self::APPROVAL_REJECTED,
            'approved_by' => $rejector->id,
            'approved_at' => now(),
            'rejected_reason' => $reason,
            'notes' => $notes ? ($this->notes ? $this->notes . '\n' . $notes : $notes) : $this->notes,
        ]);
        
        return $this->fresh();
    }

    public function review(User $reviewer, ?string $notes = null): self
    {
        // Check if request can be marked for review
        if (!$this->canBeMarkedForReview()) {
            throw new \InvalidArgumentException('Request cannot be marked for review in its current state.');
        }

        $this->update([
            'approval_status' => self::APPROVAL_NEEDS_REVIEW,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'notes' => $notes ? ($this->notes ? $this->notes . '\n' . $notes : $notes) : $this->notes,
        ]);
        
        return $this->fresh();
    }

    public function cancel(?string $reason = null): self
    {
        // Check if request can be cancelled
        if (!$this->canBeCancelled()) {
            throw new \InvalidArgumentException('Request cannot be cancelled in its current state.');
        }

        $this->update([
            'status' => self::STATUS_CANCELLED,
            'rejected_reason' => $reason ?? 'Cancelled by requester',
        ]);
        
        return $this->fresh();
    }

    public function createAssignment(array $assignmentData = []): Assignment
    {
        $assignment = Assignment::create(array_merge([
            'request_id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'driver_id' => $this->driver_id,
            'start_date' => $this->requested_start_date,
            'end_date' => $this->requested_end_date,
            'purpose' => $this->purpose,
            'priority' => $this->priority,
            'status' => Assignment::STATUS_ALLOCATED,
        ], $assignmentData));

        // Update request with assignment reference
        $this->update(['assignment_id' => $assignment->id]);

        return $assignment;
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeOverdue($query)
    {
        return $query->where('requested_start_date', '<', now())
                    ->where('status', self::STATUS_APPROVED)
                    ->whereDoesntHave('assignment');
    }

    public function scopeNeedsReview($query)
    {
        return $query->where('approval_status', self::APPROVAL_NEEDS_REVIEW);
    }
}