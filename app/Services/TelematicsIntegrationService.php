<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\TelematicsData;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Illuminate\Support\Arr;

class TelematicsIntegrationService
{
    public function __construct()
    {
        // Constructor logic if needed, e.g., injecting an API client for an external telematics provider
    }

    /**
     * Simulate fetching raw telematics data from an external provider.
     * In a real application, this would involve API calls to the provider.
     *
     * @param Vehicle $vehicle The vehicle to fetch telematics data for.
     * @param Carbon|null $startDate Optional: Start date for data.
     * @param Carbon|null $endDate Optional: End date for data.
     * @return Collection<array> A collection of raw telematics data from the external system.
     */
    public function fetchExternalTelematicsData(Vehicle $vehicle, ?Carbon $startDate = null, ?Carbon $endDate = null): Collection
    {
        Log::info("Fetching external telematics data for vehicle: {$vehicle->registration_number}");

        // Simulate API call delay and data retrieval
        sleep(1);

        $data = collect();
        $numEntries = rand(10, 50);
        for ($i = 0; $i < $numEntries; $i++) {
            $timestamp = Carbon::now()->subDays(rand(0, 7))->subHours(rand(0, 23))->subMinutes(rand(0, 0));
            if (($startDate && $timestamp->lt($startDate)) || ($endDate && $timestamp->gt($endDate))) {
                continue;
            }
            $latitude = rand(3400000, 3500000) / 100000; // Simulate latitude around 34-35
            $longitude = rand(-11800000, -11700000) / 100000; // Simulate longitude around -118 to -117
            $speed = rand(0, 120);
            $odometer = $vehicle->odometer_reading ? $vehicle->odometer_reading + rand(0, 500) : rand(10000, 200000);
            $fuelLevel = rand(10, 100);
            $engineTemp = rand(70, 105);

            $events = [null, 'harsh_braking', 'overspeed', 'idle_start', 'geofence_entry', 'geofence_exit'];
            $eventType = Arr::random($events);
            $eventDescription = $eventType ? ucfirst(str_replace('_', ' ', $eventType)) . ' detected.' : null;

            $data->push([
                'external_id' => uniqid('TEL-DATA-'),
                'vehicle_identifier' => $vehicle->registration_number,
                'timestamp' => $timestamp->toDateTimeString(),
                'latitude' => round($latitude, 7),
                'longitude' => round($longitude, 7),
                'speed_kph' => round($speed, 2),
                'odometer_km' => $odometer,
                'fuel_level_percent' => round($fuelLevel, 2),
                'engine_temp_c' => round($engineTemp, 2),
                'event_type' => $eventType,
                'event_description' => $eventDescription,
                'raw_data' => [
                    'ignition_status' => rand(0, 1) ? 'on' : 'off',
                    'battery_voltage' => rand(120, 145) / 10,
                ],
            ]);
        }

        return $data;
    }

