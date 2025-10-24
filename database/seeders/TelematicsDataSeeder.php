<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TelematicsData;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Assignment;
use Carbon\Carbon;

class TelematicsDataSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Get active trips for realistic data
        $activeTrips = Trip::with(['assignment.vehicle', 'assignment.driver'])
            ->whereIn('status', [Trip::STATUS_DISPATCHED, Trip::STATUS_IN_TRANSIT])
            ->get();

        if ($activeTrips->isEmpty()) {
            // Create some sample active trips if none exist
            $this->createSampleTrips();
            $activeTrips = Trip::with(['assignment.vehicle', 'assignment.driver'])
                ->whereIn('status', [Trip::STATUS_DISPATCHED, Trip::STATUS_IN_TRANSIT])
                ->get();
        }

        foreach ($activeTrips as $trip) {
            $this->createTripTrackingData($trip);
        }

        // Create some emergency alerts for demonstration
        $this->createEmergencyAlerts();
    }

    /**
     * Create sample trips if none exist
     */
    private function createSampleTrips(): void
    {
        $vehicles = Vehicle::with('driver')->limit(5)->get();
        
        foreach ($vehicles as $vehicle) {
            if (!$vehicle->driver) continue;

            // Create assignment
            $assignment = Assignment::create([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $vehicle->driver->id,
                'assignment_type' => Assignment::TYPE_REGULAR,
                'status' => Assignment::STATUS_ACTIVE,
                'priority' => Assignment::PRIORITY_NORMAL,
                'start_date' => now(),
                'end_date' => now()->addHours(8),
                'scheduled_start_time' => now(),
                'scheduled_end_time' => now()->addHours(8),
                'purpose' => 'Government Official Transport',
                'pickup_location' => 'Government Complex, Nairobi',
                'destination' => 'County Office, Mombasa',
                'requested_by' => 1,
                'assigned_by' => 1,
                'assigned_at' => now(),
            ]);

            // Create trip
            Trip::create([
                'trip_number' => Trip::generateTripNumber(),
                'assignment_id' => $assignment->id,
                'departure_location' => 'Government Complex, Nairobi',
                'destinations' => ['County Office, Mombasa', 'Regional Headquarters'],
                'scheduled_departure' => now(),
                'scheduled_return' => now()->addHours(8),
                'actual_departure' => now(),
                'status' => Trip::STATUS_IN_TRANSIT,
                'passenger_count' => rand(1, 4),
                'dispatched_by' => 1,
                'dispatched_at' => now(),
            ]);
        }
    }

    /**
     * Create realistic tracking data for a trip
     */
    private function createTripTrackingData(Trip $trip): void
    {
        $vehicle = $trip->assignment->vehicle;
        $driver = $trip->assignment->driver;
        
        // Nairobi to Mombasa route coordinates (simplified)
        $routePoints = [
            ['lat' => -1.2921, 'lng' => 36.8219, 'location' => 'Nairobi CBD'],
            ['lat' => -1.3733, 'lng' => 36.8773, 'location' => 'Machakos Junction'],
            ['lat' => -2.2841, 'lng' => 37.9062, 'location' => 'Voi Town'],
            ['lat' => -3.2194, 'lng' => 38.5612, 'location' => 'Mariakani'],
            ['lat' => -4.0435, 'lng' => 39.6682, 'location' => 'Mombasa'],
        ];

        $startTime = $trip->actual_departure ?? now()->subHours(2);
        $currentTime = $startTime;

        foreach ($routePoints as $index => $point) {
            // Create position updates every 15-30 minutes
            $interval = rand(15, 30);
            $currentTime = $currentTime->addMinutes($interval);

            // Skip future points
            if ($currentTime > now()) {
                break;
            }

            // Add some GPS noise for realism
            $lat = $point['lat'] + (rand(-50, 50) / 10000);
            $lng = $point['lng'] + (rand(-50, 50) / 10000);

            TelematicsData::create([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'trip_id' => $trip->id,
                'assignment_id' => $trip->assignment_id,
                'timestamp' => $currentTime,
                'latitude' => $lat,
                'longitude' => $lng,
                'altitude' => rand(500, 1500),
                'speed_kph' => rand(60, 90),
                'heading' => rand(0, 360),
                'odometer_km' => 150000 + ($index * 50),
                'fuel_level_percent' => max(20, 100 - ($index * 15)),
                'engine_temp_c' => rand(85, 95),
                'battery_voltage' => rand(120, 140) / 10,
                'event_type' => $index === 0 ? TelematicsData::EVENT_TRIP_START : 
                              ($index === count($routePoints) - 1 ? TelematicsData::EVENT_CHECKPOINT : null),
                'event_description' => $index === 0 ? 'Trip started from Nairobi' : 
                                     "Passed through {$point['location']}",
                'severity' => TelematicsData::SEVERITY_INFO,
                'address' => $point['location'],
                'location_accuracy' => rand(3, 8),
                'satellite_count' => rand(8, 12),
                'is_valid_gps' => true,
                'distance_from_route' => rand(0, 100),
                'fuel_consumption_rate' => rand(80, 120) / 10,
                'engine_hours' => rand(1000, 5000),
                'idle_time_minutes' => rand(0, 15),
                'harsh_acceleration_count' => rand(0, 2),
                'harsh_braking_count' => rand(0, 1),
                'harsh_cornering_count' => rand(0, 1),
                'driver_behavior_score' => rand(75, 95),
                'dispatcher_notified' => false,
                'requires_action' => false,
            ]);

            // Add some intermediate position updates
            if ($index < count($routePoints) - 1) {
                $this->createIntermediatePositions($vehicle, $driver, $trip, $currentTime, $point, $routePoints[$index + 1]);
            }
        }
    }

    /**
     * Create intermediate GPS positions between route points
     */
    private function createIntermediatePositions($vehicle, $driver, $trip, $startTime, $startPoint, $endPoint): void
    {
        $steps = rand(3, 6); // 3-6 intermediate points
        
        for ($i = 1; $i <= $steps; $i++) {
            $progress = $i / ($steps + 1);
            $currentTime = $startTime->copy()->addMinutes($i * 5);
            
            // Skip if in the future
            if ($currentTime > now()) {
                break;
            }

            // Interpolate coordinates
            $lat = $startPoint['lat'] + ($endPoint['lat'] - $startPoint['lat']) * $progress;
            $lng = $startPoint['lng'] + ($endPoint['lng'] - $startPoint['lng']) * $progress;
            
            // Add GPS noise
            $lat += (rand(-30, 30) / 10000);
            $lng += (rand(-30, 30) / 10000);

            TelematicsData::create([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'trip_id' => $trip->id,
                'assignment_id' => $trip->assignment_id,
                'timestamp' => $currentTime,
                'latitude' => $lat,
                'longitude' => $lng,
                'altitude' => rand(500, 1500),
                'speed_kph' => rand(70, 85),
                'heading' => rand(0, 360),
                'odometer_km' => 150000 + ($i * 10),
                'fuel_level_percent' => rand(30, 80),
                'engine_temp_c' => rand(88, 92),
                'battery_voltage' => rand(125, 135) / 10,
                'address' => "En route between {$startPoint['location']} and {$endPoint['location']}",
                'location_accuracy' => rand(3, 8),
                'satellite_count' => rand(8, 12),
                'is_valid_gps' => true,
                'distance_from_route' => rand(0, 50),
                'fuel_consumption_rate' => rand(85, 115) / 10,
                'engine_hours' => rand(1000, 5000),
                'idle_time_minutes' => rand(0, 5),
                'harsh_acceleration_count' => rand(0, 1),
                'harsh_braking_count' => rand(0, 1),
                'harsh_cornering_count' => rand(0, 1),
                'driver_behavior_score' => rand(80, 95),
                'severity' => TelematicsData::SEVERITY_INFO,
                'dispatcher_notified' => false,
                'requires_action' => false,
            ]);
        }
    }

    /**
     * Create some emergency alerts for demonstration
     */
    private function createEmergencyAlerts(): void
    {
        $vehicles = Vehicle::with('driver')->limit(2)->get();
        
        foreach ($vehicles as $vehicle) {
            if (!$vehicle->driver) continue;

            // Create an emergency stop alert
            TelematicsData::create([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $vehicle->driver->id,
                'timestamp' => now()->subMinutes(rand(10, 60)),
                'latitude' => -2.2841 + (rand(-50, 50) / 1000),
                'longitude' => 37.9062 + (rand(-50, 50) / 1000),
                'altitude' => rand(800, 1200),
                'speed_kph' => 0,
                'heading' => rand(0, 360),
                'odometer_km' => rand(150000, 200000),
                'fuel_level_percent' => rand(15, 25),
                'engine_temp_c' => rand(95, 105),
                'battery_voltage' => rand(110, 130) / 10,
                'event_type' => TelematicsData::EVENT_EMERGENCY_STOP,
                'event_description' => 'Driver reported mechanical issue - vehicle stopped',
                'severity' => TelematicsData::SEVERITY_EMERGENCY,
                'address' => 'A109 Highway, near Voi',
                'location_accuracy' => rand(3, 8),
                'satellite_count' => rand(8, 12),
                'is_valid_gps' => true,
                'distance_from_route' => rand(0, 20),
                'fuel_consumption_rate' => 0,
                'engine_hours' => rand(1000, 5000),
                'idle_time_minutes' => rand(15, 45),
                'driver_behavior_score' => rand(70, 85),
                'dispatcher_notified' => false,
                'requires_action' => true,
            ]);

            // Create a route deviation alert
            TelematicsData::create([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $vehicle->driver->id,
                'timestamp' => now()->subMinutes(rand(5, 30)),
                'latitude' => -1.3733 + (rand(100, 200) / 1000), // Significant deviation
                'longitude' => 36.8773 + (rand(100, 200) / 1000),
                'altitude' => rand(1200, 1600),
                'speed_kph' => rand(40, 60),
                'heading' => rand(0, 360),
                'odometer_km' => rand(150000, 200000),
                'fuel_level_percent' => rand(40, 60),
                'engine_temp_c' => rand(88, 92),
                'battery_voltage' => rand(125, 135) / 10,
                'event_type' => TelematicsData::EVENT_ROUTE_DEVIATION,
                'event_description' => 'Vehicle deviated from planned route - traffic diversion',
                'severity' => TelematicsData::SEVERITY_WARNING,
                'address' => 'Alternative route via Machakos',
                'location_accuracy' => rand(3, 8),
                'satellite_count' => rand(8, 12),
                'is_valid_gps' => true,
                'distance_from_route' => rand(800, 1500), // 800m-1.5km deviation
                'fuel_consumption_rate' => rand(90, 110) / 10,
                'engine_hours' => rand(1000, 5000),
                'idle_time_minutes' => rand(0, 10),
                'driver_behavior_score' => rand(85, 95),
                'dispatcher_notified' => false,
                'requires_action' => true,
            ]);
        }
    }
}