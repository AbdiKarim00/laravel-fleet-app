<?php

namespace App\Services\AssignmentManagement;

use App\Models\Assignment;
use App\Models\AssignmentConflict;
use App\Models\AssignmentRequest;
use App\Models\Vehicle;
use App\Models\Driver;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Assignment Conflict Service
 * 
 * Handles conflict detection, resolution, and prevention for assignment management.
 * Implements intelligent conflict resolution algorithms following SOLID principles.
 */
class AssignmentConflictService
{
    public function __construct(
        private AssignmentNotificationService $notificationService
    ) {}

    /**
     * Detect conflicts for a new assignment request
     */
    public function detectRequestConflicts(AssignmentRequest $request): array
    {
        $conflicts = [];

        // Check resource double booking
        $conflicts = array_merge($conflicts, $this->checkResourceDoubleBooking($request));

        // Check schedule overlaps
        $conflicts = array_merge($conflicts, $this->checkScheduleOverlaps($request));

        // Check driver availability
        $conflicts = array_merge($conflicts, $this->checkDriverAvailability($request));

        // Check vehicle maintenance
        $conflicts = array_merge($conflicts, $this->checkVehicleMaintenance($request));

        // Check location conflicts
        $conflicts = array_merge($conflicts, $this->checkLocationConflicts($request));

        // Check priority conflicts
        $conflicts = array_merge($conflicts, $this->checkPriorityConflicts($request));

        // Create conflict records for tracking
        foreach ($conflicts as $conflict) {
            $this->createConflictRecord($request, $conflict);
        }

        return $conflicts;
    }

    /**
     * Detect conflicts for an existing assignment
     */
    public function detectAssignmentConflicts(Assignment $assignment): array
    {
        $conflicts = [];

        // Check overlapping assignments
        $conflicts = array_merge($conflicts, $this->checkOverlappingAssignments($assignment));

        // Check resource availability
        $conflicts = array_merge($conflicts, $this->checkResourceAvailabilityForAssignment($assignment));

        // Check operational constraints
        $conflicts = array_merge($conflicts, $this->checkOperationalConstraints($assignment));

        // Create conflict records
        foreach ($conflicts as $conflict) {
            $this->createAssignmentConflictRecord($assignment, $conflict);
        }

        return $conflicts;
    }

    /**
     * Get conflicts for a specific assignment
     */
    public function getAssignmentConflicts(Assignment $assignment): array
    {
        $conflicts = AssignmentConflict::where('assignment_id', $assignment->id)
            ->orWhere('conflicting_assignment_id', $assignment->id)
            ->with(['conflictingAssignment', 'detectedBy'])
            ->orderBy('severity', 'desc')
            ->orderBy('detected_at', 'desc')
            ->get();

        return $conflicts->map(function ($conflict) {
            return [
                'id' => $conflict->id,
                'type' => $conflict->conflict_type,
                'severity' => $conflict->severity,
                'description' => $conflict->conflict_description,
                'status' => $conflict->status,
                'detected_at' => $conflict->detected_at,
                'conflicting_assignment' => $conflict->conflictingAssignment,
                'resolution_suggestions' => $this->generateResolutionSuggestions($conflict)
            ];
        })->toArray();
    }

