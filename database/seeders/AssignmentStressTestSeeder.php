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

class AssignmentStressTestSeeder extends Seeder
{
    /**
     * Run the database seeds to create comprehensive assignment test data.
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

        // Statuses for assignments
        $statuses = [
            'requested', 'planning', 'allocated', 'scheduled', 
            'active', 'in_progress', 'completed', 'verified', 'cancelled', 'disputed'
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

        // Create 200 additional assignments for stress testing
        $this->command->info('Creating 200 additional assignments for stress testing...');
        
        for ($i = 0; $i < 200; $i++) {
            // Randomly select vehicle and driver
            $vehicle = $vehicles->random();
            $driver = $drivers->random();
            
            // Generate random dates within a 6-month range
            $startDate = Carbon::now()->subMonths(rand(0, 6));
            $endDate = $startDate->copy()->addDays(rand(1, 30));
            $expectedEndDate = $endDate->copy()->addDays(rand(0, 5));
            
            // Random status with weighted distribution
            $statusWeights = [
                'requested' => 5,
                'planning' => 15,
                'allocated' => 20,
                'scheduled' => 25,
                'active' => 30,
                'in_progress' => 25,
                'completed' => 20,
                'verified' => 15,
                'cancelled' => 5,
                'disputed' => 2
            ];
            
            $status = $this->weightedRandom($statusWeights);
            
            // Determine if vehicle and driver should be assigned based on status
            $vehicleId = in_array($status, ['allocated', 'scheduled', 'active', 'in_progress', 'completed', 'verified']) 
                ? $vehicle->id 
                : null;
                
            $driverId = in_array($status, ['allocated', 'scheduled', 'active', 'in_progress', 'completed', 'verified']) 
                ? $driver->id 
                : null;
            
            // Create assignment
            $assignment = Assignment::create([
                'vehicle_id' => $vehicle->id, // Always assign a vehicle since it's required
                'driver_id' => $driverId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'expected_end_date' => $expectedEndDate,
                'scheduled_start_time' => $startDate->setTime(rand(8, 17), 0),
                'scheduled_end_time' => $startDate->copy()->setTime(rand(18, 22), 0),
                'purpose' => Arr::random($purposes),
                'priority' => Arr::random($priorities),
                'status' => $status,
                'notes' => 'Stress test assignment #' . ($i + 1),
                'assigned_by' => $adminUser?->id ?? 1,
                'assigned_at' => in_array($status, ['allocated', 'scheduled', 'active', 'in_progress', 'completed', 'verified']) 
                    ? $startDate->copy()->subHours(rand(1, 24))
                    : null,
                'approved_by' => in_array($status, ['planning', 'allocated', 'scheduled', 'active', 'in_progress', 'completed', 'verified']) 
                    ? $adminUser?->id ?? 1
                    : null,
                'approved_at' => in_array($status, ['planning', 'allocated', 'scheduled', 'active', 'in_progress', 'completed', 'verified']) 
                    ? $startDate->copy()->subDays(rand(1, 7))
                    : null,
            ]);
            
            // Create assignment request for requested assignments
            if ($status === 'requested') {
                AssignmentRequest::create([
                    'assignment_id' => $assignment->id,
                    'requested_by' => $adminUser?->id ?? 1,
                    'purpose' => $assignment->purpose,
                    'destination_address' => 'Test Location #' . ($i + 1),
                    'requested_start_date' => $startDate,
                    'requested_end_date' => $endDate,
                    'priority' => $assignment->priority,
                    'status' => 'pending',
                    'notes' => 'Request for stress test assignment',
                ]);
            }
            
            // Show progress every 20 assignments
            if (($i + 1) % 20 === 0) {
                $this->command->info("Created " . ($i + 1) . " assignments...");
            }
        }
        
        // Update vehicle driver assignments for active assignments
        $activeAssignments = Assignment::whereIn('status', ['active', 'in_progress'])
            ->whereNotNull('vehicle_id')
            ->whereNotNull('driver_id')
            ->get();
            
        foreach ($activeAssignments as $assignment) {
            $assignment->vehicle->update(['driver_id' => $assignment->driver_id]);
        }
        
        $this->command->info('Assignment stress test data created successfully!');
        $this->command->info('Total assignments: ' . Assignment::count());
        $this->command->info('Active assignments: ' . Assignment::whereIn('status', ['active', 'in_progress'])->count());
        $this->command->info('Completed assignments: ' . Assignment::whereIn('status', ['completed', 'verified'])->count());
    }
    
    /**
     * Select a random key based on weighted probabilities.
     */
    private function weightedRandom(array $weights): string
    {
        $totalWeight = array_sum($weights);
        $randomNumber = rand(1, $totalWeight);
        
        foreach ($weights as $key => $weight) {
            $randomNumber -= $weight;
            if ($randomNumber <= 0) {
                return $key;
            }
        }
        
        // Fallback (should never happen)
        return array_key_first($weights);
    }
}