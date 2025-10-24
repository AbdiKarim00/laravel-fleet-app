<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduledReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'parameters',
        'schedule',
        'format',
        'recipients',
        'created_by',
        'is_active',
        'next_run_at',
        'last_run_at',
        'last_status',
        'last_error',
    ];

    protected $casts = [
        'parameters' => 'array',
        'recipients' => 'array',
        'is_active' => 'boolean',
        'next_run_at' => 'datetime',
        'last_run_at' => 'datetime',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'scheduled_report_id');
    }

    public function getScheduleDescriptionAttribute(): string
    {
        // Convert cron expression to human readable format
        return match($this->schedule) {
            '0 0 * * *' => 'Daily at midnight',
            '0 0 * * 0' => 'Weekly on Sunday',
            '0 0 1 * *' => 'Monthly on 1st',
            '0 0 1 1,4,7,10 *' => 'Quarterly',
            default => $this->schedule,
        };
    }

    public function isDue(): bool
    {
        return $this->is_active && $this->next_run_at && $this->next_run_at->isPast();
    }
}
