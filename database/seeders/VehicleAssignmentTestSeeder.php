<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Role;
use Carbon\Carbon;

class VehicleAssignmentTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Find or create the test vehicle
        $vehicle = Vehicle::where('registration_number', '04261R868')->first();
        
        if (!$vehicle) {
            $vehicle = Vehicle::create([
                'registration_number' => '04261R868',
                'make_model' => 'Nissan Navara',
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'engine_number' => 'NV350-001',
                'chassis_number' => 'CHASSIS-001',
                'year_of_purchase' => 2020,
                'amount' => 2500000.00,
                'current_location' => 'Main Office',
                'responsible_officer' => 'Fleet Manager',
                'notes' => 'Test vehicle for assignment functionality'
            ]);
        }

        // Create test drivers if they don't exist
        $driverRole = Role::where('name', 'driver')->first();
        
        // Previous driver
        $previousDriverUser = User::firstOrCreate(
            ['email' => 'john.doe@test.com'],
            [
                'name' => 'John Doe',
                'personal_number' => 'DRV001',
                'role_id' => $driverRole?->id,
                'department' => 'Transport',
                'is_active' => true,
                'password' => bcrypt('password123')
            ]
        );

        $previousDriver = Driver::firstOrCreate(
            ['user_id' => $previousDriverUser->id],
            [
                'name' => 'John Doe',
                'personal_number' => 'DRV001',
                'license_number' => 'DL123456',
                'license_class' => 'B',
                'license_expiry' => Carbon::now()->addYears(2),
                'is_active' => true,
                'date_hired' => Carbon::now()->subMonths(12),
                'phone' => '+254700123456',
                'emergency_contact_name' => 'Jane Doe',
                'emergency_contact_phone' => '+254700654321',
                'department' => 'Transport'
            ]
        );

        // Current driver
        $currentDriverUser = User::firstOrCreate(
            ['email' => 'mike.smith@test.com'],
            [
                'name' => 'Mike Smith',
                'personal_number' => 'DRV002',
                'role_id' => $driverRole?->id,
                'department' => 'Transport',
                'is_active' => true,
                'password' => bcrypt('password123')
            ]
        );

        $currentDriver = Driver::firstOrCreate(
            ['user_id' => $currentDriverUser->id],
            [
                'name' => 'Mike Smith',
                'personal_number' => 'DRV002',
                'license_number' => 'DL789012',
                'license_class' => 'B',
                'license_expiry' => Carbon::now()->addYears(3),
                'is_active' => true,
                'date_hired' => Carbon::now()->subMonths(6),
                'phone' => '+254700789012',
                'emergency_contact_name' => 'Sarah Smith',
                'emergency_contact_phone' => '+254700210987',
                'department' => 'Transport'
            ]
        );

        // Create previous assignment (completed)
        $previousAssignment = Assignment::firstOrCreate(
            [
                'vehicle_id' => $vehicle->id,
                'driver_id' => $previousDriver->id,
                'start_date' => Carbon::now()->subMonths(3)
            ],
            [
                'end_date' => Carbon::now()->subWeeks(2),
                'expected_end_date' => Carbon::now()->subWeeks(1),
                'purpose' => 'Field operations and client visits',
                'priority' => 'normal',
                'status' => Assignment::STATUS_COMPLETED,
                'notes' => 'Completed assignment for quarterly field work',
                'assigned_by' => 1, // Assuming admin user ID 1
                'ended_by' => 1,
                'assigned_at' => Carbon::now()->subMonths(3),
                'unassigned_at' => Carbon::now()->subWeeks(2),
                'end_reason' => 'Assignment period completed',
                'end_notes' => 'Vehicle returned in good condition'
            ]
        );

        // Create current assignment (active)
        $currentAssignment = Assignment::firstOrCreate(
            [
                'vehicle_id' => $vehicle->id,
                'driver_id' => $currentDriver->id,
                'start_date' => Carbon::now()->subWeeks(1)
            ],
            [
                'expected_end_date' => Carbon::now()->addMonths(2),
                'purpose' => 'Daily transport operations and deliveries',
                'priority' => 'high',
                'status' => Assignment::STATUS_ACTIVE,
                'notes' => 'Current assignment for ongoing operations',
                'assigned_by' => 1, // Assuming admin user ID 1
                'assigned_at' => Carbon::now()->subWeeks(1)
            ]
        );

        // Update vehicle's current driver
        $vehicle->update(['driver_id' => $currentDriver->id]);

        $this->command->info('Vehicle assignment test data created successfully!');
        $this->command->info("Vehicle: {$vehicle->registration_number} - {$vehicle->make_model}");
        $this->command->info("Previous Driver: {$previousDriver->user->name} (Assignment completed)");
        $this->command->info("Current Driver: {$currentDriver->user->name} (Assignment active)");
    }
}