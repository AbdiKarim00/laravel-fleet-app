<?php

namespace App\DTOs;

use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Vehicle;
use Carbon\Carbon;

/**
 * Assignment Data Transfer Object
 * 
 * Provides standardized data structures for assignment operations
 */
class AssignmentDTO
{
    public function __construct(
        public int $id,
        public int $vehicleId,
        public int $driverId,
        public string $status,
        public Carbon $startDate,
        public ?Carbon $endDate = null,
        public ?Carbon $expectedEndDate = null,
        public string $purpose = 'General Use',
        public string $priority = 'normal',
        public ?string $notes = null,
        public ?string $endReason = null,
        public ?string $endNotes = null,
        public ?int $initialMileage = null,
        public ?int $finalMileage = null,
        public ?string $fuelLevelStart = null,
        public ?string $fuelLevelEnd = null,
        public ?string $conditionNotes = null,
        public ?int $assignedBy = null,
        public ?int $endedBy = null,
        public ?Carbon $assignedAt = null,
        public ?Carbon $unassignedAt = null,
        public ?VehicleDTO $vehicle = null,
        public ?DriverDTO $driver = null,
        public ?UserDTO $assignedByUser = null,
        public ?UserDTO $endedByUser = null,
        public ?int $durationDays = null,
        public ?float $workloadScore = null,
        public ?bool $isOverdue = null
    ) {}

    /**
     * Create DTO from Assignment model
     */
    public static function fromModel(Assignment $assignment): self
    {
        return new self(
            id: $assignment->id,
            vehicleId: $assignment->vehicle_id,
            driverId: $assignment->driver_id,
            status: $assignment->status,
            startDate: Carbon::parse($assignment->start_date),
            endDate: $assignment->end_date ? Carbon::parse($assignment->end_date) : null,
            expectedEndDate: $assignment->expected_end_date ? Carbon::parse($assignment->expected_end_date) : null,
            purpose: $assignment->purpose ?? 'General Use',
            priority: $assignment->priority ?? 'normal',
            notes: $assignment->notes,
            endReason: $assignment->end_reason,
            endNotes: $assignment->end_notes,
            initialMileage: $assignment->initial_mileage,
            finalMileage: $assignment->final_mileage,
            fuelLevelStart: $assignment->fuel_level_start,
            fuelLevelEnd: $assignment->fuel_level_end,
            conditionNotes: $assignment->condition_notes,
            assignedBy: $assignment->assigned_by,
            endedBy: $assignment->ended_by,
            assignedAt: $assignment->assigned_at ? Carbon::parse($assignment->assigned_at) : null,
            unassignedAt: $assignment->unassigned_at ? Carbon::parse($assignment->unassigned_at) : null,
            vehicle: $assignment->relationLoaded('vehicle') && $assignment->vehicle ? 
                VehicleDTO::fromModel($assignment->vehicle) : null,
            driver: $assignment->relationLoaded('driver') && $assignment->driver ? 
                DriverDTO::fromModel($assignment->driver) : null,
            assignedByUser: $assignment->relationLoaded('assignedBy') && $assignment->assignedBy ? 
                UserDTO::fromModel($assignment->assignedBy) : null,
            endedByUser: $assignment->relationLoaded('endedBy') && $assignment->endedBy ? 
                UserDTO::fromModel($assignment->endedBy) : null,
            durationDays: self::calculateDurationDays($assignment),
            isOverdue: self::isOverdue($assignment)
        );
    }

    /**
     * Create DTO collection from Assignment collection
     */
    public static function fromCollection($assignments): array
    {
        return $assignments->map(fn($assignment) => self::fromModel($assignment))->toArray();
    }

