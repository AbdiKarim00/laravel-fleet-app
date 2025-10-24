<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Assignment;
use App\Models\DriverDocument;
use App\Models\VehicleDocument;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Compliance Monitoring Service
 * 
 * Automatically monitors and enforces compliance for drivers and vehicles
 * including license validity, document expiration, and safety requirements.
 */
class ComplianceMonitoringService
{
    /**
     * Check all compliance violations and generate alerts
     */
    public function checkAllCompliance(bool $useCache = true): array
    {
        if ($useCache) {
            $cacheKey = 'compliance_check_' . now()->format('Y-m-d_H');
            $cachedResult = Cache::get($cacheKey);
            
            if ($cachedResult) {
                return $cachedResult;
            }
        }
        
        $violations = [
            'driver_violations' => $this->checkDriverCompliance(100),
            'vehicle_violations' => $this->checkVehicleCompliance(100),
            'assignment_violations' => $this->checkAssignmentCompliance(100),
        ];

        // Log compliance check results
        Log::info('Compliance check completed', [
            'driver_violations' => count($violations['driver_violations']),
            'vehicle_violations' => count($violations['vehicle_violations']),
            'assignment_violations' => count($violations['assignment_violations']),
        ]);
        
        // Cache results for 1 hour
        if ($useCache) {
            Cache::put($cacheKey, $violations, 3600);
        }

        return $violations;
    }

    /**
     * Check driver compliance violations
     */
    public function checkDriverCompliance(int $perPage = 100): Collection
    {
        $violations = collect();
        $page = 1;

        do {
            // Get active drivers with necessary relationships using pagination
            $drivers = Driver::where('is_active', true)
                ->with(['documents'])
                ->paginate($perPage, ['*'], 'page', $page);

            foreach ($drivers as $driver) {
                $driverViolations = $this->checkIndividualDriverCompliance($driver);
                if (!empty($driverViolations)) {
                    $violations = $violations->merge($driverViolations);
                }
            }
            
            $page++;
        } while ($drivers->hasMorePages());

        return $violations;
    }

    /**
     * Check vehicle compliance violations
     */
    public function checkVehicleCompliance(int $perPage = 100): Collection
    {
        $violations = collect();
        $page = 1;

        do {
            // Get active vehicles with necessary relationships using pagination
            $vehicles = Vehicle::whereNull('date_of_disposal')
                ->where('asset_condition', '!=', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)
                ->with([
                    'registrationDocuments',
                    'insuranceDocuments',
                    'inspectionDocuments'
                ])
                ->paginate($perPage, ['*'], 'page', $page);

            foreach ($vehicles as $vehicle) {
                $vehicleViolations = $this->checkIndividualVehicleCompliance($vehicle);
                if (!empty($vehicleViolations)) {
                    $violations = $violations->merge($vehicleViolations);
                }
            }
            
            $page++;
        } while ($vehicles->hasMorePages());

        return $violations;
    }

    /**
     * Check assignment compliance violations
     */
    public function checkAssignmentCompliance(int $perPage = 100): Collection
    {
        $violations = collect();
        $page = 1;

        do {
            // Get active assignments with necessary relationships using pagination
            $assignments = Assignment::whereIn('status', [
                Assignment::STATUS_ACTIVE,
                Assignment::STATUS_IN_PROGRESS
            ])->with([
                'driver' => function($query) {
                    $query->with(['documents']);
                },
                'vehicle' => function($query) {
                    $query->with([
                        'registrationDocuments',
                        'insuranceDocuments',
                        'inspectionDocuments'
                    ]);
                }
            ])->paginate($perPage, ['*'], 'page', $page);

            foreach ($assignments as $assignment) {
                $assignmentViolations = $this->checkIndividualAssignmentCompliance($assignment);
                if (!empty($assignmentViolations)) {
                    $violations = $violations->merge($assignmentViolations);
                }
            }
            
            $page++;
        } while ($assignments->hasMorePages());

        return $violations;
    }

