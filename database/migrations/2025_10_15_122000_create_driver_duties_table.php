<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_duties', function (Blueprint $table) {
            $table->id();
            
            // Core Duty Information
            $table->foreignId('driver_id')->constrained()->onDelete('cascade');
            $table->foreignId('vehicle_assignment_id')->nullable()->constrained()->onDelete('set null');
            
            // Duty Classification
            $table->enum('duty_type', [
                'field_duty', 'office_duty', 'transport_duty', 
                'special_duty', 'emergency_duty'
            ])->default('field_duty');
            
            $table->enum('status', [
                'scheduled', 'active', 'completed', 'overdue', 'cancelled'
            ])->default('scheduled');
            
            // Scheduling
            $table->timestamp('scheduled_start_time');
            $table->timestamp('scheduled_end_time')->nullable();
            $table->timestamp('expected_return_time')->nullable();
            
            // Actual Times
            $table->timestamp('actual_start_time')->nullable();
            $table->timestamp('actual_end_time')->nullable();
            
            // Location & Purpose
            $table->string('location')->nullable();
            $table->string('destination')->nullable();
            $table->text('purpose')->nullable();
            $table->text('instructions')->nullable();
            
            // Personnel Tracking
            $table->foreignId('assigned_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->onDelete('set null');
            
            // Overdue Management
            $table->timestamp('overdue_flagged_at')->nullable();
            $table->text('overdue_reason')->nullable();
            
            // Notes
            $table->text('notes')->nullable();
            $table->text('completion_notes')->nullable();
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['driver_id', 'status']);
            $table->index(['status', 'scheduled_start_time']);
            $table->index(['duty_type', 'status']);
            $table->index('expected_return_time');
            $table->index(['status', 'expected_return_time']); // For overdue queries
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_duties');
    }
};