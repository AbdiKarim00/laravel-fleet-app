<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Activity extends Model
{
    use HasFactory;

    protected $table = 'activity_log';

    protected $fillable = [
        'activity_type',
        'model_type',
        'model_id',
        'user_id',
        'user_name',
        'user_email',
        'description',
        'old_values',
        'new_values',
        'metadata',
        'ip_address',
        'user_agent',
        'session_id',
        'severity',
        'status',
        'reference_id',
        'reference_type',
        'is_system_generated',
        'processed_at',
        'tags',
        'execution_time_ms',
        'memory_usage_mb',
        'error_message',
        'stack_trace',
        'requires_review',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'is_sensitive',
        'data_classification',
        'retention_until',
        'is_archived',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'tags' => 'array',
        'processed_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'retention_until' => 'datetime',
        'is_system_generated' => 'boolean',
        'requires_review' => 'boolean',
        'is_sensitive' => 'boolean',
        'is_archived' => 'boolean',
        'execution_time_ms' => 'decimal:2',
    ];

    // Activity type constants
    const TYPE_BOOKING_CREATED = 'booking_created';
    const TYPE_BOOKING_UPDATED = 'booking_updated';
    const TYPE_BOOKING_CANCELLED = 'booking_cancelled';
    const TYPE_BOOKING_APPROVED = 'booking_approved';
    const TYPE_BOOKING_REJECTED = 'booking_rejected';
    const TYPE_BOOKING_DISPATCHED = 'booking_dispatched';
    const TYPE_BOOKING_COMPLETED = 'booking_completed';
    const TYPE_VEHICLE_CREATED = 'vehicle_created';
    const TYPE_VEHICLE_UPDATED = 'vehicle_updated';
    const TYPE_VEHICLE_ASSIGNED = 'vehicle_assigned';
    const TYPE_VEHICLE_MAINTENANCE = 'vehicle_maintenance';
    const TYPE_DRIVER_CREATED = 'driver_created';
    const TYPE_DRIVER_UPDATED = 'driver_updated';
    const TYPE_DRIVER_ASSIGNED = 'driver_assigned';
    const TYPE_USER_LOGIN = 'user_login';
    const TYPE_USER_LOGOUT = 'user_logout';
    const TYPE_PERMISSION_CHANGED = 'permission_changed';
    const TYPE_SYSTEM_CONFIG_UPDATED = 'system_config_updated';
    const TYPE_REPORT_GENERATED = 'report_generated';
    const TYPE_DATA_EXPORTED = 'data_exported';
    const TYPE_SECURITY_EVENT = 'security_event';
    const TYPE_COMPLIANCE_AUDIT = 'compliance_audit';

    // Severity levels
    const SEVERITY_LOW = 'low';
    const SEVERITY_MEDIUM = 'medium';
    const SEVERITY_HIGH = 'high';
    const SEVERITY_CRITICAL = 'critical';

    // Status levels
    const STATUS_SUCCESS = 'success';
    const STATUS_FAILED = 'failed';
    const STATUS_WARNING = 'warning';

    // Data classifications
    const CLASSIFICATION_PUBLIC = 'public';
    const CLASSIFICATION_INTERNAL = 'internal';
    const CLASSIFICATION_CONFIDENTIAL = 'confidential';
    const CLASSIFICATION_RESTRICTED = 'restricted';

    /**
     * Get the user that performed the activity.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user that reviewed the activity.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Get the model associated with this activity.
     */
    public function model()
    {
        if ($this->model_type && $this->model_id) {
            return $this->model_type::find($this->model_id);
        }
        return null;
    }

    /**
     * Scope for filtering by activity type.
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('activity_type', $type);
    }

    /**
     * Scope for filtering by model type.
     */
    public function scopeForModel(Builder $query, string $modelType, $modelId = null): Builder
    {
        $query->where('model_type', $modelType);
        if ($modelId) {
            $query->where('model_id', $modelId);
        }
        return $query;
    }

    /**
     * Scope for filtering by user.
     */
    public function scopeByUser(Builder $query, $userId = null): Builder
    {
        if ($userId === null) {
            $userId = auth()->id();
        }
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for filtering by severity.
     */
    public function scopeOfSeverity(Builder $query, string $severity): Builder
    {
        return $query->where('severity', $severity);
    }

    /**
     * Scope for filtering by status.
     */
    public function scopeOfStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope for filtering by date range.
     */
    public function scopeDateRange(Builder $query, Carbon $startDate, Carbon $endDate): Builder
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope for sensitive activities.
     */
    public function scopeSensitive(Builder $query): Builder
    {
        return $query->where('is_sensitive', true);
    }

    /**
     * Scope for activities requiring review.
     */
    public function scopeRequiringReview(Builder $query): Builder
    {
        return $query->where('requires_review', true)->whereNull('reviewed_at');
    }

    /**
     * Scope for system-generated activities.
     */
    public function scopeSystemGenerated(Builder $query): Builder
    {
        return $query->where('is_system_generated', true);
    }

    /**
     * Scope for user-generated activities.
     */
    public function scopeUserGenerated(Builder $query): Builder
    {
        return $query->where('is_system_generated', false);
    }

    /**
     * Get formatted description.
     */
    public function getFormattedDescriptionAttribute(): string
    {
        return $this->description ?? $this->generateDescription();
    }

    /**
     * Get changes summary.
     */
    public function getChangesSummaryAttribute(): array
    {
        $changes = [];

        if ($this->old_values && $this->new_values) {
            $changes = $this->compareValues($this->old_values, $this->new_values);
        }

        return $changes;
    }

    /**
     * Check if activity has data changes.
     */
    public function hasDataChanges(): bool
    {
        return !empty($this->old_values) && !empty($this->new_values);
    }

    /**
     * Mark as reviewed.
     */
    public function markAsReviewed(User $reviewer, string $notes = null): void
    {
        $this->update([
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
        ]);
    }

    /**
     * Archive activity.
     */
    public function archive(): void
    {
        $this->update(['is_archived' => true]);
    }

    /**
     * Get activity icon based on type.
     */
    public function getIconAttribute(): string
    {
        return match($this->activity_type) {
            self::TYPE_BOOKING_CREATED, self::TYPE_BOOKING_UPDATED => 'document-plus',
            self::TYPE_BOOKING_APPROVED => 'check-circle',
            self::TYPE_BOOKING_REJECTED, self::TYPE_BOOKING_CANCELLED => 'x-circle',
            self::TYPE_BOOKING_DISPATCHED => 'truck',
            self::TYPE_BOOKING_COMPLETED => 'check-badge',
            self::TYPE_VEHICLE_CREATED, self::TYPE_VEHICLE_UPDATED => 'truck',
            self::TYPE_VEHICLE_ASSIGNED => 'user-group',
            self::TYPE_VEHICLE_MAINTENANCE => 'wrench-screwdriver',
            self::TYPE_DRIVER_CREATED, self::TYPE_DRIVER_UPDATED => 'user',
            self::TYPE_DRIVER_ASSIGNED => 'user-group',
            self::TYPE_USER_LOGIN => 'arrow-right-on-rectangle',
            self::TYPE_USER_LOGOUT => 'arrow-left-on-rectangle',
            self::TYPE_PERMISSION_CHANGED => 'shield-check',
            self::TYPE_SYSTEM_CONFIG_UPDATED => 'cog-6-tooth',
            self::TYPE_REPORT_GENERATED => 'document-chart-bar',
            self::TYPE_DATA_EXPORTED => 'arrow-down-tray',
            self::TYPE_SECURITY_EVENT => 'shield-exclamation',
            self::TYPE_COMPLIANCE_AUDIT => 'clipboard-document-check',
            default => 'information-circle',
        };
    }

    /**
     * Get activity color based on severity.
     */
    public function getColorAttribute(): string
    {
        return match($this->severity) {
            self::SEVERITY_LOW => 'green',
            self::SEVERITY_MEDIUM => 'blue',
            self::SEVERITY_HIGH => 'yellow',
            self::SEVERITY_CRITICAL => 'red',
            default => 'gray',
        };
    }

    /**
     * Get activity badge color based on status.
     */
    public function getBadgeColorAttribute(): string
    {
        return match($this->status) {
            self::STATUS_SUCCESS => 'green',
            self::STATUS_WARNING => 'yellow',
            self::STATUS_FAILED => 'red',
            default => 'gray',
        };
    }

    /**
     * Generate description if not provided.
     */
    private function generateDescription(): string
    {
        $user = $this->user_name ?? 'System';
        $action = str_replace('_', ' ', $this->activity_type);

        return "{$user} {$action}";
    }

    /**
     * Compare old and new values.
     */
    private function compareValues(array $old, array $new): array
    {
        $changes = [];

        foreach ($new as $key => $value) {
            if (!isset($old[$key]) || $old[$key] !== $value) {
                $changes[$key] = [
                    'old' => $old[$key] ?? null,
                    'new' => $value,
                ];
            }
        }

        return $changes;
    }

    /**
     * Get activity statistics for dashboard.
     */
    public static function getActivityStats(Carbon $startDate = null, Carbon $endDate = null): array
    {
        $query = self::query();

        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        $total = $query->count();
        $byType = $query->selectRaw('activity_type, COUNT(*) as count')
            ->groupBy('activity_type')
            ->pluck('count', 'activity_type')
            ->toArray();

        $bySeverity = $query->selectRaw('severity, COUNT(*) as count')
            ->groupBy('severity')
            ->pluck('count', 'severity')
            ->toArray();

        $byStatus = $query->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return [
            'total_activities' => $total,
            'activities_by_type' => $byType,
            'activities_by_severity' => $bySeverity,
            'activities_by_status' => $byStatus,
            'requiring_review' => $query->clone()->where('requires_review', true)->count(),
            'sensitive_activities' => $query->clone()->where('is_sensitive', true)->count(),
        ];
    }

    /**
     * Get recent activities for dashboard.
     */
    public static function getRecentActivities(int $limit = 10): array
    {
        return self::with(['user'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($activity) {
                return [
                    'id' => $activity->id,
                    'type' => $activity->activity_type,
                    'description' => $activity->formatted_description,
                    'severity' => $activity->severity,
                    'status' => $activity->status,
                    'user' => $activity->user?->name ?? 'System',
                    'timestamp' => $activity->created_at,
                    'icon' => $activity->icon,
                    'color' => $activity->color,
                    'badge_color' => $activity->badge_color,
                    'reference' => $activity->reference_id,
                ];
            })
            ->toArray();
    }

    /**
     * Create activity log entry.
     */
    public static function log(
        string $activityType,
        string $description = null,
        array $metadata = [],
        string $modelType = null,
        $modelId = null,
        $userId = null,
        string $severity = self::SEVERITY_MEDIUM,
        string $status = self::STATUS_SUCCESS,
        string $referenceId = null,
        string $referenceType = null,
        bool $isSystemGenerated = false
    ): self {
        $user = auth()->user();

        $activity = new self([
            'activity_type' => $activityType,
            'model_type' => $modelType,
            'model_id' => $modelId,
            'user_id' => $userId ?? $user?->id,
            'user_name' => $user?->name,
            'user_email' => $user?->email,
            'description' => $description,
            'metadata' => $metadata,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'session_id' => session()->getId(),
            'severity' => $severity,
            'status' => $status,
            'reference_id' => $referenceId,
            'reference_type' => $referenceType,
            'is_system_generated' => $isSystemGenerated,
        ]);

        $activity->save();

        return $activity;
    }

    /**
     * Log model changes.
     */
    public static function logModelChanges(
        Model $model,
        string $activityType,
        array $oldValues = null,
        array $newValues = null,
        string $description = null,
        string $severity = self::SEVERITY_MEDIUM
    ): self {
        $user = auth()->user();

        $activity = new self([
            'activity_type' => $activityType,
            'model_type' => get_class($model),
            'model_id' => $model->getKey(),
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'user_email' => $user?->email,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => [
                'model_class' => get_class($model),
                'table' => $model->getTable(),
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'session_id' => session()->getId(),
            'severity' => $severity,
            'status' => self::STATUS_SUCCESS,
            'reference_id' => method_exists($model, 'getReferenceId') ? $model->getReferenceId() : $model->getKey(),
            'reference_type' => class_basename($model),
        ]);

        $activity->save();

        return $activity;
    }
}
