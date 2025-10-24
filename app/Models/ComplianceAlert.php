<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ComplianceAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_type', // vehicle or driver
        'entity_id',
        'alert_type',
        'severity',
        'title',
        'description',
        'due_date',
        'status',
        'resolved_at',
        'resolved_by',
        'resolution_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    // Alert type constants
    public const TYPE_LICENSE_EXPIRY = 'license_expiry';
    public const TYPE_INSPECTION_DUE = 'inspection_due';
    public const TYPE_INSURANCE_EXPIRY = 'insurance_expiry';
    public const TYPE_SAFETY_EQUIPMENT = 'safety_equipment';
    public const TYPE_NTSA_COMPLIANCE = 'ntsa_compliance';
    public const TYPE_TRAINING_DUE = 'training_due';
    public const TYPE_MEDICAL_CERTIFICATE = 'medical_certificate';

    public const ALERT_TYPES = [
        self::TYPE_LICENSE_EXPIRY => 'License Expiry',
        self::TYPE_INSPECTION_DUE => 'Inspection Due',
        self::TYPE_INSURANCE_EXPIRY => 'Insurance Expiry',
        self::TYPE_SAFETY_EQUIPMENT => 'Safety Equipment',
        self::TYPE_NTSA_COMPLIANCE => 'NTSA Compliance',
        self::TYPE_TRAINING_DUE => 'Training Due',
        self::TYPE_MEDICAL_CERTIFICATE => 'Medical Certificate',
    ];

    // Severity constants
    public const SEVERITY_LOW = 'low';
    public const SEVERITY_MEDIUM = 'medium';
    public const SEVERITY_HIGH = 'high';
    public const SEVERITY_CRITICAL = 'critical';

    public const SEVERITIES = [
        self::SEVERITY_LOW => 'Low',
        self::SEVERITY_MEDIUM => 'Medium',
        self::SEVERITY_HIGH => 'High',
        self::SEVERITY_CRITICAL => 'Critical',
    ];

    // Status constants
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ACKNOWLEDGED = 'acknowledged';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_DISMISSED = 'dismissed';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_ACKNOWLEDGED => 'Acknowledged',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_DISMISSED => 'Dismissed',
    ];

    // Relationships
    public function entity(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // Methods
    public function resolve(User $user, ?string $notes = null): void
    {
        $this->update([
            'status' => self::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolved_by' => $user->id,
            'resolution_notes' => $notes,
        ]);
    }

    public function acknowledge(): void
    {
        $this->update(['status' => self::STATUS_ACKNOWLEDGED]);
    }

    public function dismiss(User $user, ?string $notes = null): void
    {
        $this->update([
            'status' => self::STATUS_DISMISSED,
            'resolved_at' => now(),
            'resolved_by' => $user->id,
            'resolution_notes' => $notes,
        ]);
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date < now();
    }

    public function getDaysUntilDue(): ?int
    {
        return $this->due_date ? now()->diffInDays($this->due_date, false) : null;
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeResolved($query)
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeCritical($query)
    {
        return $query->where('severity', self::SEVERITY_CRITICAL);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now());
    }

    public function scopeForVehicles($query)
    {
        return $query->where('entity_type', 'vehicle');
    }

    public function scopeForDrivers($query)
    {
        return $query->where('entity_type', 'driver');
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('alert_type', $type);
    }
}