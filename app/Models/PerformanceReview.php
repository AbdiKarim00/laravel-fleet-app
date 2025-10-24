<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'assignment_id', // for linking to a trip/assignment (future-proof)
        'review_type',   // for distinguishing supervisor/user reviews (future-proof)
        'review_period_start',
        'review_period_end',
        'overall_score',
        'category_scores',
        'strengths',
        'improvement_areas',
        'goals',
        'supervisor_comments',
        'driver_comments',
        'reviewer_id',
        'status',
        'completed_at',
        'driver_acknowledged_at',
    ];

    protected $casts = [
        'review_period_start' => 'date',
        'review_period_end' => 'date',
        'overall_score' => 'float',
        'category_scores' => 'array',
        'strengths' => 'array',
        'improvement_areas' => 'array',
        'goals' => 'array',
        'completed_at' => 'datetime',
        'driver_acknowledged_at' => 'datetime',
    ];

    /**
     * Get the driver that owns the review
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the reviewer (supervisor)
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * Scope for completed reviews
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for pending reviews
     */
    public function scopePending($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Get review period in human readable format
     */
    public function getReviewPeriodAttribute(): string
    {
        return $this->review_period_start->format('M Y') . ' - ' . $this->review_period_end->format('M Y');
    }

    /**
     * Get performance grade based on score
     */
    public function getPerformanceGradeAttribute(): string
    {
        return match(true) {
            $this->overall_score >= 90 => 'Excellent',
            $this->overall_score >= 80 => 'Good',
            $this->overall_score >= 70 => 'Satisfactory',
            $this->overall_score >= 60 => 'Needs Improvement',
            default => 'Unsatisfactory'
        };
    }

    /**
     * Get grade color for UI
     */
    public function getGradeColorAttribute(): string
    {
        return match(true) {
            $this->overall_score >= 90 => 'green',
            $this->overall_score >= 80 => 'blue',
            $this->overall_score >= 70 => 'yellow',
            $this->overall_score >= 60 => 'orange',
            default => 'red'
        };
    }

    /**
     * Check if review is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'draft' && $this->created_at->addDays(30)->isPast();
    }

    /**
     * Mark review as completed
     */
    public function markCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark as acknowledged by driver
     */
    public function markAcknowledged(): void
    {
        $this->update([
            'driver_acknowledged_at' => now(),
        ]);
    }
}
