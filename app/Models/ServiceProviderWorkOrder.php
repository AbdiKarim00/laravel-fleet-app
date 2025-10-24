<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class ServiceProviderWorkOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_order_number',
        'service_provider_id',
        'vehicle_id',
        'maintenance_id',
        'work_description',
        'assigned_date',
        'expected_completion_date',
        'actual_completion_date',
        'status',
        'estimated_cost',
        'actual_cost',
        'quality_rating',
        'completion_notes',
        'issues_encountered',
        'assigned_by',
        'completed_by',
        'completed_at',
        'completion_photos',
        'performance_feedback',
        'status_history',
        'is_overdue',
    ];

    protected $casts = [
        'assigned_date' => 'date',
        'expected_completion_date' => 'date',
        'actual_completion_date' => 'date',
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
        'completed_at' => 'datetime',
        'completion_photos' => 'array',
        'status_history' => 'array',
        'is_overdue' => 'boolean',
        'quality_rating' => 'integer',
    ];

    const STATUSES = [
        'assigned' => 'Assigned',
        'in_progress' => 'In Progress',
        'on_hold' => 'On Hold',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    const STATUS_TRANSITIONS = [
        'assigned' => ['in_progress', 'cancelled'],
        'in_progress' => ['completed', 'on_hold', 'cancelled'],
        'on_hold' => ['in_progress', 'cancelled'],
        'completed' => [],
        'cancelled' => []
    ];

    const QUALITY_RATINGS = [
        1 => 'Poor',
        2 => 'Below Average',
        3 => 'Average',
        4 => 'Good',
        5 => 'Excellent',
    ];

    // Timeline policies (in days)
    const STANDARD_COMPLETION_DAYS = 5;
    const MAJOR_REPAIR_DAYS = 14;
    const EMERGENCY_REPAIR_HOURS = 24;

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($workOrder) {
            if (!$workOrder->work_order_number) {
                $workOrder->work_order_number = 'WO-' . date('Y') . '-' . str_pad(
                    static::whereYear('created_at', date('Y'))->count() + 1,
                    4,
                    '0',
                    STR_PAD_LEFT
                );
            }
        });

        static::updated(function ($workOrder) {
            // Update service provider calculated fields when work order is completed
            if ($workOrder->wasChanged('status') && $workOrder->status === 'completed') {
                $workOrder->serviceProvider->updateCalculatedFields();
            }
        });
    }

    /**
     * Auto-deactivate providers with poor performance
     */
    public static function checkProviderPerformance(): void
    {
        $providers = ServiceProvider::active()->get();
        
        foreach ($providers as $provider) {
            if ($provider->needsPerformanceReview()) {
                // Don't auto-deactivate, but flag for review
                $provider->update(['notes' => ($provider->notes ?? '') . "\n[SYSTEM] Performance review required - " . now()->toDateString()]);
            }
        }
    }

    /**
     * Get the service provider
     */
    public function serviceProvider(): BelongsTo
    {
        return $this->belongsTo(ServiceProvider::class);
    }

    /**
     * Get the vehicle
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the maintenance record
     */
    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class);
    }

    /**
     * Get the user who assigned this work order
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * Get the user who completed this work order
     */
    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * Get documents for this work order
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ServiceProviderDocument::class, 'work_order_id');
    }

    /**
     * Get the status label
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Get the quality rating label
     */
    public function getQualityRatingLabelAttribute(): ?string
    {
        return $this->quality_rating ? self::QUALITY_RATINGS[$this->quality_rating] : null;
    }

    /**
     * Check if status transition is valid
     */
    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::STATUS_TRANSITIONS[$this->status] ?? []);
    }

    /**
     * Get available status transitions
     */
    public function getAvailableTransitions(): array
    {
        return self::STATUS_TRANSITIONS[$this->status] ?? [];
    }

    /**
     * Update status with history tracking
     */
    public function updateStatus(string $newStatus, User $user, array $metadata = []): bool
    {
        if (!$this->canTransitionTo($newStatus)) {
            return false;
        }

        $oldStatus = $this->status;
        $statusHistory = $this->status_history ?? [];
        
        $statusHistory[] = [
            'from' => $oldStatus,
            'to' => $newStatus,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'timestamp' => now()->toISOString(),
            'metadata' => $metadata
        ];

        $this->update([
            'status' => $newStatus,
            'status_history' => $statusHistory
        ]);

        return true;
    }

    /**
     * Get timeline status for display
     */
    public function getTimelineStatus(): string
    {
        if ($this->status === 'completed') {
            return 'completed';
        }
        
        if ($this->is_overdue) {
            return 'overdue';
        }
        
        if ($this->isAtRisk()) {
            return 'at_risk';
        }
        
        return 'on_track';
    }

    /**
     * Check if work order is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->expected_completion_date < now()->toDateString() 
            && !in_array($this->status, ['completed', 'cancelled']);
    }

    /**
     * Get days until expected completion
     */
    public function getDaysUntilCompletionAttribute(): int
    {
        return now()->diffInDays($this->expected_completion_date, false);
    }

    /**
     * Get suggested completion date based on work type
     */
    public static function getSuggestedCompletionDate(string $workDescription): \Carbon\Carbon
    {
        $description = strtolower($workDescription);
        
        // Emergency repairs (brake, steering, engine failure)
        if (str_contains($description, 'brake') || 
            str_contains($description, 'steering') || 
            str_contains($description, 'engine failure') ||
            str_contains($description, 'emergency')) {
            return now()->addHours(self::EMERGENCY_REPAIR_HOURS);
        }
        
        // Major repairs (engine, transmission)
        if (str_contains($description, 'engine') || 
            str_contains($description, 'transmission') ||
            str_contains($description, 'major')) {
            return now()->addDays(self::MAJOR_REPAIR_DAYS);
        }
        
        // Standard repairs
        return now()->addDays(self::STANDARD_COMPLETION_DAYS);
    }

    /**
     * Check if work order is at risk of being overdue
     */
    public function isAtRisk(): bool
    {
        $daysLeft = $this->days_until_completion;
        return $daysLeft <= 1 && !in_array($this->status, ['completed', 'cancelled']);
    }

    /**
     * Get actual completion time in days
     */
    public function getCompletionTimeAttribute(): ?int
    {
        if (!$this->actual_completion_date) {
            return null;
        }

        return Carbon::parse($this->assigned_date)->diffInDays($this->actual_completion_date);
    }

    /**
     * Get cost variance
     */
    public function getCostVarianceAttribute(): ?float
    {
        if (!$this->estimated_cost || !$this->actual_cost) {
            return null;
        }

        return $this->actual_cost - $this->estimated_cost;
    }

    /**
     * Get cost variance percentage
     */
    public function getCostVariancePercentageAttribute(): ?float
    {
        if (!$this->estimated_cost || !$this->actual_cost || $this->estimated_cost == 0) {
            return null;
        }

        return (($this->actual_cost - $this->estimated_cost) / $this->estimated_cost) * 100;
    }

    /**
     * Mark as completed
     */
    public function markAsCompleted(User $user, array $data = []): void
    {
        $this->update([
            'status' => 'completed',
            'actual_completion_date' => $data['actual_completion_date'] ?? now()->toDateString(),
            'actual_cost' => $data['actual_cost'] ?? $this->actual_cost,
            'quality_rating' => $data['quality_rating'] ?? $this->quality_rating,
            'completion_notes' => $data['completion_notes'] ?? $this->completion_notes,
            'issues_encountered' => $data['issues_encountered'] ?? $this->issues_encountered,
            'completed_by' => $user->id,
            'completed_at' => now(),
        ]);
    }

    /**
     * Scope for overdue work orders
     */
    public function scopeOverdue($query)
    {
        return $query->where('expected_completion_date', '<', now()->toDateString())
            ->whereNotIn('status', ['completed', 'cancelled']);
    }

    /**
     * Scope for active work orders
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['assigned', 'in_progress']);
    }

    /**
     * Scope for completed work orders
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}