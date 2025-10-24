<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleRequest;
use App\Models\DriverCertification;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DriverQualificationService
{
    /**
     * Check if a driver is qualified to operate a specific vehicle
     */
    public function isDriverQualifiedForVehicle(Driver $driver, Vehicle $vehicle): array
    {
        $qualifications = [
            'qualified' => true,
            'issues' => [],
            'warnings' => [],
            'requirements_met' => [],
            'requirements_failed' => [],
        ];

        // Check license validity
        $licenseCheck = $this->checkLicenseValidity($driver);
        if (!$licenseCheck['valid']) {
            $qualifications['qualified'] = false;
            $qualifications['issues'][] = $licenseCheck['message'];
            $qualifications['requirements_failed'][] = 'Valid License';
        } else {
            $qualifications['requirements_met'][] = 'Valid License';
            if ($licenseCheck['expires_soon']) {
                $qualifications['warnings'][] = $licenseCheck['warning'];
            }
        }

        // Check license class compatibility
        $licenseClassCheck = $this->checkLicenseClassCompatibility($driver, $vehicle);
        if (!$licenseClassCheck['compatible']) {
            $qualifications['qualified'] = false;
            $qualifications['issues'][] = $licenseClassCheck['message'];
            $qualifications['requirements_failed'][] = 'License Class';
        } else {
            $qualifications['requirements_met'][] = 'License Class';
        }

        // Check age requirements
        $ageCheck = $this->checkAgeRequirement($driver, $vehicle);
        if (!$ageCheck['meets_requirement']) {
            $qualifications['qualified'] = false;
            $qualifications['issues'][] = $ageCheck['message'];
            $qualifications['requirements_failed'][] = 'Age Requirement';
        } else {
            $qualifications['requirements_met'][] = 'Age Requirement';
        }

        // Check experience requirements
        $experienceCheck = $this->checkExperienceRequirement($driver, $vehicle);
        if (!$experienceCheck['meets_requirement']) {
            $qualifications['qualified'] = false;
            $qualifications['issues'][] = $experienceCheck['message'];
            $qualifications['requirements_failed'][] = 'Experience Requirement';
        } else {
            $qualifications['requirements_met'][] = 'Experience Requirement';
        }

        // Check defensive driving requirement
        if ($vehicle->requires_defensive_driving && !$driver->has_defensive_driving) {
            $qualifications['qualified'] = false;
            $qualifications['issues'][] = 'Driver must have defensive driving certification';
            $qualifications['requirements_failed'][] = 'Defensive Driving';
        } else if ($vehicle->requires_defensive_driving) {
            $qualifications['requirements_met'][] = 'Defensive Driving';
        }

        // Check first aid requirement
        if ($vehicle->requires_first_aid && !$driver->has_first_aid) {
            $qualifications['qualified'] = false;
            $qualifications['issues'][] = 'Driver must have first aid certification';
            $qualifications['requirements_failed'][] = 'First Aid';
        } else if ($vehicle->requires_first_aid) {
            $qualifications['requirements_met'][] = 'First Aid';
        }

        // Check additional certifications
        $certificationCheck = $this->checkRequiredCertifications($driver, $vehicle);
        if (!$certificationCheck['all_met']) {
            $qualifications['qualified'] = false;
            $qualifications['issues'] = array_merge($qualifications['issues'], $certificationCheck['missing']);
            $qualifications['requirements_failed'] = array_merge($qualifications['requirements_failed'], $certificationCheck['failed']);
        }
        $qualifications['requirements_met'] = array_merge($qualifications['requirements_met'], $certificationCheck['met']);

        // Check driver compliance status
        $complianceCheck = $this->checkDriverCompliance($driver);
        if (!$complianceCheck['compliant']) {
            $qualifications['qualified'] = false;
            $qualifications['issues'][] = $complianceCheck['message'];
            $qualifications['requirements_failed'][] = 'Compliance Status';
        } else {
            $qualifications['requirements_met'][] = 'Compliance Status';
        }

        // Check special requirements
        $specialCheck = $this->checkSpecialRequirements($driver, $vehicle);
        if (!$specialCheck['all_met']) {
            $qualifications['warnings'] = array_merge($qualifications['warnings'], $specialCheck['warnings']);
        }

        return $qualifications;
    }

    /**
     * Get qualified drivers for a specific vehicle
     */
    public function getQualifiedDriversForVehicle(Vehicle $vehicle): Collection
    {
        $allDrivers = Driver::where('employment_type', '!=', 'terminated')
            ->with(['certifications', 'compliance'])
            ->get();

        $qualifiedDrivers = collect();

        foreach ($allDrivers as $driver) {
            $qualification = $this->isDriverQualifiedForVehicle($driver, $vehicle);
            
            if ($qualification['qualified']) {
                $driver->qualification_status = $qualification;
                $qualifiedDrivers->push($driver);
            }
        }

        return $qualifiedDrivers->sortBy(function ($driver) {
            // Sort by experience and qualification score
            return [
                count($driver->qualification_status['warnings']), // Fewer warnings first
                -$this->calculateExperienceScore($driver), // More experience first
            ];
        });
    }

    /**
     * Get qualified drivers for a vehicle request
     */
    public function getQualifiedDriversForRequest(VehicleRequest $request): Collection
    {
        // If specific vehicle is assigned, check for that vehicle
        if ($request->assigned_vehicle_id) {
            $vehicle = Vehicle::find($request->assigned_vehicle_id);
            return $this->getQualifiedDriversForVehicle($vehicle);
        }

        // Otherwise, find drivers qualified for the requested vehicle type
        $vehicleType = $request->vehicle_type;
        $qualifiedDrivers = collect();

        // Get sample vehicles of the requested type to check requirements
        $sampleVehicles = Vehicle::where('type', $vehicleType)
            ->where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
            ->limit(5)
            ->get();

        if ($sampleVehicles->isEmpty()) {
            return $qualifiedDrivers;
        }

        $allDrivers = Driver::where('employment_type', '!=', 'terminated')
            ->with(['certifications', 'compliance'])
            ->get();

        foreach ($allDrivers as $driver) {
            $qualifiedForAll = true;
            
            foreach ($sampleVehicles as $vehicle) {
                $qualification = $this->isDriverQualifiedForVehicle($driver, $vehicle);
                if (!$qualification['qualified']) {
                    $qualifiedForAll = false;
                    break;
                }
            }

            if ($qualifiedForAll) {
                $qualifiedDrivers->push($driver);
            }
        }

        return $qualifiedDrivers;
    }

    /**
     * Validate driver qualification for vehicle assignment
     */
    public function validateDriverAssignment(int $driverId, int $vehicleId): array
    {
        $driver = Driver::find($driverId);
        $vehicle = Vehicle::find($vehicleId);

        if (!$driver || !$vehicle) {
            return [
                'valid' => false,
                'message' => 'Driver or vehicle not found',
                'issues' => ['Invalid driver or vehicle ID'],
            ];
        }

        $qualification = $this->isDriverQualifiedForVehicle($driver, $vehicle);

        return [
            'valid' => $qualification['qualified'],
            'message' => $qualification['qualified'] 
                ? 'Driver is qualified for this vehicle'
                : 'Driver does not meet vehicle requirements',
            'issues' => $qualification['issues'],
            'warnings' => $qualification['warnings'],
            'qualification_details' => $qualification,
        ];
    }

    /**
     * Get qualification summary for dashboard
     */
    public function getQualificationSummary(): array
    {
        $totalDrivers = Driver::where('employment_type', '!=', 'terminated')->count();
        $driversWithExpiredLicenses = Driver::where('license_expiry', '<', now())->count();
        $driversWithExpiringSoon = Driver::whereBetween('license_expiry', [now(), now()->addDays(30)])->count();
        
        $vehicleTypes = Vehicle::select('type')->distinct()->pluck('type');
        $qualificationByType = [];

        foreach ($vehicleTypes as $type) {
            $vehicles = Vehicle::where('type', $type)->first();
            if ($vehicles) {
                $qualified = $this->getQualifiedDriversForVehicle($vehicles)->count();
                $qualificationByType[$type] = [
                    'qualified_drivers' => $qualified,
                    'percentage' => $totalDrivers > 0 ? ($qualified / $totalDrivers) * 100 : 0,
                ];
            }
        }

        return [
            'total_drivers' => $totalDrivers,
            'expired_licenses' => $driversWithExpiredLicenses,
            'expiring_soon' => $driversWithExpiringSoon,
            'qualification_by_vehicle_type' => $qualificationByType,
            'compliance_rate' => $totalDrivers > 0 ? (($totalDrivers - $driversWithExpiredLicenses) / $totalDrivers) * 100 : 0,
        ];
    }

    private function checkLicenseValidity(Driver $driver): array
    {
        if (!$driver->license_expiry) {
            return [
                'valid' => false,
                'message' => 'Driver license expiry date not set',
                'expires_soon' => false,
            ];
        }

        $expiryDate = Carbon::parse($driver->license_expiry);
        $now = Carbon::now();

        if ($expiryDate->isPast()) {
            return [
                'valid' => false,
                'message' => "Driver license expired on {$expiryDate->format('Y-m-d')}",
                'expires_soon' => false,
            ];
        }

        $daysUntilExpiry = $now->diffInDays($expiryDate);
        $expiresSoon = $daysUntilExpiry <= 30;

        return [
            'valid' => true,
            'message' => 'License is valid',
            'expires_soon' => $expiresSoon,
            'warning' => $expiresSoon ? "License expires in {$daysUntilExpiry} days" : null,
            'days_until_expiry' => $daysUntilExpiry,
        ];
    }

    private function checkLicenseClassCompatibility(Driver $driver, Vehicle $vehicle): array
    {
        if (!$vehicle->required_license_classes) {
            return ['compatible' => true, 'message' => 'No specific license class required'];
        }

        $requiredClasses = $vehicle->required_license_classes;
        $driverClass = $driver->license_class;

        if (in_array($driverClass, $requiredClasses)) {
            return [
                'compatible' => true,
                'message' => "Driver has required license class: {$driverClass}",
            ];
        }

        return [
            'compatible' => false,
            'message' => "Driver license class '{$driverClass}' not compatible. Required: " . implode(', ', $requiredClasses),
        ];
    }

    private function checkAgeRequirement(Driver $driver, Vehicle $vehicle): array
    {
        if (!$vehicle->minimum_age || !$driver->age) {
            return ['meets_requirement' => true, 'message' => 'Age requirement met'];
        }

        if ($driver->age >= $vehicle->minimum_age) {
            return [
                'meets_requirement' => true,
                'message' => "Driver age ({$driver->age}) meets minimum requirement ({$vehicle->minimum_age})",
            ];
        }

        return [
            'meets_requirement' => false,
            'message' => "Driver age ({$driver->age}) below minimum requirement ({$vehicle->minimum_age})",
        ];
    }

    private function checkExperienceRequirement(Driver $driver, Vehicle $vehicle): array
    {
        if (!$vehicle->minimum_experience_months || !$driver->date_hired) {
            return ['meets_requirement' => true, 'message' => 'Experience requirement met'];
        }

        $experienceMonths = Carbon::parse($driver->date_hired)->diffInMonths(Carbon::now());
        
        if ($experienceMonths >= $vehicle->minimum_experience_months) {
            return [
                'meets_requirement' => true,
                'message' => "Driver has {$experienceMonths} months experience (required: {$vehicle->minimum_experience_months})",
            ];
        }

        return [
            'meets_requirement' => false,
            'message' => "Driver has {$experienceMonths} months experience, requires {$vehicle->minimum_experience_months} months",
        ];
    }

    private function checkRequiredCertifications(Driver $driver, Vehicle $vehicle): array
    {
        if (!$vehicle->required_certifications) {
            return ['all_met' => true, 'missing' => [], 'met' => [], 'failed' => []];
        }

        $requiredCerts = $vehicle->required_certifications;
        $driverCerts = $driver->certifications()->where('status', 'active')
            ->where('expiry_date', '>', now())
            ->pluck('certification_type')
            ->toArray();

        $missing = [];
        $met = [];
        $failed = [];

        foreach ($requiredCerts as $requiredCert) {
            if (in_array($requiredCert, $driverCerts)) {
                $met[] = $requiredCert;
            } else {
                $missing[] = "Missing certification: {$requiredCert}";
                $failed[] = $requiredCert;
            }
        }

        return [
            'all_met' => empty($missing),
            'missing' => $missing,
            'met' => $met,
            'failed' => $failed,
        ];
    }

    private function checkDriverCompliance(Driver $driver): array
    {
        $compliance = $driver->compliance()->latest()->first();
        
        if (!$compliance) {
            return [
                'compliant' => false,
                'message' => 'Driver compliance status not set',
            ];
        }

        if ($compliance->status !== 'compliant') {
            return [
                'compliant' => false,
                'message' => "Driver compliance status: {$compliance->status}",
            ];
        }

        return [
            'compliant' => true,
            'message' => 'Driver is compliant',
        ];
    }

    private function checkSpecialRequirements(Driver $driver, Vehicle $vehicle): array
    {
        if (!$vehicle->special_requirements) {
            return ['all_met' => true, 'warnings' => []];
        }

        $warnings = [];
        
        foreach ($vehicle->special_requirements as $requirement) {
            // Add logic for special requirements checking
            // This could include things like:
            // - Medical certificates
            // - Special endorsements
            // - Training records
            // For now, we'll just add as warnings
            $warnings[] = "Special requirement: {$requirement}";
        }

        return [
            'all_met' => true, // Not blocking for now
            'warnings' => $warnings,
        ];
    }

    private function calculateExperienceScore(Driver $driver): int
    {
        $score = 0;
        
        // Base score from employment duration
        if ($driver->date_hired) {
            $monthsExperience = Carbon::parse($driver->date_hired)->diffInMonths(Carbon::now());
            $score += min($monthsExperience, 120); // Cap at 10 years
        }

        // Bonus for certifications
        if ($driver->has_defensive_driving) $score += 10;
        if ($driver->has_first_aid) $score += 5;

        // Bonus for higher license classes
        $classBonus = [
            'A' => 20,
            'B' => 15,
            'C' => 10,
            'D' => 5,
            'E' => 12,
        ];
        $score += $classBonus[$driver->license_class] ?? 0;

        return $score;
    }
}