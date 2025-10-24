<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsuranceClaim extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_number',
        'incident_id',
        'vehicle_id',
        'driver_id',
        'reported_by',
        'insurance_provider',
        'policy_number',
        'policy_expiry_date',
        'policy_excess',
        'claim_type',
        'status',
        'priority',
        'incident_date',
        'incident_location',
        'incident_description',
        'damage_description',
        'estimated_damage_cost',
        'actual_damage_cost',
        'third_party_details',
        'witnesses',
        'police_report_number',
        'police_report_date',
        'police_station',
        'police_officers',
        'claim_reference_number',
        'adjuster_id',
        'adjuster_assigned_at',
        'inspection_scheduled_at',
        'inspection_completed_at',
        'adjuster_notes',
        'adjuster_estimate',
        'settlement_amount',
        'settlement_date',
        'settlement_method',
        'settlement_notes',
        'assigned_to',
        'submitted_at',
        'approved_at',
        'rejected_at',
        'closed_at',
        'rejection_reason',
        'deductible_amount',
        'recovery_amount',
        'net_cost_to_government',
        'required_documents',
        'submitted_documents',
        'documents_complete',
        'compliance_checklist',
        'legal_review_required',
        'legal_review_completed_at',
        'legal_notes',
        'automated_actions',
        'communication_log',
    ];

    protected function casts(): array
    {
        return [
            'policy_expiry_date' => 'date',
            'incident_date' => 'datetime',
            'police_report_date' => 'date',
            'adjuster_assigned_at' => 'datetime',
            'inspection_scheduled_at' => 'datetime',
            'inspection_completed_at' => 'datetime',
            'settlement_date' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'closed_at' => 'datetime',
            'legal_review_completed_at' => 'datetime',
            'policy_excess' => 'decimal:2',
            'estimated_damage_cost' => 'decimal:2',
            'actual_damage_cost' => 'decimal:2',
            'adjuster_estimate' => 'decimal:2',
            'settlement_amount' => 'decimal:2',
            'deductible_amount' => 'decimal:2',
            'recovery_amount' => 'decimal:2',
            'net_cost_to_government' => 'decimal:2',
            'third_party_details' => 'array',
            'witnesses' => 'array',
            'police_officers' => 'array',
            'required_documents' => 'array',
            'submitted_documents' => 'array',
            'compliance_checklist' => 'array',
            'automated_actions' => 'array',
            'communication_log' => 'array',
            'documents_complete' => 'boolean',
            'legal_review_required' => 'boolean',
        ];
    }

    // Status constants
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SETTLED = 'settled';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_SUBMITTED => 'Submitted',
        self::STATUS_UNDER_REVIEW => 'Under Review',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_SETTLED => 'Settled',
        self::STATUS_CLOSED => 'Closed',
    ];

    // Claim type constants
    public const TYPE_COLLISION = 'collision';
    public const TYPE_COMPREHENSIVE = 'comprehensive';
    public const TYPE_THIRD_PARTY = 'third_party';
    public const TYPE_THEFT = 'theft';
    public const TYPE_VANDALISM = 'vandalism';
    public const TYPE_NATURAL_DISASTER = 'natural_disaster';
    public const TYPE_FIRE = 'fire';
    public const TYPE_OTHER = 'other';

    public const CLAIM_TYPES = [
        self::TYPE_COLLISION => 'Collision',
        self::TYPE_COMPREHENSIVE => 'Comprehensive',
        self::TYPE_THIRD_PARTY => 'Third Party',
        self::TYPE_THEFT => 'Theft',
        self::TYPE_VANDALISM => 'Vandalism',
        self::TYPE_NATURAL_DISASTER => 'Natural Disaster',
        self::TYPE_FIRE => 'Fire',
        self::TYPE_OTHER => 'Other',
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

    // Impact level constants
    public const IMPACT_LOW = 'low';
    public const IMPACT_MEDIUM = 'medium';
    public const IMPACT_HIGH = 'high';
    public const IMPACT_CRITICAL = 'critical';

    public const IMPACT_LEVELS = [
        self::IMPACT_LOW => 'Low Impact',
        self::IMPACT_MEDIUM => 'Medium Impact',
        self::IMPACT_HIGH => 'High Impact',
        self::IMPACT_CRITICAL => 'Critical Impact',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($claim) {
            if (empty($claim->claim_number)) {
                $claim->claim_number = self::generateClaimNumber();
            }
        });
    }

    public static function generateClaimNumber(): string
    {
        $prefix = 'CLM';
        $year = now()->year;
        $month = now()->format('m');
        
        // Get the next sequential number for this month
        $lastClaim = self::whereYear('created_at', $year)
                        ->whereMonth('created_at', now()->month)
                        ->orderBy('created_at', 'desc')
                        ->first();
        
        $sequence = $lastClaim ? 
            (int) substr($lastClaim->claim_number, -4) + 1 : 1;
        
        return sprintf('%s%d%s%04d', $prefix, $year, $month, $sequence);
    }

    // Relationships
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function adjuster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjuster_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(InsuranceClaimDocument::class);
    }

    public function insuranceProvider(): BelongsTo
    {
        return $this->belongsTo(InsuranceProvider::class, 'insurance_provider', 'code');
    }

    // Workflow Methods
    public function submit(User $user): void
    {
        if ($this->status !== self::STATUS_DRAFT) {
            throw new \Exception('Only draft claims can be submitted');
        }

        if (!$this->isReadyForSubmission()) {
            throw new \Exception('Claim is not ready for submission. Please complete all required fields and documents.');
        }

        $this->update([
            'status' => self::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        $this->recordAction('claim_submitted', $user, [
            'submitted_at' => now(),
            'documents_count' => $this->documents()->count(),
        ]);

        // Auto-assign to insurance team
        $this->autoAssignToInsuranceTeam();
    }

    public function approve(User $user, ?string $notes = null): void
    {
        if (!in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_UNDER_REVIEW])) {
            throw new \Exception('Claim cannot be approved in current status');
        }

        $this->update([
            'status' => self::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        if ($notes) {
            $this->addCommunicationLog('approval_notes', $user, $notes);
        }

        $this->recordAction('claim_approved', $user, [
            'approved_at' => now(),
            'notes' => $notes,
        ]);

        // Notify insurance company
        $this->notifyInsuranceCompany('claim_approved');
    }

    public function reject(User $user, string $reason): void
    {
        if (!in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_UNDER_REVIEW])) {
            throw new \Exception('Claim cannot be rejected in current status');
        }

        $this->update([
            'status' => self::STATUS_REJECTED,
            'rejected_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $this->recordAction('claim_rejected', $user, [
            'rejected_at' => now(),
            'reason' => $reason,
        ]);
    }

    public function assignAdjuster(User $adjuster, User $assignedBy): void
    {
        $this->update([
            'adjuster_id' => $adjuster->id,
            'adjuster_assigned_at' => now(),
        ]);

        $this->recordAction('adjuster_assigned', $assignedBy, [
            'adjuster_id' => $adjuster->id,
            'adjuster_name' => $adjuster->name,
            'assigned_at' => now(),
        ]);
    }

    public function scheduleInspection(\DateTime $inspectionDate, User $user): void
    {
        $this->update([
            'inspection_scheduled_at' => $inspectionDate,
        ]);

        $this->recordAction('inspection_scheduled', $user, [
            'scheduled_for' => $inspectionDate,
        ]);
    }

    public function completeInspection(User $adjuster, float $estimate, string $notes): void
    {
        $this->update([
            'inspection_completed_at' => now(),
            'adjuster_estimate' => $estimate,
            'adjuster_notes' => $notes,
        ]);

        $this->recordAction('inspection_completed', $adjuster, [
            'completed_at' => now(),
            'estimate' => $estimate,
            'notes' => $notes,
        ]);
    }

    public function recordSettlement(float $amount, string $method, User $user, ?string $notes = null): void
    {
        $netCost = $amount - $this->recovery_amount - $this->deductible_amount;

        $this->update([
            'status' => self::STATUS_SETTLED,
            'settlement_amount' => $amount,
            'settlement_date' => now(),
            'settlement_method' => $method,
            'settlement_notes' => $notes,
            'net_cost_to_government' => $netCost,
        ]);

        $this->recordAction('settlement_recorded', $user, [
            'amount' => $amount,
            'method' => $method,
            'net_cost' => $netCost,
            'settled_at' => now(),
        ]);
    }

    public function closeClaim(User $user, string $reason): void
    {
        $this->update([
            'status' => self::STATUS_CLOSED,
            'closed_at' => now(),
        ]);

        $this->recordAction('claim_closed', $user, [
            'closed_at' => now(),
            'reason' => $reason,
        ]);
    }

    // Helper Methods
    public function isReadyForSubmission(): bool
    {
        $requiredFields = [
            'incident_date',
            'incident_location',
            'incident_description',
            'damage_description',
            'insurance_provider',
            'policy_number',
        ];

        foreach ($requiredFields as $field) {
            if (empty($this->$field)) {
                return false;
            }
        }

        // Check if required documents are uploaded
        $requiredDocs = $this->getRequiredDocuments();
        foreach ($requiredDocs as $docType) {
            if (!$this->hasDocument($docType)) {
                return false;
            }
        }

        return true;
    }

    public function getRequiredDocuments(): array
    {
        $required = ['incident_photos', 'damage_assessment'];

        if ($this->claim_type === self::TYPE_COLLISION) {
            $required[] = 'police_report';
        }

        if ($this->hasThirdParty()) {
            $required[] = 'third_party_details';
        }

        if ($this->estimated_damage_cost > 50000) {
            $required[] = 'repair_estimates';
        }

        return $required;
    }

    public function hasDocument(string $documentType): bool
    {
        return $this->documents()->where('document_type', $documentType)->exists();
    }

    public function hasThirdParty(): bool
    {
        return !empty($this->third_party_details);
    }

    public function requiresLegalReview(): bool
    {
        return $this->legal_review_required || 
               $this->estimated_damage_cost > 100000 ||
               $this->claim_type === self::TYPE_COLLISION ||
               $this->hasThirdParty();
    }

    public function getStatusBadgeColor(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'gray',
            self::STATUS_SUBMITTED => 'blue',
            self::STATUS_UNDER_REVIEW => 'yellow',
            self::STATUS_APPROVED => 'green',
            self::STATUS_REJECTED => 'red',
            self::STATUS_SETTLED => 'purple',
            self::STATUS_CLOSED => 'gray',
            default => 'gray',
        };
    }

    public function getPriorityBadgeColor(): string
    {
        return match($this->priority) {
            self::PRIORITY_LOW => 'gray',
            self::PRIORITY_MEDIUM => 'blue',
            self::PRIORITY_HIGH => 'orange',
            self::PRIORITY_URGENT => 'red',
            default => 'gray',
        };
    }

    protected function autoAssignToInsuranceTeam(): void
    {
        $insuranceOfficer = User::role('Insurance Officer')->first();
        if ($insuranceOfficer) {
            $this->update(['assigned_to' => $insuranceOfficer->id]);
        }
    }

    protected function notifyInsuranceCompany(string $event): void
    {
        // Implementation would depend on insurance company API integration
        $this->addCommunicationLog('insurance_notification', null, "Notified insurance company: {$event}");
    }

    public function addCommunicationLog(string $type, ?User $user, string $message): void
    {
        $log = $this->communication_log ?? [];
        $log[] = [
            'type' => $type,
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'message' => $message,
            'timestamp' => now()->toISOString(),
        ];

        $this->update(['communication_log' => $log]);
    }

    protected function recordAction(string $action, User $user, array $data): void
    {
        $actions = $this->automated_actions ?? [];
        $actions[] = [
            'action' => $action,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'data' => $data,
            'timestamp' => now()->toISOString(),
        ];

        $this->update(['automated_actions' => $actions]);
    }

    // Scopes
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeByClaimType($query, string $claimType)
    {
        return $query->where('claim_type', $claimType);
    }

    public function scopePendingReview($query)
    {
        return $query->whereIn('status', [self::STATUS_SUBMITTED, self::STATUS_UNDER_REVIEW]);
    }

    public function scopeRequiringAction($query)
    {
        return $query->whereIn('status', [
            self::STATUS_SUBMITTED,
            self::STATUS_UNDER_REVIEW,
            self::STATUS_APPROVED
        ]);
    }

    public function scopeOverdue($query)
    {
        return $query->where('submitted_at', '<', now()->subDays(30))
                    ->whereNotIn('status', [self::STATUS_SETTLED, self::STATUS_CLOSED]);
    }
}