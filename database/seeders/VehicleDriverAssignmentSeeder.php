<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Assignment;
use App\Models\Trip;
use Carbon\Carbon;

class VehicleDriverAssignmentSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $this->command->info('Creating vehicle-driver assignments for trip tracking...');

        // Get available vehicles and drivers
        $vehicles = Vehicle::whereNull('driver_id')
            ->where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
            ->limit(10)
            ->get();

        $drivers = Driver::where('is_active', true)
            ->whereNull('current_vehicle_id')
            ->limit(10)
            ->get();

        if ($vehicles->isEmpty()) {
            $this->command->warn('No available vehicles found. Creating some...');
            $this->createSampleVehicles();
            $vehicles = Vehicle::whereNull('driver_id')->limit(10)->get();
        }

        if ($drivers->isEmpty()) {
            $this->command->warn('No available drivers found. Creating some...');
            $this->createSampleDrivers();
            $drivers = Driver::where('is_active', true)->limit(10)->get();
        }

        // Assign drivers to vehicles
        $assignmentCount = 0;
        foreach ($vehicles->take(min($vehicles->count(), $drivers->count())) as $index => $vehicle) {
            $driver = $drivers[$index];
            
            // Update vehicle-driver relationship
            $vehicle->update(['driver_id' => $driver->id]);
            $driver->update(['current_vehicle_id' => $vehicle->id]);

            // Create active assignment
            $assignment = Assignment::create([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'assignment_type' => Assignment::TYPE_REGULAR,
                'status' => Assignment::STATUS_ACTIVE,
                'priority' => Assignment::PRIORITY_NORMAL,
                'start_date' => now()->subHours(rand(1, 4)),
                'end_date' => now()->addHours(rand(4, 8)),
                'scheduled_start_time' => now()->subHours(rand(1, 4)),
                'scheduled_end_time' => now()->addHours(rand(4, 8)),
                'purpose' => $this->getRandomPurpose(),
                'pickup_location' => $this->getRandomPickupLocation(),
                'destination' => $this->getRandomDestination(),
                'requested_by' => 1,
                'assigned_by' => 1,
                'assigned_at' => now()->subHours(rand(1, 3)),
            ]);

            // Create active trip for some assignments
            if (rand(1, 100) <= 70) { // 70% chance of having an active trip
                $trip = Trip::create([
                    'trip_number' => Trip::generateTripNumber(),
                    'assignment_id' => $assignment->id,
                    'departure_location' => $assignment->pickup_location,
                    'destinations' => [$assignment->destination],
                    'scheduled_departure' => $assignment->scheduled_start_time,
                    'scheduled_return' => $assignment->scheduled_end_time,
                    'actual_departure' => $assignment->scheduled_start_time->addMinutes(rand(-15, 30)),
                    'status' => rand(1, 100) <= 80 ? Trip::STATUS_IN_TRANSIT : Trip::STATUS_DISPATCHED,
                    'passenger_count' => rand(1, 4),
                    'dispatched_by' => 1,
                    'dispatched_at' => $assignment->scheduled_start_time->subMinutes(rand(5, 30)),
                ]);

                $this->command->info("Created trip {$trip->trip_number} for {$vehicle->registration_number} - {$driver->name}");
            }

            $assignmentCount++;
        }

        $this->command->info("✅ Created {$assignmentCount} vehicle-driver assignments");
    }

    private function createSampleVehicles(): void
    {
        $vehicleData = [
            ['KCA 001A', 'Toyota Land Cruiser V8'],
            ['KCA 002B', 'Nissan Patrol Y62'],
            ['KCA 003C', 'Toyota Hilux Double Cab'],
            ['KCA 004D', 'Mitsubishi Pajero Sport'],
            ['KCA 005E', 'Ford Ranger Wildtrak'],
            ['KCA 006F', 'Isuzu D-Max'],
            ['KCA 007G', 'Toyota Prado TXL'],
            ['KCA 008H', 'Subaru Forester'],
            ['KCA 009J', 'Honda CR-V'],
            ['KCA 010K', 'Mazda CX-5'],
        ];

        foreach ($vehicleData as $data) {
            Vehicle::create([
                'registration_number' => $data[0],
                'make_model' => $data[1],
                'year_of_purchase' => rand(2018, 2023),
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'status' => 'ACTIVE',
                'current_mileage' => rand(50000, 150000),
                'fuel_consumption_avg' => rand(8, 15),
                'type' => 'SUV',
                'engine_number' => 'ENG' . rand(100000, 999999),
                'chassis_number' => 'CHS' . rand(100000, 999999),
            ]);
        }
    }

    private function createSampleDrivers(): void
    {
        $driverData = [
            ['John Kamau', 'DL001234', 'B'],
            ['Mary Wanjiku', 'DL001235', 'B'],
            ['Peter Ochieng', 'DL001236', 'C'],
            ['Grace Akinyi', 'DL001237', 'B'],
            ['Samuel Kiprop', 'DL001238', 'C'],
            ['Faith Nyambura', 'DL001239', 'B'],
            ['David Mwangi', 'DL001240', 'C'],
            ['Rose Chebet', 'DL001241', 'B'],
            ['James Otieno', 'DL001242', 'C'],
            ['Lucy Wambui', 'DL001243', 'B'],
        ];

        foreach ($driverData as $data) {
            Driver::create([
                'name' => $data[0],
                'license_number' => $data[1],
                'license_class' => $data[2],
                'license_expiry_date' => now()->addMonths(rand(6, 24)),
                'phone' => '+254' . rand(700000000, 799999999),
                'email' => strtolower(str_replace(' ', '.', $data[0])) . '@transport.gov.ke',
                'department' => 'Transport Services',
                'is_active' => true,
                'has_defensive_driving' => true,
                'has_first_aid' => rand(0, 1),
                'ntsa_compliance_status' => 'compliant',
                'performance_rating' => rand(75, 95),
                'safety_score' => rand(80, 98),
                'fuel_efficiency_rating' => rand(70, 90),
                'on_time_performance' => rand(85, 98),
            ]);
        }
    }

    private function getRandomPurpose(): string
    {
        $purposes = [
            'Official Government Meeting',
            'County Inspection Visit',
            'Document Delivery Service',
            'VIP Transport Assignment',
            'Inter-Department Coordination',
            'Field Supervision Duty',
            'Emergency Response Mission',
            'Routine Administrative Task',
            'Public Service Delivery',
            'Government Conference Attendance',
        ];

        return $purposes[array_rand($purposes)];
    }

    private function getRandomPickupLocation(): string
    {
        $locations = [
            'Government Complex, Nairobi',
            'County Headquarters, Mombasa',
            'Regional Office, Kisumu',
            'District Office, Nakuru',
            'Provincial Office, Eldoret',
            'Municipal Building, Thika',
            'Government Lodge, Karen',
            'State House, Nairobi',
            'Parliament Buildings',
            'Treasury Building, CBD',
        ];

        return $locations[array_rand($locations)];
    }

    private function getRandomDestination(): string
    {
        $destinations = [
            'County Office, Mombasa',
            'Regional Headquarters, Kisumu',
            'District Center, Nakuru',
            'Provincial Office, Eldoret',
            'Municipal Hall, Thika',
            'Government Station, Machakos',
            'Administrative Center, Nyeri',
            'County Assembly, Kiambu',
            'Regional Court, Embu',
            'Government Hospital, Garissa',
        ];

        return $destinations[array_rand($destinations)];
    }
}