<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Assignment;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use Carbon\Carbon;

class AssignmentSeeder extends Seeder
{
    public function run()
    {
        // Get some users for assignment requests
        $users = User::limit(5)->get();
        if ($users->isEmpty()) {
            $this->command->warn('No users found. Please run UserSeeder first.');
            return;
        }

        $vehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)->get();
        $drivers = Driver::where('is_active', true)->get();

        $assignments = [
            // Pending Allocations (Need resources)
            [
                'purpose' => 'Field inspection - Nakuru County agricultural projects',
                'status' => 'requested',
                'priority' => 'high',
                'start_date' => Carbon::now()->addDays(2)->setTime(8, 0),
                'end_date' => Carbon::now()->addDays(4)->setTime(17, 0),
                'expected_end_date' => Carbon::now()->addDays(4)->setTime(17, 0),
                'notes' => 'Multi-day inspection of irrigation projects. Accommodation arranged. Vehicle suitable for rural roads, experienced driver required.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => null,
                'driver_id' => null,
            ],
            [
                'purpose' => 'Executive meeting - Mombasa Port Authority',
                'status' => 'requested',
                'priority' => 'emergency',
                'start_date' => Carbon::now()->addDays(1)->setTime(6, 0),
                'end_date' => Carbon::now()->addDays(1)->setTime(20, 0),
                'expected_end_date' => Carbon::now()->addDays(1)->setTime(20, 0),
                'notes' => 'Urgent meeting with port management. VIP transport required. Executive vehicle required, senior driver.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => null,
                'driver_id' => null,
            ],
            [
                'purpose' => 'Training workshop - Kisumu Regional Office',
                'status' => 'planning',
                'priority' => 'normal',
                'start_date' => Carbon::now()->addDays(5)->setTime(7, 0),
                'end_date' => Carbon::now()->addDays(7)->setTime(18, 0),
                'expected_end_date' => Carbon::now()->addDays(7)->setTime(18, 0),
                'notes' => '3-day capacity building workshop for regional staff. Reliable vehicle for long distance required.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => null,
                'driver_id' => null,
            ],
            [
                'purpose' => 'Equipment delivery - Eldoret Depot',
                'status' => 'requested',
                'priority' => 'normal',
                'start_date' => Carbon::now()->addDays(3)->setTime(9, 0),
                'end_date' => Carbon::now()->addDays(3)->setTime(16, 0),
                'expected_end_date' => Carbon::now()->addDays(3)->setTime(16, 0),
                'notes' => 'Delivery of office equipment and IT hardware. Truck or large van required for equipment.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => null,
                'driver_id' => null,
            ],
            [
                'purpose' => 'Medical emergency transport - Garissa Hospital',
                'status' => 'requested',
                'priority' => 'emergency',
                'start_date' => Carbon::now()->addHours(6),
                'end_date' => Carbon::now()->addDays(1)->setTime(12, 0),
                'expected_end_date' => Carbon::now()->addDays(1)->setTime(12, 0),
                'notes' => 'Emergency medical supplies delivery. Priority assignment. Reliable 4WD vehicle, experienced long-distance driver required.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => null,
                'driver_id' => null,
            ],

            // Currently Active Assignments with resources
            [
                'purpose' => 'Routine office duties - City Center',
                'status' => 'active',
                'priority' => 'low',
                'start_date' => Carbon::now()->subHours(2),
                'end_date' => Carbon::now()->addHours(6),
                'expected_end_date' => Carbon::now()->addHours(6),
                'notes' => 'Document delivery and meeting attendance. Fuel efficient vehicle.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => $vehicles->where('registration_number', 'KAA 201E')->first()?->id,
                'driver_id' => $drivers->where('name', 'Mary Wanjiku Ndung\'u')->first()?->id,
            ],
            [
                'purpose' => 'Field survey - Machakos County',
                'status' => 'active',
                'priority' => 'normal',
                'start_date' => Carbon::now()->subDays(1)->setTime(7, 0),
                'end_date' => Carbon::now()->addDays(1)->setTime(17, 0),
                'expected_end_date' => Carbon::now()->addDays(1)->setTime(17, 0),
                'notes' => 'Land survey for new irrigation project. Off-road capable vehicle required.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => $vehicles->where('registration_number', 'KBZ 101C')->first()?->id,
                'driver_id' => $drivers->where('name', 'David Mutua Musyoka')->first()?->id,
            ],

            // Completed Assignments
            [
                'purpose' => 'Board meeting - KICC',
                'status' => 'completed',
                'priority' => 'high',
                'start_date' => Carbon::now()->subDays(3)->setTime(8, 0),
                'end_date' => Carbon::now()->subDays(3)->setTime(17, 0),
                'expected_end_date' => Carbon::now()->subDays(3)->setTime(17, 0),
                'notes' => 'Annual board meeting attendance. Executive vehicle for senior management required.',
                'assigned_by' => $users->random()->id,
                'ended_by' => $users->random()->id,
                'vehicle_id' => $vehicles->where('registration_number', 'KCA 001A')->first()?->id,
                'driver_id' => $drivers->where('name', 'John Mwangi Kamau')->first()?->id,
                'end_notes' => 'Trip completed successfully. No issues reported.',
                'initial_mileage' => 15000,
                'final_mileage' => 15045,
                'fuel_level_start' => 'Full',
                'fuel_level_end' => '3/4 Full',
            ],
            [
                'purpose' => 'Staff retreat - Naivasha',
                'status' => 'completed',
                'priority' => 'normal',
                'start_date' => Carbon::now()->subDays(7)->setTime(6, 0),
                'end_date' => Carbon::now()->subDays(5)->setTime(19, 0),
                'expected_end_date' => Carbon::now()->subDays(5)->setTime(19, 0),
                'notes' => '3-day management retreat. Comfortable vehicle for group transport required.',
                'assigned_by' => $users->random()->id,
                'ended_by' => $users->random()->id,
                'vehicle_id' => $vehicles->where('registration_number', 'KBX 301G')->first()?->id,
                'driver_id' => $drivers->where('name', 'Peter Kiprotich Cheruiyot')->first()?->id,
                'end_notes' => 'Successful retreat transport. Vehicle returned in good condition.',
                'initial_mileage' => 180000,
                'final_mileage' => 180280,
                'fuel_level_start' => 'Full',
                'fuel_level_end' => '1/2 Full',
            ],

            // High Priority Active Assignment
            [
                'purpose' => 'International conference - Arusha, Tanzania',
                'status' => 'planning',
                'priority' => 'high',
                'start_date' => Carbon::now()->addDays(10)->setTime(5, 0),
                'end_date' => Carbon::now()->addDays(14)->setTime(20, 0),
                'expected_end_date' => Carbon::now()->addDays(14)->setTime(20, 0),
                'notes' => '5-day international conference. Requires border crossing permits. International travel documents, experienced cross-border driver required.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => null,
                'driver_id' => null,
            ],

            // Cancelled Assignment
            [
                'purpose' => 'Site visit - Turkana County',
                'status' => 'cancelled',
                'priority' => 'normal',
                'start_date' => Carbon::now()->addDays(1)->setTime(6, 0),
                'end_date' => Carbon::now()->addDays(3)->setTime(18, 0),
                'expected_end_date' => Carbon::now()->addDays(3)->setTime(18, 0),
                'notes' => 'Site inspection cancelled due to security concerns. Long-range vehicle, security clearance required.',
                'assigned_by' => $users->random()->id,
                'ended_by' => $users->random()->id,
                'vehicle_id' => null,
                'driver_id' => null,
                'end_reason' => 'Security concerns in the region',
                'end_notes' => 'Assignment cancelled by security department recommendation.',
            ],

            // More active assignments for testing
            [
                'purpose' => 'Budget review meeting - Treasury',
                'status' => 'requested',
                'priority' => 'high',
                'start_date' => Carbon::now()->addDays(6)->setTime(9, 0),
                'end_date' => Carbon::now()->addDays(6)->setTime(15, 0),
                'expected_end_date' => Carbon::now()->addDays(6)->setTime(15, 0),
                'notes' => 'Quarterly budget review with Treasury officials. Executive transport required.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => null,
                'driver_id' => null,
            ],
            [
                'purpose' => 'Community outreach - Kajiado',
                'status' => 'planning',
                'priority' => 'normal',
                'start_date' => Carbon::now()->addDays(8)->setTime(7, 0),
                'end_date' => Carbon::now()->addDays(9)->setTime(18, 0),
                'expected_end_date' => Carbon::now()->addDays(9)->setTime(18, 0),
                'notes' => 'Community engagement program. 4WD vehicle recommended for rural access.',
                'assigned_by' => $users->random()->id,
                'vehicle_id' => null,
                'driver_id' => null,
            ],
        ];

        foreach ($assignments as $assignmentData) {
            Assignment::create($assignmentData);
        }

        $this->command->info('Created ' . count($assignments) . ' assignments with various statuses');
    }
}