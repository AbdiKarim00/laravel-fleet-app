<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Models\TripLog;
use App\Http\Resources\TripLogResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class TripMonitoringController extends Controller
{
    /**
     * Get active trips with monitoring data
     */
    public function index(): JsonResponse
    {
        $activeTrips = Trip::with(['assignment.driver', 'assignment.vehicle', 'latestLog'])
            ->whereIn('status', [Trip::STATUS_SCHEDULED, Trip::STATUS_DISPATCHED, Trip::STATUS_IN_TRANSIT, Trip::STATUS_IN_PROGRESS])
            ->orderBy('scheduled_departure')
            ->get();

        $recentLogs = TripLog::with(['trip.assignment.driver', 'loggedBy'])
            ->latest('logged_at')
            ->limit(20)
            ->get();

        return response()->json([
            'active_trips' => $activeTrips,
            'recent_logs' => TripLogResource::collection($recentLogs),
            'statistics' => $this->getStatisticsData()
        ]);
    }

    /**
     * Get detailed monitoring data for a specific trip
     */
    public function show(Trip $trip): JsonResponse
    {
        $trip->load([
            'assignment.driver',
            'assignment.vehicle',
            'logs.loggedBy',
            'logs.verifiedBy'
        ]);

        return response()->json([
            'trip' => $trip,
            'timeline' => TripLogResource::collection($trip->logs()->orderBy('logged_at')->get())
        ]);
    }

    /**
     * Add a new trip log entry
     */
    public function addLog(Request $request, Trip $trip): JsonResponse
    {
        $validated = $request->validate([
            'status_update' => 'required|in:' . implode(',', array_keys(TripLog::STATUS_UPDATES)),
            'location' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'address' => 'nullable|string|max:500',
            'actual_time' => 'nullable|date',
            'remarks' => 'nullable|string|max:1000',
            'update_source' => 'required|in:' . implode(',', array_keys(TripLog::UPDATE_SOURCES)),
            'metadata' => 'nullable|array',
        ]);

        $log = TripLog::createLog(
            $trip->id,
            $validated['status_update'],
            $validated,
            auth()->id()
        );

        // Update trip status based on log
        $this->updateTripStatus($trip, $validated['status_update']);

        return response()->json([
            'success' => true,
            'message' => 'Trip log added successfully',
            'log' => new TripLogResource($log->load(['loggedBy'])),
        ]);
    }

    /**
     * Get trip logs for a specific trip
     */
    public function getLogs(Trip $trip): JsonResponse
    {
        $logs = $trip->logs()
            ->with(['loggedBy', 'verifiedBy'])
            ->get();

        return response()->json([
            'logs' => TripLogResource::collection($logs),
            'trip' => $trip->load(['assignment.driver', 'assignment.vehicle'])
        ]);
    }

    /**
     * Verify a trip log entry
     */
    public function verifyLog(TripLog $log): JsonResponse
    {
        $log->verify(auth()->id());

        return response()->json([
            'success' => true,
            'message' => 'Log entry verified successfully',
            'log' => new TripLogResource($log->fresh(['verifiedBy']))
        ]);
    }

    /**
     * Get real-time trip status updates
     */
    public function getRealtimeUpdates(Request $request): JsonResponse
    {
        $since = $request->get('since', Carbon::now()->subMinutes(5));
        
        $updates = TripLog::with(['trip.assignment.driver', 'loggedBy'])
            ->where('logged_at', '>', $since)
            ->orderBy('logged_at', 'desc')
            ->get();

        return response()->json([
            'updates' => TripLogResource::collection($updates),
            'timestamp' => Carbon::now()->toISOString()
        ]);
    }

    /**
     * Get trip statistics for dashboard
     */
    public function getStatistics(): JsonResponse
    {
        return response()->json($this->getStatisticsData());
    }

    /**
     * Get statistics data (used internally)
     */
    private function getStatisticsData(): array
    {
        $today = Carbon::today();
        
        return [
            'active_trips' => Trip::whereIn('status', [Trip::STATUS_SCHEDULED, Trip::STATUS_DISPATCHED, Trip::STATUS_IN_TRANSIT, Trip::STATUS_IN_PROGRESS])->count(),
            'completed_today' => Trip::where('status', Trip::STATUS_COMPLETED)
                ->whereDate('updated_at', $today)
                ->count(),
            'delayed_trips' => Trip::whereHas('logs', function($query) {
                $query->where('status_update', TripLog::STATUS_DELAYED)
                    ->whereDate('logged_at', Carbon::today());
            })->count(),
            'incidents_today' => TripLog::where('status_update', TripLog::STATUS_INCIDENT)
                ->whereDate('logged_at', $today)
                ->count(),
            'unverified_logs' => TripLog::unverified()
                ->whereDate('logged_at', $today)
                ->count(),
        ];
    }

    /**
     * Get GPS tracking data for map display
     */
    public function getGpsData(Request $request): JsonResponse
    {
        $tripIds = $request->get('trip_ids', []);
        
        $query = TripLog::withGps()
            ->with(['trip.assignment.driver', 'trip.assignment.vehicle'])
            ->orderBy('logged_at', 'desc');

        if (!empty($tripIds)) {
            $query->whereIn('trip_id', $tripIds);
        } else {
            // Get GPS data for active trips only
            $query->whereHas('trip', function($q) {
                $q->whereIn('status', [Trip::STATUS_SCHEDULED, Trip::STATUS_DISPATCHED, Trip::STATUS_IN_TRANSIT, Trip::STATUS_IN_PROGRESS]);
            });
        }

        $gpsData = $query->get()->map(function($log) {
            return [
                'id' => $log->id,
                'trip_id' => $log->trip_id,
                'latitude' => $log->latitude,
                'longitude' => $log->longitude,
                'location' => $log->location,
                'address' => $log->address,
                'status' => $log->status_update,
                'status_label' => $log->status_label,
                'logged_at' => $log->logged_at->toISOString(),
                'driver_name' => $log->trip->assignment->driver->name ?? 'Unknown',
                'vehicle_number' => $log->trip->assignment->vehicle->registration_number ?? 'Unknown',
                'remarks' => $log->remarks,
            ];
        });

        return response()->json($gpsData);
    }

    /**
     * Export trip logs to CSV
     */
    public function exportLogs(Request $request)
    {
        $validated = $request->validate([
            'trip_id' => 'nullable|exists:trips,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status_filter' => 'nullable|in:' . implode(',', array_keys(TripLog::STATUS_UPDATES)),
        ]);

        $query = TripLog::with(['trip.assignment.driver', 'trip.assignment.vehicle', 'loggedBy']);

        if ($validated['trip_id'] ?? null) {
            $query->where('trip_id', $validated['trip_id']);
        }

        if ($validated['start_date'] ?? null) {
            $query->whereDate('logged_at', '>=', $validated['start_date']);
        }

        if ($validated['end_date'] ?? null) {
            $query->whereDate('logged_at', '<=', $validated['end_date']);
        }

        if ($validated['status_filter'] ?? null) {
            $query->where('status_update', $validated['status_filter']);
        }

        $logs = $query->orderBy('logged_at', 'desc')->get();

        $filename = 'trip_logs_' . Carbon::now()->format('Y_m_d_H_i_s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($logs) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, [
                'Trip ID',
                'Driver',
                'Vehicle',
                'Status Update',
                'Location',
                'Address',
                'Latitude',
                'Longitude',
                'Logged At',
                'Actual Time',
                'Remarks',
                'Update Source',
                'Logged By',
                'Verified',
                'Verified By',
                'Verified At'
            ]);

            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->trip_id,
                    $log->trip->assignment->driver->name ?? 'N/A',
                    $log->trip->assignment->vehicle->registration_number ?? 'N/A',
                    $log->status_label,
                    $log->location,
                    $log->address,
                    $log->latitude,
                    $log->longitude,
                    $log->logged_at->format('Y-m-d H:i:s'),
                    $log->actual_time?->format('Y-m-d H:i:s'),
                    $log->remarks,
                    $log->source_label,
                    $log->loggedBy->name ?? 'N/A',
                    $log->is_verified ? 'Yes' : 'No',
                    $log->verifiedBy->name ?? 'N/A',
                    $log->verified_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Update trip status based on log entry
     */
    private function updateTripStatus(Trip $trip, string $statusUpdate): void
    {
        $newStatus = match($statusUpdate) {
            TripLog::STATUS_DEPARTURE_CONFIRMED => Trip::STATUS_IN_PROGRESS,
            TripLog::STATUS_COMPLETED, TripLog::STATUS_RETURNED_BASE => Trip::STATUS_COMPLETED,
            default => $trip->status // Keep current status
        };

        if ($newStatus !== $trip->status) {
            $trip->update(['status' => $newStatus]);
        }
    }
}