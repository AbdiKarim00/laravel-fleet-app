<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\DriverEmergencyContact;
use App\Models\DriverAvailability;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class DriverManagementDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure baseline data
        if (Vehicle::count() < 15) {
            \App\Models\Vehicle::factory(15 - Vehicle::count())->create();
        }

        if (Driver::count() < 20) {
            \App\Models\Driver::factory(12)->create();
            \App\Models\Driver::factory(4)->withExpiringSoonLicense()->create();
            \App\Models\Driver::factory(4)->withExpiredLicense()->create();
        }

        // For each driver: add emergency contacts and documents
        Driver::inRandomOrder()->take(20)->each(function (Driver $driver) {
            // Emergency contacts
            DriverEmergencyContact::factory()->create([
                'driver_id' => $driver->id,
                'is_primary' => true,
            ]);
            DriverEmergencyContact::factory()->create([
                'driver_id' => $driver->id,
                'is_primary' => false,
            ]);

            // Documents: license + passport photo
            DriverDocument::factory()->create([
                'driver_id' => $driver->id,
                'type' => 'license',
            ]);
            DriverDocument::factory()->create([
                'driver_id' => $driver->id,
                'type' => 'passport_photo',
            ]);
        });

        // Create assignments: 10 active, 8 ended
        $drivers = Driver::inRandomOrder()->take(18)->get();
        $vehicles = Vehicle::inRandomOrder()->take(18)->get();

        // Active assignments
        foreach ($drivers->take(10) as $idx => $driver) {
            $vehicle = $vehicles[$idx] ?? Vehicle::inRandomOrder()->first();
            Assignment::factory()->create([
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle?->id,
                'status' => Assignment::STATUS_ACTIVE,
            ]);
        }

        // Ended assignments
        foreach ($drivers->slice(10, 8) as $idx => $driver) {
            $vehicle = $vehicles[$idx + 10] ?? Vehicle::inRandomOrder()->first();
            Assignment::factory()->ended()->create([
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle?->id,
            ]);
        }

        // Availability records: mark some drivers as on leave/training/available
        $allDrivers = Driver::inRandomOrder()->take(20)->get();
        foreach ($allDrivers as $i => $driver) {
            $status = match (true) {
                $i % 5 === 0 => 'on_leave',
                $i % 7 === 0 => 'training',
                $i % 3 === 0 => 'assigned', // many will be assigned via assignments
                default => 'available',
            };
            DriverAvailability::factory()->create([
                'driver_id' => $driver->id,
                'status' => $status,
            ]);
        }
    }
}
