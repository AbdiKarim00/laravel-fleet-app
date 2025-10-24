<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Export extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'report_type',
        'format',
        'status',
        'progress_percentage',
        'progress_message',
        'file_path',
        'download_url',
        'file_size',
        'record_count',
        'options',
        'template_id',
        'error_message',
        'retry_count',
        'priority',
        'requested_at',
        'started_at',
        'completed_at',
        'expires_at',
    ];

    protected $casts = [
        'options' => 'array',
        'progress_percentage' => 'integer',
        'file_size' => 'integer',
        'record_count' => 'integer',
        'retry_count' => 'integer',
        'priority' => 'integer',
        'requested_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    // Format constants
    public const FORMAT_EXCEL = 'excel';
    public const FORMAT_PDF = 'pdf';
    public const FORMAT_CSV = 'csv';
    public const FORMAT_JSON = 'json';

    // Priority constants
    public const PRIORITY_LOW = 1;
    public const PRIORITY_NORMAL = 5;
    public const PRIORITY_HIGH = 8;
    public const PRIORITY_URGENT = 10;

    /**
     * Get the user that owns the export.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the template used for this export.
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ExportTemplate::class, 'template_id');
    }

    /**
     * Get the audit logs for this export.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(ExportAuditLog::class, 'export_id');
    }

    /**
     * Scope for filtering by status.
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope for filtering by user.
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for expired exports.
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', now());
    }

    /**
     * Scope for active exports (not expired).
     */
    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Check if the export is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if the export is processing.
     */
    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    /**
     * Check if the export has failed.
     */
    public function hasFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Check if the export is expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Get the human-readable file size.
     */
    public function getFormattedFileSizeAttribute(): string
    {
        if (!$this->file_size) {
            return 'Unknown';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->file_size;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 2) . ' ' . $units[$unit];
    }

    /**
     * Get the estimated completion time.
     */
    public function getEstimatedCompletionAttribute(): ?Carbon
    {
        if (!$this->isProcessing() || $this->progress_percentage <= 0) {
            return null;
        }

        $elapsed = $this->started_at->diffInSeconds(now());
        $totalEstimated = ($elapsed / $this->progress_percentage) * 100;
        $remaining = $totalEstimated - $elapsed;

        return now()->addSeconds($remaining);
    }

    /**
     * Mark the export as started.
     */
    public function markAsStarted(): void
    {
        $this->update([
            'status' => self::STATUS_PROCESSING,
            'started_at' => now(),
        ]);
    }

    /**
     * Mark the export as completed.
     */
    public function markAsCompleted(string $filePath, string $downloadUrl, int $fileSize, int $recordCount): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'progress_percentage' => 100,
            'progress_message' => 'Export completed successfully',
            'file_path' => $filePath,
            'download_url' => $downloadUrl,
            'file_size' => $fileSize,
            'record_count' => $recordCount,
            'completed_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);
    }

    /**
     * Mark the export as failed.
     */
    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => $errorMessage,
            'completed_at' => now(),
        ]);
    }

    /**
     * Update export progress.
     */
    public function updateProgress(int $percentage, ?string $message = null): void
    {
        $this->update([
            'progress_percentage' => min(100, max(0, $percentage)),
            'progress_message' => $message,
        ]);
    }

    /**
     * Increment retry count.
     */
    public function incrementRetryCount(): void
    {
        $this->increment('retry_count');
    }

    /**
     * Get validation rules for creating exports.
     */
    public static function getValidationRules(): array
    {
        return [
            'report_type' => 'required|string|max:100',
            'format' => 'required|in:excel,pdf,csv,json',
            'options' => 'nullable|array',
            'template_id' => 'nullable|uuid|exists:export_templates,id',
            'priority' => 'nullable|integer|between:1,10',
        ];
    }
}