    /**
     * Check compliance for an individual driver
     */
    public function checkIndividualDriverCompliance(Driver $driver): array
    {
        $violations = [];

        // Check license expiration
        if ($driver->license_expiry_date && $driver->license_expiry_date->isPast()) {
            $violations[] = [
                'type' => 'driver_license_expired',
                'driver_id' => $driver->id,
                'severity' => 'critical',
                'message' => "Driver {$driver->name} has an expired license",
                'details' => [
                    'license_number' => $driver->license_number,
                    'expiry_date' => $driver->license_expiry_date,
                ]
            ];
        }

        // Check license expiration warning (30 days)
        if ($driver->license_expiry_date && 
            $driver->license_expiry_date->isFuture() &&
            $driver->license_expiry_date->diffInDays(now()) <= 30) {
            $violations[] = [
                'type' => 'driver_license_expiring_soon',
                'driver_id' => $driver->id,
                'severity' => 'warning',
                'message' => "Driver {$driver->name}'s license expires soon",
                'details' => [
                    'license_number' => $driver->license_number,
                    'expiry_date' => $driver->license_expiry_date,
                ]
            ];
        }

        // Check required documents
        $requiredDocuments = ['driver_license', 'medical_certificate', 'training_certificate'];
        $missingDocuments = $this->checkMissingDriverDocuments($driver, $requiredDocuments);
        
        if (!empty($missingDocuments)) {
            $violations[] = [
                'type' => 'driver_missing_documents',
                'driver_id' => $driver->id,
                'severity' => 'warning',
                'message' => "Driver {$driver->name} is missing required documents",
                'details' => [
                    'missing_documents' => $missingDocuments,
                ]
            ];
        }

        // Check expired documents
        $expiredDocuments = $this->checkExpiredDriverDocuments($driver);
        
        if (!empty($expiredDocuments)) {
            $violations[] = [
                'type' => 'driver_expired_documents',
                'driver_id' => $driver->id,
                'severity' => 'critical',
                'message' => "Driver {$driver->name} has expired documents",
                'details' => [
                    'expired_documents' => $expiredDocuments,
                ]
            ];
        }

        return $violations;
    }

    /**
     * Check compliance for an individual vehicle
     */
    public function checkIndividualVehicleCompliance(Vehicle $vehicle): array
    {
        $violations = [];

        // Use already loaded documents if available
        $registrationDocuments = $vehicle->relationLoaded('registrationDocuments') ? 
            $vehicle->registrationDocuments : 
            $vehicle->registrationDocuments()->get();
            
        $insuranceDocuments = $vehicle->relationLoaded('insuranceDocuments') ? 
            $vehicle->insuranceDocuments : 
            $vehicle->insuranceDocuments()->get();
            
        $inspectionDocuments = $vehicle->relationLoaded('inspectionDocuments') ? 
            $vehicle->inspectionDocuments : 
            $vehicle->inspectionDocuments()->get();

        // Check registration expiration
        $registrationDocument = $registrationDocuments->first();
        if ($registrationDocument && $registrationDocument->expiry_date && 
            $registrationDocument->expiry_date->isPast()) {
            $violations[] = [
                'type' => 'vehicle_registration_expired',
                'vehicle_id' => $vehicle->id,
                'severity' => 'critical',
                'message' => "Vehicle {$vehicle->registration_number} has expired registration",
                'details' => [
                    'expiry_date' => $registrationDocument->expiry_date,
                ]
            ];
        }

        // Check registration expiration warning (30 days)
        if ($registrationDocument && $registrationDocument->expiry_date && 
            $registrationDocument->expiry_date->isFuture() &&
            $registrationDocument->expiry_date->diffInDays(now()) <= 30) {
            $violations[] = [
                'type' => 'vehicle_registration_expiring_soon',
                'vehicle_id' => $vehicle->id,
                'severity' => 'warning',
                'message' => "Vehicle {$vehicle->registration_number}'s registration expires soon",
                'details' => [
                    'expiry_date' => $registrationDocument->expiry_date,
                ]
            ];
        }

        // Check insurance expiration
        $insuranceDocument = $insuranceDocuments->first();
        if ($insuranceDocument && $insuranceDocument->expiry_date && 
            $insuranceDocument->expiry_date->isPast()) {
            $violations[] = [
                'type' => 'vehicle_insurance_expired',
                'vehicle_id' => $vehicle->id,
                'severity' => 'critical',
                'message' => "Vehicle {$vehicle->registration_number} has expired insurance",
                'details' => [
                    'expiry_date' => $insuranceDocument->expiry_date,
                ]
            ];
        }

        // Check insurance expiration warning (30 days)
        if ($insuranceDocument && $insuranceDocument->expiry_date && 
            $insuranceDocument->expiry_date->isFuture() &&
            $insuranceDocument->expiry_date->diffInDays(now()) <= 30) {
            $violations[] = [
                'type' => 'vehicle_insurance_expiring_soon',
                'vehicle_id' => $vehicle->id,
                'severity' => 'warning',
                'message' => "Vehicle {$vehicle->registration_number}'s insurance expires soon",
                'details' => [
                    'expiry_date' => $insuranceDocument->expiry_date,
                ]
            ];
        }

        // Check inspection expiration
        $inspectionDocument = $inspectionDocuments->first();
        if ($inspectionDocument && $inspectionDocument->expiry_date && 
            $inspectionDocument->expiry_date->isPast()) {
            $violations[] = [
                'type' => 'vehicle_inspection_expired',
                'vehicle_id' => $vehicle->id,
                'severity' => 'critical',
                'message' => "Vehicle {$vehicle->registration_number} has expired inspection",
                'details' => [
                    'expiry_date' => $inspectionDocument->expiry_date,
                ]
            ];
        }

        // Check inspection expiration warning (30 days)
        if ($inspectionDocument && $inspectionDocument->expiry_date && 
            $inspectionDocument->expiry_date->isFuture() &&
            $inspectionDocument->expiry_date->diffInDays(now()) <= 30) {
            $violations[] = [
                'type' => 'vehicle_inspection_expiring_soon',
                'vehicle_id' => $vehicle->id,
                'severity' => 'warning',
                'message' => "Vehicle {$vehicle->registration_number}'s inspection expires soon",
                'details' => [
                    'expiry_date' => $inspectionDocument->expiry_date,
                ]
            ];
        }

        // Check if vehicle is roadworthy
        if (!$vehicle->isCompliant()) {
            $violations[] = [
                'type' => 'vehicle_not_compliant',
                'vehicle_id' => $vehicle->id,
                'severity' => 'critical',
                'message' => "Vehicle {$vehicle->registration_number} is not compliant",
                'details' => [
                    'reason' => 'Missing required documents or expired documents',
                ]
            ];
        }

        return $violations;
    }

