<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Assignment;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use Carbon\Carbon;

class PendingAllocationsSeeder extends Seeder
{
    /**
     * Run the database seeds to create realistic pending allocations data.
     */
    public function run(): void
    {
        // Get available vehicles and drivers
        $availableVehicles = Vehicle::where('status', 'ACTIVE')
            ->whereNull('driver_id')
            ->limit(20)
            ->get();
            
        $availableDrivers = Driver::where('is_active', true)
            ->whereNull('current_vehicle_id')
            ->limit(20)
            ->get();
            
        $adminUser = User::where('email', 'admin@example.com')->first() ?? User::first();
        
        if ($availableVehicles->isEmpty() || $availableDrivers->isEmpty()) {
            $this->command->error('No available vehicles or drivers found for pending allocations.');
            return;
        }

        // Statuses that represent pending allocations (using database-allowed values)
        $pendingStatuses = [
            'requested',    // Assignment requested but not yet approved
            'planning',     // In planning phase
        ];
        
        // Priorities for assignments
        $priorities = ['low', 'normal', 'high', 'urgent', 'emergency'];
        
        // Purposes for assignments
        $purposes = [
            'Executive transportation to client meeting',
            'Field operations and site visits',
            'Transport of personnel to project locations',
            'Delivery of equipment and materials',
            'Maintenance and service appointments',
            'Training and workshop attendance',
            'Conference and seminar participation',
            'Inspection and audit visits',
            'Emergency response operations',
            'Routine administrative duties',
            'Medical emergency transport',
            'Legal and court appearances',
            'Media and public relations events',
            'Supplier and vendor meetings',
            'Government and regulatory visits'
        ];

        $this->command->info('Creating pending allocations for testing...');
        
        // Create 30 pending allocations with realistic data
        for ($i = 0; $i < 30; $i++) {
            // Randomly select vehicle and driver (always assign vehicle since it's required)
            $vehicle = $availableVehicles->random();
            $driver = $availableDrivers->random();
            
            // Generate random dates within next 30 days
            $startDate = Carbon::now()->addDays(rand(1, 30));
            $endDate = $startDate->copy()->addDays(rand(1, 7));
            $expectedEndDate = $endDate->copy()->addDays(rand(0, 3));
            
            // Random status from pending statuses
            $status = $pendingStatuses[array_rand($pendingStatuses)];
            
            // For allocated status, we'll assign vehicle and driver
            $vehicleId = $vehicle->id; // Always assign a vehicle since it's required
            $driverId = ($status === 'allocated') ? $driver->id : null;
            
            // Create assignment
            $assignment = Assignment::create([
                'vehicle_id' => $vehicleId,
                'driver_id' => $driverId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'expected_end_date' => $expectedEndDate,
                'scheduled_start_time' => $startDate->setTime(rand(8, 17), 0),
                'scheduled_end_time' => $startDate->copy()->setTime(rand(18, 22), 0),
                'purpose' => $purposes[array_rand($purposes)],
                'priority' => $priorities[array_rand($priorities)],
                'status' => $status,
                'notes' => 'Pending allocation test assignment #' . ($i + 1),
                'allocation_notes' => $this->generateAllocationNotes($status),
                'assigned_by' => ($status === 'allocated') ? ($adminUser?->id ?? 1) : null,
                'assigned_at' => ($status === 'allocated') ? $startDate->copy()->subHours(rand(1, 24)) : null,
                'approved_by' => in_array($status, ['planning', 'allocated']) ? ($adminUser?->id ?? 1) : null,
                'approved_at' => in_array($status, ['planning', 'allocated']) ? $startDate->copy()->subDays(rand(1, 3)) : null,
                'requested_by' => $adminUser?->id ?? 1,
            ]);
            
            // For requested assignments, create assignment request
            if ($status === 'requested') {
                \App\Models\AssignmentRequest::create([
                    'assignment_id' => $assignment->id,
                    'requested_by' => $adminUser?->id ?? 1,
                    'purpose' => $assignment->purpose,
                    'destination_address' => 'Test Location #' . ($i + 1) . ', Nairobi',
                    'requested_start_date' => $startDate,
                    'requested_end_date' => $endDate,
                    'priority' => $assignment->priority,
                    'status' => 'pending',
                    'notes' => 'Request for pending allocation test assignment',
                ]);
            }
            
            // Show progress every 5 assignments
            if (($i + 1) % 5 === 0) {
                $this->command->info("Created " . ($i + 1) . " pending allocations...");
            }
        }
        
        $this->command->info('Pending allocations test data created successfully!');
        $this->command->info('Total pending allocations: ' . Assignment::whereIn('status', $pendingStatuses)->count());
    }
    
    /**
     * Generate realistic allocation notes based on status
     */
    private function generateAllocationNotes(string $status): string
    {
        $notes = [
            'requested' => [
                'Awaiting department head approval',
                'Pending budget allocation confirmation',
                'Waiting for driver availability confirmation',
                'Subject to vehicle maintenance schedule',
                'Requires special permissions for route',
                'Needs additional security clearance'
            ],
            'planning' => [
                'Route optimization in progress',
                'Fuel and maintenance checks scheduled',
                'Driver briefing materials prepared',
                'Security protocols being reviewed',
                'Weather conditions being monitored',
                'Alternative routes identified'
            ],
            'allocated' => [
                'Vehicle and driver assigned - pending scheduling',
                'Resources confirmed - awaiting final departure time',
                'Pre-trip inspection completed',
                'Driver briefed on route and requirements',
                'Emergency contacts notified',
                'Documentation prepared and verified'
            ]
        ];
        
        $statusNotes = $notes[$status] ?? ['Assignment in ' . $status . ' status'];
        return $statusNotes[array_rand($statusNotes)];
    }
}