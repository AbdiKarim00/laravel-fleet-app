<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Assignment;
use App\Models\AssignmentRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Arr;

class UnscheduledAssignmentsSeeder extends Seeder
{
    /**
     * Run the database seeds to create unscheduled assignments for testing.
     */
    public function run(): void
    {
        // Get all vehicles and drivers
        $vehicles = Vehicle::where('status', 'ACTIVE')->get();
        $drivers = Driver::where('is_active', true)->get();
        $adminUser = User::where('email', 'admin@example.com')->first() ?? User::first();
        
        if ($vehicles->isEmpty() || $drivers->isEmpty()) {
            $this->command->error('No vehicles or drivers found. Please run VehicleSeeder and DriverSeeder first.');
            return;
        }

        // Statuses for unscheduled assignments (planning, requested, allocated)
        $unscheduledStatuses = [
            'requested', 'planning', 'allocated'
        ];
        
        // Priorities for assignments
        $priorities = ['low', 'normal', 'high', 'urgent', 'emergency'];
        
        // Purposes for assignments
        $purposes = [
            'Field operations and client visits',
            'Transport of personnel to project sites',
            'Delivery of equipment and materials',
            'Executive transportation',
            'Maintenance and service trips',
            'Training and workshop attendance',
            'Conference and seminar participation',
            'Inspection and audit visits',
            'Emergency response operations',
            'Routine administrative duties'
        ];

        // Create 30 unscheduled assignments for testing
        $this->command->info('Creating 30 unscheduled assignments for testing...');
        
        for ($i = 0; $i < 30; $i++) {
            // Randomly select vehicle and driver
            $vehicle = $vehicles->random();
            $driver = $drivers->random();
            
            // Generate random dates within a 2-week range
            $startDate = Carbon::now()->addDays(rand(1, 14));
            $endDate = $startDate->copy()->addDays(rand(1, 7));
            
            // Random status (unscheduled statuses only)
            $status = Arr::random($unscheduledStatuses);
            
            // For unscheduled assignments, we assign a vehicle but don't set scheduled times yet
            $assignment = Assignment::create([
                'vehicle_id' => $vehicle->id, // Assign vehicle but don't schedule yet
                'driver_id' => null,  // No driver assigned yet for unscheduled
                'start_date' => $startDate,
                'end_date' => $endDate,
                'expected_end_date' => $endDate->copy()->addDays(rand(0, 3)),
                'scheduled_start_time' => null, // Not scheduled yet
                'scheduled_end_time' => null,   // Not scheduled yet
                'purpose' => Arr::random($purposes),
                'priority' => Arr::random($priorities),
                'status' => $status,
                'notes' => 'Unscheduled test assignment #' . ($i + 1),
                'assigned_by' => $adminUser?->id ?? 1,
                'assigned_at' => null, // Not assigned yet
                'approved_by' => in_array($status, ['planning', 'allocated']) 
                    ? $adminUser?->id ?? 1
                    : null,
                'approved_at' => in_array($status, ['planning', 'allocated']) 
                    ? Carbon::now()->subDays(rand(1, 5))
                    : null,
            ]);
            
            // Create assignment request for all assignments
            AssignmentRequest::create([
                'assignment_id' => $assignment->id,
                'requested_by' => $adminUser?->id ?? 1,
                'purpose' => $assignment->purpose,
                'destination_address' => 'Test Location #' . ($i + 1) . ', Nairobi, Kenya',
                'requested_start_date' => $startDate,
                'requested_end_date' => $endDate,
                'priority' => $assignment->priority,
                'status' => 'pending',
                'notes' => 'Request for unscheduled test assignment',
            ]);
            
            // Show progress every 5 assignments
            if (($i + 1) % 5 === 0) {
                $this->command->info("Created " . ($i + 1) . " unscheduled assignments...");
            }
        }
        
        $this->command->info('Unscheduled assignments created successfully!');
        $this->command->info('Total unscheduled assignments: ' . Assignment::whereIn('status', $unscheduledStatuses)->count());
    }
}