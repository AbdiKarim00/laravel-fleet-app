<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Services\TelematicsIntegrationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class TelematicsController extends Controller
{
    public function __construct(
        private TelematicsIntegrationService $telematicsIntegrationService
    ) {}

    /**
     * Transport Officer Telematics landing (placeholder)
     */
    public function index(): Response
    {
        return Inertia::render('TransportOfficer/Telematics/Index', [
            'message' => 'Telematics dashboard placeholder',
        ]);
    }

    /**
     * Vehicles subpage (placeholder)
     */
    public function vehicles(): Response
    {
        return Inertia::render('TransportOfficer/Telematics/Index', [
            'tab' => 'vehicles',
            'message' => 'Telematics vehicles placeholder',
        ]);
    }

    /**
     * Drivers subpage (placeholder)
     */
    public function drivers(): Response
    {
        return Inertia::render('TransportOfficer/Telematics/Index', [
            'tab' => 'drivers',
            'message' => 'Telematics drivers placeholder',
        ]);
    }

    /**
     * Alerts subpage (placeholder)
     */
    public function alerts(): Response
    {
        return Inertia::render('TransportOfficer/Telematics/Index', [
            'tab' => 'alerts',
            'message' => 'Telematics alerts placeholder',
        ]);
    }

    /**
     * Reports subpage (placeholder)
     */
    public function reports(): Response
    {
        return Inertia::render('TransportOfficer/Telematics/Index', [
            'tab' => 'reports',
            'message' => 'Telematics reports placeholder',
        ]);
    }

    /**
     * Fetch and process telematics data for a specific vehicle.
     */
    public function fetchData(Request $request, Vehicle $vehicle): JsonResponse
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'driver_id' => 'nullable|exists:drivers,id',
        ]);

        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date')) : null;
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date')) : null;
        $driver = $request->input('driver_id') ? Driver::find($request->input('driver_id')) : null;

        try {
            $externalData = $this->telematicsIntegrationService->fetchExternalTelematicsData($vehicle, $startDate, $endDate);
            $processedResult = $this->telematicsIntegrationService->processTelematicsData($vehicle, $externalData, $driver);
            return response()->json(['message' => 'Telematics data fetched and processed successfully.', 'result' => $processedResult]);
        } catch (\Exception $e) {
            Log::error("Failed to fetch and process telematics data for vehicle {$vehicle->id}", ['error' => $e->getMessage(), 'vehicle_id' => $vehicle->id]);
            return response()->json(['message' => 'Failed to fetch and process telematics data.'], 500);
        }
    }

    /**
     * Get processed telematics data for a vehicle.
     */
    public function getProcessedData(Request $request, Vehicle $vehicle): JsonResponse
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'event_type' => 'nullable|string',
            'limit' => 'nullable|integer|min:1',
        ]);

        $query = $vehicle->telematicsData();

        if ($request->has('start_date')) {
            $query->where('timestamp', '>=', Carbon::parse($request->input('start_date')));
        }
        if ($request->has('end_date')) {
            $query->where('timestamp', '<=', Carbon::parse($request->input('end_date')));
        }
        if ($request->has('event_type')) {
            $query->where('event_type', $request->input('event_type'));
        }

        $data = $query->latest('timestamp')->paginate($request->input('limit', 50));

        return response()->json($data);
    }

    /**
     * Analyze telematics data for a vehicle.
     */
    public function analyzeData(Request $request, Vehicle $vehicle): JsonResponse
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date')) : null;
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date')) : null;

        try {
            $analysis = $this->telematicsIntegrationService->analyzeTelematicsData($vehicle, $startDate, $endDate);
            return response()->json($analysis);
        } catch (\Exception $e) {
            Log::error("Failed to analyze telematics data for vehicle {$vehicle->id}", ['error' => $e->getMessage(), 'vehicle_id' => $vehicle->id]);
            return response()->json(['message' => 'Failed to analyze telematics data.'], 500);
        }
    }
}
