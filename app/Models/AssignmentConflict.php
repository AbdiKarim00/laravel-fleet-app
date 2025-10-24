<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AssignmentConflict extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'conflicting_assignment_id',
        'conflict_type',
        'severity',
        'conflict_description',
        'conflict_details',
        'status',
        'detected_at',
        'detected_by',
        'resolved_at',
        'resolved_by',
        'resolution_notes',
    ];

    protected function casts(): array
    {
        return [
            'conflict_details' => 'array',
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    // Conflict type constants
    public const TYPE_RESOURCE_DOUBLE_BOOKING = 'resource_double_booking';
    public const TYPE_SCHEDULE_OVERLAP = 'schedule_overlap';
    public const TYPE_DRIVER_UNAVAILABLE = 'driver_unavailable';
    public const TYPE_VEHICLE_MAINTENANCE = 'vehicle_maintenance';
    public const TYPE_LOCATION_CONFLICT = 'location_conflict';
    public const TYPE_PRIORITY_CONFLICT = 'priority_conflict';

    public const CONFLICT_TYPES = [
        self::TYPE_RESOURCE_DOUBLE_BOOKING => 'Resource Double Booking',
        self::TYPE_SCHEDULE_OVERLAP => 'Schedule Overlap',
        self::TYPE_DRIVER_UNAVAILABLE => 'Driver Unavailable',
        self::TYPE_VEHICLE_MAINTENANCE => 'Vehicle Maintenance',
        self::TYPE_LOCATION_CONFLICT => 'Location Conflict',
        self::TYPE_PRIORITY_CONFLICT => 'Priority Conflict',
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
    public const STATUS_DETECTED = 'detected';
    public const STATUS_ACKNOWLEDGED = 'acknowledged';
    public const STATUS_RESOLVING = 'resolving';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_IGNORED = 'ignored';

    public const STATUSES = [
        self::STATUS_DETECTED => 'Detected',
        self::STATUS_ACKNOWLEDGED => 'Acknowledged',
        self::STATUS_RESOLVING => 'Resolving',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_IGNORED => 'Ignored',
    ];

    // Relationships
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function conflictingAssignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'conflicting_assignment_id');
    }

    public function detectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'detected_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_DETECTED, self::STATUS_ACKNOWLEDGED, self::STATUS_RESOLVING]);
    }

    public function scopeResolved($query)
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('conflict_type', $type);
    }

    public function scopeCritical($query)
    {
        return $query->where('severity', self::SEVERITY_CRITICAL);
    }

    public function scopeOverdue($query, int $hours = 24)
    {
        return $query->active()
                    ->where('detected_at', '<', now()->subHours($hours));
    }

    // Accessors
    public function getConflictTypeLabelAttribute(): string
    {
        return self::CONFLICT_TYPES[$this->conflict_type] ?? 'Unknown';
    }

    public function getSeverityLabelAttribute(): string
    {
        return self::SEVERITIES[$this->severity] ?? 'Unknown';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? 'Unknown';
    }

    public function getResolutionTimeAttribute(): ?int
    {
        if (!$this->detected_at || !$this->resolved_at) {
            return null;
        }

        return $this->detected_at->diffInMinutes($this->resolved_at);
    }

    // Helper methods
    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_DETECTED, self::STATUS_ACKNOWLEDGED, self::STATUS_RESOLVING]);
    }

    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    public function isCritical(): bool
    {
        return $this->severity === self::SEVERITY_CRITICAL;
    }

    public function isOverdue(int $hours = 24): bool
    {
        return $this->isActive() && $this->detected_at->diffInHours(now()) > $hours;
    }

    public function acknowledge(User $user): void
    {
        $this->update([
            'status' => self::STATUS_ACKNOWLEDGED,
            'resolved_by' => $user->id,
        ]);
    }

    public function startResolving(User $user): void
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

    public function ignore(User $user, ?string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_IGNORED,
            'resolved_at' => now(),
            'resolved_by' => $user->id,
            'resolution_notes' => $reason,
        ]);
    }
}
