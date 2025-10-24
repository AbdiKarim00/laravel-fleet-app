<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'category',
        'subcategory',
        'type',
        'severity',
        'title',
        'description',
        'date',
        'incident_date',
        'location',
        'vehicle_id',
        'witness_names',
        'police_report_number',
        'insurance_claim_number',
        'cost_impact',
        'corrective_action',
        'follow_up_required',
        'follow_up_date',
        'performance_points',
        'status',
        'resolved_at',
        'resolved_by',
        'resolution_notes',
        'recorded_by',
        'recorded_by_id',
        'resolved',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'incident_date' => 'datetime',
            'follow_up_date' => 'date',
            'resolved_at' => 'datetime',
            'follow_up_required' => 'boolean',
            'resolved' => 'boolean',
            'cost_impact' => 'decimal:2',
        ];
    }

    // Type constants
    public const TYPE_COMMENDATION = 'commendation';
    public const TYPE_WARNING = 'warning';
    public const TYPE_VIOLATION = 'violation';
    public const TYPE_ACCIDENT = 'accident';
    public const TYPE_TRAINING = 'training';

    public const TYPES = [
        self::TYPE_COMMENDATION => 'Commendation',
        self::TYPE_WARNING => 'Warning',
        self::TYPE_VIOLATION => 'Violation',
        self::TYPE_ACCIDENT => 'Accident',
        self::TYPE_TRAINING => 'Training',
    ];

    // Category constants
    public const CATEGORY_SAFETY = 'safety';
    public const CATEGORY_PUNCTUALITY = 'punctuality';
    public const CATEGORY_VEHICLE_CARE = 'vehicle_care';
    public const CATEGORY_CUSTOMER_SERVICE = 'customer_service';
    public const CATEGORY_COMPLIANCE = 'compliance';

    public const CATEGORIES = [
        self::CATEGORY_SAFETY => 'Safety',
        self::CATEGORY_PUNCTUALITY => 'Punctuality',
        self::CATEGORY_VEHICLE_CARE => 'Vehicle Care',
        self::CATEGORY_CUSTOMER_SERVICE => 'Customer Service',
        self::CATEGORY_COMPLIANCE => 'Compliance',
    ];

    // Severity constants
    public const SEVERITY_MINOR = 'minor';
    public const SEVERITY_MODERATE = 'moderate';
    public const SEVERITY_MAJOR = 'major';
    public const SEVERITY_CRITICAL = 'critical';

    public const SEVERITIES = [
        self::SEVERITY_MINOR => 'Minor',
        self::SEVERITY_MODERATE => 'Moderate',
        self::SEVERITY_MAJOR => 'Major',
        self::SEVERITY_CRITICAL => 'Critical',
    ];

    // Relationships
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the vehicle associated with the performance record
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the user who recorded the performance record
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    /**
     * Get the user who resolved the performance record
     */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // Accessors
    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? 'Unknown';
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Unknown';
    }

    public function getSeverityLabelAttribute(): string
    {
        return self::SEVERITIES[$this->severity] ?? 'Unknown';
    }

    public function getSeverityColorAttribute(): string
    {
        return match($this->severity) {
            self::SEVERITY_MINOR => 'green',
            self::SEVERITY_MODERATE => 'yellow',
            self::SEVERITY_MAJOR => 'orange',
            self::SEVERITY_CRITICAL => 'red',
            default => 'gray',
        };
    }

    // Scopes
    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeResolved($query)
    {
        return $query->where('resolved', true);
    }

    public function scopeUnresolved($query)
    {
        return $query->where('resolved', false);
    }

    public function scopeForDriver($query, int $driverId)
    {
        return $query->where('driver_id', $driverId);
    }
}
