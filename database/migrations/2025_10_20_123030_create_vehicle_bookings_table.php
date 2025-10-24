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
        Schema::create('vehicle_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->foreignId('pool_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('driver_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('set null');
            $table->datetime('start_datetime');
            $table->datetime('end_datetime');
            $table->enum('purpose', ['official', 'transport', 'delivery', 'maintenance', 'emergency', 'training'])->default('official');
            $table->text('destination')->nullable();
            $table->integer('passenger_count')->default(1);
            $table->json('special_requirements')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('dropoff_location')->nullable();
            $table->decimal('estimated_mileage', 8, 2)->nullable();
            $table->boolean('fuel_card_required')->default(false);
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled', 'dispatched', 'in_progress', 'completed', 'overdue'])->default('pending');
            $table->enum('priority_level', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('booking_type', ['single', 'recurring', 'emergency', 'maintenance'])->default('single');
            $table->json('recurring_pattern')->nullable();
            $table->foreignId('parent_booking_id')->nullable()->constrained('vehicle_bookings')->onDelete('cascade');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->datetime('dispatched_at')->nullable();
            $table->datetime('returned_at')->nullable();
            $table->decimal('actual_mileage', 8, 2)->nullable();
            $table->decimal('fuel_consumed', 8, 2)->nullable();
            $table->text('trip_notes')->nullable();
            $table->enum('inspection_status', ['pending', 'passed', 'failed', 'not_required'])->default('pending');
            $table->boolean('damage_reported')->default(false);
            $table->text('incident_report')->nullable();
            $table->json('metadata')->nullable();
            $table->softDeletes();
            $table->timestamps();

            // Indexes
            $table->index(['user_id', 'status']);
            $table->index(['vehicle_id', 'status']);
            $table->index(['pool_id', 'status']);
            $table->index(['start_datetime', 'end_datetime']);
            $table->index(['status', 'start_datetime']);
            $table->index('booking_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_bookings');
    }
};
