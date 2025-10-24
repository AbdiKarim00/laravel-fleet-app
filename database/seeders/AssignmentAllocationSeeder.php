<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Assignment;
use App\Models\AssignmentRequest;
use App\Models\User;
use App\Models\Department;
use App\Models\Driver;
use App\Models\Vehicle;
use Carbon\Carbon;

class AssignmentAllocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get users for assignment
        $transportOfficer = User::where('email', 'transport@fleetmanagement.com')->first();
        $systemAdmin = User::where('email', 'admin@fleetmanagement.com')->first();
        
        if (!$transportOfficer || !$systemAdmin) {
            $this->command->error('Required users not found. Please run UserSeeder first.');
            return;
        }

        // Get departments
        $departments = Department::all();
        if ($departments->isEmpty()) {
            $this->command->error('No departments found. Please seed departments first.');
            return;
        }

        // Sample assignment purposes for Kenyan government context
        $purposes = [
            'Official meeting at County Government offices',
            'Transport Minister to Parliament session',
            'Field inspection of road construction project',
            'Medical emergency transport for staff',
            'Transport delegation to Mombasa port inspection',
            'Court appearance for legal proceedings',
            'Budget committee meeting at Treasury',
            'Site visit to infrastructure development project',
            'Emergency response to flood-affected area',
            'Transport officials to international conference',
            'Routine patrol of government facilities',
            'Transport equipment to remote government office',
            'VIP escort for visiting dignitaries',
            'Medical supplies delivery to health centers',
            'Document delivery to regional offices',
            'Staff transport for training workshop',
            'Emergency evacuation drill coordination',
            'Transport audit team to field offices',
            'Ceremonial event at State House',
            'Inter-ministerial coordination meeting'
        ];

        $locations = [
            'Nairobi CBD - Treasury Building',
            'Mombasa Port Authority',
            'Kisumu County Headquarters',
            'Nakuru Regional Office',
            'Eldoret Municipal Building',
            'Machakos County Assembly',
            'Nyeri District Hospital',
            'Thika Industrial Area',
            'Malindi Tourism Office',
            'Garissa Border Control',
            'Kakamega Agricultural Center',
            'Meru Regional Court',
            'Kitale Administrative Office',
            'Voi Railway Station',
            'Lamu County Office',
            'Isiolo Livestock Market',
            'Marsabit Regional HQ',
            'Wajir District Office',
            'Mandera Border Post',
            'Turkana County Center'
        ];

        $this->command->info('Creating assignment requests and assignments awaiting allocation...');

        // Create 25 assignments awaiting resource allocation
        for ($i = 1; $i <= 25; $i++) {
            // Create assignment request first
            $startDate = Carbon::now()->addDays(rand(1, 14));
            $endDate = $startDate->copy()->addHours(rand(2, 8));
            
            $assignmentRequest = AssignmentRequest::create([
                'requested_by' => $departments->random()->id ? User::inRandomOrder()->first()->id : $systemAdmin->id,
                'department_id' => $departments->random()->id,
                'requested_start_date' => $startDate->format('Y-m-d'),
                'requested_end_date' => $endDate->format('Y-m-d'),
                'requested_end_time' => $endDate->format('H:i:s'),
                'purpose' => $purposes[array_rand($purposes)],
                'priority' => collect(['low', 'normal', 'high', 'urgent', 'emergency'])->random(),
                'request_type' => collect(['regular', 'emergency', 'temporary', 'recurring', 'special'])->random(),
                'urgency_level' => collect(['routine', 'urgent', 'critical', 'emergency'])->random(),
                'passenger_count' => rand(1, 8),
                'luggage_required' => rand(0, 1),
                'pickup_address' => $locations[array_rand($locations)],
                'destination_address' => $locations[array_rand($locations)],
                'special_instructions' => rand(0, 1) ? 'VIP transport required' : null,
                'justification' => 'Official government business requiring transport services',
                'business_justification' => 'Essential for government operations and service delivery',
                'cost_center' => 'GOVT-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT),
                'status' => AssignmentRequest::STATUS_APPROVED,
                'approval_status' => AssignmentRequest::APPROVAL_APPROVED,
                'approved_by' => $transportOfficer->id,
                'approved_at' => Carbon::now()->subHours(rand(1, 48)),
            ]);

            // Create assignment from the request (approved but not allocated)
            $assignment = Assignment::create([
                'request_id' => $assignmentRequest->id,
                'vehicle_id' => null, // No vehicle allocated yet
                'driver_id' => null,  // No driver allocated yet
                'assignment_type' => $assignmentRequest->request_type,
                'status' => 'planning', // Planning stage - awaiting allocation
                'priority' => $assignmentRequest->priority,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'scheduled_start_time' => $startDate,
                'scheduled_end_time' => $endDate,
                'expected_end_date' => $endDate,
                'estimated_duration_hours' => $startDate->diffInHours($endDate),
                'purpose' => $assignmentRequest->purpose,
                'pickup_location' => $assignmentRequest->pickup_address,
                'destination' => $assignmentRequest->destination_address,
                'special_requirements' => $assignmentRequest->special_instructions ? [$assignmentRequest->special_instructions] : null,
                'notes' => 'Awaiting resource allocation by transport officer',
                'requested_by' => $assignmentRequest->requested_by,
                'approved_by' => $assignmentRequest->approved_by,
                'approved_at' => $assignmentRequest->approved_at,
            ]);

            if ($i % 5 == 0) {
                $this->command->info("Created {$i} assignments...");
            }
        }

        // Create a few assignments with partial allocation (only vehicle OR only driver)
        $this->command->info('Creating assignments with partial allocation...');
        
        $availableVehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)->limit(3)->get();
        $availableDrivers = Driver::where('is_active', true)->limit(3)->get();

        for ($i = 1; $i <= 6; $i++) {
            $startDate = Carbon::now()->addDays(rand(1, 7));
            $endDate = $startDate->copy()->addHours(rand(3, 6));
            
            $assignmentRequest = AssignmentRequest::create([
                'requested_by' => User::inRandomOrder()->first()->id,
                'department_id' => $departments->random()->id,
                'requested_start_date' => $startDate->format('Y-m-d'),
                'requested_end_date' => $endDate->format('Y-m-d'),
                'requested_end_time' => $endDate->format('H:i:s'),
                'purpose' => $purposes[array_rand($purposes)],
                'priority' => collect(['normal', 'high', 'urgent'])->random(),
                'request_type' => 'regular',
                'urgency_level' => collect(['routine', 'urgent', 'critical'])->random(),
                'passenger_count' => rand(2, 6),
                'pickup_address' => $locations[array_rand($locations)],
                'destination_address' => $locations[array_rand($locations)],
                'justification' => 'Partially allocated assignment for testing',
                'status' => AssignmentRequest::STATUS_APPROVED,
                'approval_status' => AssignmentRequest::APPROVAL_APPROVED,
                'approved_by' => $transportOfficer->id,
                'approved_at' => Carbon::now()->subHours(rand(1, 24)),
            ]);

            // Partial allocation - either vehicle OR driver, not both
            $hasVehicle = $i <= 3;
            $hasDriver = $i > 3;

            Assignment::create([
                'request_id' => $assignmentRequest->id,
                'vehicle_id' => $hasVehicle && $availableVehicles->isNotEmpty() ? $availableVehicles->random()->id : null,
                'driver_id' => $hasDriver && $availableDrivers->isNotEmpty() ? $availableDrivers->random()->id : null,
                'assignment_type' => $assignmentRequest->request_type,
                'status' => 'planning',
                'priority' => $assignmentRequest->priority,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'scheduled_start_time' => $startDate,
                'scheduled_end_time' => $endDate,
                'expected_end_date' => $endDate,
                'estimated_duration_hours' => $startDate->diffInHours($endDate),
                'purpose' => $assignmentRequest->purpose,
                'pickup_location' => $assignmentRequest->pickup_address,
                'destination' => $assignmentRequest->destination_address,
                'notes' => $hasVehicle ? 'Vehicle allocated, awaiting driver assignment' : 'Driver allocated, awaiting vehicle assignment',
                'requested_by' => $assignmentRequest->requested_by,
                'approved_by' => $assignmentRequest->approved_by,
                'approved_at' => $assignmentRequest->approved_at,
            ]);
        }

        $this->command->info('✅ Assignment allocation test data created successfully!');
        $this->command->info('📊 Summary:');
        $this->command->info('   • 25 assignments awaiting full allocation (no vehicle, no driver)');
        $this->command->info('   • 3 assignments with vehicle only (need driver)');
        $this->command->info('   • 3 assignments with driver only (need vehicle)');
        $this->command->info('   • Total: 31 assignments ready for allocation testing');
    }
}