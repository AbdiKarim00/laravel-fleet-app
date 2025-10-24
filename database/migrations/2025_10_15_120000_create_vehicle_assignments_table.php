<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_assignments', function (Blueprint $table) {
            $table->id();
            
            // Core Assignment Data
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->foreignId('driver_id')->constrained()->onDelete('cascade');
            $table->foreignId('assigned_by')->constrained('users')->onDelete('restrict');
            
            // Assignment Details
            $table->enum('assignment_type', ['permanent', 'temporary', 'pool', 'official'])
                  ->default('permanent');
            $table->enum('status', ['pending', 'active', 'suspended', 'terminated', 'transferred'])
                  ->default('pending');
            
            // Timeline
            $table->date('start_date');
            $table->date('end_date')->nullable();
            
            // Assignment Terms
            $table->text('purpose')->nullable();
            $table->text('conditions')->nullable();
            $table->integer('mileage_limit_km')->nullable();
            $table->decimal('fuel_allocation_monthly', 10, 2)->nullable();
            $table->json('authorized_routes')->nullable();
            $table->json('restrictions')->nullable();
            
            // Termination Data
            $table->foreignId('terminated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->date('termination_date')->nullable();
            $table->enum('termination_reason', [
                'transfer', 'resignation', 'disciplinary', 
                'vehicle_maintenance', 'vehicle_disposal', 'policy_change'
            ])->nullable();
            $table->text('termination_notes')->nullable();
            
            // Handover Process
            $table->json('handover_checklist')->nullable();
            $table->json('vehicle_condition_start')->nullable();
            $table->json('vehicle_condition_end')->nullable();
            
            // Approval Workflow
            $table->boolean('approval_required')->default(true);
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            
            // Additional Notes
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['vehicle_id', 'status']);
            $table->index(['driver_id', 'status']);
            $table->index(['status', 'start_date']);
            $table->index(['assignment_type', 'status']);
            
            // Unique constraint to prevent multiple active assignments for same vehicle
            $table->unique(['vehicle_id', 'status'], 'unique_active_vehicle_assignment')
                  ->where('status', 'active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_assignments');
    }
};