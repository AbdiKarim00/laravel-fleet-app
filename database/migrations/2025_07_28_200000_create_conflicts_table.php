<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conflicts', function (Blueprint $table) {
            $table->id();
            $table->enum('conflict_type', [
                'time_overlap', 
                'resource_double_booking', 
                'driver_qualification', 
                'vehicle_maintenance', 
                'pool_capacity',
                'driver_availability',
                'location_conflict',
                'priority_conflict'
            ]);
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('status', ['detected', 'acknowledged', 'resolving', 'resolved', 'ignored'])->default('detected');
            
            // Primary entities involved in conflict
            $table->uuid('primary_request_id');
            $table->uuid('secondary_request_id')->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained();
            $table->foreignId('driver_id')->nullable()->constrained();
            $table->foreignId('pool_id')->nullable()->constrained();
            
            // Conflict details
            $table->string('title');
            $table->text('description');
            $table->json('conflict_data'); // Detailed conflict information
            $table->json('affected_entities'); // All entities affected by this conflict
            
            // Resolution tracking
            $table->enum('resolution_method', [
                'manual', 
                'automatic', 
                'escalated', 
                'cancelled'
            ])->nullable();
            $table->text('resolution_notes')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->timestamp('detected_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            
            // Prevention data
            $table->boolean('was_preventable')->default(true);
            $table->json('prevention_suggestions')->nullable();
            
            $table->timestamps();

            $table->foreign('primary_request_id')->references('id')->on('requests')->onDelete('cascade');
            $table->foreign('secondary_request_id')->references('id')->on('requests')->onDelete('cascade');
            
            $table->index(['conflict_type', 'status']);
            $table->index(['severity', 'status']);
            $table->index(['detected_at', 'status']);
            $table->index(['vehicle_id', 'status']);
            $table->index(['driver_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conflicts');
    }
};