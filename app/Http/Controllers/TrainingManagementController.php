<?php

namespace App\Http\Controllers;

use App\Services\TrainingManagementService;
use App\Models\DriverTraining;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class TrainingManagementController extends Controller
{
    public function __construct(
        private TrainingManagementService $trainingManagementService
    ) {}

    /**
     * Display a listing of driver training records.
     */
    public function index(Request $request): Response
    {
        $driverId = $request->query('driver_id');
        if ($driverId) {
            $trainings = $this->trainingManagementService->getDriverTrainings($driverId);
        } else {
            $trainings = DriverTraining::all();
        }
        // Return an Inertia page (placeholder component) for web navigation
        return Inertia::render('TransportOfficer/TrainingManagement/Index', [
            'trainings' => $trainings,
            'filters' => $request->only(['driver_id'])
        ]);
    }

    /**
     * Store a newly created driver training record.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'training_type' => 'required|string|max:255',
            'institution' => 'nullable|string|max:255',
            'completion_date' => 'required|date',
            'expiry_date' => 'nullable|date|after_or_equal:completion_date',
            'certificate_path' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:completed,scheduled,expired,cancelled',
            'notes' => 'nullable|string',
        ]);

        try {
            $training = $this->trainingManagementService->scheduleTraining($request->all());
            return response()->json($training, 201);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Failed to schedule training', ['error' => $e->getMessage(), 'data' => $request->all()]);
            return response()->json(['message' => 'Failed to schedule training.'], 500);
        }
    }

    /**
     * Display the specified driver training record.
     */
    public function show(string $id): JsonResponse
    {
        $training = $this->trainingManagementService->getTrainingById($id);
        if (!$training) {
            return response()->json(['message' => 'Training record not found.'], 404);
        }
        return response()->json($training);
    }

    /**
     * Update the specified driver training record.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $training = $this->trainingManagementService->getTrainingById($id);
        if (!$training) {
            return response()->json(['message' => 'Training record not found.'], 404);
        }

        $request->validate([
            'training_type' => 'sometimes|string|max:255',
            'institution' => 'nullable|string|max:255',
            'completion_date' => 'sometimes|date',
            'expiry_date' => 'nullable|date|after_or_equal:completion_date',
            'certificate_path' => 'nullable|string|max:255',
            'status' => 'sometimes|string|in:completed,scheduled,expired,cancelled',
            'notes' => 'nullable|string',
        ]);

        try {
            $updatedTraining = $this->trainingManagementService->updateTraining($id, $request->all());
            return response()->json($updatedTraining);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error("Failed to update training record {$id}", ['error' => $e->getMessage(), 'data' => $request->all()]);
            return response()->json(['message' => 'Failed to update training record.'], 500);
        }
    }

    /**
     * Remove the specified driver training record.
     */
    public function destroy(string $id): JsonResponse
    {
        $training = $this->trainingManagementService->getTrainingById($id);
        if (!$training) {
            return response()->json(['message' => 'Training record not found.'], 404);
        }

        try {
            $training->delete();
            return response()->json(['message' => 'Training record deleted successfully.'], 200);
        } catch (\Exception $e) {
            Log::error("Failed to delete training record {$id}", ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to delete training record.'], 500);
        }
    }

    /**
     * Get expiring certifications.
     */
    public function expiringCertifications(Request $request): JsonResponse
    {
        $days = $request->query('days', 60);
        try {
            $certifications = $this->trainingManagementService->getExpiringCertifications($days);
            return response()->json($certifications);
        } catch (\Exception $e) {
            Log::error('Failed to get expiring certifications', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to retrieve expiring certifications.'], 500);
        }
    }

    /**
     * Assess driver competency.
     */
    public function assessCompetency(string $driverId): JsonResponse
    {
        $driver = Driver::find($driverId);
        if (!$driver) {
            return response()->json(['message' => 'Driver not found.'], 404);
        }

        try {
            $assessment = $this->trainingManagementService->assessCompetency($driver);
            return response()->json($assessment);
        } catch (\Exception $e) {
            Log::error("Failed to assess competency for driver {$driverId}", ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to assess driver competency.'], 500);
        }
    }

    /**
     * Analyze training effectiveness.
     */
    public function analyzeEffectiveness(Request $request): JsonResponse
    {
        $trainingType = $request->query('training_type');
        try {
            $analysis = $this->trainingManagementService->analyzeTrainingEffectiveness($trainingType);
            return response()->json($analysis);
        } catch (\Exception $e) {
            Log::error('Failed to analyze training effectiveness', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to analyze training effectiveness.'], 500);
        }
    }
}
