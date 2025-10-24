<?php

namespace App\Services\Assignment;

use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Assignment;
use App\Models\Alert;
use App\Models\DriverAvailability;
use App\Models\AssignmentRequest;
use App\Services\Assignment\AssignmentValidationService;
use App\Services\Assignment\AssignmentNotificationService;
use App\Services\Assignment\AssignmentAnalyticsService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Unified Assignment Workflow Service
 * 
 * Consolidates all assignment-related operations from VehicleAssignmentService 
 * and DriverAssignmentService into a single, cohesive service.
 */
class AssignmentWorkflowService
{
    public function __construct(
        private AssignmentValidationService $validationService,
        private AssignmentNotificationService $notificationService,
        private AssignmentAnalyticsService $analyticsService
    ) {}

    /**
     * Driver availability statuses
     */
    public const AVAILABILITY_STATUSES = [
        'available' => [
            'name' => 'Available',
            'description' => 'Driver is available for assignment',
            'color' => 'green'
        ],
        'assigned' => [
            'name' => 'Assigned',
            'description' => 'Driver is currently assigned to a vehicle',
            'color' => 'blue'
        ],
        'on_leave' => [
            'name' => 'On Leave',
            'description' => 'Driver is on scheduled leave',
            'color' => 'yellow'
        ],
        'sick_leave' => [
            'name' => 'Sick Leave',
            'description' => 'Driver is on sick leave',
            'color' => 'orange'
        ],
        'suspended' => [
            'name' => 'Suspended',
            'description' => 'Driver is suspended from duties',
            'color' => 'red'
        ],
        'training' => [
            'name' => 'In Training',
            'description' => 'Driver is undergoing training',
            'color' => 'purple'
        ],
        'inactive' => [
            'name' => 'Inactive',
            'description' => 'Driver is inactive',
            'color' => 'gray'
        ]
    ];

    /**
     * Assignment priorities
     */
    public const ASSIGNMENT_PRIORITIES = [
        'low' => ['name' => 'Low', 'weight' => 1],
        'normal' => ['name' => 'Normal', 'weight' => 2],
        'high' => ['name' => 'High', 'weight' => 3],
        'urgent' => ['name' => 'Urgent', 'weight' => 4],
        'emergency' => ['name' => 'Emergency', 'weight' => 5]
    ];

    // ========================================
    // CORE ASSIGNMENT OPERATIONS
    // ========================================

