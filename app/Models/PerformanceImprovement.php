<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class PerformanceImprovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'title',
        'description',
        'improvement_areas',
        'goals',
        'action_items',
        'target_completion_date',
        'actual_completion_date',
        'assigned_supervisor',
        'status',
        'progress_notes',
        'completion_notes',
        'created_by',
        'completed_by',
    ];

    protected $casts = [
        'improvement_areas' => 'array',
        'goals' => 'array',
        'action_items' => 'array',
        'target_completion_date' => 'date',
        'actual_completion_date' => 'date',
        'progress_notes' => 'array',
    ];

    /**
     * Get the driver that owns the improvement plan
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the assigned supervisor
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_supervisor');
    }

    /**
     * Get the user who created the plan
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who completed the plan
     */
    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * Scope for active plans
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for completed plans
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for overdue plans
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'active')
                    ->where('target_completion_date', '<', Carbon::now());
    }

    /**
     * Check if plan is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'active' && $this->target_completion_date < Carbon::now();
    }

    /**
     * Get days until target completion
     */
    public function getDaysUntilTargetAttribute(): int
    {
        if ($this->status !== 'active') {
            return 0;
        }
        
        return Carbon::now()->diffInDays($this->target_completion_date, false);
    }

    /**
     * Get completion percentage based on action items
     */
    public function getCompletionPercentageAttribute(): int
    {
        if (empty($this->action_items)) {
            return 0;
        }

        $completedItems = collect($this->action_items)->where('completed', true)->count();
        $totalItems = count($this->action_items);

        return $totalItems > 0 ? round(($completedItems / $totalItems) * 100) : 0;
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'active' => $this->is_overdue ? 'red' : 'blue',
            'completed' => 'green',
            'cancelled' => 'gray',
            default => 'gray',
        };
    }

    /**
     * Add progress note
     */
    public function addProgressNote(string $note): void
    {
        $notes = $this->progress_notes ?? [];
        $notes[] = [
            'note' => $note,
            'added_by' => auth()->id(),
            'added_at' => now()->toISOString(),
        ];

        $this->update(['progress_notes' => $notes]);
    }

    /**
     * Update action item status
     */
    public function updateActionItem(int $index, array $updates): void
    {
        $actionItems = $this->action_items;
        
        if (isset($actionItems[$index])) {
            $actionItems[$index] = array_merge($actionItems[$index], $updates);
            $this->update(['action_items' => $actionItems]);
        }
    }

    /**
     * Mark plan as completed
     */
    public function markCompleted(string $completionNotes = null): void
    {
        $this->update([
            'status' => 'completed',
            'actual_completion_date' => Carbon::now(),
            'completion_notes' => $completionNotes,
            'completed_by' => auth()->id(),
        ]);
    }
}