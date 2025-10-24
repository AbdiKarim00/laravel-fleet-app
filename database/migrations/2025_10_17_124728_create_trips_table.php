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
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('trip_number')->unique(); // TRIP-2025-000123
            $table->foreignId('assignment_id')->constrained('assignments')->onDelete('cascade');
            
            // Trip Details
            $table->string('departure_location');
            $table->json('destinations'); // Multiple stops support
            $table->datetime('scheduled_departure');
            $table->datetime('scheduled_return');
            $table->datetime('actual_departure')->nullable();
            $table->datetime('actual_return')->nullable();
            
            // Route Information
            $table->json('route_details')->nullable(); // Waypoints, distance, etc.
            $table->decimal('estimated_distance_km', 8, 2)->nullable();
            $table->decimal('actual_distance_km', 8, 2)->nullable();
            
            // Passengers
            $table->json('passenger_list')->nullable(); // Names, departments, contact info
            $table->integer('passenger_count')->default(0);
            
            // Trip Status
            $table->enum('status', [
                'scheduled',    // Trip created and scheduled
                'dispatched',   // Driver notified, ready to depart
                'in_transit',   // Trip in progress
                'completed',    // Trip finished successfully
                'cancelled',    // Trip cancelled
                'delayed',      // Trip delayed
                'incident'      // Trip had an incident
            ])->default('scheduled');
            
            // Documents & Authorization
            $table->string('dispatch_document_url')->nullable();
            $table->string('fuel_voucher_number')->nullable();
            $table->decimal('authorized_fuel_amount', 10, 2)->nullable();
            
            // Monitoring
            $table->json('checkpoints')->nullable(); // GPS checkpoints during trip
            $table->text('trip_notes')->nullable();
            $table->text('completion_notes')->nullable();
            $table->text('incident_notes')->nullable();
            
            // Audit Trail
            $table->foreignId('dispatched_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('completed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['assignment_id', 'status']);
            $table->index(['scheduled_departure', 'status']);
            $table->index(['dispatched_at', 'completed_at']);
            $table->index('trip_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};