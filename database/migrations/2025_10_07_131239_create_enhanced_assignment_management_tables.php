<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Enhanced assignment tracking table for real-time monitoring
        Schema::create('assignment_tracking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->onDelete('cascade');
            $table->enum('status_type', [
                'departed', 'en_route', 'arrived_pickup', 'arrived_destination',
                'delayed', 'off_route', 'emergency_stop', 'completed'
            ]);
            $table->decimal('location_lat', 10, 7)->nullable();
            $table->decimal('location_lng', 10, 7)->nullable();
            $table->string('location_name')->nullable();
            $table->timestamp('status_timestamp');
            $table->integer('odometer_reading')->nullable();
            $table->decimal('fuel_level', 5, 2)->nullable();
            $table->text('driver_notes')->nullable();
            $table->text('supervisor_notes')->nullable();
            $table->json('metadata')->nullable(); // Additional tracking data
            $table->timestamps();

            // Indexes
            $table->index(['assignment_id', 'status_timestamp']);
            $table->index(['status_type', 'status_timestamp']);
            $table->index(['location_lat', 'location_lng']);
        });

        // Assignment allocations table for resource allocation tracking
        Schema::create('assignment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->onDelete('cascade');
            $table->enum('resource_type', ['vehicle', 'driver', 'both']);
            $table->foreignId('allocated_vehicle_id')->nullable()->constrained('vehicles')->onDelete('set null');
            $table->foreignId('allocated_driver_id')->nullable()->constrained('drivers')->onDelete('set null');
            $table->text('allocation_reason')->nullable();
            $table->enum('allocation_priority', ['automatic', 'manual', 'override', 'emergency']);
            $table->timestamp('allocated_at');
            $table->foreignId('allocated_by')->constrained('users')->onDelete('cascade');
            $table->timestamp('released_at')->nullable();
            $table->text('released_reason')->nullable();
            $table->decimal('utilization_score', 5, 2)->nullable(); // 0-100 efficiency rating
            $table->decimal('efficiency_rating', 5, 2)->nullable(); // Performance metric
            $table->timestamps();

            // Indexes
            $table->index(['assignment_id', 'resource_type']);
            $table->index(['allocated_vehicle_id', 'allocated_at']);
            $table->index(['allocated_driver_id', 'allocated_at']);
            $table->index(['allocation_priority', 'allocated_at']);
        });

        // Assignment workflow states table for comprehensive workflow tracking
        Schema::create('assignment_workflow_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->onDelete('cascade');
            $table->enum('workflow_stage', [
                'request_submitted', 'request_reviewed', 'planning_stage',
                'allocation_pending', 'allocation_complete', 'tracking_active',
                'completion_pending', 'verification_required', 'completed', 'cancelled'
            ]);
            $table->enum('stage_status', ['pending', 'in_progress', 'completed', 'skipped', 'failed']);
            $table->timestamp('stage_entered_at');
            $table->timestamp('stage_completed_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('stage_notes')->nullable();
            $table->json('stage_data')->nullable(); // Stage-specific data
            $table->timestamps();

            // Indexes
            $table->index(['assignment_id', 'workflow_stage']);
            $table->index(['stage_status', 'stage_entered_at']);
            $table->index(['processed_by', 'stage_entered_at']);
        });

        // Assignment conflicts table for conflict detection and resolution
        Schema::create('assignment_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->onDelete('cascade');
            $table->foreignId('conflicting_assignment_id')->nullable()->constrained('assignments')->onDelete('set null');
            $table->enum('conflict_type', [
                'resource_double_booking', 'schedule_overlap', 'driver_unavailable',
                'vehicle_maintenance', 'location_conflict', 'priority_conflict'
            ]);
            $table->enum('severity', ['low', 'medium', 'high', 'critical']);
            $table->text('conflict_description');
            $table->json('conflict_details')->nullable(); // Detailed conflict data
            $table->enum('status', ['detected', 'acknowledged', 'resolving', 'resolved', 'ignored']);
            $table->timestamp('detected_at');
            $table->foreignId('detected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['assignment_id', 'status']);
            $table->index(['conflict_type', 'severity']);
            $table->index(['status', 'detected_at']);
        });

        // Assignment analytics table for performance metrics
        Schema::create('assignment_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->onDelete('cascade');
            $table->date('analytics_date');
            $table->decimal('planned_duration_hours', 8, 2)->nullable();
            $table->decimal('actual_duration_hours', 8, 2)->nullable();
            $table->decimal('planned_distance_km', 8, 2)->nullable();
            $table->decimal('actual_distance_km', 8, 2)->nullable();
            $table->decimal('fuel_consumed_liters', 8, 2)->nullable();
            $table->decimal('fuel_efficiency_kmpl', 8, 2)->nullable();
            $table->integer('delay_minutes')->default(0);
            $table->decimal('completion_rate', 5, 2)->default(0); // 0-100%
            $table->decimal('efficiency_score', 5, 2)->default(0); // 0-100%
            $table->decimal('driver_performance_score', 5, 2)->nullable();
            $table->decimal('vehicle_utilization_score', 5, 2)->nullable();
            $table->integer('incident_count')->default(0);
            $table->decimal('cost_per_km', 8, 2)->nullable();
            $table->json('performance_metrics')->nullable(); // Additional metrics
            $table->timestamps();

            // Indexes
            $table->index(['assignment_id', 'analytics_date']);
            $table->index(['analytics_date', 'efficiency_score']);
            $table->index(['completion_rate', 'analytics_date']);
        });

        // Enhanced assignment requests table updates
        Schema::table('assignment_requests', function (Blueprint $table) {
            // Only add additional indexes since fields were already added in previous migration
            // Check if indexes exist before creating them
            $indexes = \Illuminate\Support\Facades\DB::select(
                "SELECT indexname FROM pg_indexes WHERE tablename = 'assignment_requests'"
            );
            $existingIndexes = array_map(function($index) {
                return $index->indexname;
            }, $indexes);

            if (!in_array('assignment_requests_department_id_status_index', $existingIndexes)) {
                $table->index(['department_id', 'status']);
            }
            if (!in_array('assignment_requests_request_type_urgency_level_index', $existingIndexes)) {
                $table->index(['request_type', 'urgency_level']);
            }
            if (!in_array('assignment_requests_approval_status_requested_start_date_index', $existingIndexes)) {
                $table->index(['approval_status', 'requested_start_date']);
            }
        });

        // Enhanced assignments table updates
        Schema::table('assignments', function (Blueprint $table) {
            // Add new workflow and tracking fields
            $table->foreignId('request_id')->nullable()->after('id')->constrained('assignment_requests')->onDelete('set null');
            $table->enum('assignment_type', ['regular', 'emergency', 'temporary', 'recurring', 'special'])->default('regular')->after('priority');
            $table->datetime('scheduled_start_time')->nullable()->after('start_date');
            $table->datetime('scheduled_end_time')->nullable()->after('end_date');
            $table->decimal('estimated_duration_hours', 8, 2)->nullable()->after('expected_end_date');
            $table->text('pickup_location')->nullable()->after('purpose');
            $table->text('destination')->nullable()->after('pickup_location');
            $table->json('route_details')->nullable()->after('destination'); // Detailed route info
            $table->text('special_requirements')->nullable()->after('route_details');
            $table->foreignId('requested_by')->nullable()->after('assigned_by')->constrained('users')->onDelete('set null');
            $table->foreignId('approved_by')->nullable()->after('requested_by')->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('allocation_notes')->nullable()->after('notes');
            $table->text('completion_notes')->nullable()->after('allocation_notes');
            $table->enum('closure_status', ['pending', 'completed', 'verified', 'disputed'])->nullable()->after('completion_notes');
            $table->timestamp('verified_at')->nullable()->after('closure_status');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->onDelete('set null');

            // Update status enum to include new workflow states
            $table->dropColumn('status'); // Remove old status
        });

        // Add new status column with enhanced enum values
        Schema::table('assignments', function (Blueprint $table) {
            $table->enum('status', [
                'requested', 'planning', 'allocated', 'scheduled', 'active',
                'in_progress', 'completed', 'verified', 'cancelled', 'disputed'
            ])->default('requested')->after('assignment_type');

            // Additional indexes for new fields
            $table->index(['request_id', 'status']);
            $table->index(['assignment_type', 'status']);
            $table->index(['scheduled_start_time', 'status']);
            $table->index(['closure_status', 'verified_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop enhanced assignment tables
        Schema::dropIfExists('assignment_analytics');
        Schema::dropIfExists('assignment_conflicts');
        Schema::dropIfExists('assignment_workflow_states');
        Schema::dropIfExists('assignment_allocations');
        Schema::dropIfExists('assignment_tracking');

        // Revert assignment_requests table changes
        Schema::table('assignment_requests', function (Blueprint $table) {
            // No need to drop columns since we didn't add them in this migration
            // Check if indexes exist before dropping them
            $indexes = \Illuminate\Support\Facades\DB::select(
                "SELECT indexname FROM pg_indexes WHERE tablename = 'assignment_requests'"
            );
            $existingIndexes = array_map(function($index) {
                return $index->indexname;
            }, $indexes);

            if (in_array('assignment_requests_department_id_status_index', $existingIndexes)) {
                $table->dropIndex('assignment_requests_department_id_status_index');
            }
            if (in_array('assignment_requests_request_type_urgency_level_index', $existingIndexes)) {
                $table->dropIndex('assignment_requests_request_type_urgency_level_index');
            }
            if (in_array('assignment_requests_approval_status_requested_start_date_index', $existingIndexes)) {
                $table->dropIndex('assignment_requests_approval_status_requested_start_date_index');
            }
        });

        // Revert assignments table changes
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn([
                'request_id', 'assignment_type', 'scheduled_start_time', 'scheduled_end_time',
                'estimated_duration_hours', 'pickup_location', 'destination', 'route_details',
                'special_requirements', 'requested_by', 'approved_by', 'approved_at',
                'allocation_notes', 'completion_notes', 'closure_status', 'verified_at', 'verified_by',
                'status'
            ]);

            // Restore original status column
            $table->enum('status', ['active', 'ended', 'cancelled'])->default('active');
        });
    }
};
