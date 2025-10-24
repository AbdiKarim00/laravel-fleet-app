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
        Schema::create('assignment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requested_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('driver_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('cascade');
            $table->datetime('requested_start_date');
            $table->datetime('requested_end_date')->nullable();
            $table->time('requested_end_time')->nullable();
            $table->string('purpose');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('request_type', ['business', 'personal', 'emergency', 'maintenance'])->default('business');
            $table->enum('urgency_level', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->integer('passenger_count')->default(1);
            $table->boolean('luggage_required')->default(false);
            $table->string('pickup_address');
            $table->string('destination_address');
            $table->json('route_stops')->nullable();
            $table->text('special_instructions')->nullable();
            $table->text('business_justification')->nullable();
            $table->string('cost_center')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->foreignId('assignment_id')->nullable()->constrained()->onDelete('set null');
            $table->text('notes')->nullable();
            $table->enum('approval_status', ['pending', 'approved', 'rejected', 'needs_review'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('auto_create_assignment')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'priority']);
            $table->index(['requested_by', 'status']);
            $table->index(['driver_id', 'status']);
            $table->index(['vehicle_id', 'status']);
            $table->index(['department_id', 'status']);
            $table->index('requested_start_date');
            $table->index('approval_status');
            $table->index('request_type');
            $table->index('urgency_level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignment_requests');
    }
};
