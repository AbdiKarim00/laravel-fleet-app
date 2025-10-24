<?php

namespace App\Services;

use App\Models\DriverTraining;
use App\Models\Driver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class TrainingManagementService
{
    public function __construct()
    {
        // Constructor logic if needed
    }

    /**
     * Schedule a new driver training.
     *
     * @param array $data Training data including driver_id, training_type, completion_date, etc.
     * @return DriverTraining The newly created driver training record
     */
    public function scheduleTraining(array $data): DriverTraining
    {
        $driver = Driver::find($data['driver_id']);
        if (!$driver) {
            throw ValidationException::withMessages([
                'driver_id' => 'Driver not found.'
            ]);
        }

        $training = $driver->driverTrainings()->create([
            'training_type' => $data['training_type'],
            'institution' => $data['institution'] ?? null,
            'completion_date' => Carbon::parse($data['completion_date']),
            'expiry_date' => isset($data['expiry_date']) ? Carbon::parse($data['expiry_date']) : null,
            'certificate_path' => $data['certificate_path'] ?? null,
            'status' => $data['status'] ?? DriverTraining::STATUS_SCHEDULED,
            'notes' => $data['notes'] ?? null,
        ]);

        Log::info('Driver training scheduled:', ['training_id' => $training->id, 'driver_id' => $driver->id]);
        return $training;
    }

    /**
     * Update an existing driver training record.
     *
     * @param string $trainingId The ID of the training record to update
     * @param array $data Update data
     * @return DriverTraining The updated driver training record
     */
    public function updateTraining(string $trainingId, array $data): DriverTraining
    {
        $training = DriverTraining::find($trainingId);
        if (!$training) {
            throw ValidationException::withMessages([
                'training_id' => 'Driver training record not found.'
            ]);
        }

        $training->fill($data);
        if (isset($data['completion_date'])) {
            $training->completion_date = Carbon::parse($data['completion_date']);
        }
        if (isset($data['expiry_date'])) {
            $training->expiry_date = Carbon::parse($data['expiry_date']);
        }
        $training->save();

        Log::info('Driver training updated:', ['training_id' => $training->id]);
        return $training;
    }

    /**
     * Get a driver training record by ID.
     *
     * @param string $trainingId
     * @return DriverTraining|null
     */
    public function getTrainingById(string $trainingId): ?DriverTraining
    {
        return DriverTraining::find($trainingId);
    }

    /**
     * Get all training records for a specific driver.
     *
     * @param int $driverId
     * @return Collection<DriverTraining>
     */
    public function getDriverTrainings(int $driverId): Collection
    {
        return DriverTraining::where('driver_id', $driverId)->get();
    }

    /**
     * Get all upcoming or expiring certifications.
     *
     * @param int $days Number of days to check for expiry.
     * @return Collection<DriverTraining>
     */
    public function getExpiringCertifications(int $days = 60): Collection
    {
        return DriverTraining::where('status', DriverTraining::STATUS_COMPLETED)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>=', now())
            ->where('expiry_date', '<=', now()->addDays($days))
            ->get();
    }

    /**
     * Perform competency assessment and identify skill gaps.
     *
     * @param Driver $driver The driver to assess.
     * @return array Competency assessment results.
     */
    public function assessCompetency(Driver $driver): array
    {
        Log::info('Assessing competency for driver:', ['driver_id' => $driver->id]);
        // Placeholder for real competency assessment logic
        $gaps = [];
        if (!$driver->has_defensive_driving) {
            $gaps[] = 'Defensive Driving';
        }
        // ... add more logic based on driver attributes and required skills

        return [
            'driver_id' => $driver->id,
            'overall_assessment' => empty($gaps) ? 'Competent' : 'Gaps Identified',
            'skill_gaps' => $gaps,
            'recommendations' => empty($gaps) ? 'No immediate training recommended.' : 'Recommend training in: ' . implode(', ', $gaps) . '.',
        ];
    }

    /**
     * Analyze training effectiveness and performance correlation.
     *
     * @param string $trainingType Optional: Filter by training type.
     * @return array Analysis results.
     */
    public function analyzeTrainingEffectiveness(?string $trainingType = null): array
    {
        Log::info('Analyzing training effectiveness.', ['training_type' => $trainingType]);
        // Placeholder for complex analytics, e.g., correlating training with incident rates or performance scores
        return [
            'total_trainings_completed' => DriverTraining::where('status', DriverTraining::STATUS_COMPLETED)->count(),
            'expiring_soon_count' => $this->getExpiringCertifications(30)->count(),
            'effectiveness_score' => rand(70, 95),
            'correlation_data' => [
                // Mock data
                ['month' => 'Jan', 'trainings' => 10, 'incidents_post_training' => 2],
                ['month' => 'Feb', 'trainings' => 12, 'incidents_post_training' => 1],
                ['month' => 'Mar', 'trainings' => 8, 'incidents_post_training' => 0],
            ],
        ];
    }
}
