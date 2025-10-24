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
        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('assigned_mechanic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('maintenance_type'); // Scheduled, Unscheduled, Emergency, Recall
            $table->string('title');
            $table->text('description')->nullable();
            
            // Scheduling
            $table->dateTime('scheduled_date');
            
            // Actual execution
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            
            // Status tracking
            $table->enum('status', [
                'PENDING', 
                'IN_PROGRESS', 
                'COMPLETED', 
                'CANCELLED', 
                'OVERDUE'
            ])->default('PENDING');
            
            // Priority
            $table->enum('priority', ['LOW', 'MEDIUM', 'HIGH'])->default('MEDIUM');
            
            // Cost tracking
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->decimal('actual_cost', 10, 2)->nullable();
            
            // Mileage tracking
            $table->integer('current_mileage')->nullable();
            
            // Parts and labor
            $table->text('parts_used')->nullable();
            $table->text('labor_details')->nullable();
            
            // Completion details
            $table->text('notes')->nullable();
            $table->text('completion_notes')->nullable();
            
            // Approval
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            
            // Recurring maintenance
            $table->boolean('is_recurring')->default(false);
            $table->string('recurrence_pattern')->nullable(); // e.g., '3 months', '5000 miles'
            $table->foreignId('parent_maintenance_id')->nullable()->constrained('maintenance_records')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenance_records');
    }
};
