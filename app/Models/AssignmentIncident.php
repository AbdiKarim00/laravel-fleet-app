<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AssignmentIncident extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'incident_type',
        'description',
        'severity',
        'location_latitude',
        'location_longitude',
        'requires_assistance',
        'reported_by',
        'status',
        'resolved_at',
        'resolved_by',
        'resolution_notes',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'location_latitude' => 'decimal:7',
            'location_longitude' => 'decimal:7',
            'requires_assistance' => 'boolean',
            'resolved_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    // Incident type constants
    public const TYPE_ACCIDENT = 'accident';
    public const TYPE_BREAKDOWN = 'breakdown';
    public const TYPE_TRAFFIC_VIOLATION = 'traffic_violation';
    public const TYPE_WEATHER_RELATED = 'weather_related';
    public const TYPE_SECURITY_THREAT = 'security_threat';
    public const TYPE_MEDICAL_EMERGENCY = 'medical_emergency';
    public const TYPE_FUEL_ISSUE = 'fuel_issue';
    public const TYPE_TIRE_ISSUE = 'tire_issue';
    public const TYPE_MECHANICAL_FAILURE = 'mechanical_failure';
    public const TYPE_OTHER = 'other';

    public const INCIDENT_TYPES = [
        self::TYPE_ACCIDENT => 'Accident',
        self::TYPE_BREAKDOWN => 'Breakdown',
        self::TYPE_TRAFFIC_VIOLATION => 'Traffic Violation',
        self::TYPE_WEATHER_RELATED => 'Weather Related',
        self::TYPE_SECURITY_THREAT => 'Security Threat',
        self::TYPE_MEDICAL_EMERGENCY => 'Medical Emergency',
        self::TYPE_FUEL_ISSUE => 'Fuel Issue',
        self::TYPE_TIRE_ISSUE => 'Tire Issue',
        self::TYPE_MECHANICAL_FAILURE => 'Mechanical Failure',
        self::TYPE_OTHER => 'Other',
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
    public const STATUS_REPORTED = 'reported';
    public const STATUS_ACKNOWLEDGED = 'acknowledged';
    public const STATUS_INVESTIGATING = 'investigating';
    public const STATUS_RESOLVING = 'resolving';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_ESCALATED = 'escalated';

    public const STATUSES = [
        self::STATUS_REPORTED => 'Reported',
        self::STATUS_ACKNOWLEDGED => 'Acknowledged',
        self::STATUS_INVESTIGATING => 'Investigating',
        self::STATUS_RESOLVING => 'Resolving',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_ESCALATED => 'Escalated',
    ];

    // Relationships
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // Scopes
    public function scopeByType($query, string $type)
    {
        return $query->where('incident_type', $type);
    }

    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            self::STATUS_REPORTED,
            self::STATUS_ACKNOWLEDGED,
            self::STATUS_INVESTIGATING,
            self::STATUS_RESOLVING
        ]);
    }

    public function scopeResolved($query)
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    public function scopeRequiresAssistance($query)
    {
        return $query->where('requires_assistance', true);
    }

    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    // Accessors
    public function getIncidentTypeLabelAttribute(): string
    {
        return self::INCIDENT_TYPES[$this->incident_type] ?? 'Unknown';
    }

    public function getSeverityLabelAttribute(): string
    {
        return self::SEVERITIES[$this->severity] ?? 'Unknown';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? 'Unknown';
    }

    public function getFormattedLocationAttribute(): ?string
    {
        if ($this->location_latitude && $this->location_longitude) {
            return sprintf('%.6f, %.6f', $this->location_latitude, $this->location_longitude);
        }
        return null;
    }

    // Helper methods
    public function isActive(): bool
    {
        return in_array($this->status, [
            self::STATUS_REPORTED,
            self::STATUS_ACKNOWLEDGED,
            self::STATUS_INVESTIGATING,
            self::STATUS_RESOLVING
        ]);
    }

    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    public function isCritical(): bool
    {
        return $this->severity === self::SEVERITY_CRITICAL;
    }

    public function requiresImmediateAttention(): bool
    {
        return $this->severity === self::SEVERITY_CRITICAL || 
               $this->requires_assistance || 
               $this->incident_type === self::TYPE_ACCIDENT;
    }

    public function acknowledge(User $user): void
    {
        $this->update([
            'status' => self::STATUS_ACKNOWLEDGED,
            'resolved_by' => $user->id,
        ]);
    }

    public function startInvestigation(User $user): void
    {
        $this->update([
            'status' => self::STATUS_INVESTIGATING,
            'resolved_by' => $user->id,
        ]);
    }

    public function startResolution(User $user): void
    {
        $this->update([
            'status' => self::STATUS_RESOLVING,
            'resolved_by' => $user->id,
        ]);
    }

    public function resolve(User $user, ?string $notes = null): void
    {
        $this->update([
            'status' => self::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolved_by' => $user->id,
            'resolution_notes' => $notes,
        ]);
    }

    public function escalate(User $user, ?string $notes = null): void
    {
        $this->update([
            'status' => self::STATUS_ESCALATED,
            'resolved_by' => $user->id,
            'resolution_notes' => $notes,
        ]);
    }
}