    /**
     * Check compliance for an individual assignment
     */
    public function checkIndividualAssignmentCompliance(Assignment $assignment): array
    {
        $violations = [];

        // Check driver compliance for active assignment
        if ($assignment->driver) {
            $driverViolations = $this->checkIndividualDriverCompliance($assignment->driver);
            foreach ($driverViolations as $violation) {
                $violations[] = array_merge($violation, [
                    'type' => 'assignment_driver_violation',
                    'assignment_id' => $assignment->id,
                    'message' => "Assignment #{$assignment->id}: " . $violation['message'],
                ]);
            }
        }

        // Check vehicle compliance for active assignment
        if ($assignment->vehicle) {
            $vehicleViolations = $this->checkIndividualVehicleCompliance($assignment->vehicle);
            foreach ($vehicleViolations as $violation) {
                $violations[] = array_merge($violation, [
                    'type' => 'assignment_vehicle_violation',
                    'assignment_id' => $assignment->id,
                    'message' => "Assignment #{$assignment->id}: " . $violation['message'],
                ]);
            }
        }

        return $violations;
    }

    /**
     * Check for missing driver documents
     */
    private function checkMissingDriverDocuments(Driver $driver, array $requiredDocumentTypes): array
    {
        $missing = [];
        
        // Use already loaded documents if available
        $existingDocuments = $driver->relationLoaded('documents') ? 
            $driver->documents : 
            $driver->documents()->get();
        
        $existingTypes = $existingDocuments->pluck('type')->toArray();
        
        foreach ($requiredDocumentTypes as $docType) {
            if (!in_array($docType, $existingTypes)) {
                $missing[] = $docType;
            }
        }
        
        return $missing;
    }

    /**
     * Check for expired driver documents
     */
    private function checkExpiredDriverDocuments(Driver $driver): array
    {
        $expired = [];
        
        // Use already loaded documents if available
        $documents = $driver->relationLoaded('documents') ? 
            $driver->documents : 
            $driver->documents()
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', now())
                ->get();
                
        // Filter for expired documents if we used loaded documents
        if ($driver->relationLoaded('documents')) {
            $documents = $documents->filter(function ($document) {
                return $document->expires_at && $document->expires_at->isPast();
            });
        }
            
        foreach ($documents as $document) {
            $expired[] = [
                'document_type' => $document->type,
                'name' => $document->name,
                'expiry_date' => $document->expires_at,
            ];
        }
        
        return $expired;
    }