    /**
     * Process and store raw telematics data into the local database.
     *
     * @param Vehicle $vehicle The vehicle associated with the data.
     * @param Collection<array> $externalData Raw telematics data from the external system.
     * @param Driver|null $driver Optional: The driver associated with the data.
     * @return array Summary of import results.
     */
    public function processTelematicsData(Vehicle $vehicle, Collection $externalData, ?Driver $driver = null): array
    {
        Log::info("Processing telematics data for vehicle: {$vehicle->registration_number}");

        $processedCount = 0;
        $skippedCount = 0;
        $errors = [];

        foreach ($externalData as $rawDataEntry) {
            try {
                // Check for duplicates based on a unique identifier (e.g., external_id + timestamp)
                $existingEntry = TelematicsData::where('vehicle_id', $vehicle->id)
                    ->where('timestamp', Carbon::parse($rawDataEntry['timestamp']))
                    // More robust deduplication might involve external_id if available and unique per provider
                    ->first();

                if ($existingEntry) {
                    $skippedCount++;
                    continue;
                }

                TelematicsData::create([
                    'vehicle_id' => $vehicle->id,
                    'driver_id' => $driver?->id,
                    'timestamp' => Carbon::parse($rawDataEntry['timestamp']),
                    'latitude' => $rawDataEntry['latitude'],
                    'longitude' => $rawDataEntry['longitude'],
                    'speed_kph' => $rawDataEntry['speed_kph'] ?? null,
                    'odometer_km' => $rawDataEntry['odometer_km'] ?? null,
                    'fuel_level_percent' => $rawDataEntry['fuel_level_percent'] ?? null,
                    'engine_temp_c' => $rawDataEntry['engine_temp_c'] ?? null,
                    'event_type' => $rawDataEntry['event_type'] ?? null,
                    'event_description' => $rawDataEntry['event_description'] ?? null,
                    'raw_data' => $rawDataEntry['raw_data'] ?? [],
                ]);
                $processedCount++;
            } catch (\Exception $e) {
                Log::error("Error processing telematics data for vehicle {$vehicle->registration_number}", [
                    'error' => $e->getMessage(),
                    'data_entry' => $rawDataEntry,
                ]);
                $errors[] = "Data entry from {$rawDataEntry['timestamp']} failed: {$e->getMessage()}";
            }
        }

        // Optionally, update vehicle's last known location, odometer, fuel level
        if ($processedCount > 0) {
            $latestEntry = $externalData->sortByDesc('timestamp')->first();
            if ($latestEntry) {
                $vehicle->update([
                    'last_known_latitude' => $latestEntry['latitude'],
                    'last_known_longitude' => $latestEntry['longitude'],
                    'odometer_reading' => $latestEntry['odometer_km'] ?? $vehicle->odometer_reading,
                    'fuel_level' => $latestEntry['fuel_level_percent'] ?? $vehicle->fuel_level,
                    'last_telematics_update' => Carbon::parse($latestEntry['timestamp']),
                ]);
            }
        }

        return [
            'processed_count' => $processedCount,
            'skipped_count' => $skippedCount,
            'errors' => $errors,
            'total_received' => $externalData->count(),
        ];
    }

    /**
     * Analyze telematics data for insights (e.g., driving behavior, routes, efficiency).
     *
     * @param Vehicle $vehicle The vehicle to analyze.
     * @param Carbon|null $startDate Optional: Start date for analysis.
     * @param Carbon|null $endDate Optional: End date for analysis.
     * @return array Analysis results.
     */
    public function analyzeTelematicsData(Vehicle $vehicle, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        Log::info("Analyzing telematics data for vehicle: {$vehicle->registration_number}");

        $query = TelematicsData::forVehicle($vehicle->id);
        if ($startDate) {
            $query->where('timestamp', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('timestamp', '<=', $endDate);
        }

        $data = $query->get();

        $totalDistance = 0;
        $totalDrivingTime = 0;
        $harshBrakingCount = 0;
        $overspeedCount = 0;
        $idleTime = 0;
        $fuelConsumedEstimate = 0;

        // Basic analysis (can be greatly expanded)
        if ($data->count() > 1) {
            for ($i = 0; $i < $data->count() - 1; $i++) {
                $current = $data[$i];
                $next = $data[$i + 1];

                if ($current->odometer_km && $next->odometer_km) {
                    $totalDistance += ($next->odometer_km - $current->odometer_km);
                }

                $timeDiffSeconds = $next->timestamp->diffInSeconds($current->timestamp);
                $totalDrivingTime += $timeDiffSeconds; // Sum of time between points

                // Estimate fuel consumption (very rough, would use engine data for accuracy)
                if ($current->speed_kph > 5) { // Only consume fuel when moving
                    $fuelConsumedEstimate += ($timeDiffSeconds / 3600) * (rand(5, 15) / 10); // L/hour estimate
                }
            }
        }

        $harshBrakingCount = $data->where('event_type', 'harsh_braking')->count();
        $overspeedCount = $data->where('event_type', 'overspeed')->count();
        $idleTime = $data->where('event_type', 'idle_start')->count() * 5; // Assuming 5 min per idle event

        return [
            'vehicle_id' => $vehicle->id,
            'total_distance_km' => round($totalDistance, 2),
            'total_driving_time_hours' => round($totalDrivingTime / 3600, 2),
            'average_speed_kph' => $totalDrivingTime > 0 ? round(($totalDistance / ($totalDrivingTime / 3600)), 2) : 0,
            'harsh_braking_events' => $harshBrakingCount,
            'overspeed_events' => $overspeedCount,
            'idle_time_minutes' => $idleTime,
            'estimated_fuel_consumed_liters' => round($fuelConsumedEstimate, 2),
            'fuel_efficiency_km_l' => $fuelConsumedEstimate > 0 ? round($totalDistance / $fuelConsumedEstimate, 2) : 0,
        ];
    }
}
