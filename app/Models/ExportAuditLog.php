<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'export_id',
        'user_id',
        'action',
        'details',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime',
    ];

    public $timestamps = false;

    // Action constants
    public const ACTION_CREATED = 'created';
    public const ACTION_STARTED = 'started';
    public const ACTION_PROGRESS_UPDATED = 'progress_updated';
    public const ACTION_COMPLETED = 'completed';
    public const ACTION_FAILED = 'failed';
    public const ACTION_CANCELLED = 'cancelled';
    public const ACTION_DOWNLOADED = 'downloaded';
    public const ACTION_DELETED = 'deleted';
    public const ACTION_RETRIED = 'retried';

    /**
     * Get the export that this audit log belongs to.
     */
    public function export(): BelongsTo
    {
        return $this->belongsTo(Export::class, 'export_id');
    }

    /**
     * Get the user who performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for filtering by action.
     */
    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope for filtering by user.
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for filtering by export.
     */
    public function scopeByExport($query, string $exportId)
    {
        return $query->where('export_id', $exportId);
    }

    /**
     * Scope for recent logs.
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Create an audit log entry.
     */
    public static function log(
        string $exportId,
        int $userId,
        string $action,
        array $details = [],
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): self {
        return static::create([
            'export_id' => $exportId,
            'user_id' => $userId,
            'action' => $action,
            'details' => $details,
            'ip_address' => $ipAddress ?? request()->ip(),
            'user_agent' => $userAgent ?? request()->userAgent(),
        ]);
    }

    /**
     * Get the human-readable action description.
     */
    public function getActionDescriptionAttribute(): string
    {
        $descriptions = [
            self::ACTION_CREATED => 'Export request created',
            self::ACTION_STARTED => 'Export processing started',
            self::ACTION_PROGRESS_UPDATED => 'Export progress updated',
            self::ACTION_COMPLETED => 'Export completed successfully',
            self::ACTION_FAILED => 'Export failed',
            self::ACTION_CANCELLED => 'Export cancelled',
            self::ACTION_DOWNLOADED => 'Export file downloaded',
            self::ACTION_DELETED => 'Export deleted',
            self::ACTION_RETRIED => 'Export retried',
        ];

        return $descriptions[$this->action] ?? 'Unknown action';
    }

    /**
     * Get formatted details for display.
     */
    public function getFormattedDetailsAttribute(): string
    {
        if (empty($this->details)) {
            return '';
        }

        $formatted = [];
        foreach ($this->details as $key => $value) {
            if (is_array($value)) {
                $value = json_encode($value);
            }
            $formatted[] = ucfirst(str_replace('_', ' ', $key)) . ': ' . $value;
        }

        return implode(', ', $formatted);
    }

    /**
     * Get validation rules for creating audit logs.
     */
    public static function getValidationRules(): array
    {
        return [
            'export_id' => 'required|uuid',
            'user_id' => 'required|integer|exists:users,id',
            'action' => 'required|string|max:50',
            'details' => 'nullable|array',
            'ip_address' => 'nullable|ip',
            'user_agent' => 'nullable|string',
        ];
    }
}