    /**
     * Get active conflicts with resolution suggestions
     */
    public function getActiveConflicts(array $filters = []): Collection
    {
        $query = AssignmentConflict::active()
            ->with(['assignment', 'conflictingAssignment', 'detectedBy'])
            ->orderBy('severity', 'desc')
            ->orderBy('detected_at', 'asc');

        // Apply filters if provided
        if (isset($filters['start_date'])) {
            $query->whereDate('detected_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->whereDate('detected_at', '<=', $filters['end_date']);
        }

        if (isset($filters['conflict_types'])) {
            $query->whereIn('conflict_type', $filters['conflict_types']);
        }

        return $query->get()
            ->map(function ($conflict) {
                $conflict->resolution_suggestions = $this->generateResolutionSuggestions($conflict);
                return $conflict;
            });
    }

    /**
     * Get conflicts by severity
     */
    public function getConflictsBySeverity(string $severity): Collection
    {
        return AssignmentConflict::active()
            ->where('severity', $severity)
            ->with(['assignment', 'conflictingAssignment'])
            ->orderBy('detected_at', 'asc')
            ->get();
    }

    /**
     * Resolve a conflict with specified resolution
     */
    public function resolveConflict(AssignmentConflict $conflict, array $resolutionData): AssignmentConflict
    {
        return DB::transaction(function () use ($conflict, $resolutionData) {
            // Apply resolution based on type
            $this->applyResolution($conflict, $resolutionData);

            // Mark conflict as resolved
            $conflict->resolve(
                auth()->user(),
                $resolutionData['notes'] ?? 'Resolved via conflict management system'
            );

            // Send notifications
            $this->notificationService->notifyConflictResolved($conflict, $resolutionData);

            Log::info('Assignment conflict resolved', [
                'conflict_id' => $conflict->id,
                'resolution_type' => $resolutionData['resolution_type'] ?? 'manual',
                'resolved_by' => auth()->id()
            ]);

            return $conflict->fresh();
        });
    }

    /**
     * Auto-resolve conflicts where possible
     */
    public function autoResolveConflicts(): array
    {
        $autoResolved = [];
        $conflicts = $this->getActiveConflicts()->where('severity', '!=', AssignmentConflict::SEVERITY_CRITICAL);

        foreach ($conflicts as $conflict) {
            $autoResolution = $this->attemptAutoResolution($conflict);
            
            if ($autoResolution) {
                try {
                    $this->resolveConflict($conflict, $autoResolution);
                    $autoResolved[] = [
                        'conflict_id' => $conflict->id,
                        'resolution' => $autoResolution
                    ];
                } catch (\Exception $e) {
                    Log::warning('Auto-resolution failed', [
                        'conflict_id' => $conflict->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        return $autoResolved;
    }

    /**
     * Get conflict statistics for dashboard
     */
    public function getConflictStatistics(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        return [
            'total_conflicts' => AssignmentConflict::where('detected_at', '>=', $startDate)->count(),
            'active_conflicts' => AssignmentConflict::active()->count(),
            'resolved_conflicts' => AssignmentConflict::resolved()
                ->where('resolved_at', '>=', $startDate)->count(),
            'critical_conflicts' => AssignmentConflict::active()
                ->where('severity', AssignmentConflict::SEVERITY_CRITICAL)->count(),
            'average_resolution_time' => $this->calculateAverageResolutionTime($days),
            'conflicts_by_type' => $this->getConflictsByType($days),
            'conflicts_by_severity' => $this->getConflictsBySeverity($days),
            'auto_resolution_rate' => $this->calculateAutoResolutionRate($days),
        ];
    }

    /**
     * Check resource double booking conflicts
     */
    private function checkResourceDoubleBooking(AssignmentRequest $request): array
    {
        $conflicts = [];

        // Check vehicle double booking
        if ($request->vehicle_id) {
            $overlapping = Assignment::where('vehicle_id', $request->vehicle_id)
                ->where('status', '!=', Assignment::STATUS_COMPLETED)
                ->where(function ($query) use ($request) {
                    $query->whereBetween('scheduled_start_time', [
                        $request->requested_start_date,
                        $request->requested_end_date ?? $request->requested_start_date->addDay()
                    ])->orWhereBetween('scheduled_end_time', [
                        $request->requested_start_date,
                        $request->requested_end_date ?? $request->requested_start_date->addDay()
                    ]);
                })
                ->exists();

            if ($overlapping) {
                $conflicts[] = [
                    'type' => AssignmentConflict::TYPE_RESOURCE_DOUBLE_BOOKING,
                    'severity' => AssignmentConflict::SEVERITY_HIGH,
                    'description' => 'Vehicle is already assigned during requested time period',
                    'resource_type' => 'vehicle',
                    'resource_id' => $request->vehicle_id
                ];
            }
        }

        // Check driver double booking
        if ($request->driver_id) {
            $overlapping = Assignment::where('driver_id', $request->driver_id)
                ->where('status', '!=', Assignment::STATUS_COMPLETED)
                ->where(function ($query) use ($request) {
                    $query->whereBetween('scheduled_start_time', [
                        $request->requested_start_date,
                        $request->requested_end_date ?? $request->requested_start_date->addDay()
                    ])->orWhereBetween('scheduled_end_time', [
                        $request->requested_start_date,
                        $request->requested_end_date ?? $request->requested_start_date->addDay()
                    ]);
                })
                ->exists();

            if ($overlapping) {
                $conflicts[] = [
                    'type' => AssignmentConflict::TYPE_RESOURCE_DOUBLE_BOOKING,
                    'severity' => AssignmentConflict::SEVERITY_HIGH,
                    'description' => 'Driver is already assigned during requested time period',
                    'resource_type' => 'driver',
                    'resource_id' => $request->driver_id
                ];
            }
        }

        return $conflicts;
    }

    /**
     * Check schedule overlap conflicts
     */
    private function checkScheduleOverlaps(AssignmentRequest $request): array
    {
        $conflicts = [];

        // Check for tight scheduling that might cause delays
        $nearbyAssignments = Assignment::where(function ($query) use ($request) {
            if ($request->driver_id) {
                $query->where('driver_id', $request->driver_id);
            }
            if ($request->vehicle_id) {
                $query->orWhere('vehicle_id', $request->vehicle_id);
            }
        })
        ->where('status', '!=', Assignment::STATUS_COMPLETED)
        ->whereBetween('scheduled_end_time', [
            $request->requested_start_date->subHours(2),
            $request->requested_start_date->addHours(2)
        ])
        ->exists();

        if ($nearbyAssignments) {
            $conflicts[] = [
                'type' => AssignmentConflict::TYPE_SCHEDULE_OVERLAP,
                'severity' => AssignmentConflict::SEVERITY_MEDIUM,
                'description' => 'Tight scheduling detected - may cause delays'
            ];
        }

        return $conflicts;
    }

    /**
     * Check driver availability
     */
    private function checkDriverAvailability(AssignmentRequest $request): array
    {
        $conflicts = [];

        if (!$request->driver_id) {
            return $conflicts;
        }

        $driver = Driver::find($request->driver_id);
        
        if (!$driver || !$driver->is_active) {
            $conflicts[] = [
                'type' => AssignmentConflict::TYPE_DRIVER_UNAVAILABLE,
                'severity' => AssignmentConflict::SEVERITY_HIGH,
                'description' => 'Driver is not active or available'
            ];
        }

        // Check driver license expiry
        if ($driver && $driver->license_expiry && $driver->license_expiry->isPast()) {
            $conflicts[] = [
                'type' => AssignmentConflict::TYPE_DRIVER_UNAVAILABLE,
                'severity' => AssignmentConflict::SEVERITY_CRITICAL,
                'description' => 'Driver license has expired'
            ];
        }

        return $conflicts;
    }

    /**
     * Check vehicle maintenance conflicts
     */
    private function checkVehicleMaintenance(AssignmentRequest $request): array
    {
        $conflicts = [];

        if (!$request->vehicle_id) {
            return $conflicts;
        }

        $vehicle = Vehicle::find($request->vehicle_id);

        if (!$vehicle || $vehicle->status === Vehicle::STATUS_MAINTENANCE) {
            $conflicts[] = [
                'type' => AssignmentConflict::TYPE_VEHICLE_MAINTENANCE,
                'severity' => AssignmentConflict::SEVERITY_HIGH,
                'description' => 'Vehicle is currently under maintenance'
            ];
        }

        return $conflicts;
    }

    /**
     * Check location conflicts
     */
    private function checkLocationConflicts(AssignmentRequest $request): array
    {
        $conflicts = [];

        // Check if vehicle is in a different location
        if ($request->vehicle_id && $request->pickup_address) {
            $vehicle = Vehicle::find($request->vehicle_id);
            
            if ($vehicle && $vehicle->current_location && 
                strtolower($vehicle->current_location) !== strtolower($request->pickup_address)) {
                $conflicts[] = [
                    'type' => AssignmentConflict::TYPE_LOCATION_CONFLICT,
                    'severity' => AssignmentConflict::SEVERITY_MEDIUM,
                    'description' => 'Vehicle is not at pickup location'
                ];
            }
        }

        return $conflicts;
    }

    /**
     * Check priority conflicts
     */
    private function checkPriorityConflicts(AssignmentRequest $request): array
    {
        $conflicts = [];

        // Check if high priority request conflicts with lower priority assignments
        if (in_array($request->priority, [AssignmentRequest::PRIORITY_URGENT, AssignmentRequest::PRIORITY_EMERGENCY])) {
            $lowerPriorityAssignments = Assignment::where(function ($query) use ($request) {
                if ($request->vehicle_id) {
                    $query->where('vehicle_id', $request->vehicle_id);
                }
                if ($request->driver_id) {
                    $query->orWhere('driver_id', $request->driver_id);
                }
            })
            ->where('priority', '!=', Assignment::PRIORITY_EMERGENCY)
            ->where('status', '!=', Assignment::STATUS_COMPLETED)
            ->whereBetween('scheduled_start_time', [
                $request->requested_start_date,
                $request->requested_end_date ?? $request->requested_start_date->addDay()
            ])
            ->exists();

            if ($lowerPriorityAssignments) {
                $conflicts[] = [
                    'type' => AssignmentConflict::TYPE_PRIORITY_CONFLICT,
                    'severity' => AssignmentConflict::SEVERITY_MEDIUM,
                    'description' => 'High priority request may override existing lower priority assignments'
                ];
            }
        }

        return $conflicts;
    }

    /**
     * Create conflict record
     */
    private function createConflictRecord(AssignmentRequest $request, array $conflictData): AssignmentConflict
    {
        return AssignmentConflict::create([
            'assignment_id' => $request->assignment_id,
            'conflict_type' => $conflictData['type'],
            'severity' => $conflictData['severity'],
            'conflict_description' => $conflictData['description'],
            'conflict_details' => $conflictData,
            'status' => AssignmentConflict::STATUS_DETECTED,
            'detected_at' => now(),
            'detected_by' => auth()->id(),
        ]);
    }

    /**
     * Create assignment conflict record
     */
    private function createAssignmentConflictRecord(Assignment $assignment, array $conflictData): AssignmentConflict
    {
        return AssignmentConflict::create([
            'assignment_id' => $assignment->id,
            'conflicting_assignment_id' => $conflictData['conflicting_assignment_id'] ?? null,
            'conflict_type' => $conflictData['type'],
            'severity' => $conflictData['severity'],
            'conflict_description' => $conflictData['description'],
            'conflict_details' => $conflictData,
            'status' => AssignmentConflict::STATUS_DETECTED,
            'detected_at' => now(),
            'detected_by' => auth()->id(),
        ]);
    }

    /**
     * Check overlapping assignments
     */
    private function checkOverlappingAssignments(Assignment $assignment): array
    {
        $conflicts = [];

        $overlapping = Assignment::where('id', '!=', $assignment->id)
            ->where(function ($query) use ($assignment) {
                $query->where('vehicle_id', $assignment->vehicle_id)
                      ->orWhere('driver_id', $assignment->driver_id);
            })
            ->where('status', '!=', Assignment::STATUS_COMPLETED)
            ->where(function ($query) use ($assignment) {
                $query->whereBetween('scheduled_start_time', [
                    $assignment->scheduled_start_time,
                    $assignment->scheduled_end_time
                ])->orWhereBetween('scheduled_end_time', [
                    $assignment->scheduled_start_time,
                    $assignment->scheduled_end_time
                ]);
            })
            ->get();

        foreach ($overlapping as $conflictingAssignment) {
            $conflicts[] = [
                'type' => AssignmentConflict::TYPE_SCHEDULE_OVERLAP,
                'severity' => AssignmentConflict::SEVERITY_HIGH,
                'description' => 'Assignment overlaps with existing assignment',
                'conflicting_assignment_id' => $conflictingAssignment->id
            ];
        }

        return $conflicts;
    }

    /**
     * Check resource availability for assignment
     */
    private function checkResourceAvailabilityForAssignment(Assignment $assignment): array
    {
        $conflicts = [];

        // Check vehicle availability
        if ($assignment->vehicle && $assignment->vehicle->status !== Vehicle::STATUS_ACTIVE) {
            $conflicts[] = [
                'type' => AssignmentConflict::TYPE_VEHICLE_MAINTENANCE,
                'severity' => AssignmentConflict::SEVERITY_HIGH,
                'description' => 'Assigned vehicle is not available'
            ];
        }

        // Check driver availability
        if ($assignment->driver && !$assignment->driver->is_active) {
            $conflicts[] = [
                'type' => AssignmentConflict::TYPE_DRIVER_UNAVAILABLE,
                'severity' => AssignmentConflict::SEVERITY_HIGH,
                'description' => 'Assigned driver is not available'
            ];
        }

        return $conflicts;
    }

    /**
     * Check operational constraints
     */
    private function checkOperationalConstraints(Assignment $assignment): array
    {
        $conflicts = [];

        // Check working hour limits
        if ($assignment->scheduled_start_time && $assignment->scheduled_end_time) {
            $duration = $assignment->scheduled_start_time->diffInHours($assignment->scheduled_end_time);
            
            if ($duration > 12) {
                $conflicts[] = [
                    'type' => AssignmentConflict::TYPE_SCHEDULE_OVERLAP,
                    'severity' => AssignmentConflict::SEVERITY_MEDIUM,
                    'description' => 'Assignment duration exceeds recommended limits'
                ];
            }
        }

        return $conflicts;
    }

    /**
     * Generate resolution suggestions
     */
    private function generateResolutionSuggestions(AssignmentConflict $conflict): array
    {
        $suggestions = [];

        switch ($conflict->conflict_type) {
            case AssignmentConflict::TYPE_RESOURCE_DOUBLE_BOOKING:
                $suggestions = [
                    'reschedule' => 'Reschedule one of the conflicting assignments',
                    'alternative_resource' => 'Find alternative vehicle or driver',
                    'priority_override' => 'Override lower priority assignment if applicable'
                ];
                break;

            case AssignmentConflict::TYPE_SCHEDULE_OVERLAP:
                $suggestions = [
                    'adjust_timing' => 'Adjust start/end times to eliminate overlap',
                    'buffer_time' => 'Add buffer time between assignments',
                    'split_assignment' => 'Split long assignment into multiple shorter ones'
                ];
                break;

            case AssignmentConflict::TYPE_VEHICLE_MAINTENANCE:
                $suggestions = [
                    'alternative_vehicle' => 'Find alternative vehicle with similar capabilities',
                    'postpone_maintenance' => 'Postpone non-critical maintenance if safe',
                    'expedite_maintenance' => 'Expedite maintenance completion'
                ];
                break;

            case AssignmentConflict::TYPE_DRIVER_UNAVAILABLE:
                $suggestions = [
                    'alternative_driver' => 'Find qualified alternative driver',
                    'driver_training' => 'Arrange driver training if qualification issue',
                    'license_renewal' => 'Expedite license renewal process'
                ];
                break;

            default:
                $suggestions = [
                    'manual_review' => 'Requires manual review and resolution'
                ];
        }

        return $suggestions;
    }

    /**
     * Attempt automatic resolution
     */
    private function attemptAutoResolution(AssignmentConflict $conflict): ?array
    {
        // Only attempt auto-resolution for low and medium severity conflicts
        if ($conflict->severity === AssignmentConflict::SEVERITY_CRITICAL) {
            return null;
        }

        switch ($conflict->conflict_type) {
            case AssignmentConflict::TYPE_SCHEDULE_OVERLAP:
                if ($conflict->severity === AssignmentConflict::SEVERITY_MEDIUM) {
                    return [
                        'resolution_type' => 'auto_buffer_adjustment',
                        'action' => 'Added 30-minute buffer between assignments',
                        'notes' => 'Automatically adjusted scheduling to prevent overlap'
                    ];
                }
                break;

            case AssignmentConflict::TYPE_LOCATION_CONFLICT:
                return [
                    'resolution_type' => 'auto_location_update',
                    'action' => 'Updated vehicle location to match assignment',
                    'notes' => 'Automatically updated vehicle current location'
                ];
        }

        return null;
    }

    /**
     * Apply resolution to conflict
     */
    private function applyResolution(AssignmentConflict $conflict, array $resolutionData): void
    {
        switch ($resolutionData['resolution_type'] ?? null) {
            case 'reschedule':
                $this->applyRescheduleResolution($conflict, $resolutionData);
                break;

            case 'alternative_resource':
                $this->applyAlternativeResourceResolution($conflict, $resolutionData);
                break;

            case 'auto_buffer_adjustment':
                $this->applyBufferAdjustment($conflict, $resolutionData);
                break;

            case 'auto_location_update':
                $this->applyLocationUpdate($conflict, $resolutionData);
                break;

            default:
                // Manual resolution - no automatic action
                break;
        }
    }

    /**
     * Apply reschedule resolution
     */
    private function applyRescheduleResolution(AssignmentConflict $conflict, array $resolutionData): void
    {
        if ($conflict->assignment && isset($resolutionData['new_start_time'])) {
            $conflict->assignment->update([
                'scheduled_start_time' => $resolutionData['new_start_time'],
                'scheduled_end_time' => $resolutionData['new_end_time'] ?? null
            ]);
        }
    }

    /**
     * Apply alternative resource resolution
     */
    private function applyAlternativeResourceResolution(AssignmentConflict $conflict, array $resolutionData): void
    {
        if ($conflict->assignment) {
            $updateData = [];
            
            if (isset($resolutionData['alternative_vehicle_id'])) {
                $updateData['vehicle_id'] = $resolutionData['alternative_vehicle_id'];
            }
            
            if (isset($resolutionData['alternative_driver_id'])) {
                $updateData['driver_id'] = $resolutionData['alternative_driver_id'];
            }

            if (!empty($updateData)) {
                $conflict->assignment->update($updateData);
            }
        }
    }

    /**
     * Apply buffer adjustment
     */
    private function applyBufferAdjustment(AssignmentConflict $conflict, array $resolutionData): void
    {
        if ($conflict->assignment && $conflict->assignment->scheduled_start_time) {
            $conflict->assignment->update([
                'scheduled_start_time' => $conflict->assignment->scheduled_start_time->addMinutes(30)
            ]);
        }
    }

    /**
     * Apply location update
     */
    private function applyLocationUpdate(AssignmentConflict $conflict, array $resolutionData): void
    {
        if ($conflict->assignment && $conflict->assignment->vehicle) {
            $conflict->assignment->vehicle->update([
                'current_location' => $conflict->assignment->pickup_location
            ]);
        }
    }

    /**
     * Calculate average resolution time
     */
    private function calculateAverageResolutionTime(int $days): float
    {
        $resolved = AssignmentConflict::resolved()
            ->where('resolved_at', '>=', now()->subDays($days))
            ->whereNotNull('detected_at')
            ->get();

        if ($resolved->isEmpty()) {
            return 0;
        }

        $totalMinutes = $resolved->sum(function ($conflict) {
            return $conflict->detected_at->diffInMinutes($conflict->resolved_at);
        });

        return round($totalMinutes / $resolved->count(), 2);
    }

    /**
     * Get conflicts by type
     */
    private function getConflictsByType(int $days): array
    {
        return AssignmentConflict::where('detected_at', '>=', now()->subDays($days))
            ->selectRaw('conflict_type, COUNT(*) as count')
            ->groupBy('conflict_type')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->conflict_type => $item->count];
            })
            ->toArray();
    }

    /**
     * Get conflicts by severity
     */
    private function getConflictsBySeverityBreakdown(int $days): array
    {
        return AssignmentConflict::where('detected_at', '>=', now()->subDays($days))
            ->selectRaw('severity, COUNT(*) as count')
            ->groupBy('severity')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->severity => $item->count];
            })
            ->toArray();
    }

    /**
     * Calculate auto-resolution rate
     */
    private function calculateAutoResolutionRate(int $days): float
    {
        $total = AssignmentConflict::where('detected_at', '>=', now()->subDays($days))->count();
        
        if ($total === 0) {
            return 0;
        }

        $autoResolved = AssignmentConflict::where('detected_at', '>=', now()->subDays($days))
            ->where('resolution_notes', 'LIKE', '%Automatically%')
            ->count();

        return round(($autoResolved / $total) * 100, 2);
    }
}