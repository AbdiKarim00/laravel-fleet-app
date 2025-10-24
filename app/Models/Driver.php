<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Carbon\Carbon;

class Driver extends Model
{
    use HasFactory;

    public function performanceReviews()
    {
        return $this->hasMany(\App\Models\PerformanceReview::class);
    }

    /**
     * Get the current active assignment for this driver.
     */
    public function activeAssignment()
    {
        return $this->hasOne(Assignment::class, 'driver_id')
            ->active()
            ->latest('start_date');
    }

    public function documentRenewals(): MorphMany
    {
        return $this->morphMany(DocumentRenewal::class, 'renewable')
            ->where('document_type', 'license');
    }

    public function activeLicenseRenewal()
    {
        return $this->documentRenewals()
            ->where('status', 'pending')
            ->latest()
            ->first();
    }

    public function needsLicenseRenewal(): bool
    {
        if (!$this->license_expiry_date) {
            return true;
        }

        return $this->license_expiry_date->isPast() && !$this->activeLicenseRenewal();
    }

    protected $fillable = [
        'personal_number',
        'name',
        'license_number',
        'license_expiry_date',
        'license_class',
        'department',
        'rank',
        'phone',
        'email',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'license_document_path',
        'notes',
        'has_defensive_driving',
        'has_first_aid',
        'tax_pin',
        'id_number',
        'gender',
        'age',
        'birth_date',
        'designation',
        'job_group',
        'special_need',
        'date_hired',
        'employment_type',
        'work_county',
        'deployment',
        'vote_name',
        'sub_vote_name',
        'head_name',
        'sub_head_name',
        'remarks',
        'project_id',
        'user_id',
        'is_active',
        // Transport Officer fields
        'ntsa_compliance_status',
        'last_training_date',
        'performance_rating',
        'driving_hours_current_period',
        'driving_hours_limit_daily',
        'driving_hours_limit_weekly',
        'last_medical_checkup',
        'medical_certificate_expiry',
        'defensive_driving_expiry',
        'first_aid_expiry',
        'incident_count_ytd',
        'safety_score',
        'fuel_efficiency_rating',
        'on_time_performance',
        'vehicle_inspection_certified',
        'emergency_response_trained',
        'last_performance_review',
        'next_training_due',
        'compliance_notes',
        'disciplinary_actions',
        'commendations',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'license_expiry' => 'date',
            'birth_date' => 'date',
            'date_hired' => 'date',
            'date_of_birth' => 'date',
            'employment_date' => 'date',
            'license_issue_date' => 'date',
            'medical_certificate_expiry' => 'date',
            'deactivation_date' => 'date',
            'has_defensive_driving' => 'boolean',
            'has_first_aid' => 'boolean',
            'special_need' => 'boolean',
            'age' => 'integer',
            // Transport Officer field casts
            'last_training_date' => 'date',
            'performance_rating' => 'decimal:2',
            'driving_hours_current_period' => 'decimal:2',
            'driving_hours_limit_daily' => 'decimal:2',
            'driving_hours_limit_weekly' => 'decimal:2',
            'last_medical_checkup' => 'date',
            'defensive_driving_expiry' => 'date',
            'first_aid_expiry' => 'date',
            'incident_count_ytd' => 'integer',
            'safety_score' => 'decimal:2',
            'fuel_efficiency_rating' => 'decimal:2',
            'on_time_performance' => 'decimal:2',
            'vehicle_inspection_certified' => 'boolean',
            'emergency_response_trained' => 'boolean',
            'last_performance_review' => 'date',
            'next_training_due' => 'date',
            'disciplinary_actions' => 'array',
            'commendations' => 'array',
        ];
    }

    // License class constants
    public const LICENSE_CLASS_A = 'A';
    public const LICENSE_CLASS_B = 'B';
    public const LICENSE_CLASS_C = 'C';
    public const LICENSE_CLASS_D = 'D';
    public const LICENSE_CLASS_E = 'E';

    public const LICENSE_CLASSES = [
        self::LICENSE_CLASS_A => 'Class A - Heavy Trucks, Tractor-Trailers',
        self::LICENSE_CLASS_B => 'Class B - Large Trucks, Buses',
        self::LICENSE_CLASS_C => 'Class C - Regular Cars, Small Trucks',
        self::LICENSE_CLASS_D => 'Class D - Motorcycles',
        self::LICENSE_CLASS_E => 'Class E - Commercial Vehicles',
    ];

    // Employment type constants
    public const EMPLOYMENT_PERMANENT = 'permanent';
    public const EMPLOYMENT_CONTRACT = 'contract';
    public const EMPLOYMENT_TEMPORARY = 'temporary';

    public const EMPLOYMENT_TYPES = [
        self::EMPLOYMENT_PERMANENT => 'Permanent',
        self::EMPLOYMENT_CONTRACT => 'Contract',
        self::EMPLOYMENT_TEMPORARY => 'Temporary',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(Assignment::class)->active();
    }

    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(DriverEmergencyContact::class);
    }

    public function primaryEmergencyContact()
    {
        return $this->hasOne(DriverEmergencyContact::class)->where('is_primary', true);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DriverDocument::class);
    }

    /**
     * Get the driver's violations
     */
    public function violations(): HasMany
    {
        return $this->hasMany(DriverViolation::class);
    }

    /**
     * Get the driver's accidents
     */
    public function accidents(): HasMany
    {
        return $this->hasMany(DriverAccident::class);
    }

    // License-related relationships removed - clean slate



    /**
     * Get the driver's performance improvement plans
     */
    public function performanceImprovements(): HasMany
    {
        return $this->hasMany(PerformanceImprovement::class);
    }

    /**
     * Get the driver's availability records
     */
    public function driverAvailability(): HasMany
    {
        return $this->hasMany(DriverAvailability::class);
    }

    /**
     * Get the driver's current availability
     */
    public function currentAvailability()
    {
        return $this->hasOne(DriverAvailability::class)
            ->where('start_date', '<=', now())
            ->where(function($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now());
            })
            ->latest('start_date');
    }

    /**
     * Get assignment requests for this driver
     */
    public function assignmentRequests(): HasMany
    {
        return $this->hasMany(AssignmentRequest::class);
    }

    /**
     * Get the driver's compliance records
     */
    public function driverCompliance(): HasMany
    {
        return $this->hasMany(DriverCompliance::class);
    }

    /**
     * Get the driver's certifications
     */
    public function driverCertifications(): HasMany
    {
        return $this->hasMany(DriverCertification::class);
    }

    /**
     * Get the driver's training records
     */
    public function driverTrainings(): HasMany
    {
        return $this->hasMany(DriverTraining::class);
    }

    /**
     * Get the driver's compliance alerts
     */
    public function complianceAlerts(): HasMany
    {
        return $this->hasMany(ComplianceAlert::class);
    }

    public function performanceRecords(): HasMany
    {
        return $this->hasMany(PerformanceRecord::class);
    }

    public function fuelLogs(): HasMany
    {
        return $this->hasMany(FuelLog::class);
    }

    // Transport Officer relationships
    public function fuelCards(): HasMany
    {
        return $this->hasMany(FuelCard::class, 'assigned_to_id')
                    ->where('assigned_to_type', 'driver');
    }

    public function fuelTransactions(): HasMany
    {
        return $this->hasMany(FuelTransaction::class);
    }

    public function complianceRecords(): HasMany
    {
        return $this->hasMany(ComplianceAlert::class, 'entity_id')
                    ->where('entity_type', 'driver');
    }

    public function performanceMetrics(): HasMany
    {
        return $this->hasMany(PerformanceMetric::class);
    }

    // License tracking methods
    public function isLicenseExpired(): bool
    {
        return $this->license_expiry && $this->license_expiry->isPast();
    }

    public function isLicenseExpiringSoon(int $days = 30): bool
    {
        return $this->license_expiry &&
               $this->license_expiry->isFuture() &&
               $this->license_expiry->diffInDays(now()) <= $days;
    }

    public function getDaysUntilLicenseExpiry(): ?int
    {
        return $this->license_expiry ? now()->diffInDays($this->license_expiry, false) : null;
    }

    public function getLicenseStatusAttribute(): string
    {
        if (!$this->license_expiry) {
            return 'unknown';
        }

        if ($this->isLicenseExpired()) {
            return 'expired';
        }

        if ($this->isLicenseExpiringSoon()) {
            return 'expiring_soon';
        }

        return 'valid';
    }

    public function getLicenseClassLabelAttribute(): string
    {
        return self::LICENSE_CLASSES[$this->license_class] ?? 'Unknown';
    }

    public function getEmploymentTypeLabelAttribute(): string
    {
        return self::EMPLOYMENT_TYPES[$this->employment_type] ?? 'Unknown';
    }

    public function getFullNameAttribute(): string
    {
        return $this->name;
    }

    public function getYearsOfServiceAttribute(): ?int
    {
        return $this->date_hired ? $this->date_hired->diffInYears(now()) : null;
    }

    public function getCurrentVehicleAttribute(): ?Vehicle
    {
        return $this->vehicles()->first();
    }

    public function hasValidLicense(): bool
    {
        return $this->license_number &&
               $this->license_expiry &&
               !$this->isLicenseExpired();
    }

    public function canDriveVehicleClass(string $requiredClass): bool
    {
        if (!$this->hasValidLicense()) {
            return false;
        }

        // Simple class hierarchy check (can be expanded)
        $classHierarchy = [
            self::LICENSE_CLASS_A => [self::LICENSE_CLASS_A, self::LICENSE_CLASS_B, self::LICENSE_CLASS_C],
            self::LICENSE_CLASS_B => [self::LICENSE_CLASS_B, self::LICENSE_CLASS_C],
            self::LICENSE_CLASS_C => [self::LICENSE_CLASS_C],
            self::LICENSE_CLASS_D => [self::LICENSE_CLASS_D],
            self::LICENSE_CLASS_E => [self::LICENSE_CLASS_E],
        ];

        return in_array($requiredClass, $classHierarchy[$this->license_class] ?? []);
    }

    // Transport Officer methods
    public function isNTSACompliant(): bool
    {
        return $this->ntsa_compliance_status === 'compliant' &&
               $this->hasValidLicense() &&
               !$this->hasExceededDrivingHours();
    }

    public function hasExceededDrivingHours(): bool
    {
        if (!$this->driving_hours_limit_daily) {
            return false;
        }

        return $this->driving_hours_current_period > $this->driving_hours_limit_daily;
    }

    public function isTrainingDue(): bool
    {
        if (!$this->next_training_due) {
            return $this->last_training_date ?
                $this->last_training_date <= now()->subYear() : true;
        }

        return $this->next_training_due <= now()->addDays(30);
    }

    public function isMedicalCertificateExpiring(): bool
    {
        if (!$this->medical_certificate_expiry) {
            return false;
        }

        return $this->medical_certificate_expiry <= now()->addDays(30);
    }

    public function isDefensiveDrivingExpiring(): bool
    {
        if (!$this->defensive_driving_expiry) {
            return false;
        }

        return $this->defensive_driving_expiry <= now()->addDays(30);
    }

    public function isFirstAidExpiring(): bool
    {
        if (!$this->first_aid_expiry) {
            return false;
        }

        return $this->first_aid_expiry <= now()->addDays(30);
    }

    public function getOverallComplianceStatusAttribute(): string
    {
        $issues = [];

        if ($this->isLicenseExpired() || $this->isLicenseExpiringSoon()) {
            $issues[] = 'license';
        }

        if ($this->isMedicalCertificateExpiring()) {
            $issues[] = 'medical';
        }

        if ($this->isDefensiveDrivingExpiring()) {
            $issues[] = 'defensive_driving';
        }

        if ($this->isFirstAidExpiring()) {
            $issues[] = 'first_aid';
        }

        if ($this->hasExceededDrivingHours()) {
            $issues[] = 'driving_hours';
        }

        if (empty($issues)) {
            return 'compliant';
        }

        return in_array('license', $issues) || in_array('driving_hours', $issues) ?
            'non_compliant' : 'warning';
    }

    public function getPerformanceScoreAttribute(): float
    {
        $scores = [];

        if ($this->safety_score) {
            $scores[] = $this->safety_score;
        }

        if ($this->fuel_efficiency_rating) {
            $scores[] = $this->fuel_efficiency_rating;
        }

        if ($this->on_time_performance) {
            $scores[] = $this->on_time_performance;
        }

        if ($this->performance_rating) {
            $scores[] = $this->performance_rating;
        }

        return empty($scores) ? 0 : array_sum($scores) / count($scores);
    }

    public function updateDrivingHours(float $hours): void
    {
        $this->driving_hours_current_period += $hours;

        if ($this->hasExceededDrivingHours()) {
            $this->ntsa_compliance_status = 'non_compliant';
        }

        $this->save();
    }

    public function resetDrivingHours(): void
    {
        $this->driving_hours_current_period = 0;
        $this->save();
    }

    public function recordIncident(string $type, string $description): void
    {
        $this->incident_count_ytd += 1;

        // Update safety score based on incident
        if ($this->safety_score) {
            $this->safety_score = max(0, $this->safety_score - 5);
        }

        $this->save();
    }

    public function addCommendation(string $description, ?Carbon $date = null): void
    {
        $commendations = $this->commendations ?? [];
        $commendations[] = [
            'description' => $description,
            'date' => ($date ?? now())->toDateString(),
        ];

        $this->commendations = $commendations;

        // Improve safety score for commendations
        if ($this->safety_score) {
            $this->safety_score = min(100, $this->safety_score + 2);
        }

        $this->save();
    }

    public function addDisciplinaryAction(string $action, string $reason, ?Carbon $date = null): void
    {
        $actions = $this->disciplinary_actions ?? [];
        $actions[] = [
            'action' => $action,
            'reason' => $reason,
            'date' => ($date ?? now())->toDateString(),
        ];

        $this->disciplinary_actions = $actions;

        // Reduce safety score for disciplinary actions
        if ($this->safety_score) {
            $this->safety_score = max(0, $this->safety_score - 10);
        }

        $this->save();
    }

    public function getCertificationStatusAttribute(): array
    {
        return [
            'defensive_driving' => [
                'has_certification' => $this->has_defensive_driving,
                'expiry_date' => $this->defensive_driving_expiry,
                'is_expiring' => $this->isDefensiveDrivingExpiring(),
                'status' => $this->has_defensive_driving && !$this->isDefensiveDrivingExpiring() ? 'valid' : 'expired_or_missing',
            ],
            'first_aid' => [
                'has_certification' => $this->has_first_aid,
                'expiry_date' => $this->first_aid_expiry,
                'is_expiring' => $this->isFirstAidExpiring(),
                'status' => $this->has_first_aid && !$this->isFirstAidExpiring() ? 'valid' : 'expired_or_missing',
            ],
            'vehicle_inspection' => [
                'has_certification' => $this->vehicle_inspection_certified,
                'status' => $this->vehicle_inspection_certified ? 'valid' : 'missing',
            ],
            'emergency_response' => [
                'has_certification' => $this->emergency_response_trained,
                'status' => $this->emergency_response_trained ? 'valid' : 'missing',
            ],
        ];
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeWithValidLicense($query)
    {
        return $query->whereNotNull('license_number')
                    ->whereNotNull('license_expiry')
                    ->where('license_expiry', '>', now());
    }

    public function scopeWithExpiredLicense($query)
    {
        return $query->whereNotNull('license_expiry')
                    ->where('license_expiry', '<=', now());
    }

    public function scopeWithExpiringSoonLicense($query, int $days = 30)
    {
        return $query->whereNotNull('license_expiry')
                    ->where('license_expiry', '>', now())
                    ->where('license_expiry', '<=', now()->addDays($days));
    }

    public function scopeByProject($query, $projectId)
    {
        return $query->where('project_id', $projectId);
    }

    public function scopeByDepartment($query, string $department)
    {
        return $query->where('department', $department);
    }

    public function scopeByLicenseClass($query, string $licenseClass)
    {
        return $query->where('license_class', $licenseClass);
    }

    public function scopeAvailable($query)
    {
        return $query->whereDoesntHave('vehicles');
    }

    public function scopeAssigned($query)
    {
        return $query->whereHas('vehicles');
    }

    // Transport Officer scopes
    public function scopeNTSACompliant($query)
    {
        return $query->where('ntsa_compliance_status', 'compliant')
                    ->withValidLicense()
                    ->where(function ($q) {
                        $q->whereNull('driving_hours_limit_daily')
                          ->orWhereRaw('driving_hours_current_period <= driving_hours_limit_daily');
                    });
    }

    public function scopeNonCompliant($query)
    {
        return $query->where(function ($q) {
            $q->where('ntsa_compliance_status', '!=', 'compliant')
              ->orWhereHas('licenseAlerts')
              ->orWhereRaw('driving_hours_current_period > driving_hours_limit_daily');
        });
    }

    public function scopeTrainingDue($query)
    {
        return $query->where(function ($q) {
            $q->where('next_training_due', '<=', now()->addDays(30))
              ->orWhere(function ($subQ) {
                  $subQ->whereNull('next_training_due')
                       ->where('last_training_date', '<=', now()->subYear());
              })
              ->orWhere(function ($subQ) {
                  $subQ->whereNull('next_training_due')
                       ->whereNull('last_training_date');
              });
        });
    }

    public function scopeCertificationExpiring($query)
    {
        return $query->where(function ($q) {
            $q->where('defensive_driving_expiry', '<=', now()->addDays(30))
              ->orWhere('first_aid_expiry', '<=', now()->addDays(30))
              ->orWhere('medical_certificate_expiry', '<=', now()->addDays(30));
        });
    }

    public function scopeHighPerformance($query, float $threshold = 80.0)
    {
        return $query->where('performance_rating', '>=', $threshold)
                    ->where('safety_score', '>=', $threshold);
    }

    public function scopeLowPerformance($query, float $threshold = 60.0)
    {
        return $query->where(function ($q) use ($threshold) {
            $q->where('performance_rating', '<', $threshold)
              ->orWhere('safety_score', '<', $threshold)
              ->orWhere('incident_count_ytd', '>', 3);
        });
    }

    public function scopeWithFuelCard($query)
    {
        return $query->whereHas('fuelCards', function ($q) {
            $q->where('status', 'active');
        });
    }

    public function scopeRecentlyTrained($query, int $days = 90)
    {
        return $query->where('last_training_date', '>=', now()->subDays($days));
    }

    public function scopeExceededDrivingHours($query)
    {
        return $query->whereNotNull('driving_hours_limit_daily')
                    ->whereRaw('driving_hours_current_period > driving_hours_limit_daily');
    }

    /**
     * Get current active assignment
     */
    public function currentAssignment()
    {
        return $this->hasOne(VehicleAssignment::class)
            ->where('status', VehicleAssignment::STATUS_ACTIVE);
    }

    /**
     * Get all assignments for this driver
     */
    public function vehicleAssignments()
    {
        return $this->hasMany(VehicleAssignment::class);
    }}
