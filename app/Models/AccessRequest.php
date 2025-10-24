<?php

namespace App\Models;

use App\Enums\AccessRequestStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AccessRequest extends Model
{
    use HasFactory;
    protected $fillable = [
        // Core request fields
        'name',
        'email',
        'phone',
        'personal_number',
        'job_group',
        'position',
        'department',
        'requested_role',
        'reason',
        'status',
        
        // Request details
        'user_id',
        'requested_by',
        'request_type',
        'priority',
        'current_role',
        'current_permissions',
        'requested_permissions',
        'requested_resources',
        'title',
        'business_justification',
        'technical_requirements',
        'access_scope',
        'requested_start_date',
        'requested_end_date',
        'is_temporary',
        
        // Simplified approval workflow fields
        'admin_notes',
        'rejection_reason',
        'processed_at',
        'processed_by',
    ];

    protected $casts = [
        'status' => AccessRequestStatus::class,
        'current_permissions' => 'array',
        'requested_permissions' => 'array',
        'requested_resources' => 'array',
        'access_scope' => 'array',
        'requested_start_date' => 'datetime',
        'requested_end_date' => 'datetime',
        'processed_at' => 'datetime',
        'is_temporary' => 'boolean',
    ];

    // Request types (matching existing migration)
    const TYPE_ROLE_CHANGE = 'role_change';
    const TYPE_PERMISSION_GRANT = 'permission_grant';
    const TYPE_TEMPORARY_ACCESS = 'temporary_access';
    const TYPE_SYSTEM_ACCESS = 'system_access';
    const TYPE_RESOURCE_ACCESS = 'resource_access';

    // Priority levels (matching existing migration)
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    // Status workflow - simplified to three states
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    // Security Clearance Levels
    const CLEARANCE_NONE = 'none';
    const CLEARANCE_BASIC = 'basic';
    const CLEARANCE_CONFIDENTIAL = 'confidential';
    const CLEARANCE_SECRET = 'secret';
    const CLEARANCE_TOP_SECRET = 'top_secret';



    /**
     * Relationships
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Scopes
     */
    public function scopePending($query)
    {
        return $query->where('status', AccessRequestStatus::PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', AccessRequestStatus::APPROVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', AccessRequestStatus::REJECTED);
    }

    public function scopeTemporary($query)
    {
        return $query->where('is_temporary', true);
    }

    public function scopeExpiringSoon($query, $days = 30)
    {
        return $query->where('requested_end_date', '<=', now()->addDays($days))
                    ->where('is_temporary', true)
                    ->where('status', self::STATUS_APPROVED);
    }

    public function scopeByPriority($query, $priority = null)
    {
        if ($priority) {
            return $query->where('priority', $priority);
        }
        return $query->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')");
    }

    public function scopeRequiringApproval($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Helper methods
     */
    public function isTemporary(): bool
    {
        return $this->is_temporary;
    }

    // Simplified approval - only system admin approval needed

    public function isUrgent(): bool
    {
        return $this->priority === self::PRIORITY_URGENT;
    }

    public function isApproved(): bool
    {
        return $this->status === AccessRequestStatus::APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === AccessRequestStatus::PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === AccessRequestStatus::REJECTED;
    }

    public function isProcessed(): bool
    {
        return $this->isApproved() || $this->isRejected();
    }



    public function getApprovalStatus(): string
    {
        return $this->status->label();
    }

    public function getDaysUntilExpiration(): ?int
    {
        if (!$this->requested_end_date) {
            return null;
        }
        
        return now()->diffInDays($this->requested_end_date, false);
    }

    public function getAccessDuration(): ?int
    {
        if (!$this->requested_start_date || !$this->requested_end_date) {
            return null;
        }
        
        return $this->requested_start_date->diffInDays($this->requested_end_date);
    }

    public function getFormattedRequestType(): string
    {
        return match($this->request_type) {
            self::TYPE_ROLE_CHANGE => 'Role Change',
            self::TYPE_PERMISSION_GRANT => 'Permission Grant',
            self::TYPE_TEMPORARY_ACCESS => 'Temporary Access',
            self::TYPE_SYSTEM_ACCESS => 'System Access',
            self::TYPE_RESOURCE_ACCESS => 'Resource Access',
            default => ucfirst(str_replace('_', ' ', $this->request_type)),
        };
    }

    public function getFormattedStatus(): string
    {
        return $this->status->label();
    }

    public function getFormattedPriority(): string
    {
        return match($this->priority) {
            self::PRIORITY_URGENT => 'Urgent',
            self::PRIORITY_HIGH => 'High',
            self::PRIORITY_MEDIUM => 'Medium',
            self::PRIORITY_LOW => 'Low',
            default => ucfirst($this->priority),
        };
    }

    public function getPriorityColor(): string
    {
        return match($this->priority) {
            self::PRIORITY_URGENT => 'red',
            self::PRIORITY_HIGH => 'orange',
            self::PRIORITY_MEDIUM => 'yellow',
            self::PRIORITY_LOW => 'blue',
            default => 'gray',
        };
    }

    public function getStatusColor(): string
    {
        return $this->status->color();
    }

    public function getStatusIcon(): string
    {
        return $this->status->icon();
    }



    /**
     * Check if current user can approve this request
     */
    public function canBeApprovedBy(User $user): bool
    {
        if (!$this->isPending()) {
            return false;
        }

        // Only system admins can approve requests
        return $user->hasAnyRole(['system_admin', 'transport_officer']);
    }

    /**
     * Approve the access request
     */
    public function approve(User $admin, ?string $notes = null): bool
    {
        if (!$this->isPending()) {
            return false;
        }

        $this->update([
            'status' => AccessRequestStatus::APPROVED,
            'processed_by' => $admin->id,
            'processed_at' => now(),
            'admin_notes' => $notes,
        ]);

        return true;
    }

    /**
     * Reject the access request
     */
    public function reject(User $admin, string $reason, ?string $notes = null): bool
    {
        if (!$this->isPending()) {
            return false;
        }

        $this->update([
            'status' => AccessRequestStatus::REJECTED,
            'processed_by' => $admin->id,
            'processed_at' => now(),
            'admin_notes' => $notes,
            'rejection_reason' => $reason,
        ]);

        return true;
    }

    /**
     * Get approval requirements summary
     */
    public function getApprovalRequirements(): array
    {
        return [
            [
                'type' => 'admin',
                'label' => 'System Admin Approval',
                'completed' => $this->isApproved(),
                'approver' => $this->processedBy?->name,
                'approved_at' => $this->processed_at,
            ]
        ];
    }
}