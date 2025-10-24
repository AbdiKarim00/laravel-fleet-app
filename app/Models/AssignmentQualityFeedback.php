<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentQualityFeedback extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'service_rating',
        'driver_rating',
        'vehicle_rating',
        'overall_satisfaction',
        'feedback_comments',
        'improvement_suggestions',
        'would_recommend',
        'submitted_by',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'service_rating' => 'integer',
            'driver_rating' => 'integer',
            'vehicle_rating' => 'integer',
            'overall_satisfaction' => 'integer',
            'would_recommend' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * Get the assignment this feedback belongs to.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * Get the user who submitted this feedback.
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}