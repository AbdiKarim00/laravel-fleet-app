<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class DriverCompliance extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'category',
        'requirement_type',
        'status',
        'completion_date',
        'expiry_date',
        'notes',
        'document_path',
        'updated_by',
    ];

    protected $casts = [
        'completion_date' => 'date',
        'expiry_date' => 'date',
    ];

    /**
     * Get the driver that owns the compliance record
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the user who updated the compliance record
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope for compliant records
     */
    public function scopeCompliant($query)
    {
        return $query->where('status', 'compliant');
    }

    /**
     * Scope for expired records
     */
    public function scopeExpired($query)
    {
        return $query->where('status', 'expired')
                    ->orWhere(function($q) {
                        $q->where('status', 'compliant')
                          ->where('expiry_date', '<', Carbon::now());
                    });
    }

    /**
     * Scope for expiring soon
     */
    public function scopeExpiringSoon($query, int $days = 30)
    {
        $cutoffDate = Carbon::now()->addDays($days);
        return $query->where('status', 'compliant')
                    ->where('expiry_date', '<=', $cutoffDate)
                    ->where('expiry_date', '>=', Carbon::now());
    }

    /**
     * Scope for specific category
     */
    public function scopeCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Check if compliance record is currently valid
     */
    public function getIsValidAttribute(): bool
    {
        if ($this->status !== 'compliant') {
            return false;
        }

        if ($this->expiry_date && $this->expiry_date < Carbon::now()) {
            return false;
        }

        return true;
    }

    /**
     * Get days until expiry
     */
    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (!$this->expiry_date) {
            return null;
        }

        return Carbon::now()->diffInDays($this->expiry_date, false);
    }

    /**
     * Check if record is expiring soon
     */
    public function getIsExpiringSoonAttribute(): bool
    {
        $daysUntilExpiry = $this->days_until_expiry;
        return $daysUntilExpiry !== null && $daysUntilExpiry <= 30 && $daysUntilExpiry >= 0;
    }

    /**
     * Check if record is expired
     */
    public function getIsExpiredAttribute(): bool
    {
        if ($this->status === 'expired') {
            return true;
        }

        $daysUntilExpiry = $this->days_until_expiry;
        return $daysUntilExpiry !== null && $daysUntilExpiry < 0;
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        if ($this->is_expired) {
            return 'red';
        }

        if ($this->is_expiring_soon) {
            return 'yellow';
        }

        return match($this->status) {
            'compliant' => 'green',
            'pending' => 'orange',
            'non_compliant' => 'red',
            default => 'gray',
        };
    }

    /**
     * Get status display name
     */
    public function getStatusDisplayAttribute(): string
    {
        if ($this->is_expired) {
            return 'Expired';
        }

        if ($this->is_expiring_soon) {
            return 'Expiring Soon';
        }

        return match($this->status) {
            'compliant' => 'Compliant',
            'pending' => 'Pending',
            'non_compliant' => 'Non-Compliant',
            default => ucfirst($this->status),
        };
    }

    /**
     * Get requirement display name
     */
    public function getRequirementDisplayAttribute(): string
    {
        $categories = config('compliance.categories', []);
        
        if (isset($categories[$this->category]['requirements'][$this->requirement_type])) {
            return $categories[$this->category]['requirements'][$this->requirement_type];
        }

        return ucfirst(str_replace('_', ' ', $this->requirement_type));
    }

    /**
     * Mark as expired
     */
    public function markExpired(): void
    {
        $this->update([
            'status' => 'expired',
            'updated_by' => auth()->id(),
        ]);
    }

    /**
     * Renew compliance record
     */
    public function renew(array $data): void
    {
        $this->update([
            'status' => 'compliant',
            'completion_date' => $data['completion_date'] ?? Carbon::now(),
            'expiry_date' => $data['expiry_date'] ?? null,
            'notes' => $data['notes'] ?? $this->notes,
            'document_path' => $data['document_path'] ?? $this->document_path,
            'updated_by' => auth()->id(),
        ]);
    }
}