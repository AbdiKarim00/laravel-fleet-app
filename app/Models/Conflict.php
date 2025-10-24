<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conflict extends Model
{
    use HasFactory;

    protected $fillable = [
        'conflict_type',
        'severity',
        'status',
        'primary_request_id',
        'secondary_request_id',
        'vehicle_id',
        'driver_id',
        'pool_id',
        'title',
        'description',
        'conflict_data',
        'affected_entities',
        'resolution_method',
        'resolution_notes',
        'resolved_by',
        'detected_at',
        'acknowledged_at',
        'resolved_at',
        'was_preventable',
        'prevention_suggestions',
    ];

    protected $casts = [
        'conflict_data' => 'array',
        'affected_entities' => 'array',
        'prevention_suggestions' => 'array',
        'detected_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
        'was_preventable' => 'boolean',
    ];

    const CONFLICT_TYPES = [
        'time_overlap' => 'Time Overlap',
        'resource_double_booking' => 'Resource Double Booking',
        'driver_qualification' => 'Driver Qualification Mismatch',
        'vehicle_maintenance' => 'Vehicle Maintenance Conflict',
        'pool_capacity' => 'Pool Capacity Exceeded',
        'driver_availability' => 'Driver Availability Conflict',
        'location_conflict' => 'Location Conflict',
        'priority_conflict' => 'Priority Conflict',
    ];

    const SEVERITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    const STATUSES = [
        'detected' => 'Detected',
        'acknowledged' => 'Acknowledged',
        'resolving' => 'Resolving',
        'resolved' => 'Resolved',
        'ignored' => 'Ignored',
    ];

    const RESOLUTION_METHODS = [
        'manual' => 'Manual Resolution',
        'automatic' => 'Automatic Resolution',
        'escalated' => 'Escalated',
        'cancelled' => 'Cancelled',
    ];

    // Relationships
    public function primaryRequest(): BelongsTo
    {
        return $this->belongsTo(Request::class, 'primary_request_id');
    }

    public function secondaryRequest(): BelongsTo
    {
        return $this->belongsTo(Request::class, 'secondary_request_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function resolutions(): HasMany
    {
        return $this->hasMany(ConflictResolution::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['detected', 'acknowledged', 'resolving']);
    }

    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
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
        return $query->where('severity', 'critical');
    }

    public function scopeOverdue($query)
    {
        return $query->active()
                    ->where('detected_at', '<', now()->subHours(24));
    }

    // Status methods
    public function isActive(): bool
    {
        return in_array($this->status, ['detected', 'acknowledged', 'resolving']);
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved';
    }

    public function isCritical(): bool
    {
        return $this->severity === 'critical';
    }

    public function acknowledge(int $userId = null): bool
    {
        return $this->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
        ]);
    }

    public function startResolving(): bool
    {
        return $this->update(['status' => 'resolving']);
    }

    public function resolve(string $method, string $notes = null, int $userId = null): bool
    {
        return $this->update([
            'status' => 'resolved',
            'resolution_method' => $method,
            'resolution_notes' => $notes,
            'resolved_by' => $userId,
            'resolved_at' => now(),
        ]);
    }

    public function ignore(string $reason = null): bool
    {
        return $this->update([
            'status' => 'ignored',
            'resolution_notes' => $reason,
            'resolved_at' => now(),
        ]);
    }

    // Helper methods
    public function getAgeInHours(): int
    {
        return $this->detected_at->diffInHours(now());
    }

    public function getSeverityColor(): string
    {
        return match($this->severity) {
            'low' => 'green',
            'medium' => 'yellow',
            'high' => 'orange',
            'critical' => 'red',
            default => 'gray',
        };
    }

    public function getStatusColor(): string
    {
        return match($this->status) {
            'detected' => 'red',
            'acknowledged' => 'yellow',
            'resolving' => 'blue',
            'resolved' => 'green',
            'ignored' => 'gray',
            default => 'gray',
        };
    }

    public function getImpactScore(): int
    {
        $score = 0;
        
        // Base score by severity
        $score += match($this->severity) {
            'low' => 1,
            'medium' => 3,
            'high' => 7,
            'critical' => 10,
        };

        // Add score based on affected entities count
        $affectedCount = count($this->affected_entities ?? []);
        $score += min($affectedCount, 5);

        // Add urgency score based on age
        $ageHours = $this->getAgeInHours();
        if ($ageHours > 48) $score += 3;
        elseif ($ageHours > 24) $score += 2;
        elseif ($ageHours > 8) $score += 1;

        return $score;
    }
}