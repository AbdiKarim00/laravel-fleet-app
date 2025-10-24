<?php

namespace App\Models;

use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use App\Models\VehicleDocument;

class Vehicle extends Model
{
    use HasFactory, Auditable, SoftDeletes;

    // Asset condition constants - must match the database enum values exactly
    public const CONDITION_SERVICEABLE = 'SERVICEABLE';
    public const CONDITION_UNSERVICEABLE = 'UNSERVICEABLE';
    public const CONDITION_MARKED_FOR_DISPOSAL = 'MARKED FOR DISPOSAL'; // Note the space, not underscore
    public const CONDITION_UNKNOWN = 'UNKNOWN';

    public const CONDITIONS = [
        self::CONDITION_SERVICEABLE => 'Serviceable',
        self::CONDITION_UNSERVICEABLE => 'Unserviceable',
        self::CONDITION_MARKED_FOR_DISPOSAL => 'Marked for Disposal',
        self::CONDITION_UNKNOWN => 'Unknown',
    ];

    // Status constants
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_MAINTENANCE = 'MAINTENANCE';
    public const STATUS_OUT_OF_SERVICE = 'OUT_OF_SERVICE';
    public const STATUS_DISPOSED = 'DISPOSED';
    public const STATUS_NON_COMPLIANT = 'NON_COMPLIANT';
    


    protected $fillable = [
        'registration_number',
        'engine_number',
        'chassis_number',
        'make_model',
        'type',
        'year_of_purchase',
        'financed_by',
        'tag_number',
        'pv_number',
        'insurance_expiry_date',
        'insurance_provider',
        'original_location',
        'current_location',
        'replacement_date',
        'amount',
        'depreciation_rate',
        'annual_depreciation',
        'accumulated_depreciation',
        'net_book_value',
        'date_of_disposal',
        'disposal_value',
        'responsible_officer',
        'asset_condition',
        'has_log_book',
        'notes',
        'pool_id',
        'driver_id',
        'project_id',
        'required_license_classes',
        'required_certifications',
        'requires_defensive_driving',
        'requires_first_aid',
        'minimum_experience_months',
        'minimum_age',
        'special_requirements',
        'last_maintenance_date',
        'current_mileage',
        'next_service_mileage',
        'status',
        'condition',
        'assigned_driver_id',
        'assigned_to_department_id',
        'next_maintenance_due',
        'maintenance_cost_ytd',
        'last_inspection_date',
        'next_inspection_due',
        'insurance_expiry_date',
        'compliance_status',
        'safety_equipment_status',
        'fuel_card_assigned',
        'fuel_consumption_avg',
        'mileage_current',
        'mileage_last_service',
        'service_interval_km',
        'service_interval_months',
        'maintenance_notes',
        'disposal_reason',
        'disposal_approved_by',
        'metadata',
    ];

    protected $casts = [
        'replacement_date' => 'date',
        'date_of_disposal' => 'date',
        'amount' => 'decimal:2',
        'depreciation_rate' => 'decimal:2',
        'annual_depreciation' => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'net_book_value' => 'decimal:2',
        'disposal_value' => 'decimal:2',
        'has_log_book' => 'boolean',
        'year_of_purchase' => 'integer',
        'required_license_classes' => 'array',
        'required_certifications' => 'array',
        'requires_defensive_driving' => 'boolean',
        'requires_first_aid' => 'boolean',
        'minimum_experience_months' => 'integer',
        'minimum_age' => 'integer',
        'special_requirements' => 'array',
        'maintenance_cost_ytd' => 'decimal:2',
        'metadata' => 'array',
    ];





    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    /**
     * Get all documents for this vehicle.
     */
    public function documents()
    {
        return $this->hasMany(VehicleDocument::class);
    }

    /**
     * Get registration documents for this vehicle.
     */
    public function registrationDocuments()
    {
        return $this->hasMany(VehicleDocument::class)
            ->where('document_type', VehicleDocument::TYPE_REGISTRATION);
    }

