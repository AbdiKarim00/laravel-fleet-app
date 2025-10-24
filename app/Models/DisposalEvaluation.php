<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposalEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'evaluator_id',
        'evaluation_type',
        'inspection_notes',
        'condition_assessment',
        'estimated_repair_cost',
        'current_market_value',
        'recommendation',
        'recommendation_reason',
        'supporting_documents',
        'status',
        'evaluation_date',
        'next_evaluation_due',
    ];

    protected $casts = [
        'condition_assessment' => 'array',
        'supporting_documents' => 'array',
        'estimated_repair_cost' => 'decimal:2',
        'current_market_value' => 'decimal:2',
        'evaluation_date' => 'datetime',
        'next_evaluation_due' => 'datetime',
    ];

    const EVALUATION_TYPES = [
        'routine' => 'Routine Inspection',
        'emergency' => 'Emergency Assessment',
        'scheduled' => 'Scheduled Review',
        'incident' => 'Post-Incident Evaluation',
    ];

    const RECOMMENDATIONS = [
        'dispose' => 'Recommend Disposal',
        'repair' => 'Recommend Repair',
        'continue_use' => 'Continue Current Use',
        'reassign' => 'Reassign to Different Use',
    ];

    const STATUSES = [
        'pending' => 'Pending Review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'under_review' => 'Under Review',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function getEvaluationTypeLabelAttribute(): string
    {
        return self::EVALUATION_TYPES[$this->evaluation_type] ?? ucfirst($this->evaluation_type);
    }

    public function getRecommendationLabelAttribute(): string
    {
        return self::RECOMMENDATIONS[$this->recommendation] ?? ucfirst($this->recommendation);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getOverallConditionScoreAttribute(): float
    {
        if (!$this->condition_assessment) {
            return 0;
        }

        $scores = array_values($this->condition_assessment);
        return count($scores) > 0 ? array_sum($scores) / count($scores) : 0;
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->next_evaluation_due && $this->next_evaluation_due->isPast();
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeOverdue($query)
    {
        return $query->where('next_evaluation_due', '<', now());
    }

    public function scopeByRecommendation($query, $recommendation)
    {
        return $query->where('recommendation', $recommendation);
    }
}