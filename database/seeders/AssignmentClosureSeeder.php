<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class AssignmentClosureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Disable foreign key constraints temporarily
        Schema::disableForeignKeyConstraints();
        
        // Clear existing data
        DB::table('assignment_closures')->truncate();
        
        // Re-enable foreign key constraints
        Schema::enableForeignKeyConstraints();
        
        // Get some sample assignments that are completed but not yet closed
        $assignments = DB::table('assignments')
            ->where('status', 'pending_closure')
            ->limit(20)
            ->get();
        

        
        // Define possible closure statuses
        $closureStatuses = ['pending_verification', 'approved', 'rejected'];
        $completionStatuses = ['completed', 'partially_completed', 'delayed_completion'];
        $vehicleConditions = ['excellent', 'good', 'fair', 'poor'];
        
        // Create closure records for assignments - be deterministic for testing
        $index = 0;
        foreach ($assignments as $assignment) {
            // Always create a closure record for testing
            $closureStatus = $closureStatuses[$index % count($closureStatuses)];
            $completionStatus = $completionStatuses[array_rand($completionStatuses)];
            $vehicleCondition = $vehicleConditions[array_rand($vehicleConditions)];
            
            // For approved closures, set verified_at
            $verifiedAt = null;
            if ($closureStatus === 'approved') {
                $verifiedAt = Carbon::now()->subMinutes(rand(30, 1000));
            }
            
            // For pending_verification, we might want to simulate some that are older
            $closedAt = Carbon::now()->subMinutes(rand(10, 2000));
            
            $assignmentClosureStatus = $closureStatus === 'pending_verification' ? 'pending_verification' : ($closureStatus === 'approved' ? 'verified' : 'disputed');
            
            DB::table('assignment_closures')->insert([
                'assignment_id' => $assignment->id,
                'completion_status' => $completionStatus,
                'quality_rating' => rand(5, 10), // Ratings between 5-10
                'completion_notes' => $this->getRandomCompletionNote(),
                'issues_encountered' => null,
                'resolution_notes' => null,
                'fuel_level_end' => null,
                'mileage_end' => null,
                'vehicle_condition' => $vehicleCondition,
                'driver_feedback' => $this->getRandomDriverFeedback(),
                'requester_satisfaction' => null,
                'closure_status' => $assignmentClosureStatus,
                'closed_by' => null,
                'closed_at' => $closedAt,
                'verification_status' => $closureStatus === 'pending_verification' ? 'pending' : ($closureStatus === 'approved' ? 'approved' : 'rejected'),
                'verification_notes' => null,
                'quality_score_adjustment' => 0,
                'follow_up_required' => false,
                'follow_up_notes' => null,
                'final_quality_rating' => null,
                'verified_by' => null,
                'verified_at' => $verifiedAt,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
            
            // Update assignment status based on closure status
            // Use only valid status values according to the constraint
            $assignmentStatus = 'completed'; // Default to completed
            $assignmentClosureStatus = null; // Default to null
            if ($closureStatus === 'pending_verification') {
                $assignmentStatus = 'pending_closure'; // Use valid status
                $assignmentClosureStatus = 'pending'; // Set closure status
            } elseif ($closureStatus === 'rejected') {
                $assignmentStatus = 'requires_review'; // Use valid status instead of requires_review
                $assignmentClosureStatus = 'disputed'; // Set closure status
            } else {
                $assignmentClosureStatus = 'verified'; // For approved closures
            }
            
            DB::table('assignments')->where('id', $assignment->id)->update([
                'status' => $assignmentStatus,
                'closure_status' => $assignmentClosureStatus,
                'updated_at' => Carbon::now(),
            ]);
            
            $index++;
        }
        
        // Create some quality feedback records
        $closures = DB::table('assignment_closures')->get();
        
        foreach ($closures as $closure) {
            if (rand(0, 100) > 50) { // 50% chance to have feedback
                DB::table('assignment_quality_feedback')->insert([
                    'assignment_id' => $closure->assignment_id,
                    'service_rating' => rand(1, 5),
                    'driver_rating' => rand(1, 5),
                    'vehicle_rating' => rand(1, 5),
                    'overall_satisfaction' => rand(1, 5),
                    'feedback_comments' => $this->getRandomFeedbackText(),
                    'improvement_suggestions' => 'No specific suggestions',
                    'would_recommend' => rand(0, 1) ? true : false,
                    'submitted_by' => rand(1, 10), // Assuming we have users 1-10
                    'submitted_at' => Carbon::now()->subMinutes(rand(10, 1500)),
                    'created_at' => Carbon::now()->subMinutes(rand(10, 1500)),
                    'updated_at' => Carbon::now(),
                ]);
            }
        }
    }
    
    private function getRandomCompletionNote(): string
    {
        $notes = [
            'Assignment completed successfully with no issues.',
            'Minor delays encountered due to traffic but completed on time.',
            'Early completion due to efficient route planning.',
            'Completed with excellent fuel efficiency.',
            'Some unexpected road closures caused minor delays.',
            'Smooth completion with all delivery items accounted for.',
            'Weather conditions caused slight delay but mission accomplished.',
            'Equipment malfunction led to partial completion.',
            'Full completion with positive customer feedback.',
            'Completed ahead of schedule with excellent driver performance.'
        ];
        
        return $notes[array_rand($notes)];
    }
    
    private function getRandomDriverFeedback(): string
    {
        $feedbacks = [
            'Very smooth assignment, no issues encountered.',
            'Good experience overall, customer was satisfied.',
            'Had to deal with unexpected traffic but managed well.',
            'Excellent vehicle condition made the assignment easy.',
            'Customer was particularly pleased with punctuality.',
            'Some difficulties with parking but resolved quickly.',
            'Perfect weather conditions contributed to smooth completion.',
            'Had to make an unscheduled stop but still completed on time.',
            'Great communication with dispatch team throughout.',
            'Vehicle performed excellently throughout the assignment.'
        ];
        
        return $feedbacks[array_rand($feedbacks)];
    }
    
    private function getRandomFeedbackText(): string
    {
        $feedbacks = [
            'Outstanding service, exceeded expectations!',
            'Good service but could improve on punctuality.',
            'Satisfactory completion, met basic requirements.',
            'Excellent professionalism from the driver.',
            'Very pleased with the timely completion.',
            'Minor issues but overall acceptable performance.',
            'Could have been better organized.',
            'Exceptional attention to detail.',
            'Met all requirements adequately.',
            'Above average performance with good communication.'
        ];
        
        return $feedbacks[array_rand($feedbacks)];
    }
}