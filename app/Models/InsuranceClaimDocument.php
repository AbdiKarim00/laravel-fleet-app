<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class InsuranceClaimDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'insurance_claim_id',
        'document_type',
        'document_name',
        'file_path',
        'file_type',
        'file_size',
        'is_required',
        'is_verified',
        'uploaded_by',
        'verified_by',
        'verified_at',
        'verification_notes',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    // Document type constants
    public const TYPE_POLICE_REPORT = 'police_report';
    public const TYPE_INCIDENT_PHOTOS = 'incident_photos';
    public const TYPE_DAMAGE_ASSESSMENT = 'damage_assessment';
    public const TYPE_REPAIR_ESTIMATES = 'repair_estimates';
    public const TYPE_THIRD_PARTY_DETAILS = 'third_party_details';
    public const TYPE_WITNESS_STATEMENTS = 'witness_statements';
    public const TYPE_MEDICAL_REPORTS = 'medical_reports';
    public const TYPE_INSURANCE_CORRESPONDENCE = 'insurance_correspondence';
    public const TYPE_OTHER = 'other';

    public const DOCUMENT_TYPES = [
        self::TYPE_POLICE_REPORT => 'Police Report',
        self::TYPE_INCIDENT_PHOTOS => 'Incident Photos',
        self::TYPE_DAMAGE_ASSESSMENT => 'Damage Assessment',
        self::TYPE_REPAIR_ESTIMATES => 'Repair Estimates',
        self::TYPE_THIRD_PARTY_DETAILS => 'Third Party Details',
        self::TYPE_WITNESS_STATEMENTS => 'Witness Statements',
        self::TYPE_MEDICAL_REPORTS => 'Medical Reports',
        self::TYPE_INSURANCE_CORRESPONDENCE => 'Insurance Correspondence',
        self::TYPE_OTHER => 'Other Documents',
    ];

    // Relationships
    public function insuranceClaim(): BelongsTo
    {
        return $this->belongsTo(InsuranceClaim::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Methods
    public function verify(User $user, ?string $notes = null): void
    {
        $this->update([
            'is_verified' => true,
            'verified_by' => $user->id,
            'verified_at' => now(),
            'verification_notes' => $notes,
        ]);
    }

    public function getFileUrl(): string
    {
        return Storage::url($this->file_path);
    }

    public function getFileSizeFormatted(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function isImage(): bool
    {
        return in_array(strtolower($this->file_type), ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp']);
    }

    public function isPdf(): bool
    {
        return strtolower($this->file_type) === 'pdf';
    }

    // Scopes
    public function scopeByType($query, string $type)
    {
        return $query->where('document_type', $type);
    }

    public function scopeRequired($query)
    {
        return $query->where('is_required', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeUnverified($query)
    {
        return $query->where('is_verified', false);
    }
}