    /**
     * Create a new assignment with comprehensive validation
     */
    public function createAssignment(array $data): Assignment
    {
        $driver = Driver::findOrFail($data['driver_id']);
        $vehicle = Vehicle::findOrFail($data['vehicle_id']);

        // Validate assignment eligibility
        $this->validationService->validateAssignmentEligibility($driver, $vehicle, $data);

        DB::beginTransaction();
        try {
            // End any existing assignments for the vehicle
            $this->endVehicleAssignments($vehicle, $data['start_date'] ?? Carbon::now());

            // Create new assignment
            $assignment = Assignment::create([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'start_date' => $data['start_date'] ?? Carbon::now(),
                'end_date' => $data['end_date'] ?? null,
                'expected_end_date' => $data['expected_end_date'] ?? null,
                'purpose' => $data['purpose'] ?? 'General Use',
                'priority' => $data['priority'] ?? 'normal',
                'notes' => $data['notes'] ?? null,
                'assigned_by' => auth()->id(),
                'status' => Assignment::STATUS_ACTIVE,
                'assigned_at' => Carbon::now(),
            ]);

            // Update vehicle driver relationship
            $vehicle->update(['driver_id' => $driver->id]);

            // Update driver availability if needed
            $this->updateDriverAvailabilityForAssignment($driver, 'assigned');

            // Send notifications
            $this->notificationService->notifyAssignmentCreated($assignment);

            // Log assignment
            Log::info('Assignment created', [
                'assignment_id' => $assignment->id,
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'assigned_by' => auth()->id(),
            ]);

            DB::commit();
            return $assignment->load(['vehicle', 'driver', 'assignedBy']);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Assignment creation failed', [
                'error' => $e->getMessage(),
                'driver_id' => $data['driver_id'],
                'vehicle_id' => $data['vehicle_id']
            ]);
            throw $e;
        }
    }

    /**
     * End an assignment with proper cleanup
     */
    public function endAssignment(Assignment $assignment, array $data = []): Assignment
    {
        DB::beginTransaction();
        try {
            $assignment->update([
                'status' => Assignment::STATUS_COMPLETED,
                'end_date' => $data['end_date'] ?? Carbon::now(),
                'end_reason' => $data['end_reason'] ?? 'Assignment completed',
                'end_notes' => $data['end_notes'] ?? null,
                'final_mileage' => $data['final_mileage'] ?? null,
                'fuel_level_end' => $data['fuel_level_end'] ?? null,
                'condition_notes' => $data['condition_notes'] ?? null,
                'ended_by' => auth()->id(),
                'unassigned_at' => Carbon::now(),
            ]);

            // Update vehicle driver relationship
            $assignment->vehicle->update(['driver_id' => null]);

            // Update driver availability
            $this->updateDriverAvailabilityForAssignment($assignment->driver, 'available');

            // Send notifications
            $this->notificationService->notifyAssignmentEnded($assignment);

            // Log assignment end
            Log::info('Assignment ended', [
                'assignment_id' => $assignment->id,
                'driver_id' => $assignment->driver_id,
                'vehicle_id' => $assignment->vehicle_id,
                'ended_by' => auth()->id(),
                'reason' => $data['end_reason'] ?? 'Assignment completed'
            ]);

            DB::commit();
            return $assignment->load(['vehicle', 'driver', 'endedBy']);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Assignment end failed', [
                'error' => $e->getMessage(),
                'assignment_id' => $assignment->id
            ]);
            throw $e;
        }
    }

    /**
     * Transfer assignment from one driver to another
     */
    public function transferAssignment($assignmentOrVehicle, Driver $newDriver, $dataOrReason = []): Assignment
    {
        // Handle different method signatures for backward compatibility
        if ($assignmentOrVehicle instanceof Vehicle) {
            $assignment = $this->getActiveAssignment($assignmentOrVehicle);
            if (!$assignment) {
                throw new \Exception('No active assignment found for this vehicle');
            }
            $data = is_string($dataOrReason) ? ['reason' => $dataOrReason] : $dataOrReason;
        } else {
            $assignment = $assignmentOrVehicle;
            $data = is_string($dataOrReason) ? ['reason' => $dataOrReason] : $dataOrReason;
        }

        DB::beginTransaction();
        try {
            $oldDriver = $assignment->driver;
            
            // Validate new driver eligibility
            $this->validationService->validateDriverEligibility($newDriver, $assignment->vehicle);

            // Update assignment
            $assignment->update([
                'driver_id' => $newDriver->id,
                'notes' => ($assignment->notes ?? '') . "\n\nTransferred from {$oldDriver->name} to {$newDriver->name}. Reason: " . ($data['reason'] ?? 'Not specified'),
            ]);

            // Update vehicle driver relationship
            $assignment->vehicle->update(['driver_id' => $newDriver->id]);

            // Update driver availabilities
            $this->updateDriverAvailabilityForAssignment($oldDriver, 'available');
            $this->updateDriverAvailabilityForAssignment($newDriver, 'assigned');

            // Send notifications
            $this->notificationService->notifyAssignmentTransferred($assignment, $oldDriver, $newDriver);

            // Log transfer
            Log::info('Assignment transferred', [
                'assignment_id' => $assignment->id,
                'from_driver_id' => $oldDriver->id,
                'to_driver_id' => $newDriver->id,
                'vehicle_id' => $assignment->vehicle_id,
                'reason' => $data['reason'] ?? 'Not specified'
            ]);

            DB::commit();
            return $assignment->load(['vehicle', 'driver', 'assignedBy']);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Assignment transfer failed', [
                'error' => $e->getMessage(),
                'assignment_id' => $assignment->id,
                'new_driver_id' => $newDriver->id
            ]);
            throw $e;
        }
    }

    // ========================================
    // QUERY & RETRIEVAL METHODS
    // ========================================

    /**
     * Get active assignment for vehicle
     */
    public function getActiveAssignment(Vehicle $vehicle): ?Assignment
    {
        return Assignment::where('vehicle_id', $vehicle->id)
            ->where('status', Assignment::STATUS_ACTIVE)
            ->whereNull('end_date')
            ->with(['driver', 'assignedBy'])
            ->first();
    }

    /**
     * Get driver's current assignments
     */
    public function getDriverAssignments(Driver $driver): Collection
    {
        return Assignment::where('driver_id', $driver->id)
            ->where('status', Assignment::STATUS_ACTIVE)
            ->whereNull('end_date')
            ->with(['vehicle', 'assignedBy'])
            ->get();
    }



    /**
     * Get current assignments with detailed information
     */
    public function getCurrentAssignments(array $filters = []): Collection
    {
        $query = Assignment::where('status', Assignment::STATUS_ACTIVE)
            ->whereNull('end_date')
            ->with([
                'driver' => function($query) {
                    $query->select('id', 'name', 'personal_number', 'phone', 'license_class');
                },
                'vehicle' => function($query) {
                    $query->select('id', 'registration_number', 'make_model', 'year_of_purchase', 'fuel_type');
                },
                'assignedBy' => function($query) {
                    $query->select('id', 'name');
                }
            ]);

        // Apply filters
        if (isset($filters['driver_search'])) {
            $query->whereHas('driver', function($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['driver_search'] . '%')
                  ->orWhere('personal_number', 'like', '%' . $filters['driver_search'] . '%');
            });
        }

        if (isset($filters['vehicle_search'])) {
            $query->whereHas('vehicle', function($q) use ($filters) {
                $q->where('registration_number', 'like', '%' . $filters['vehicle_search'] . '%')
                  ->orWhere('make', 'like', '%' . $filters['vehicle_search'] . '%');
            });
        }

        if (isset($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        return $query->orderBy('start_date', 'desc')
            ->get()
            ->map(function($assignment) {
                $assignment->duration_days = Carbon::parse($assignment->start_date)->diffInDays(Carbon::now());
                $assignment->workload_score = $this->analyticsService->calculateDriverWorkloadScore($assignment->driver);
                return $assignment;
            });
    }

    // ========================================
    // AVAILABILITY MANAGEMENT
    // ========================================

    /**
     * Get drivers by availability status
     */
    public function getDriversByAvailabilityStatus(string $status): Collection
    {
        $query = Driver::where('is_active', true);

        switch ($status) {
            case 'available':
                return $query->whereDoesntHave('activeAssignments')
                           ->whereDoesntHave('driverAvailability', function($q) {
                               $q->where('status', '!=', 'available')
                                 ->where('start_date', '<=', Carbon::now())
                                 ->where(function($subQ) {
                                     $subQ->whereNull('end_date')
                                          ->orWhere('end_date', '>=', Carbon::now());
                                 });
                           })->get();

            case 'assigned':
                return $query->whereHas('activeAssignments')->get();

            default:
                return $query->whereHas('driverAvailability', function($q) use ($status) {
                    $q->where('status', $status)
                      ->where('start_date', '<=', Carbon::now())
                      ->where(function($subQ) {
                          $subQ->whereNull('end_date')
                               ->orWhere('end_date', '>=', Carbon::now());
                      });
                })->get();
        }
    }

    /**
     * Update driver availability status
     */
    public function updateDriverAvailability(Driver $driver, string $status, array $data = []): DriverAvailability
    {
        // End current availability record
        DriverAvailability::where('driver_id', $driver->id)
            ->whereNull('end_date')
            ->update(['end_date' => Carbon::now()]);

        // Create new availability record
        return DriverAvailability::create([
            'driver_id' => $driver->id,
            'status' => $status,
            'start_date' => $data['start_date'] ?? Carbon::now(),
            'end_date' => $data['end_date'] ?? null,
            'reason' => $data['reason'] ?? null,
            'notes' => $data['notes'] ?? null,
            'updated_by' => auth()->id(),
        ]);
    }

    // ========================================
    // RESOURCE AVAILABILITY
    // ========================================

    /**
     * Get vehicles available for assignment
     */
    public function getAvailableVehicles(): Collection
    {
        return Vehicle::whereNull('driver_id')
            ->whereNull('date_of_disposal')
            ->where('asset_condition', '!=', Vehicle::CONDITION_UNSERVICEABLE)
            ->where('asset_condition', '!=', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)
            ->with(['pool', 'project'])
            ->orderBy('registration_number')
            ->get();
    }

    /**
     * Get available drivers
     */
    public function getAvailableDrivers(): Collection
    {
        return Driver::where('is_active', true)
            ->whereDoesntHave('assignments', function($subQuery) {
                $subQuery->where('status', Assignment::STATUS_ACTIVE)->whereNull('end_date');
            })
            ->where(function($query) {
                $query->whereNull('license_expiry')
                    ->orWhere('license_expiry', '>', Carbon::now());
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Get optimal driver suggestions for vehicle assignment
     */
    public function getOptimalDriverSuggestions(Vehicle $vehicle, array $criteria = []): Collection
    {
        $availableDrivers = $this->getAvailableDrivers();

        return $availableDrivers->map(function($driver) use ($vehicle, $criteria) {
            $score = $this->analyticsService->calculateAssignmentCompatibilityScore($driver, $vehicle, $criteria);
            
            return [
                'driver' => $driver,
                'compatibility_score' => $score,
                'reasons' => $this->getAssignmentReasons($driver, $vehicle),
                'workload_score' => $this->analyticsService->calculateDriverWorkloadScore($driver),
                'performance_score' => $this->analyticsService->getDriverPerformanceScore($driver),
                'license_compatibility' => $this->validationService->checkLicenseCompatibility($driver, $vehicle),
                'recent_assignments' => $this->getDriverRecentAssignments($driver, 5),
            ];
        })->sortByDesc('compatibility_score')->values();
    }

    // ========================================
    // BULK OPERATIONS
    // ========================================

    /**
     * Bulk assign vehicles
     */
    public function bulkAssignVehicles(array $assignments): array
    {
        $results = [
            'successful' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        DB::beginTransaction();
        
        try {
            foreach ($assignments as $assignmentData) {
                try {
                    $this->createAssignment($assignmentData);
                    $results['successful']++;
                } catch (\Exception $e) {
                    $results['failed']++;
                    $results['errors'][] = "Vehicle ID {$assignmentData['vehicle_id']}: " . $e->getMessage();
                }
            }
            
            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            throw $e;
        }

        return $results;
    }

    // ========================================
    // STATISTICS AND ANALYTICS
    // ========================================

    /**
     * Get comprehensive assignment statistics
     */
    public function getAssignmentStatistics(): array
    {
        return $this->analyticsService->getAssignmentStatistics();
    }

    /**
     * Get driver availability dashboard data
     */
    public function getAvailabilityDashboard(): array
    {
        return $this->analyticsService->getAvailabilityDashboard();
    }

    /**
     * Get assignment analytics for reporting
     */
    public function getAssignmentAnalytics(int $days = 90): array
    {
        return $this->analyticsService->getAssignmentAnalytics($days);
    }

    /**
     * Generate assignment report
     */
    public function generateAssignmentReport(array $filters = []): array
    {
        return $this->analyticsService->generateAssignmentReport($filters);
    }

    /**
     * Get assignment conflicts for validation
     */
    public function getAssignmentConflicts(Driver $driver, Vehicle $vehicle, array $data = []): array
    {
        return $this->validationService->getAssignmentConflicts($driver, $vehicle, $data);
    }

    /**
     * Check assignment conflicts (legacy method name)
     */
    public function checkAssignmentConflicts(Vehicle $vehicle, Driver $driver, $startDate): array
    {
        $data = ['start_date' => $startDate];
        return $this->validationService->getAssignmentConflicts($driver, $vehicle, $data);
    }

    /**
     * Assign vehicle to driver (legacy method)
     */
    public function assignVehicle(Vehicle $vehicle, Driver $driver, array $data = []): Assignment
    {
        // Swap parameters to match new service signature
        $assignmentData = array_merge($data, [
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
        ]);
        
        return $this->createAssignment($assignmentData);
    }

    /**
     * Unassign vehicle from driver (legacy method)
     */
    public function unassignVehicle(Vehicle $vehicle, ?string $reason = null): bool
    {
        $activeAssignment = $this->getActiveAssignment($vehicle);
        
        if (!$activeAssignment) {
            return false;
        }

        $this->endAssignment($activeAssignment, ['end_reason' => $reason ?? 'Vehicle unassigned']);
        return true;
    }



    /**
     * Get assignment history with different signature support
     */
    public function getAssignmentHistory($vehicleOrFilters): Collection|array
    {
        if ($vehicleOrFilters instanceof Vehicle) {
            return Assignment::where('vehicle_id', $vehicleOrFilters->id)
                ->with(['driver', 'assignedBy', 'endedBy'])
                ->orderBy('start_date', 'desc')
                ->get();
        }

        // Handle filters array
        return $this->analyticsService->getAssignmentHistory($vehicleOrFilters);
    }

    /**
     * Get driver workload analytics
     */
    public function getDriverWorkloadAnalytics(): array
    {
        return $this->analyticsService->getDriverWorkloadAnalytics();
    }

    // ========================================
    // PRIVATE HELPER METHODS
    // ========================================

    /**
     * End all assignments for a vehicle
     */
    private function endVehicleAssignments(Vehicle $vehicle, Carbon $endDate): void
    {
        Assignment::where('vehicle_id', $vehicle->id)
            ->where('status', Assignment::STATUS_ACTIVE)
            ->whereNull('end_date')
            ->update([
                'end_date' => $endDate,
                'status' => Assignment::STATUS_COMPLETED,
                'end_reason' => 'New assignment created',
                'ended_by' => auth()->id(),
                'unassigned_at' => $endDate,
            ]);
    }

    /**
     * Update driver availability for assignment changes
     */
    private function updateDriverAvailabilityForAssignment(Driver $driver, string $status): void
    {
        if ($driver->driverAvailability()->where('status', '!=', $status)->whereNull('end_date')->exists()) {
            $this->updateDriverAvailability($driver, $status);
        }
    }

    /**
     * Get assignment compatibility reasons
     */
    private function getAssignmentReasons(Driver $driver, Vehicle $vehicle): array
    {
        $reasons = [];

        if ($this->validationService->checkLicenseCompatibility($driver, $vehicle)) {
            $reasons[] = 'Compatible license class';
        }

        $workloadScore = $this->analyticsService->calculateDriverWorkloadScore($driver);
        if ($workloadScore < 50) {
            $reasons[] = 'Low current workload';
        }

        $performanceScore = $this->analyticsService->getDriverPerformanceScore($driver);
        if ($performanceScore >= 85) {
            $reasons[] = 'High performance rating';
        }

        return $reasons;
    }

    /**
     * Get driver's recent assignments
     */
    private function getDriverRecentAssignments(Driver $driver, int $limit): Collection
    {
        return Assignment::where('driver_id', $driver->id)
            ->with('vehicle')
            ->orderBy('start_date', 'desc')
            ->limit($limit)
            ->get();
    }
}