    /**
     * Get insurance documents for this vehicle.
     */
    public function insuranceDocuments()
    {
        return $this->hasMany(VehicleDocument::class)
            ->where('document_type', VehicleDocument::TYPE_INSURANCE);
    }

    /**
     * Get inspection documents for this vehicle.
     */
    public function inspectionDocuments()
    {
        return $this->hasMany(VehicleDocument::class)
            ->where('document_type', VehicleDocument::TYPE_INSPECTION);
    }

    /**
     * Get maintenance documents for this vehicle.
     */
    public function maintenanceDocuments()
    {
        return $this->hasMany(VehicleDocument::class)
            ->where('document_type', VehicleDocument::TYPE_MAINTENANCE);
    }

    /**
     * Get the driver assigned to this vehicle.
     */
    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get all assignments for this vehicle.
     */
    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }
    
    /**
     * Get the current active assignment for this vehicle.
     */
    public function activeAssignment()
    {
        return $this->hasOne(Assignment::class, 'vehicle_id')
            ->active()
            ->latest('start_date');
    }

    public function needsInsuranceRenewal(): bool
    {
        if (!$this->insurance_expiry_date) {
            return true;
        }

        return $this->insurance_expiry_date->isPast() && !$this->activeInsuranceRenewal();
    }

    /**
     * Get the pool this vehicle belongs to.
     */
    public function pool()
    {
        return $this->belongsTo(Pool::class);
    }

    /**
     * Get the project this vehicle is assigned to.
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }



    /**
     * Get the maintenance jobs scheduled for this vehicle.
     */
    public function maintenanceJobs(): HasMany
    {
        return $this->hasMany(MaintenanceJob::class);
    }

    /**
     * Get the maintenance records for this vehicle.
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    /**
     * Get the maintenance schedules for this vehicle.
     */
    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    /**
     * Get the fuel logs for this vehicle.
     * Note: FuelLog model may not exist yet, this is a placeholder
     */
    public function fuelLogs(): HasMany
    {
        return $this->hasMany(FuelLog::class);
    }



    /**
     * Get all expired documents.
     */
    public function expiredDocuments()
    {
        return $this->documents()
            ->where('status', self::DOCUMENT_STATUS_EXPIRED);
    }

    /**
     * Get all documents that are expiring soon (within 30 days).
     */
    public function expiringSoonDocuments($days = 30)
    {
        return $this->documents()
            ->where('expiry_date', '>=', now())
            ->where('expiry_date', '<=', now()->addDays($days))
            ->where('status', '!=', self::DOCUMENT_STATUS_EXPIRED);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /**
     * Scope a query to only include vehicles with expired documents.
     */
    public function scopeHasExpiredDocuments($query)
    {
        return $query->whereHas('documents', function ($q) {
            $q->where('expiry_date', '<', now())
              ->where('status', '!=', self::DOCUMENT_STATUS_EXPIRED);
        });
    }

    /**
     * Scope a query to only include vehicles with documents expiring soon.
     */
    public function scopeHasDocumentsExpiringSoon($query, $days = 30)
    {
        return $query->whereHas('documents', function ($q) use ($days) {
            $q->where('expiry_date', '>=', now())
              ->where('expiry_date', '<=', now()->addDays($days))
              ->whereNotIn('status', [self::DOCUMENT_STATUS_EXPIRED, self::DOCUMENT_STATUS_EXPIRING_SOON]);
        });
    }

    /**
     * Scope a query to only include vehicles with valid registration.
     */
    public function scopeHasValidRegistration($query)
    {
        return $query->whereHas('documents', function ($q) {
            $q->where('document_type', self::DOCUMENT_TYPE_REGISTRATION)
              ->where('status', VehicleDocument::STATUS_ACTIVE)
              ->where('expiry_date', '>=', now());
        });
    }

    /**
     * Scope a query to only include vehicles with valid insurance.
     */
    public function scopeHasValidInsurance($query)
    {
        return $query->whereHas('documents', function ($q) {
            $q->where('document_type', self::DOCUMENT_TYPE_INSURANCE)
              ->where('status', VehicleDocument::STATUS_ACTIVE)
              ->where('expiry_date', '>=', now());
        });
    }

    /**
     * Scope a query to only include vehicles with valid inspection.
     */
    public function scopeHasValidInspection($query)
    {
        return $query->whereHas('inspectionDocuments', function ($q) {
            $q->where('status', self::DOCUMENT_STATUS_APPROVED)
                ->where('expiry_date', '>=', now());
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS & MUTATORS
    |--------------------------------------------------------------------------
    */

    /**
     * Get the document status summary.
     */
    public function getDocumentStatusAttribute()
    {
        $documents = $this->documents()
            ->selectRaw('document_type, status, count(*) as count')
            ->groupBy('document_type', 'status')
            ->get();

        $statuses = [];
        foreach ($documents as $doc) {
            if (!isset($statuses[$doc->document_type])) {
                $statuses[$doc->document_type] = [];
            }
            $statuses[$doc->document_type][$doc->status] = $doc->count;
        }

        return $statuses;
    }

    /**
     * Get the document type counts.
     */
    public function getDocumentTypeCountsAttribute()
    {
        return $this->documents()
            ->selectRaw('document_type, count(*) as count')
            ->groupBy('document_type')
            ->pluck('count', 'document_type');
    }

    /**
     * Get the document status counts.
     */
    public function getDocumentStatusCountsAttribute()
    {
        return $this->documents()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');
    }

    /**
     * Get all expiring documents (within the next 30 days).
     */
    public function getExpiringDocumentsAttribute()
    {
        return $this->documents()
            ->where('expiry_date', '>=', now())
            ->where('expiry_date', '<=', now()->addDays(30))
            ->where('status', '!=', self::DOCUMENT_STATUS_EXPIRED)
            ->get();
    }

    /**
     * Get all expired documents.
     */
    public function getExpiredDocumentsAttribute()
    {
        return $this->documents()
            ->where('expiry_date', '<', now())
            ->where('status', '!=', self::DOCUMENT_STATUS_EXPIRED)
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER METHODS
    |--------------------------------------------------------------------------
    */

    /**
     * Check if the vehicle has valid registration.
     */
    public function hasValidRegistration(): bool
    {
        return $this->registrationDocuments()
            ->where('status', VehicleDocument::STATUS_ACTIVE)
            ->where('expiry_date', '>=', now())
            ->exists();
    }

    /**
     * Check if the vehicle has valid insurance.
     */
    public function hasValidInsurance(): bool
    {
        return $this->insuranceDocuments()
            ->where('status', VehicleDocument::STATUS_ACTIVE)
            ->where('expiry_date', '>=', now())
            ->exists();
    }

    /**
     * Check if the vehicle has a valid inspection.
     */
    public function hasValidInspection(): bool
    {
        return $this->inspectionDocuments()
            ->where('status', VehicleDocument::STATUS_ACTIVE)
            ->where('expiry_date', '>=', now())
            ->exists();
    }

    /**
     * Check if the vehicle is compliant with all requirements.
     */
    public function isCompliant(): bool
    {
        return $this->hasValidRegistration() && 
               $this->hasValidInsurance() && 
               $this->hasValidInspection();
    }

    /**
     * Get the vehicle's age in years.
     */
    public function getAgeAttribute(): int
    {
        return $this->year_of_purchase ? now()->year - $this->year_of_purchase : 0;
    }

    /**
     * Check if the vehicle is due for maintenance.
     */
    public function isMaintenanceDue(): bool
    {
        if (!$this->next_maintenance_due) {
            return false;
        }

        return $this->next_maintenance_due->isPast() || 
               ($this->mileage_current && $this->service_interval_km && 
                $this->mileage_last_service &&
                $this->mileage_current - $this->mileage_last_service >= $this->service_interval_km);
    }

    /**
     * Check if the vehicle's maintenance is overdue.
     */
    public function isMaintenanceOverdue(): bool
    {
        if (!$this->next_maintenance_due) {
            return false;
        }

        return $this->next_maintenance_due->isPast() && $this->isMaintenanceDue();
    }

    /**
     * Check if the vehicle's inspection is due.
     */
    public function isInspectionDue(): bool
    {
        return $this->next_inspection_due && $this->next_inspection_due->isPast();
    }

    /**
     * Check if the vehicle's insurance is expiring soon.
     */
    public function isInsuranceExpiring($days = 30): bool
    {
        return $this->insurance_expiry_date && 
               $this->insurance_expiry_date->isFuture() && 
               $this->insurance_expiry_date->diffInDays(now()) <= $days;
    }

    /**
     * Calculate the vehicle's current depreciation.
     */
    public function calculateDepreciation(): float
    {
        if (!$this->amount || !$this->depreciation_rate) {
            return 0;
        }

        $yearsOwned = now()->year - $this->year_of_purchase;
        return ($this->amount * $this->depreciation_rate / 100) * $yearsOwned;
    }

    public function calculateNetBookValue(): float
    {
        if (!$this->amount) {
            return 0;
        }

        $accumulatedDepreciation = $this->accumulated_depreciation ?? $this->calculateDepreciation();
        return max(0, $this->amount - $accumulatedDepreciation);
    }

    public function calculateAnnualDepreciation(): float
    {
        if (!$this->amount || !$this->depreciation_rate) {
            return 0;
        }

        return $this->amount * $this->depreciation_rate / 100;
    }

    public function updateFinancialValues(): void
    {
        $this->annual_depreciation = $this->calculateAnnualDepreciation();
        $this->accumulated_depreciation = $this->calculateDepreciation();
        $this->net_book_value = $this->calculateNetBookValue();
        $this->save();
    }

    /**
     * Scope a query to only include serviceable vehicles.
     */
    public function scopeServiceable(Builder $query): Builder
    {
        return $query->byCondition(self::CONDITION_SERVICEABLE);
    }

    /**
     * Scope a query to only include unserviceable vehicles.
     */
    public function scopeUnserviceable(Builder $query): Builder
    {
        return $query->byCondition(self::CONDITION_UNSERVICEABLE);
    }

    /**
     * Scope a query to only include vehicles marked for disposal.
     */
    public function scopeMarkedForDisposal(Builder $query): Builder
    {
        return $query->byCondition(self::CONDITION_MARKED_FOR_DISPOSAL);
    }

    /**
     * Scope a query to only include vehicles with unknown condition.
     */
    public function scopeUnknownCondition(Builder $query): Builder
    {
        return $query->byCondition(self::CONDITION_UNKNOWN);
    }

    /**
     * Scope a query to only include vehicles that have not been disposed.
     */
    public function scopeNotDisposed(Builder $query): Builder
    {
        return $query->whereNull('date_of_disposal');
    }

    /**
     * Scope a query to only include disposed vehicles.
     */
    public function scopeDisposed(Builder $query): Builder
    {
        return $query->whereNotNull('date_of_disposal');
    }

    /**
     * Scope a query to only include vehicles assigned to a specific project.
     */
    public function scopeByProject(Builder $query, int $projectId): Builder
    {
        return $query->where('project_id', $projectId);
    }

    /**
     * Scope a query to only include vehicles in a specific pool.
     */
    public function scopeByPool(Builder $query, int $poolId): Builder
    {
        return $query->where('pool_id', $poolId);
    }

    /**
     * Scope a query to only include vehicles that are assigned to a driver.
     */
    public function scopeAssigned(Builder $query): Builder
    {
        return $query->whereNotNull('driver_id');
    }

    /**
     * Scope a query to only include vehicles that are not assigned to any driver.
     */
    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->whereNull('driver_id');
    }

    /**
     * Scope a query to only include vehicles due for maintenance within the next 7 days.
     */
    public function scopeMaintenanceDue(Builder $query): Builder
    {
        return $query->where('next_maintenance_due', '<=', now()->addDays(7));
    }

    /**
     * Scope a query to only include vehicles with overdue maintenance.
     */
    public function scopeMaintenanceOverdue(Builder $query): Builder
    {
        return $query->where('next_maintenance_due', '<', now());
    }

    /**
     * Scope a query to only include vehicles due for inspection.
     */
    public function scopeInspectionDue(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('next_inspection_due', '<=', now()->addDays(30))
              ->orWhere(function ($subQ) {
                  $subQ->whereNull('next_inspection_due')
                       ->where('last_inspection_date', '<=', now()->subYear());
              })
              ->orWhere(function ($subQ) {
                  $subQ->whereNull('next_inspection_due')
                       ->whereNull('last_inspection_date');
              });
        });
    }

    /**
     * Scope a query to only include vehicles with insurance expiring within 30 days.
     */
    public function scopeInsuranceExpiring(Builder $query): Builder
    {
        return $query->whereNotNull('insurance_expiry_date')
                     ->where('insurance_expiry_date', '<=', now()->addDays(30));
    }

    /**
     * Scope a query to only include compliant vehicles.
     */
    public function scopeCompliant(Builder $query): Builder
    {
        return $query->where('compliance_status', 'compliant');
    }

    /**
     * Scope a query to only include non-compliant vehicles.
     */
    public function scopeNonCompliant(Builder $query): Builder
    {
        return $query->whereIn('compliance_status', ['non_compliant', 'warning']);
    }

    /**
     * Scope a query to only include vehicles with a fuel card assigned.
     */
    public function scopeWithFuelCard(Builder $query): Builder
    {
        return $query->where('fuel_card_assigned', true);
    }

    /**
     * Scope a query to only include vehicles with high mileage.
     */
    public function scopeHighMileage(Builder $query, int $threshold = 100000): Builder
    {
        return $query->where('mileage_current', '>', $threshold);
    }

    /**
     * Scope a query to only include vehicles that were recently serviced.
     */
    public function scopeRecentlyServiced(Builder $query, int $days = 30): Builder
    {
        return $query->where('last_maintenance_date', '>=', now()->subDays($days));
    }

    /*
    |--------------------------------------------------------------------------
    | STANDARDIZED SCOPES FOR METRICS CONSISTENCY
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to apply consistent filters across all pages and services.
     * This ensures the same filtering logic is used in dashboard, vehicles index, and metrics service.
     */
    public function scopeWithFilters(Builder $query, array $filters = []): Builder
    {
        // Apply search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('registration_number', 'LIKE', "%{$search}%")
                  ->orWhere('make_model', 'LIKE', "%{$search}%")
                  ->orWhere('engine_number', 'LIKE', "%{$search}%")
                  ->orWhere('chassis_number', 'LIKE', "%{$search}%");
            });
        }

        // Apply condition filter
        if (!empty($filters['condition'])) {
            $query->where('asset_condition', $filters['condition']);
        }



        // Apply project filter
        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        // Apply assignment status filter
        if (!empty($filters['assignment_status'])) {
            if ($filters['assignment_status'] === 'assigned') {
                $query->whereNotNull('driver_id');
            } elseif ($filters['assignment_status'] === 'unassigned') {
                $query->whereNull('driver_id');
            }
        }

        // Apply disposal status filter
        if (!empty($filters['disposal_status'])) {
            if ($filters['disposal_status'] === 'disposed') {
                $query->whereNotNull('date_of_disposal');
            } elseif ($filters['disposal_status'] === 'active') {
                $query->whereNull('date_of_disposal');
            }
        }

        return $query;
    }

    /**
     * Scope to get standardized vehicle metrics.
     * Returns comprehensive metrics including total count and condition breakdown.
     */
    public function scopeGetMetrics(Builder $query): array
    {
        // Get total count
        $totalVehicles = $query->count();
        
        // Get counts by condition using the same query base
        $conditionCounts = $query->select('asset_condition', DB::raw('count(*) as count'))
            ->groupBy('asset_condition')
            ->pluck('count', 'asset_condition')
            ->toArray();
            
        // Normalize condition counts to ensure consistent mapping
        $normalizedCounts = static::normalizeConditionCounts($conditionCounts);
        
        // Calculate unknown/uncategorized vehicles
        $knownTotal = array_sum([
            $normalizedCounts['serviceable'],
            $normalizedCounts['unserviceable'],
            $normalizedCounts['marked_for_disposal'],
            $normalizedCounts['unknown']
        ]);
        
        // Adjust unknown count if there's a discrepancy
        if ($knownTotal !== $totalVehicles) {
            $normalizedCounts['unknown'] += ($totalVehicles - $knownTotal);
        }
        
        return array_merge($normalizedCounts, [
            'total' => $totalVehicles
        ]);
    }

    /**
     * Scope to get vehicle status breakdown (alias for getMetrics for backward compatibility).
     */
    public function scopeGetStatusBreakdown(Builder $query): array
    {
        return $query->getMetrics();
    }

    /**
     * Scope to get assignment metrics.
     */
    public function scopeGetAssignmentMetrics(Builder $query): array
    {
        $total = $query->count();
        $assigned = $query->whereNotNull('driver_id')->count();
        $unassigned = $total - $assigned;
        
        return [
            'total' => $total,
            'assigned' => $assigned,
            'unassigned' => $unassigned,
            'assignment_rate' => $total > 0 ? round(($assigned / $total) * 100, 2) : 0
        ];
    }

    /**
     * Scope to filter by specific condition using standardized constants.
     */
    public function scopeByCondition(Builder $query, string $condition): Builder
    {
        // Validate condition against our constants
        $validConditions = [
            self::CONDITION_SERVICEABLE,
            self::CONDITION_UNSERVICEABLE,
            self::CONDITION_MARKED_FOR_DISPOSAL,
            self::CONDITION_UNKNOWN
        ];

        if (!in_array($condition, $validConditions)) {
            throw new \InvalidArgumentException("Invalid condition: {$condition}");
        }

        return $query->where('asset_condition', $condition);
    }

    /*
    |--------------------------------------------------------------------------
    | STATIC HELPER METHODS FOR METRICS
    |--------------------------------------------------------------------------
    */

    /**
     * Normalize condition counts to consistent field names.
     * This ensures the same mapping is used across all services and components.
     */
    public static function normalizeConditionCounts(array $counts): array
    {
        $serviceable = $counts[self::CONDITION_SERVICEABLE] ?? 0;
        $unserviceable = $counts[self::CONDITION_UNSERVICEABLE] ?? 0;
        $markedForDisposal = $counts[self::CONDITION_MARKED_FOR_DISPOSAL] ?? 0;
        $unknown = $counts[self::CONDITION_UNKNOWN] ?? 0;
        
        return [
            'serviceable' => $serviceable,
            'unserviceable' => $unserviceable,
            'maintenance' => $unserviceable, // Frontend expects 'maintenance' as alias for unserviceable
            'marked_for_disposal' => $markedForDisposal,
            'unknown' => $unknown
        ];
    }

    /**
     * Get all valid condition values.
     */
    public static function getValidConditions(): array
    {
        return [
            self::CONDITION_SERVICEABLE,
            self::CONDITION_UNSERVICEABLE,
            self::CONDITION_MARKED_FOR_DISPOSAL,
            self::CONDITION_UNKNOWN
        ];
    }

    /**
     * Get condition display names mapping.
     */
    public static function getConditionDisplayNames(): array
    {
        return self::CONDITIONS;
    }

    /**
     * Get required license class for this vehicle
     */
    public function getRequiredLicenseClass(): ?string
    {
        return match($this->vehicle_type) {
            'motorcycle' => 'A',
            'car', 'pickup', 'van' => 'B',
            'truck', 'lorry' => 'C',
            'matatu', 'minibus' => 'D',
            'bus', 'coach' => 'E',
            'tractor' => 'F',
            'construction', 'roller' => 'G',
            'forklift' => 'H',
            default => 'B', // Default to Class B for cars
        };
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
     * Get all assignments for this vehicle
     */
    public function vehicleAssignments()
    {
        return $this->hasMany(VehicleAssignment::class);
    }

    /**
     * Get recent assignments for this vehicle (last 5)
     */
    public function recentAssignments()
    {
        return $this->assignments()
            ->with(['driver'])
            ->orderBy('created_at', 'desc')
            ->limit(5);
    }
}