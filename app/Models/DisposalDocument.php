<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposalDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_disposal_id',
        'document_type',
        'document_name',
        'description',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'issued_by',
        'issue_date',
        'expiry_date',
        'compliance_requirements',
        'metadata',
        'status',
        'uploaded_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected $casts = [
        'compliance_requirements' => 'array',
        'metadata' => 'array',
        'issue_date' => 'datetime',
        'expiry_date' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    const DOCUMENT_TYPES = [
        'disposal_certificate' => 'Disposal Certificate',
        'valuation_report' => 'Valuation Report',
        'auction_receipt' => 'Auction Receipt',
        'transfer_document' => 'Transfer Document',
        'environmental_clearance' => 'Environmental Clearance',
        'insurance_clearance' => 'Insurance Clearance',
        'tax_clearance' => 'Tax Clearance',
        'compliance_certificate' => 'Compliance Certificate',
        'inspection_report' => 'Inspection Report',
        'other' => 'Other',
    ];

    const STATUSES = [
        'pending_review' => 'Pending Review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'expired' => 'Expired',
        'archived' => 'Archived',
    ];

    public function assetDisposal(): BelongsTo
    {
        return $this->belongsTo(AssetDisposal::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getDocumentTypeLabelAttribute(): string
    {
        return self::DOCUMENT_TYPES[$this->document_type] ?? ucfirst(str_replace('_', ' ', $this->document_type));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->expiry_date && $this->expiry_date->isBefore(now()->addDays(30));
    }

    public function getFileSizeFormattedAttribute(): string
    {
        if (!$this->file_size) return 'Unknown';

        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function scopePendingReview($query)
    {
        return $query->where('status', 'pending_review');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    public function scopeExpiringSoon($query)
    {
        return $query->where('expiry_date', '<=', now()->addDays(30))
                    ->where('expiry_date', '>', now());
    }

    public function scopeByType($query, $type)
    {
        return $query->where('document_type', $type);
    }
}