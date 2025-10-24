<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class BudgetTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'budget_id',
        'budget_allocation_id',
        'transaction_type',
        'category',
        'subcategory',
        'amount',
        'transaction_date',
        'description',
        'reference_type',
        'reference_id',
        'department_id',
        'pool_id',
        'project_id',
        'vehicle_id',
        'vendor_name',
        'invoice_number',
        'lpo_number',
        'payment_voucher',
        'receipt_url',
        'economic_code',
        'item_code',
        'funding_source',
        'status',
        'compliance_status',
        'approved_by',
        'approved_at',
        'created_by',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
            'approved_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    // Relationships
    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(BudgetAllocation::class, 'budget_allocation_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    // Scopes
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('transaction_type', $type);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByDepartment($query, int $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeByProject($query, int $projectId)
    {
        return $query->where('project_id', $projectId);
    }

    public function scopeByFundingSource($query, string $source)
    {
        return $query->where('funding_source', $source);
    }

    public function scopeCompliant($query)
    {
        return $query->where('compliance_status', 'compliant');
    }

    public function scopeNonCompliant($query)
    {
        return $query->where('compliance_status', 'non_compliant');
    }

    public function scopeForPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }

    public function scopeForQuarter($query, Budget $budget, int $quarter)
    {
        $quarterStart = $budget->start_date->copy()->addMonths(($quarter - 1) * 3);
        $quarterEnd = $quarterStart->copy()->addMonths(3)->subDay();
        
        return $query->whereBetween('transaction_date', [$quarterStart, $quarterEnd]);
    }

    // Accessors & Mutators
    public function getIsApprovedAttribute(): bool
    {
        return $this->status === 'approved';
    }

    public function getIsPendingAttribute(): bool
    {
        return $this->status === 'pending';
    }

    public function getIsCompliantAttribute(): bool
    {
        return $this->compliance_status === 'compliant';
    }

    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount, 2) . ' ' . ($this->budget->currency ?? 'KES');
    }

    public function getQuarterAttribute(): int
    {
        $budget = $this->budget;
        $monthsFromStart = $budget->start_date->diffInMonths($this->transaction_date);
        return min(4, intval($monthsFromStart / 3) + 1);
    }

    // Helper methods
    public function canBeModified(): bool
    {
        return in_array($this->status, ['pending', 'rejected']);
    }

    public function canBeApproved(): bool
    {
        return $this->status === 'pending';
    }

    public function approve(int $approverId): bool
    {
        if (!$this->canBeApproved()) {
            return false;
        }

        $this->update([
            'status' => 'approved',
            'approved_by' => $approverId,
            'approved_at' => now(),
        ]);

        // Update allocation spending
        $this->allocation->recordSpending($this->amount);

        return true;
    }

    public function reject(int $approverId, string $reason = null): bool
    {
        if (!$this->canBeApproved()) {
            return false;
        }

        $metadata = $this->metadata ?? [];
        $metadata['rejection_reason'] = $reason;
        $metadata['rejected_at'] = now()->toISOString();

        $this->update([
            'status' => 'rejected',
            'approved_by' => $approverId,
            'approved_at' => now(),
            'metadata' => $metadata,
        ]);

        // Release any committed amount
        if ($this->allocation) {
            $this->allocation->releaseCommitment($this->amount);
        }

        return true;
    }

    public function getComplianceIssues(): array
    {
        $issues = [];

        // Check for missing required fields
        if (empty($this->lpo_number) && $this->amount > 50000) {
            $issues[] = 'LPO number required for amounts above KES 50,000';
        }

        if (empty($this->payment_voucher) && $this->status === 'approved') {
            $issues[] = 'Payment voucher required for approved transactions';
        }

        if (empty($this->economic_code)) {
            $issues[] = 'Economic code is required for government compliance';
        }

        // Check for budget overrun
        if ($this->allocation && $this->allocation->is_over_budget) {
            $issues[] = 'Transaction causes budget allocation to exceed limit';
        }

        return $issues;
    }

    public function updateComplianceStatus(): void
    {
        $issues = $this->getComplianceIssues();
        
        $status = empty($issues) ? 'compliant' : 'non_compliant';
        
        if ($this->compliance_status !== $status) {
            $this->update(['compliance_status' => $status]);
        }
    }
}
