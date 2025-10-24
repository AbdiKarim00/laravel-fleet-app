<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;
use Cron\CronExpression;

class ExportSchedule extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'template_id',
        'cron_expression',
        'is_active',
        'delivery_method',
        'delivery_config',
        'last_run_at',
        'next_run_at',
        'created_by',
    ];

    protected $casts = [
        'delivery_config' => 'array',
        'is_active' => 'boolean',
        'last_run_at' => 'datetime',
        'next_run_at' => 'datetime',
    ];

    // Delivery method constants
    public const DELIVERY_DOWNLOAD = 'download';
    public const DELIVERY_EMAIL = 'email';
    public const DELIVERY_FTP = 'ftp';
    public const DELIVERY_S3 = 's3';

    /**
     * Get the template used for this schedule.
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ExportTemplate::class, 'template_id');
    }

    /**
     * Get the user who created this schedule.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope for active schedules.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for schedules due to run.
     */
    public function scopeDueToRun($query)
    {
        return $query->where('is_active', true)
                    ->where('next_run_at', '<=', now());
    }

    /**
     * Scope for schedules by delivery method.
     */
    public function scopeByDeliveryMethod($query, string $method)
    {
        return $query->where('delivery_method', $method);
    }

    /**
     * Calculate the next run time based on cron expression.
     */
    public function calculateNextRunTime(): Carbon
    {
        $cron = new CronExpression($this->cron_expression);
        return Carbon::instance($cron->getNextRunDate());
    }

    /**
     * Update the next run time.
     */
    public function updateNextRunTime(): void
    {
        $this->update([
            'next_run_at' => $this->calculateNextRunTime(),
        ]);
    }

    /**
     * Mark the schedule as run.
     */
    public function markAsRun(): void
    {
        $this->update([
            'last_run_at' => now(),
            'next_run_at' => $this->calculateNextRunTime(),
        ]);
    }

    /**
     * Validate the cron expression.
     */
    public function validateCronExpression(): bool
    {
        try {
            new CronExpression($this->cron_expression);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get the human-readable cron description.
     */
    public function getCronDescriptionAttribute(): string
    {
        try {
            $cron = new CronExpression($this->cron_expression);
            
            // Simple descriptions for common patterns
            $patterns = [
                '0 0 * * *' => 'Daily at midnight',
                '0 9 * * *' => 'Daily at 9:00 AM',
                '0 0 * * 0' => 'Weekly on Sunday at midnight',
                '0 0 1 * *' => 'Monthly on the 1st at midnight',
                '0 0 1 1 *' => 'Yearly on January 1st at midnight',
                '*/15 * * * *' => 'Every 15 minutes',
                '0 */6 * * *' => 'Every 6 hours',
            ];

            return $patterns[$this->cron_expression] ?? 'Custom schedule';
        } catch (\Exception $e) {
            return 'Invalid cron expression';
        }
    }

    /**
     * Get the delivery configuration with defaults.
     */
    public function getDeliveryConfigWithDefaults(): array
    {
        $defaults = match ($this->delivery_method) {
            self::DELIVERY_EMAIL => [
                'recipients' => [],
                'subject' => 'Scheduled Export: ' . $this->name,
                'body' => 'Please find the attached export file.',
                'attach_file' => true,
            ],
            self::DELIVERY_FTP => [
                'host' => '',
                'port' => 21,
                'username' => '',
                'password' => '',
                'path' => '/',
                'passive' => true,
            ],
            self::DELIVERY_S3 => [
                'bucket' => '',
                'region' => 'us-east-1',
                'path' => '',
                'access_key' => '',
                'secret_key' => '',
            ],
            default => [],
        };

        return array_merge($defaults, $this->delivery_config ?? []);
    }

    /**
     * Validate the delivery configuration.
     */
    public function validateDeliveryConfig(): array
    {
        $errors = [];
        $config = $this->delivery_config ?? [];

        switch ($this->delivery_method) {
            case self::DELIVERY_EMAIL:
                if (empty($config['recipients'])) {
                    $errors[] = 'Email delivery requires at least one recipient';
                }
                foreach ($config['recipients'] ?? [] as $recipient) {
                    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "Invalid email address: {$recipient}";
                    }
                }
                break;

            case self::DELIVERY_FTP:
                if (empty($config['host'])) {
                    $errors[] = 'FTP delivery requires a host';
                }
                if (empty($config['username'])) {
                    $errors[] = 'FTP delivery requires a username';
                }
                break;

            case self::DELIVERY_S3:
                if (empty($config['bucket'])) {
                    $errors[] = 'S3 delivery requires a bucket name';
                }
                if (empty($config['access_key'])) {
                    $errors[] = 'S3 delivery requires an access key';
                }
                if (empty($config['secret_key'])) {
                    $errors[] = 'S3 delivery requires a secret key';
                }
                break;
        }

        return $errors;
    }

    /**
     * Get validation rules for creating schedules.
     */
    public static function getValidationRules(): array
    {
        return [
            'name' => 'required|string|max:200',
            'template_id' => 'required|uuid|exists:export_templates,id',
            'cron_expression' => 'required|string|max:100',
            'is_active' => 'boolean',
            'delivery_method' => 'required|in:download,email,ftp,s3',
            'delivery_config' => 'nullable|array',
        ];
    }
}