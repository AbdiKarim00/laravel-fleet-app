<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\VehicleAssignment;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use Carbon\Carbon;

class VehicleAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        // Get available vehicles and drivers
        $vehicles = Vehicle::where('status', 'available')->limit(10)->get();
        $drivers = Driver::where('status', 'available')->limit(10)->get();
        $users = User::limit(3)->get();

        if ($vehicles->isEmpty() || $drivers->isEmpty() || $users->isEmpty()) {
            $this->command->warn('Insufficient vehicles, drivers, or users for seeding assignments');
            return;
        }

        $assignments = [
            [
                'vehicle_id' => $vehicles->get(0)->id,
                'driver_id' => $drivers->get(0)->id,
                'assigned_by' => $users->random()->id,
                'assignment_type' => VehicleAssignment::TYPE_PERMANENT,
                'status' => VehicleAssignment::STATUS_ACTIVE,
                'start_date' => Carbon::now()->subDays(30),
                'end_date' => null,
                'purpose' => 'Official transport for department head',
                'conditions' => 'Vehicle to be used for official duties only. No personal use allowed.',
                'mileage_limit_km' => 2000,
                'fuel_allocation_monthly' => 15000.00,
                'authorized_routes' => ['Nairobi CBD', 'Westlands', 'Karen', 'Gigiri'],
                'restrictions' => ['No weekend use without authorization', 'Must return to office daily'],
                'approval_required' => false,
                'approved_by' => $users->random()->id,
                'approved_at' => Carbon::now()->subDays(29),
                'notes' => 'High priority assignment for senior management',
                'vehicle_condition_start' => [
                    'mileage' => 45000,
                    'fuel_level' => 'Full',
                    'exterior_condition' => 'Good',
                    'interior_condition' => 'Excellent',
                    'documents_present' => true,
                    'spare_tire' => true,
                    'tools_present' => true,
                ],
            ],
            [
                'vehicle_id' => $vehicles->get(1)->id,
                'driver_id' => $drivers->get(1)->id,
                'assigned_by' => $users->random()->id,
                'assignment_type' => VehicleAssignment::TYPE_TEMPORARY,
                'status' => VehicleAssignment::STATUS_ACTIVE,
                'start_date' => Carbon::now()->subDays(7),
                'end_date' => Carbon::now()->addDays(23),
                'purpose' => 'Project fieldwork - Rural connectivity survey',
                'conditions' => 'Vehicle assigned for 30-day field survey project',
                'mileage_limit_km' => 5000,
                'fuel_allocation_monthly' => 25000.00,
                'authorized_routes' => ['Nairobi', 'Machakos', 'Kitui', 'Makueni'],
                'restrictions' => ['Must report location daily', 'No unauthorized passengers'],
                'approval_required' => false,
                'approved_by' => $users->random()->id,
                'approved_at' => Carbon::now()->subDays(8),
                'notes' => 'Temporary assignment for special project',
                'vehicle_condition_start' => [
                    'mileage' => 32000,
                    'fuel_level' => 'Full',
                    'exterior_condition' => 'Good',
                    'interior_condition' => 'Good',
                    'documents_present' => true,
                    'spare_tire' => true,
                    'tools_present' => true,
                ],
            ],
            [
                'vehicle_id' => $vehicles->get(2)->id,
                'driver_id' => $drivers->get(2)->id,
                'assigned_by' => $users->random()->id,
                'assignment_type' => VehicleAssignment::TYPE_POOL,
                'status' => VehicleAssignment::STATUS_ACTIVE,
                'start_date' => Carbon::now()->subDays(14),
                'end_date' => Carbon::now()->addDays(16),
                'purpose' => 'Pool vehicle for general office use',
                'conditions' => 'Shared vehicle for multiple departments',
                'mileage_limit_km' => 1500,
                'fuel_allocation_monthly' => 12000.00,
                'authorized_routes' => ['Within Nairobi County'],
                'restrictions' => ['Booking required through transport office', 'Return by 5 PM daily'],
                'approval_required' => false,
                'approved_by' => $users->random()->id,
                'approved_at' => Carbon::now()->subDays(15),
                'notes' => 'Pool vehicle assignment',
                'vehicle_condition_start' => [
                    'mileage' => 28000,
                    'fuel_level' => 'Full',
                    'exterior_condition' => 'Fair',
                    'interior_condition' => 'Good',
                    'documents_present' => true,
                    'spare_tire' => true,
                    'tools_present' => true,
                ],
            ],
            [
                'vehicle_id' => $vehicles->get(3)->id,
                'driver_id' => $drivers->get(3)->id,
                'assigned_by' => $users->random()->id,
                'assignment_type' => VehicleAssignment::TYPE_PERMANENT,
                'status' => VehicleAssignment::STATUS_PENDING,
                'start_date' => Carbon::now()->addDays(3),
                'end_date' => null,
                'purpose' => 'New driver assignment - pending approval',
                'conditions' => 'Probationary period assignment',
                'mileage_limit_km' => 1000,
                'fuel_allocation_monthly' => 10000.00,
                'authorized_routes' => ['Nairobi CBD', 'Industrial Area'],
                'restrictions' => ['Supervisor approval required for long trips'],
                'approval_required' => true,
                'notes' => 'New driver - requires approval from transport manager',
                'vehicle_condition_start' => [
                    'mileage' => 15000,
                    'fuel_level' => 'Full',
                    'exterior_condition' => 'Excellent',
                    'interior_condition' => 'Excellent',
                    'documents_present' => true,
                    'spare_tire' => true,
                    'tools_present' => true,
                ],
            ],
            [
                'vehicle_id' => $vehicles->get(4)->id,
                'driver_id' => $drivers->get(4)->id,
                'assigned_by' => $users->random()->id,
                'assignment_type' => VehicleAssignment::TYPE_PERMANENT,
                'status' => VehicleAssignment::STATUS_TERMINATED,
                'start_date' => Carbon::now()->subDays(90),
                'end_date' => Carbon::now()->subDays(60),
                'purpose' => 'Former assignment - driver transferred',
                'conditions' => 'Standard permanent assignment',
                'mileage_limit_km' => 2000,
                'fuel_allocation_monthly' => 15000.00,
                'authorized_routes' => ['Nairobi', 'Kiambu'],
                'restrictions' => ['Standard restrictions'],
                'approval_required' => false,
                'approved_by' => $users->random()->id,
                'approved_at' => Carbon::now()->subDays(91),
                'terminated_by' => $users->random()->id,
                'termination_date' => Carbon::now()->subDays(60),
                'termination_reason' => VehicleAssignment::TERMINATION_TRANSFER,
                'termination_notes' => 'Driver transferred to different department',
                'notes' => 'Completed assignment',
                'vehicle_condition_start' => [
                    'mileage' => 40000,
                    'fuel_level' => 'Full',
                    'exterior_condition' => 'Good',
                    'interior_condition' => 'Good',
                    'documents_present' => true,
                    'spare_tire' => true,
                    'tools_present' => true,
                ],
                'vehicle_condition_end' => [
                    'mileage' => 46000,
                    'fuel_level' => 'Half',
                    'exterior_condition' => 'Good',
                    'interior_condition' => 'Fair',
                    'documents_present' => true,
                    'spare_tire' => true,
                    'tools_present' => true,
                    'damages' => 'Minor scratch on rear bumper',
                ],
            ],
        ];

        foreach ($assignments as $assignmentData) {
            $assignment = VehicleAssignment::create($assignmentData);
            
            // Update vehicle and driver status for active assignments
            if ($assignment->status === VehicleAssignment::STATUS_ACTIVE) {
                $assignment->vehicle->update([
                    'status' => 'assigned',
                    'current_driver_id' => $assignment->driver_id,
                ]);
                
                $assignment->driver->update([
                    'status' => 'assigned',
                    'current_vehicle_id' => $assignment->vehicle_id,
                ]);
            }
        }

        $this->command->info('Created ' . count($assignments) . ' vehicle assignments with realistic data');
    }
}