    /**
     * Generate compliance report
     */
    public function generateComplianceReport(): array
    {
        $violations = $this->checkAllCompliance();
        
        return [
            'generated_at' => now(),
            'summary' => [
                'total_driver_violations' => count($violations['driver_violations']),
                'total_vehicle_violations' => count($violations['vehicle_violations']),
                'total_assignment_violations' => count($violations['assignment_violations']),
                'critical_violations' => $this->countViolationsBySeverity($violations, 'critical'),
                'warning_violations' => $this->countViolationsBySeverity($violations, 'warning'),
            ],
            'violations' => $violations,
        ];
    }

    /**
     * Count violations by severity
     */
    private function countViolationsBySeverity(array $violations, string $severity): int
    {
        $count = 0;
        
        foreach ($violations as $categoryViolations) {
            foreach ($categoryViolations as $violation) {
                if (isset($violation['severity']) && $violation['severity'] === $severity) {
                    $count++;
                }
            }
        }
        
        return $count;
    }

    /**
     * Get compliance statistics
     */
    public function getComplianceStatistics(): array
    {
        $totalDrivers = Driver::where('is_active', true)->count();
        $totalVehicles = Vehicle::whereNull('date_of_disposal')
            ->where('asset_condition', '!=', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)
            ->count();
            
        $compliantDrivers = $this->getCompliantDriverCount();
        $compliantVehicles = $this->getCompliantVehicleCount();
        
        return [
            'driver_compliance_rate' => $totalDrivers > 0 ? round(($compliantDrivers / $totalDrivers) * 100, 2) : 0,
            'vehicle_compliance_rate' => $totalVehicles > 0 ? round(($compliantVehicles / $totalVehicles) * 100, 2) : 0,
            'total_drivers' => $totalDrivers,
            'compliant_drivers' => $compliantDrivers,
            'total_vehicles' => $totalVehicles,
            'compliant_vehicles' => $compliantVehicles,
        ];
    }

    /**
     * Get compliant driver count
     */
    private function getCompliantDriverCount(): int
    {
        $drivers = Driver::where('is_active', true)->get();
        $compliantCount = 0;
        
        foreach ($drivers as $driver) {
            if (empty($this->checkIndividualDriverCompliance($driver))) {
                $compliantCount++;
            }
        }
        
        return $compliantCount;
    }

    /**
     * Get compliant vehicle count
     */
    private function getCompliantVehicleCount(): int
    {
        $vehicles = Vehicle::whereNull('date_of_disposal')
            ->where('asset_condition', '!=', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)
            ->get();
        $compliantCount = 0;
        
        foreach ($vehicles as $vehicle) {
            if (empty($this->checkIndividualVehicleCompliance($vehicle))) {
                $compliantCount++;
            }
        }
        
        return $compliantCount;
    }

    /**
     * Get compliance alerts for dashboard display
     */
    public function getComplianceAlertsForDashboard(): Collection
    {
        try {
            // Get recent compliance violations (limit to 10 for dashboard)
            $violations = $this->checkAllCompliance();
            
            $alerts = collect();
            
            // Process driver violations
            foreach ($violations['driver_violations']->take(5) as $violation) {
                $alerts->push([
                    'id' => 'driver_' . $violation['driver_id'] . '_' . $violation['type'],
                    'type' => 'compliance',
                    'severity' => $violation['severity'],
                    'title' => 'Driver Compliance Alert',
                    'message' => $violation['message'],
                    'category' => 'driver',
                    'created_at' => now(),
                    'data' => $violation['details'] ?? []
                ]);
            }
            
            // Process vehicle violations
            foreach ($violations['vehicle_violations']->take(5) as $violation) {
                $alerts->push([
                    'id' => 'vehicle_' . $violation['vehicle_id'] . '_' . $violation['type'],
                    'type' => 'compliance',
                    'severity' => $violation['severity'],
                    'title' => 'Vehicle Compliance Alert',
                    'message' => $violation['message'],
                    'category' => 'vehicle',
                    'created_at' => now(),
                    'data' => $violation['details'] ?? []
                ]);
            }
            
            return $alerts->sortByDesc('severity')->take(10);
            
        } catch (\Exception $e) {
            Log::error('Error getting compliance alerts for dashboard: ' . $e->getMessage());
            return collect();
        }
    }
}