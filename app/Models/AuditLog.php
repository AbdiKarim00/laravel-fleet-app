<?php

namespace App\Models;

use App\Events\AuditLogCreated;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    use HasFactory;

    // Only use created_at timestamp
    public $timestamps = false;
    protected $dates = ['created_at'];

    protected $fillable = [
        'user_id',
        'auditable_type',
        'auditable_id',
        'event',
        'old_values',
        'new_values',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The event map for the model.
     */
    protected $dispatchesEvents = [
        'created' => AuditLogCreated::class,
    ];

    // Event constants
    public const EVENT_CREATED = 'created';
    public const EVENT_UPDATED = 'updated';
    public const EVENT_DELETED = 'deleted';
    public const EVENT_RESTORED = 'restored';
    public const EVENT_LOGIN = 'login';
    public const EVENT_LOGOUT = 'logout';
    public const EVENT_VERIFIED = 'verified';
    public const EVENT_STATUS_CHANGED = 'status_changed';

    public const EVENTS = [
        self::EVENT_CREATED => 'Created',
        self::EVENT_UPDATED => 'Updated',
        self::EVENT_DELETED => 'Deleted',
        self::EVENT_RESTORED => 'Restored',
        self::EVENT_LOGIN => 'Login',
        self::EVENT_LOGOUT => 'Logout',
        self::EVENT_VERIFIED => 'Verified',
        self::EVENT_STATUS_CHANGED => 'Status Changed',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the auditable model
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    // Accessors
    public function getEventLabelAttribute(): string
    {
        return self::EVENTS[$this->event] ?? ucfirst($this->event);
    }

    /**
     * Get changes in a readable format
     */
    public function getChangesAttribute(): array
    {
        $changes = [];
        
        if ($this->old_values && $this->new_values) {
            foreach ($this->new_values as $key => $newValue) {
                $oldValue = $this->old_values[$key] ?? null;
                if ($oldValue !== $newValue) {
                    $changes[$key] = [
                        'old' => $oldValue,
                        'new' => $newValue
                    ];
                }
            }
        }
        
        return $changes;
    }

    /**
     * Get formatted changes for display
     */
    public function getFormattedChangesAttribute(): string
    {
        $changes = $this->changes;
        if (empty($changes)) {
            return 'No changes recorded';
        }

        $formatted = [];
        foreach ($changes as $field => $change) {
            $formatted[] = ucfirst(str_replace('_', ' ', $field)) . ': ' . 
                          ($change['old'] ?? 'null') . ' → ' . ($change['new'] ?? 'null');
        }

        return implode(', ', $formatted);
    }

    // Scopes
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByEvent($query, string $event)
    {
        return $query->where('event', $event);
    }

    public function scopeForModel($query, string $modelType, ?int $modelId = null)
    {
        $query = $query->where('auditable_type', $modelType);
        
        if ($modelId) {
            $query->where('auditable_id', $modelId);
        }
        
        return $query;
    }

    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeByIpAddress($query, string $ipAddress)
    {
        return $query->where('ip_address', $ipAddress);
    }

    // Static methods for logging
    public static function logEvent(
        string $event,
        Model $model,
        array $oldValues = [],
        array $newValues = [],
        ?array $metadata = null,
        ?int $userId = null
    ): self {
        return self::create([
            'user_id' => $userId ?? auth()->id(),
            'auditable_type' => get_class($model),
            'auditable_id' => $model->getKey(),
            'event' => $event,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $metadata ?? [
                'timestamp' => now()->toISOString(),
                'session_id' => session()->getId()
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    public static function logCreated(Model $model, ?int $userId = null): self
    {
        return self::logEvent(
            self::EVENT_CREATED,
            $model,
            [],
            $model->getAttributes(),
            null,
            $userId
        );
    }

    public static function logUpdated(Model $model, array $changes, ?int $userId = null): self
    {
        return self::logEvent(
            self::EVENT_UPDATED,
            $model,
            $changes['old'] ?? [],
            $changes['new'] ?? [],
            null,
            $userId
        );
    }

    public static function logDeleted(Model $model, ?int $userId = null): self
    {
        return self::logEvent(
            self::EVENT_DELETED,
            $model,
            $model->getAttributes(),
            [],
            null,
            $userId
        );
    }

    public static function logStatusChanged(Model $model, string $oldStatus, string $newStatus, ?int $userId = null): self
    {
        return self::logEvent(
            self::EVENT_STATUS_CHANGED,
            $model,
            ['status' => $oldStatus],
            ['status' => $newStatus],
            ['status_change' => true],
            $userId
        );
    }
}
