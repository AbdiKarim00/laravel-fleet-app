<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class DriverCertification extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'certification_type',
        'certification_name',
        'issuing_authority',
        'certification_number',
        'issue_date',
        'expiry_date',
        'status',
        'document_path',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
    ];

    /**
     * Get the driver that owns the certification
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the user who updated the certification
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope for active certifications
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for expired certifications
     */
    public function scopeExpired($query)
    {
        return $query->where('status', 'expired')
                    ->orWhere(function($q) {
                        $q->where('status', 'active')
                          ->where('expiry_date', '<', Carbon::now());
                    });
    }

    /**
     * Scope for expiring soon
     */
    public function scopeExpiringSoon($query, int $days = 30)
    {
        $cutoffDate = Carbon::now()->addDays($days);
        return $query->where('status', 'active')
                    ->where('expiry_date', '<=', $cutoffDate)
                    ->where('expiry_date', '>=', Carbon::now());
    }

    /**
     * Scope for specific certification type
     */
    public function scopeType($query, string $type)
    {
        return $query->where('certification_type', $type);
    }

    /**
     * Check if certification is currently valid
     */
    public function getIsValidAttribute(): bool
    {
        if ($this->status !== 'active') {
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
     * Check if certification is expiring soon
     */
    public function getIsExpiringSoonAttribute(): bool
    {
        $daysUntilExpiry = $this->days_until_expiry;
        return $daysUntilExpiry !== null && $daysUntilExpiry <= 30 && $daysUntilExpiry >= 0;
    }

    /**
     * Check if certification is expired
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
            'active' => 'green',
            'suspended' => 'orange',
            'revoked' => 'red',
            'expired' => 'red',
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
            'active' => 'Active',
            'suspended' => 'Suspended',
            'revoked' => 'Revoked',
            'expired' => 'Expired',
            default => ucfirst($this->status),
        };
    }

    /**
     * Get certification validity period in years
     */
    public function getValidityPeriodAttribute(): ?float
    {
        if (!$this->issue_date || !$this->expiry_date) {
            return null;
        }

        return $this->issue_date->diffInYears($this->expiry_date);
    }

    /**
     * Check if certification is permanent (no expiry)
     */
    public function getIsPermanentAttribute(): bool
    {
        return $this->expiry_date === null;
    }

    /**
     * Mark certification as expired
     */
    public function markExpired(): void
    {
        $this->update([
            'status' => 'expired',
            'updated_by' => auth()->id(),
        ]);
    }

    /**
     * Renew certification
     */
    public function renew(array $data): void
    {
        $this->update([
            'status' => 'active',
            'issue_date' => $data['issue_date'] ?? Carbon::now(),
            'expiry_date' => $data['expiry_date'],
            'certification_number' => $data['certification_number'] ?? $this->certification_number,
            'document_path' => $data['document_path'] ?? $this->document_path,
            'notes' => $data['notes'] ?? $this->notes,
            'updated_by' => auth()->id(),
        ]);
    }

    /**
     * Suspend certification
     */
    public function suspend(string $reason = null): void
    {
        $this->update([
            'status' => 'suspended',
            'notes' => $reason ? "Suspended: {$reason}" : $this->notes,
            'updated_by' => auth()->id(),
        ]);
    }

    /**
     * Revoke certification
     */
    public function revoke(string $reason = null): void
    {
        $this->update([
            'status' => 'revoked',
            'notes' => $reason ? "Revoked: {$reason}" : $this->notes,
            'updated_by' => auth()->id(),
        ]);
    }
}