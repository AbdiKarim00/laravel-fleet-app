<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\AssignmentRequest;
use App\Models\User;
use App\Models\Department;
use App\Models\Driver;
use App\Models\Vehicle;
use Carbon\Carbon;

class RequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get some users, departments, drivers, and vehicles for relationships
        $users = User::limit(10)->get();
        $departments = Department::limit(5)->get();
        $drivers = Driver::limit(5)->get();
        $vehicles = Vehicle::limit(5)->get();

        if ($users->isEmpty()) {
            $this->command->warn('No users found. Please run UserSeeder first.');
            return;
        }

        // Create diverse assignment requests for testing
        $requests = [
            [
                'requested_by' => $users->random()->id,
                'department_id' => $departments->isNotEmpty() ? $departments->random()->id : null,
                'driver_id' => null, // No specific driver requested
                'vehicle_id' => null, // No specific vehicle requested
                'requested_start_date' => Carbon::now()->addDays(2)->setHour(9)->setMinute(0),
                'requested_end_date' => Carbon::now()->addDays(2)->setHour(17)->setMinute(0),
                'requested_end_time' => null,
                'purpose' => 'Client meeting at downtown office',
                'priority' => AssignmentRequest::PRIORITY_MEDIUM,
                'request_type' => AssignmentRequest::TYPE_BUSINESS,
                'urgency_level' => AssignmentRequest::URGENCY_LOW,
                'passenger_count' => 3,
                'luggage_required' => false,
                'pickup_address' => 'Main Office, 123 Business District, Nairobi',
                'destination_address' => 'Client Office, 456 CBD Plaza, Nairobi',
                'route_stops' => ['Westlands Shopping Mall', 'KICC'],
                'special_instructions' => 'Please ensure vehicle is clean and professional looking',
                'business_justification' => 'Important client presentation - This meeting is crucial for securing the Q1 contract worth KES 2.5M',
                'cost_center' => 'SALES-001',
                'status' => AssignmentRequest::STATUS_PENDING,
                'approval_status' => AssignmentRequest::APPROVAL_PENDING,
                'approved_by' => null,
                'approved_at' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejected_reason' => null,
                'assignment_id' => null,
                'notes' => null,
            ],
            [
                'requested_by' => $users->random()->id,
                'department_id' => $departments->isNotEmpty() ? $departments->random()->id : null,
                'driver_id' => $drivers->isNotEmpty() ? $drivers->random()->id : null, // Specific driver requested
                'vehicle_id' => $vehicles->isNotEmpty() ? $vehicles->random()->id : null, // Specific vehicle requested
                'requested_start_date' => Carbon::now()->addHours(4),
                'requested_end_date' => Carbon::now()->addHours(8),
                'requested_end_time' => null,
                'purpose' => 'Emergency hospital visit',
                'priority' => AssignmentRequest::PRIORITY_URGENT,
                'request_type' => AssignmentRequest::TYPE_EMERGENCY,
                'urgency_level' => AssignmentRequest::URGENCY_CRITICAL,
                'passenger_count' => 1,
                'luggage_required' => false,
                'pickup_address' => 'Office Building A, Industrial Area',
                'destination_address' => 'Nairobi Hospital, Upper Hill',
                'route_stops' => null,
                'special_instructions' => 'URGENT: Medical emergency - need immediate transport',
                'business_justification' => 'Employee medical emergency - Employee safety and welfare - immediate medical attention required',
                'cost_center' => 'HR-EMERGENCY',
                'status' => AssignmentRequest::STATUS_PENDING,
                'approval_status' => AssignmentRequest::APPROVAL_PENDING,
                'approved_by' => null,
                'approved_at' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejected_reason' => null,
                'assignment_id' => null,
                'notes' => 'Called ahead to hospital - patient expected',
            ],
            [
                'requested_by' => $users->random()->id,
                'department_id' => $departments->isNotEmpty() ? $departments->random()->id : null,
                'driver_id' => null,
                'vehicle_id' => null,
                'requested_start_date' => Carbon::now()->addDays(7)->setHour(8)->setMinute(0),
                'requested_end_date' => Carbon::now()->addDays(7)->setHour(18)->setMinute(0),
                'requested_end_time' => null,
                'purpose' => 'Airport pickup for visiting executives',
                'priority' => AssignmentRequest::PRIORITY_HIGH,
                'request_type' => AssignmentRequest::TYPE_BUSINESS,
                'urgency_level' => AssignmentRequest::URGENCY_HIGH,
                'passenger_count' => 4,
                'luggage_required' => true,
                'pickup_address' => 'Jomo Kenyatta International Airport, Terminal 1A',
                'destination_address' => 'Serena Hotel, Nairobi',
                'route_stops' => ['City Center for brief office visit'],
                'special_instructions' => 'VIP service required - executives from head office. Vehicle must be luxury class.',
                'business_justification' => 'Board of directors visit - Annual board meeting and strategic planning session - critical for company direction',
                'cost_center' => 'EXEC-001',
                'status' => AssignmentRequest::STATUS_APPROVED,
                'approval_status' => AssignmentRequest::APPROVAL_APPROVED,
                'approved_by' => $users->random()->id,
                'approved_at' => Carbon::now()->subHours(2),
                'reviewed_by' => $users->random()->id,
                'reviewed_at' => Carbon::now()->subHours(3),
                'rejected_reason' => null,
                'assignment_id' => null,
                'notes' => 'Approved by CEO - high priority executive transport',
            ],
            [
                'requested_by' => $users->random()->id,
                'department_id' => $departments->isNotEmpty() ? $departments->random()->id : null,
                'driver_id' => null,
                'vehicle_id' => null,
                'requested_start_date' => Carbon::now()->addDays(1)->setHour(14)->setMinute(0),
                'requested_end_date' => Carbon::now()->addDays(1)->setHour(16)->setMinute(0),
                'requested_end_time' => null,
                'purpose' => 'Team building event transport',
                'priority' => AssignmentRequest::PRIORITY_LOW,
                'request_type' => AssignmentRequest::TYPE_BUSINESS,
                'urgency_level' => AssignmentRequest::URGENCY_LOW,
                'passenger_count' => 8,
                'luggage_required' => false,
                'pickup_address' => 'Main Office Parking',
                'destination_address' => 'Karura Forest Recreation Center',
                'route_stops' => null,
                'special_instructions' => 'Need vehicle that can accommodate 8 people comfortably',
                'business_justification' => 'Quarterly team building activity - Employee engagement and team cohesion improvement initiative',
                'cost_center' => 'HR-EVENTS',
                'status' => AssignmentRequest::STATUS_REJECTED,
                'approval_status' => AssignmentRequest::APPROVAL_REJECTED,
                'approved_by' => null,
                'approved_at' => null,
                'reviewed_by' => $users->random()->id,
                'reviewed_at' => Carbon::now()->subHours(1),
                'rejected_reason' => 'Budget constraints - please use public transport or personal vehicles for team building events',
                'assignment_id' => null,
                'notes' => 'Alternative: Reimburse taxi fares up to KES 5,000 total',
            ],
            [
                'requested_by' => $users->random()->id,
                'department_id' => $departments->isNotEmpty() ? $departments->random()->id : null,
                'driver_id' => null,
                'vehicle_id' => null,
                'requested_start_date' => Carbon::now()->addDays(14)->setHour(6)->setMinute(0),
                'requested_end_date' => Carbon::now()->addDays(16)->setHour(20)->setMinute(0),
                'requested_end_time' => null,
                'purpose' => 'Multi-day field research project',
                'priority' => AssignmentRequest::PRIORITY_MEDIUM,
                'request_type' => AssignmentRequest::TYPE_BUSINESS,
                'urgency_level' => AssignmentRequest::URGENCY_LOW,
                'passenger_count' => 2,
                'luggage_required' => true,
                'pickup_address' => 'Research Department, University of Nairobi',
                'destination_address' => 'Maasai Mara Research Station',
                'route_stops' => ['Narok Town for supplies', 'Local community center'],
                'special_instructions' => 'Need 4WD vehicle suitable for rough terrain. Driver must be experienced with rural roads.',
                'business_justification' => 'Wildlife conservation research project - Government-funded research project with strict deadlines - failure to complete affects future funding',
                'cost_center' => 'RESEARCH-WILDLIFE',
                'status' => AssignmentRequest::STATUS_PENDING,
                'approval_status' => AssignmentRequest::APPROVAL_NEEDS_REVIEW,
                'approved_by' => null,
                'approved_at' => null,
                'reviewed_by' => $users->random()->id,
                'reviewed_at' => Carbon::now()->subMinutes(30),
                'rejected_reason' => null,
                'assignment_id' => null,
                'notes' => 'Under review - checking vehicle availability and driver qualifications',
            ],
            [
                'requested_by' => $users->random()->id,
                'department_id' => $departments->isNotEmpty() ? $departments->random()->id : null,
                'driver_id' => null,
                'vehicle_id' => null,
                'requested_start_date' => Carbon::now()->addDays(30)->setHour(9)->setMinute(0),
                'requested_end_date' => null, // Recurring request
                'requested_end_time' => Carbon::now()->addDays(30)->setHour(17)->setMinute(0),
                'purpose' => 'Weekly client visits - Recurring',
                'priority' => AssignmentRequest::PRIORITY_MEDIUM,
                'request_type' => AssignmentRequest::TYPE_BUSINESS,
                'urgency_level' => AssignmentRequest::URGENCY_LOW,
                'passenger_count' => 2,
                'luggage_required' => false,
                'pickup_address' => 'Sales Office, Westlands',
                'destination_address' => 'Various client locations in Nairobi',
                'route_stops' => ['Client A - Industrial Area', 'Client B - Karen', 'Client C - Gigiri'],
                'special_instructions' => 'Every Friday for 3 months. Same route each week. Professional appearance required.',
                'business_justification' => 'Regular client relationship management - Maintaining key client relationships worth KES 10M annually in revenue',
                'cost_center' => 'SALES-RECURRING',
                'status' => AssignmentRequest::STATUS_PENDING,
                'approval_status' => AssignmentRequest::APPROVAL_PENDING,
                'approved_by' => null,
                'approved_at' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejected_reason' => null,
                'assignment_id' => null,
                'notes' => 'Recurring request - needs special approval for long-term assignment',
            ]
        ];

        foreach ($requests as $requestData) {
            AssignmentRequest::create($requestData);
        }

        $this->command->info('Created ' . count($requests) . ' assignment requests with realistic test data');
    }
}