    /**
     * Convert to array for API responses
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicleId,
            'driver_id' => $this->driverId,
            'status' => $this->status,
            'start_date' => $this->startDate->toISOString(),
            'end_date' => $this->endDate?->toISOString(),
            'expected_end_date' => $this->expectedEndDate?->toISOString(),
            'purpose' => $this->purpose,
            'priority' => $this->priority,
            'notes' => $this->notes,
            'end_reason' => $this->endReason,
            'end_notes' => $this->endNotes,
            'initial_mileage' => $this->initialMileage,
            'final_mileage' => $this->finalMileage,
            'fuel_level_start' => $this->fuelLevelStart,
            'fuel_level_end' => $this->fuelLevelEnd,
            'condition_notes' => $this->conditionNotes,
            'assigned_by' => $this->assignedBy,
            'ended_by' => $this->endedBy,
            'assigned_at' => $this->assignedAt?->toISOString(),
            'unassigned_at' => $this->unassignedAt?->toISOString(),
            'vehicle' => $this->vehicle?->toArray(),
            'driver' => $this->driver?->toArray(),
            'assigned_by_user' => $this->assignedByUser?->toArray(),
            'ended_by_user' => $this->endedByUser?->toArray(),
            'duration_days' => $this->durationDays,
            'workload_score' => $this->workloadScore,
            'is_overdue' => $this->isOverdue,
            'formatted_dates' => [
                'start_date' => $this->startDate->format('Y-m-d'),
                'end_date' => $this->endDate?->format('Y-m-d'),
                'expected_end_date' => $this->expectedEndDate?->format('Y-m-d'),
                'start_date_human' => $this->startDate->diffForHumans(),
                'end_date_human' => $this->endDate?->diffForHumans(),
            ],
        ];
    }

    /**
     * Convert to simplified array for listings
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicleId,
            'driver_id' => $this->driverId,
            'status' => $this->status,
            'start_date' => $this->startDate->format('Y-m-d'),
            'end_date' => $this->endDate?->format('Y-m-d'),
            'expected_end_date' => $this->expectedEndDate?->format('Y-m-d'),
            'purpose' => $this->purpose,
            'priority' => $this->priority,
            'duration_days' => $this->durationDays,
            'is_overdue' => $this->isOverdue,
            'vehicle' => $this->vehicle ? [
                'id' => $this->vehicle->id,
                'registration_number' => $this->vehicle->registrationNumber,
                'make' => $this->vehicle->make,
                'model' => $this->vehicle->model,
            ] : null,
            'driver' => $this->driver ? [
                'id' => $this->driver->id,
                'name' => $this->driver->name,
                'personal_number' => $this->driver->personalNumber,
            ] : null,
        ];
    }

    /**
     * Calculate assignment duration in days
     */
    private static function calculateDurationDays(Assignment $assignment): ?int
    {
        if (!$assignment->assigned_at) {
            return null;
        }

        $endDate = $assignment->unassigned_at ?? Carbon::now();
        return Carbon::parse($assignment->assigned_at)->diffInDays($endDate);
    }

    /**
     * Check if assignment is overdue
     */
    private static function isOverdue(Assignment $assignment): bool
    {
        return $assignment->expected_end_date && 
               $assignment->status === Assignment::STATUS_ACTIVE &&
               Carbon::parse($assignment->expected_end_date)->isPast();
    }
}

/**
 * Vehicle DTO for assignment context
 */
class VehicleDTO
{
    public function __construct(
        public int $id,
        public string $registrationNumber,
        public string $make,
        public string $model,
        public ?int $year = null,
        public ?string $type = null,
        public ?string $fuelType = null,
        public ?string $assetCondition = null
    ) {}

    public static function fromModel(Vehicle $vehicle): self
    {
        return new self(
            id: $vehicle->id,
            registrationNumber: $vehicle->registration_number,
            make: $vehicle->make_model ? explode(' ', $vehicle->make_model, 2)[0] : '',
            model: $vehicle->make_model ? (explode(' ', $vehicle->make_model, 2)[1] ?? '') : '',
            year: $vehicle->year_of_purchase,
            type: $vehicle->vehicle_type ?? null,
            fuelType: $vehicle->fuel_type,
            assetCondition: $vehicle->asset_condition
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'registration_number' => $this->registrationNumber,
            'make' => $this->make,
            'model' => $this->model,
            'make_model' => trim($this->make . ' ' . $this->model),
            'year' => $this->year,
            'year_of_purchase' => $this->year,
            'type' => $this->type,
            'fuel_type' => $this->fuelType,
            'asset_condition' => $this->assetCondition,
            'display_name' => "{$this->registrationNumber} - " . trim($this->make . ' ' . $this->model),
        ];
    }
}

/**
 * Driver DTO for assignment context
 */
class DriverDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $personalNumber,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $licenseClass = null,
        public ?Carbon $licenseExpiry = null,
        public ?string $department = null,
        public bool $isActive = true
    ) {}

    public static function fromModel(Driver $driver): self
    {
        return new self(
            id: $driver->id,
            name: $driver->name,
            personalNumber: $driver->personal_number,
            email: $driver->email,
            phone: $driver->phone,
            licenseClass: $driver->license_class,
            licenseExpiry: $driver->license_expiry ? Carbon::parse($driver->license_expiry) : null,
            department: $driver->department,
            isActive: $driver->is_active ?? true
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'personal_number' => $this->personalNumber,
            'email' => $this->email,
            'phone' => $this->phone,
            'license_class' => $this->licenseClass,
            'license_expiry' => $this->licenseExpiry?->format('Y-m-d'),
            'department' => $this->department,
            'is_active' => $this->isActive,
            'display_name' => "{$this->name} ({$this->personalNumber})",
        ];
    }
}

/**
 * User DTO for assignment context
 */
class UserDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $email = null
    ) {}

    public static function fromModel($user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
        ];
    }
}