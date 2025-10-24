<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\ComplianceAlert;
use App\Models\DriverTraining;
use App\Models\Assignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class DriverComplianceService
{
    /**
     * Check and update NTSA driving hour limits compliance
     */
    public function checkDrivingHoursCompliance(Driver $driver): array
    {
        $violations = [];
        $today = now()->startOfDay();
        $weekStart = now()->startOfWeek();
        
        // NTSA regulations: Maximum 9 hours per day, 56 hours per week
        $dailyLimit = $driver->driving_hours_limit_daily ?? 9;
        $weeklyLimit = $driver->driving_hours_limit_weekly ?? 56;
        
        // Calculate daily hours (last 24 hours)
        $dailyHours = $this->calculateDrivingHours($driver, $today, $today->copy()->endOfDay());
        
        // Calculate weekly hours
        $weeklyHours = $this->calculateDrivingHours($driver, $weekStart, now());
        
        // Check daily limit
        if ($dailyHours > $dailyLimit) {
            $violations[] = [
                'type' => 'daily_hours_exceeded',
                'current_hours' => $dailyHours,
                'limit' => $dailyLimit,
                'excess' => $dailyHours - $dailyLimit,
                'severity' => 'critical',
                'description' => "Driver has exceeded daily driving limit by " . 
                    round($dailyHours - $dailyLimit, 2) . " hours"
            ];
        }
        
        // Check weekly limit
        if ($weeklyHours > $weeklyLimit) {
            $violations[] = [
                'type' => 'weekly_hours_exceeded',
                'current_hours' => $weeklyHours,
                'limit' => $weeklyLimit,
                'excess' => $weeklyHours - $weeklyLimit,
                'severity' => 'critical',
                'description' => "Driver has exceeded weekly driving limit by " . 
                    round($weeklyHours - $weeklyLimit, 2) . " hours"
            ];
        }
        
        // Update driver compliance status
        if (!empty($violations)) {
            $driver->update([
                'ntsa_compliance_status' => 'non_compliant',
                'driving_hours_current_period' => $dailyHours,
                'compliance_notes' => 'NTSA driving hours limit exceeded on ' . now()->toDateString()
            ]);
        }
        
        return [
            'compliant' => empty($violations),
            'daily_hours' => $dailyHours,
            'weekly_hours' => $weeklyHours,
            'daily_limit' => $dailyLimit,
            'weekly_limit' => $weeklyLimit,
            'violations' => $violations,
            'next_available' => $this->calculateNextAvailableTime($driver, $violations)
        ];
    }

    /**
     * Calculate driving hours for a driver within a date range
     */
    private function calculateDrivingHours(Driver $driver, Carbon $startDate, Carbon $endDate): float
    {
        return $driver->assignments()
            ->where('status', 'completed')
            ->whereBetween('start_time', [$startDate, $endDate])
            ->sum('duration_hours') ?? 0;
    }

    /**
     * Calculate when driver will be available again based on violations
     */
    private function calculateNextAvailableTime(Driver $driver, array $violations): ?Carbon
    {
        if (empty($violations)) {
            return null;
        }
        
        $maxRestTime = 0;
        
        foreach ($violations as $violation) {
            if ($violation['type'] === 'daily_hours_exceeded') {
                // Minimum 11 hours rest after exceeding daily limit
                $maxRestTime = max($maxRestTime, 11);
            } elseif ($violation['type'] === 'weekly_hours_exceeded') {
                // Minimum 45 hours rest after exceeding weekly limit
                $maxRestTime = max($maxRestTime, 45);
            }
        }
        
        return now()->addHours($maxRestTime);
    }

    /**
     * Manage driver certifications and training records
     */
    public function manageCertifications(Driver $driver): array
    {
        $certifications = $driver->certification_status;
        $issues = [];
        $recommendations = [];
        
        // Check defensive driving certification
        if (!$certifications['defensive_driving']['has_certification'] || 
            $certifications['defensive_driving']['is_expiring']) {
            $issues[] = [
                'type' => 'defensive_driving',
                'status' => $certifications['defensive_driving']['status'],
                'expiry_date' => $certifications['defensive_driving']['expiry_date'],
                'severity' => $certifications['defensive_driving']['status'] === 'expired_or_missing' ? 'high' : 'medium'
            ];
            
            $recommendations[] = 'Schedule defensive driving training renewal';
        }
        
        // Check first aid certification
        if (!$certifications['first_aid']['has_certification'] || 
            $certifications['first_aid']['is_expiring']) {
            $issues[] = [
                'type' => 'first_aid',
                'status' => $certifications['first_aid']['status'],
                'expiry_date' => $certifications['first_aid']['expiry_date'],
                'severity' => $certifications['first_aid']['status'] === 'expired_or_missing' ? 'high' : 'medium'
            ];
            
            $recommendations[] = 'Schedule first aid certification renewal';
        }
        
        // Check vehicle inspection certification
        if (!$certifications['vehicle_inspection']['has_certification']) {
            $issues[] = [
                'type' => 'vehicle_inspection',
                'status' => 'missing',
                'severity' => 'medium'
            ];
            
            $recommendations[] = 'Complete vehicle inspection certification';
        }
        
        // Check emergency response training
        if (!$certifications['emergency_response']['has_certification']) {
            $issues[] = [
                'type' => 'emergency_response',
                'status' => 'missing',
                'severity' => 'medium'
            ];
            
            $recommendations[] = 'Complete emergency response training';
        }
        
        return [
            'certifications' => $certifications,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'compliance_score' => $this->calculateCertificationComplianceScore($certifications)
        ];
    }

    /**
     * Calculate certification compliance score
     */
    private function calculateCertificationComplianceScore(array $certifications): float
    {
        $totalCertifications = count($certifications);
        $validCertifications = 0;
        
        foreach ($certifications as $cert) {
            if ($cert['status'] === 'valid') {
                $validCertifications++;
            }
        }
        
        return $totalCertifications > 0 ? ($validCertifications / $totalCertifications) * 100 : 0;
    }

    /**
     * Create and track incident reports
     */
    public function createIncidentReport(Driver $driver, array $incidentData): array
    {
        try {
            DB::beginTransaction();
            
            // Record the incident
            $driver->recordIncident($incidentData['type'], $incidentData['description']);
            
            // Create compliance alert for follow-up
            $alert = ComplianceAlert::create([
                'entity_type' => 'driver',
                'entity_id' => $driver->id,
                'alert_type' => 'incident_follow_up',
                'severity' => $this->determineIncidentSeverity($incidentData['type']),
                'title' => 'Incident Follow-up Required',
                'description' => "Follow-up required for {$incidentData['type']} incident: {$incidentData['description']}",
                'due_date' => now()->addHours(24), // 24-hour reporting requirement
                'status' => ComplianceAlert::STATUS_ACTIVE,
                'created_by' => auth()->id(),
            ]);
            
            // Update driver performance metrics
            $this->updatePerformanceMetrics($driver, $incidentData);
            
            // Check if driver needs additional training
            $trainingNeeded = $this->assessTrainingNeeds($driver, $incidentData);
            
            DB::commit();
            
            Log::info('Incident report created', [
                'driver_id' => $driver->id,
                'incident_type' => $incidentData['type'],
                'alert_id' => $alert->id
            ]);
            
            return [
                'success' => true,
                'incident_recorded' => true,
                'alert_created' => $alert->id,
                'training_recommended' => $trainingNeeded,
                'follow_up_due' => $alert->due_date->toISOString(),
                'updated_safety_score' => $driver->fresh()->safety_score
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create incident report', [
                'driver_id' => $driver->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Failed to create incident report: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Determine incident severity based on type
     */
    private function determineIncidentSeverity(string $incidentType): string
    {
        $severityMap = [
            'accident' => ComplianceAlert::SEVERITY_CRITICAL,
            'traffic_violation' => ComplianceAlert::SEVERITY_HIGH,
            'vehicle_damage' => ComplianceAlert::SEVERITY_MEDIUM,
            'late_arrival' => ComplianceAlert::SEVERITY_LOW,
            'fuel_misuse' => ComplianceAlert::SEVERITY_MEDIUM,
            'unauthorized_use' => ComplianceAlert::SEVERITY_HIGH,
            'safety_violation' => ComplianceAlert::SEVERITY_HIGH,
        ];
        
        return $severityMap[$incidentType] ?? ComplianceAlert::SEVERITY_MEDIUM;
    }

    /**
     * Update driver performance metrics based on incident
     */
    private function updatePerformanceMetrics(Driver $driver, array $incidentData): void
    {
        $impactMap = [
            'accident' => ['safety_score' => -15, 'performance_rating' => -10],
            'traffic_violation' => ['safety_score' => -10, 'performance_rating' => -5],
            'vehicle_damage' => ['safety_score' => -8, 'performance_rating' => -3],
            'late_arrival' => ['on_time_performance' => -5],
            'fuel_misuse' => ['fuel_efficiency_rating' => -10],
            'unauthorized_use' => ['performance_rating' => -20],
            'safety_violation' => ['safety_score' => -12],
        ];
        
        $impacts = $impactMap[$incidentData['type']] ?? [];
        $updates = [];
        
        foreach ($impacts as $metric => $change) {
            $currentValue = $driver->$metric ?? 0;
            $newValue = max(0, min(100, $currentValue + $change));
            $updates[$metric] = $newValue;
        }
        
        if (!empty($updates)) {
            $driver->update($updates);
        }
    }

    /**
     * Assess if additional training is needed based on incident
     */
    private function assessTrainingNeeds(Driver $driver, array $incidentData): array
    {
        $trainingNeeds = [];
        
        switch ($incidentData['type']) {
            case 'accident':
            case 'safety_violation':
                if (!$driver->has_defensive_driving || $driver->isDefensiveDrivingExpiring()) {
                    $trainingNeeds[] = 'defensive_driving';
                }
                break;
                
            case 'fuel_misuse':
                $trainingNeeds[] = 'fuel_efficiency';
                break;
                
            case 'vehicle_damage':
                if (!$driver->vehicle_inspection_certified) {
                    $trainingNeeds[] = 'vehicle_inspection';
                }
                break;
        }
        
        // Create training alerts if needed
        foreach ($trainingNeeds as $trainingType) {
            ComplianceAlert::create([
                'entity_type' => 'driver',
                'entity_id' => $driver->id,
                'alert_type' => ComplianceAlert::TYPE_TRAINING_DUE,
                'severity' => ComplianceAlert::SEVERITY_MEDIUM,
                'title' => 'Additional Training Required',
                'description' => "Driver requires {$trainingType} training following incident",
                'due_date' => now()->addDays(30),
                'status' => ComplianceAlert::STATUS_ACTIVE,
                'created_by' => auth()->id(),
            ]);
        }
        
        return $trainingNeeds;
    }

    /**
     * Monitor driver performance and generate alerts
     */
    public function monitorPerformance(Driver $driver): array
    {
        $performance = [
            'overall_score' => $driver->performance_score,
            'safety_score' => $driver->safety_score ?? 0,
            'fuel_efficiency' => $driver->fuel_efficiency_rating ?? 0,
            'on_time_performance' => $driver->on_time_performance ?? 0,
            'incident_count' => $driver->incident_count_ytd ?? 0,
        ];
        
        $alerts = [];
        $recommendations = [];
        
        // Check overall performance
        if ($performance['overall_score'] < 60) {
            $alerts[] = [
                'type' => 'low_performance',
                'severity' => 'high',
                'message' => 'Driver performance below acceptable threshold',
                'score' => $performance['overall_score']
            ];
            
            $recommendations[] = 'Schedule performance review and improvement plan';
        }
        
        // Check safety score
        if ($performance['safety_score'] < 70) {
            $alerts[] = [
                'type' => 'safety_concern',
                'severity' => 'high',
                'message' => 'Driver safety score requires attention',
                'score' => $performance['safety_score']
            ];
            
            $recommendations[] = 'Mandatory safety training required';
        }
        
        // Check incident frequency
        if ($performance['incident_count'] > 3) {
            $alerts[] = [
                'type' => 'high_incident_rate',
                'severity' => 'critical',
                'message' => 'Driver has excessive incident count this year',
                'count' => $performance['incident_count']
            ];
            
            $recommendations[] = 'Immediate performance intervention required';
        }
        
        // Check fuel efficiency
        if ($performance['fuel_efficiency'] < 60) {
            $alerts[] = [
                'type' => 'fuel_efficiency',
                'severity' => 'medium',
                'message' => 'Driver fuel efficiency below target',
                'score' => $performance['fuel_efficiency']
            ];
            
            $recommendations[] = 'Fuel-efficient driving training recommended';
        }
        
        // Check punctuality
        if ($performance['on_time_performance'] < 80) {
            $alerts[] = [
                'type' => 'punctuality',
                'severity' => 'medium',
                'message' => 'Driver punctuality needs improvement',
                'score' => $performance['on_time_performance']
            ];
            
            $recommendations[] = 'Time management coaching recommended';
        }
        
        return [
            'performance_metrics' => $performance,
            'alerts' => $alerts,
            'recommendations' => $recommendations,
            'requires_intervention' => !empty($alerts),
            'intervention_level' => $this->determineInterventionLevel($alerts)
        ];
    }

    /**
     * Determine the level of intervention needed
     */
    private function determineInterventionLevel(array $alerts): string
    {
        $criticalCount = count(array_filter($alerts, fn($alert) => $alert['severity'] === 'critical'));
        $highCount = count(array_filter($alerts, fn($alert) => $alert['severity'] === 'high'));
        
        if ($criticalCount > 0) {
            return 'immediate';
        } elseif ($highCount > 1) {
            return 'urgent';
        } elseif ($highCount > 0) {
            return 'scheduled';
        } else {
            return 'monitoring';
        }
    }

    /**
     * Schedule training for a driver
     */
    public function scheduleTraining(Driver $driver, array $trainingData): array
    {
        try {
            DB::beginTransaction();
            
            $training = DriverTraining::create([
                'driver_id' => $driver->id,
                'training_type' => $trainingData['training_type'],
                'training_provider' => $trainingData['training_provider'] ?? 'Internal',
                'start_date' => $trainingData['start_date'],
                'completion_date' => $trainingData['completion_date'] ?? null,
                'certification_number' => $trainingData['certification_number'] ?? null,
                'expiry_date' => $trainingData['expiry_date'] ?? null,
                'status' => 'scheduled',
                'cost' => $trainingData['cost'] ?? 0,
                'notes' => $trainingData['notes'] ?? null,
            ]);
            
            // Update driver training due date
            $driver->update([
                'next_training_due' => $trainingData['start_date'],
                'compliance_notes' => "Training scheduled: {$trainingData['training_type']}"
            ]);
            
            // Resolve related compliance alerts
            $this->resolveTrainingAlerts($driver, $trainingData['training_type']);
            
            DB::commit();
            
            Log::info('Training scheduled for driver', [
                'driver_id' => $driver->id,
                'training_id' => $training->id,
                'training_type' => $trainingData['training_type']
            ]);
            
            return [
                'success' => true,
                'training_id' => $training->id,
                'scheduled_date' => $training->start_date->toDateString(),
                'message' => 'Training scheduled successfully'
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to schedule training', [
                'driver_id' => $driver->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Failed to schedule training: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Resolve training-related compliance alerts
     */
    private function resolveTrainingAlerts(Driver $driver, string $trainingType): void
    {
        $alertTypes = [
            'defensive_driving' => ComplianceAlert::TYPE_TRAINING_DUE,
            'first_aid' => ComplianceAlert::TYPE_TRAINING_DUE,
            'vehicle_inspection' => ComplianceAlert::TYPE_TRAINING_DUE,
            'emergency_response' => ComplianceAlert::TYPE_TRAINING_DUE,
        ];
        
        if (isset($alertTypes[$trainingType])) {
            ComplianceAlert::where('entity_type', 'driver')
                ->where('entity_id', $driver->id)
                ->where('alert_type', $alertTypes[$trainingType])
                ->where('status', ComplianceAlert::STATUS_ACTIVE)
                ->update([
                    'status' => ComplianceAlert::STATUS_RESOLVED,
                    'resolved_at' => now(),
                    'resolved_by' => auth()->id(),
                    'resolution_notes' => "Training scheduled: {$trainingType}"
                ]);
        }
    }

    /**
     * Get comprehensive compliance report for a driver
     */
    public function getDriverComplianceReport(Driver $driver): array
    {
        $drivingHours = $this->checkDrivingHoursCompliance($driver);
        $certifications = $this->manageCertifications($driver);
        $performance = $this->monitorPerformance($driver);
        
        $complianceScore = $this->calculateOverallComplianceScore([
            'driving_hours' => $drivingHours['compliant'] ? 100 : 0,
            'certifications' => $certifications['compliance_score'],
            'performance' => $performance['performance_metrics']['overall_score'],
            'license_status' => $driver->hasValidLicense() ? 100 : 0,
        ]);
        
        return [
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
                'license_number' => $driver->license_number,
                'license_class' => $driver->license_class,
                'department' => $driver->department,
            ],
            'compliance_score' => $complianceScore,
            'compliance_status' => $this->getComplianceStatus($complianceScore),
            'driving_hours' => $drivingHours,
            'certifications' => $certifications,
            'performance' => $performance,
            'license_status' => [
                'valid' => $driver->hasValidLicense(),
                'expiry_date' => $driver->license_expiry?->toDateString(),
                'days_until_expiry' => $driver->getDaysUntilLicenseExpiry(),
                'status' => $driver->license_status,
            ],
            'recent_incidents' => $this->getRecentIncidents($driver),
            'training_history' => $this->getTrainingHistory($driver),
            'recommendations' => $this->generateRecommendations($driver, $drivingHours, $certifications, $performance),
            'generated_at' => now()->toISOString(),
        ];
    }

    /**
     * Calculate overall compliance score
     */
    private function calculateOverallComplianceScore(array $scores): float
    {
        $weights = [
            'driving_hours' => 0.3,
            'certifications' => 0.25,
            'performance' => 0.25,
            'license_status' => 0.2,
        ];
        
        $weightedScore = 0;
        foreach ($scores as $category => $score) {
            $weightedScore += $score * $weights[$category];
        }
        
        return round($weightedScore, 2);
    }

    /**
     * Get compliance status based on score
     */
    private function getComplianceStatus(float $score): string
    {
        if ($score >= 90) return 'excellent';
        if ($score >= 80) return 'good';
        if ($score >= 70) return 'satisfactory';
        if ($score >= 60) return 'needs_improvement';
        return 'non_compliant';
    }

    /**
     * Get recent incidents for a driver
     */
    private function getRecentIncidents(Driver $driver): array
    {
        return ComplianceAlert::where('entity_type', 'driver')
            ->where('entity_id', $driver->id)
            ->where('alert_type', 'incident_follow_up')
            ->where('created_at', '>=', now()->subMonths(6))
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($alert) {
                return [
                    'date' => $alert->created_at->toDateString(),
                    'description' => $alert->description,
                    'severity' => $alert->severity,
                    'status' => $alert->status,
                ];
            })
            ->toArray();
    }

    /**
     * Get training history for a driver
     */
    private function getTrainingHistory(Driver $driver): array
    {
        return $driver->trainingRecords()
            ->orderBy('start_date', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($training) {
                return [
                    'training_type' => $training->training_type,
                    'start_date' => $training->start_date->toDateString(),
                    'completion_date' => $training->completion_date?->toDateString(),
                    'status' => $training->status,
                    'certification_number' => $training->certification_number,
                    'expiry_date' => $training->expiry_date?->toDateString(),
                ];
            })
            ->toArray();
    }

    /**
     * Generate recommendations based on compliance analysis
     */
    private function generateRecommendations(Driver $driver, array $drivingHours, array $certifications, array $performance): array
    {
        $recommendations = [];
        
        // Driving hours recommendations
        if (!$drivingHours['compliant']) {
            $recommendations[] = [
                'category' => 'driving_hours',
                'priority' => 'high',
                'action' => 'Enforce mandatory rest periods and monitor daily/weekly driving hours',
                'timeline' => 'immediate'
            ];
        }
        
        // Certification recommendations
        foreach ($certifications['recommendations'] as $rec) {
            $recommendations[] = [
                'category' => 'certifications',
                'priority' => 'medium',
                'action' => $rec,
                'timeline' => '30 days'
            ];
        }
        
        // Performance recommendations
        foreach ($performance['recommendations'] as $rec) {
            $recommendations[] = [
                'category' => 'performance',
                'priority' => $performance['intervention_level'] === 'immediate' ? 'high' : 'medium',
                'action' => $rec,
                'timeline' => $performance['intervention_level'] === 'immediate' ? 'immediate' : '60 days'
            ];
        }
        
        // License recommendations
        if ($driver->isLicenseExpiringSoon()) {
            $recommendations[] = [
                'category' => 'license',
                'priority' => 'high',
                'action' => 'Schedule license renewal immediately',
                'timeline' => 'within 7 days'
            ];
        }
        
        return $recommendations;
    }
}