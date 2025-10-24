<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Incident extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'incident_type',
        'severity',
        'description',
        'location',
        'incident_date',
        'vehicle_id',
        'driver_id',
        'weather_conditions',
        'road_conditions',
        'witnesses',
        'police_report_number',
        'immediate_actions_taken',
        'status',
        'reported_by',
        'assigned_to',
        'resolution_notes',
        'resolved_at',
        // Legacy fields for compatibility
        'user_id',
        'assignment_id',
        'trip_id',
        'type',
        'category',
        'priority',
        'impact_level',
        'transport_officer_id',
        'maintenance_officer_id',
        'acknowledged_at',
        'escalated_at',
        'requires_backup_vehicle',
        'backup_vehicle_id',
        'transport_officer_notes',
        'maintenance_notes',
        'estimated_cost',
        'actual_cost',
        'repair_started_at',
        'repair_completed_at',
        'auto_updated_assignment',
        'auto_updated_vehicle_status',
        'automated_actions',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'datetime',
            'acknowledged_at' => 'datetime',
            'escalated_at' => 'datetime',
            'repair_started_at' => 'datetime',
            'repair_completed_at' => 'datetime',
            'resolved_at' => 'datetime',
            'estimated_cost' => 'decimal:2',
            'actual_cost' => 'decimal:2',
            'requires_backup_vehicle' => 'boolean',
            'auto_updated_assignment' => 'boolean',
            'auto_updated_vehicle_status' => 'boolean',
            'automated_actions' => 'array',
        ];
    }

    /**
     * Status constants
     */
    const STATUS_REPORTED = 'reported';
    const STATUS_INVESTIGATING = 'investigating';
    const STATUS_PENDING_ACTION = 'pending_action';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_CLOSED = 'closed';

    /**
     * Incident types for safety management
     */
    const INCIDENT_TYPES = [
        'accident' => 'Traffic Accident',
        'injury' => 'Personal Injury',
        'property_damage' => 'Property Damage',
        'mechanical_failure' => 'Mechanical Failure',
        'fuel_incident' => 'Fuel Related Incident',
        'theft' => 'Theft/Vandalism',
        'environmental' => 'Environmental Incident',
        'security' => 'Security Incident',
        'near_miss' => 'Near Miss',
        'other' => 'Other',
    ];

    /**
     * Severity levels
     */
    const SEVERITY_LEVELS = [
        'low' => 'Low',
        'medium' => 'Medium', 
        'high' => 'High',
        'critical' => 'Critical',
    ];

    /**
     * Status constants
     */
    const STATUSES = [
        'reported' => 'Reported',
        'investigating' => 'Under Investigation',
        'pending_action' => 'Pending Action',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
    ];

    // Priority constants
    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_CRITICAL = 'critical';

    public const PRIORITIES = [
        self::PRIORITY_LOW => 'Low',
        self::PRIORITY_MEDIUM => 'Medium',
        self::PRIORITY_HIGH => 'High',
        self::PRIORITY_CRITICAL => 'Critical',
    ];

    // Category constants
    public const CATEGORY_MECHANICAL = 'mechanical';
    public const CATEGORY_FUEL = 'fuel';
    public const CATEGORY_ACCIDENT = 'accident';
    public const CATEGORY_ADMINISTRATIVE = 'administrative';
    public const CATEGORY_LOGISTICAL = 'logistical';
    public const CATEGORY_SAFETY = 'safety';
    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_MECHANICAL => 'Mechanical Issue',
        self::CATEGORY_FUEL => 'Fuel Issue',
        self::CATEGORY_ACCIDENT => 'Accident',
        self::CATEGORY_ADMINISTRATIVE => 'Administrative',
        self::CATEGORY_LOGISTICAL => 'Logistical',
        self::CATEGORY_SAFETY => 'Safety Issue',
        self::CATEGORY_OTHER => 'Other',
    ];

    // Impact level constants
    public const IMPACT_LOW = 'low';
    public const IMPACT_MEDIUM = 'medium';
    public const IMPACT_HIGH = 'high';
    public const IMPACT_CRITICAL = 'critical';

    public const IMPACT_LEVELS = [
        self::IMPACT_LOW => 'Low Impact',
        self::IMPACT_MEDIUM => 'Medium Impact',
        self::IMPACT_HIGH => 'High Impact',
        self::IMPACT_CRITICAL => 'Critical Impact',
    ];

    /**
     * Get the user who reported the incident.
     */
    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * Get the driver involved in the incident.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * Legacy: Get the user who reported the incident.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the user who is assigned to resolve the incident.
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Legacy: Get the user who is assigned to resolve the incident.
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the vehicle related to this incident.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the assignment related to this incident.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * Get the trip related to this incident.
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /**
     * Get the transport officer handling this incident.
     */
    public function transportOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transport_officer_id');
    }

    /**
     * Get the maintenance officer assigned to this incident.
     */
    public function maintenanceOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'maintenance_officer_id');
    }

    /**
     * Get the backup vehicle assigned for this incident.
     */
    public function backupVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'backup_vehicle_id');
    }

    /**
     * Get the insurance claim related to this incident.
     */
    public function insuranceClaim(): HasOne
    {
        return $this->hasOne(InsuranceClaim::class);
    }

    // Workflow Methods for Transport Officer
    public function acknowledge(User $transportOfficer): void
    {
        $this->update([
            'status' => self::STATUS_IN_PROGRESS,
            'transport_officer_id' => $transportOfficer->id,
            'acknowledged_at' => now(),
        ]);

        $this->recordAutomatedAction('acknowledged_by_transport_officer', [
            'officer_id' => $transportOfficer->id,
            'timestamp' => now(),
        ]);
    }

    public function assignBackupVehicle(Vehicle $backupVehicle, User $transportOfficer): void
    {
        $this->update([
            'backup_vehicle_id' => $backupVehicle->id,
            'requires_backup_vehicle' => true,
        ]);

        // Update assignment if exists
        if ($this->assignment) {
            $this->assignment->update([
                'vehicle_id' => $backupVehicle->id,
                'allocation_notes' => "Backup vehicle assigned due to incident #{$this->id}",
            ]);
            
            $this->update(['auto_updated_assignment' => true]);
        }

        $this->recordAutomatedAction('backup_vehicle_assigned', [
            'backup_vehicle_id' => $backupVehicle->id,
            'assigned_by' => $transportOfficer->id,
            'timestamp' => now(),
        ]);
    }

    public function escalateToMaintenance(User $maintenanceOfficer): void
    {
        $this->update([
            'maintenance_officer_id' => $maintenanceOfficer->id,
            'escalated_at' => now(),
        ]);

        // Update vehicle status if mechanical issue
        if ($this->category === self::CATEGORY_MECHANICAL && $this->vehicle) {
            $this->vehicle->update(['status' => Vehicle::STATUS_MAINTENANCE]);
            $this->update(['auto_updated_vehicle_status' => true]);
        }

        $this->recordAutomatedAction('escalated_to_maintenance', [
            'maintenance_officer_id' => $maintenanceOfficer->id,
            'timestamp' => now(),
        ]);
    }

    public function startRepair(User $maintenanceOfficer, ?float $estimatedCost = null): void
    {
        $updateData = [
            'repair_started_at' => now(),
        ];

        if ($estimatedCost) {
            $updateData['estimated_cost'] = $estimatedCost;
        }

        $this->update($updateData);

        $this->recordAutomatedAction('repair_started', [
            'started_by' => $maintenanceOfficer->id,
            'estimated_cost' => $estimatedCost,
            'timestamp' => now(),
        ]);
    }

    public function completeRepair(User $maintenanceOfficer, float $actualCost, string $resolutionNotes): void
    {
        $this->update([
            'status' => self::STATUS_RESOLVED,
            'repair_completed_at' => now(),
            'actual_cost' => $actualCost,
            'resolution_notes' => $resolutionNotes,
            'resolved_at' => now(),
        ]);

        // Update vehicle status back to active if it was in maintenance
        if ($this->vehicle && $this->vehicle->status === Vehicle::STATUS_MAINTENANCE) {
            $this->vehicle->update(['status' => Vehicle::STATUS_ACTIVE]);
        }

        // Update assignment status if it was on hold
        if ($this->assignment && $this->assignment->status === Assignment::STATUS_CANCELLED) {
            $this->assignment->update(['status' => Assignment::STATUS_ACTIVE]);
        }

        $this->recordAutomatedAction('repair_completed', [
            'completed_by' => $maintenanceOfficer->id,
            'actual_cost' => $actualCost,
            'timestamp' => now(),
        ]);
    }

    public function closeIncident(User $user, string $closureNotes = null): void
    {
        $this->update([
            'status' => self::STATUS_CLOSED,
            'resolution_notes' => $closureNotes ?? $this->resolution_notes,
        ]);

        $this->recordAutomatedAction('incident_closed', [
            'closed_by' => $user->id,
            'timestamp' => now(),
        ]);
    }

    // Helper Methods
    public function isMechanicalIssue(): bool
    {
        return $this->category === self::CATEGORY_MECHANICAL;
    }

    public function requiresImmediateAttention(): bool
    {
        return in_array($this->priority, [self::PRIORITY_HIGH, self::PRIORITY_CRITICAL]) ||
               in_array($this->impact_level, [self::IMPACT_HIGH, self::IMPACT_CRITICAL]);
    }

    public function hasBackupVehicle(): bool
    {
        return !is_null($this->backup_vehicle_id);
    }

    public function isUnderRepair(): bool
    {
        return !is_null($this->repair_started_at) && is_null($this->repair_completed_at);
    }

    public function getRepairDurationAttribute(): ?int
    {
        if (!$this->repair_started_at) {
            return null;
        }

        $endTime = $this->repair_completed_at ?? now();
        return $this->repair_started_at->diffInHours($endTime);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Unknown';
    }

    public function getImpactLevelLabelAttribute(): string
    {
        return self::IMPACT_LEVELS[$this->impact_level] ?? 'Unknown';
    }

    protected function recordAutomatedAction(string $action, array $data): void
    {
        $actions = $this->automated_actions ?? [];
        $actions[] = [
            'action' => $action,
            'data' => $data,
            'recorded_at' => now()->toISOString(),
        ];

        $this->update(['automated_actions' => $actions]);
    }

    // Scopes for Transport Officer Dashboard
    public function scopeForTransportOfficer($query, int $transportOfficerId)
    {
        return $query->where('transport_officer_id', $transportOfficerId);
    }

    public function scopeRequiringAttention($query)
    {
        return $query->whereIn('status', [self::STATUS_REPORTED, self::STATUS_IN_PROGRESS])
                    ->whereIn('priority', [self::PRIORITY_HIGH, self::PRIORITY_CRITICAL]);
    }

    public function scopeMechanicalIssues($query)
    {
        return $query->where('category', self::CATEGORY_MECHANICAL);
    }

    public function scopeWithBackupVehicle($query)
    {
        return $query->where('requires_backup_vehicle', true);
    }

    public function scopeUnderRepair($query)
    {
        return $query->whereNotNull('repair_started_at')
                    ->whereNull('repair_completed_at');
    }

    // Insurance Claim Methods
    public function requiresInsuranceClaim(): bool
    {
        return $this->category === self::CATEGORY_ACCIDENT ||
               ($this->category === self::CATEGORY_MECHANICAL && $this->estimated_cost > 10000) ||
               in_array($this->category, [self::CATEGORY_SAFETY, 'theft', 'vandalism']);
    }

    public function createInsuranceClaim(User $user, array $claimData): InsuranceClaim
    {
        if ($this->insuranceClaim) {
            throw new \Exception('Insurance claim already exists for this incident');
        }

        $claim = InsuranceClaim::create(array_merge($claimData, [
            'incident_id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'driver_id' => $this->assignment?->driver_id,
            'reported_by' => $user->id,
            'incident_date' => $this->created_at,
            'incident_location' => $this->location,
            'incident_description' => $this->description,
        ]));

        $this->recordAutomatedAction('insurance_claim_created', [
            'claim_id' => $claim->id,
            'claim_number' => $claim->claim_number,
            'created_by' => $user->id,
            'timestamp' => now(),
        ]);

        return $claim;
    }

    public function hasInsuranceClaim(): bool
    {
        return $this->insuranceClaim()->exists();
    }
}