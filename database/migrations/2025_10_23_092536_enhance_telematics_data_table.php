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
        Schema::table('telematics_data', function (Blueprint $table) {
            // Add new GPS and tracking fields
            $table->decimal('altitude', 8, 2)->nullable()->after('longitude');
            $table->decimal('heading', 5, 2)->nullable()->after('speed_kph');
            $table->decimal('battery_voltage', 4, 2)->nullable()->after('engine_temp_c');
            
            // Enhanced location data
            $table->string('address', 500)->nullable()->after('event_description');
            $table->decimal('location_accuracy', 5, 2)->nullable()->after('address');
            $table->integer('satellite_count')->nullable()->after('location_accuracy');
            $table->boolean('is_valid_gps')->default(true)->after('satellite_count');
            
            // Route and navigation data
            $table->decimal('distance_from_route', 8, 2)->nullable()->after('is_valid_gps');
            $table->timestamp('eta_to_destination')->nullable()->after('distance_from_route');
            
            // Vehicle performance metrics
            $table->decimal('fuel_consumption_rate', 6, 3)->nullable()->after('eta_to_destination');
            $table->decimal('engine_hours', 8, 2)->nullable()->after('fuel_consumption_rate');
            $table->integer('idle_time_minutes')->nullable()->after('engine_hours');
            
            // Driver behavior tracking
            $table->integer('harsh_acceleration_count')->default(0)->after('idle_time_minutes');
            $table->integer('harsh_braking_count')->default(0)->after('harsh_acceleration_count');
            $table->integer('harsh_cornering_count')->default(0)->after('harsh_braking_count');
            $table->decimal('driver_behavior_score', 5, 2)->nullable()->after('harsh_cornering_count');
            
            // Geofencing and checkpoints
            $table->unsignedBigInteger('geofence_id')->nullable()->after('driver_behavior_score');
            $table->unsignedBigInteger('checkpoint_id')->nullable()->after('geofence_id');
            
            // Trip and assignment relationships
            $table->unsignedBigInteger('trip_id')->nullable()->after('driver_id');
            $table->unsignedBigInteger('assignment_id')->nullable()->after('trip_id');
            
            // Alert severity and dispatcher workflow
            $table->enum('severity', ['info', 'warning', 'critical', 'emergency'])->default('info')->after('event_description');
            $table->timestamp('processed_at')->nullable()->after('raw_data');
            $table->boolean('dispatcher_notified')->default(false)->after('processed_at');
            $table->boolean('requires_action')->default(false)->after('dispatcher_notified');
            $table->boolean('action_taken')->default(false)->after('requires_action');
            $table->text('notes')->nullable()->after('action_taken');
            
            // Add foreign key constraints
            $table->foreign('trip_id')->references('id')->on('trips')->onDelete('set null');
            $table->foreign('assignment_id')->references('id')->on('assignments')->onDelete('set null');
            
            // Add indexes for performance (check if they don't exist)
            if (!Schema::hasIndex('telematics_data', 'telematics_data_vehicle_id_timestamp_index')) {
                $table->index(['vehicle_id', 'timestamp']);
            }
            $table->index(['trip_id', 'timestamp'], 'telematics_data_trip_id_timestamp_index');
            $table->index(['event_type', 'timestamp'], 'telematics_data_event_type_timestamp_index');
            $table->index(['severity', 'requires_action'], 'telematics_data_severity_requires_action_index');
            $table->index(['is_valid_gps', 'timestamp'], 'telematics_data_is_valid_gps_timestamp_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telematics_data', function (Blueprint $table) {
            // Drop foreign keys first
            $table->dropForeign(['trip_id']);
            $table->dropForeign(['assignment_id']);
            
            // Drop indexes
            $table->dropIndex('telematics_data_trip_id_timestamp_index');
            $table->dropIndex('telematics_data_event_type_timestamp_index');
            $table->dropIndex('telematics_data_severity_requires_action_index');
            $table->dropIndex('telematics_data_is_valid_gps_timestamp_index');
            
            // Drop columns
            $table->dropColumn([
                'altitude',
                'heading',
                'battery_voltage',
                'address',
                'location_accuracy',
                'satellite_count',
                'is_valid_gps',
                'distance_from_route',
                'eta_to_destination',
                'fuel_consumption_rate',
                'engine_hours',
                'idle_time_minutes',
                'harsh_acceleration_count',
                'harsh_braking_count',
                'harsh_cornering_count',
                'driver_behavior_score',
                'geofence_id',
                'checkpoint_id',
                'trip_id',
                'assignment_id',
                'severity',
                'processed_at',
                'dispatcher_notified',
                'requires_action',
                'action_taken',
                'notes',
            ]);
        });
    }
};