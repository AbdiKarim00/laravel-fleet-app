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
        Schema::create('vehicle_booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->foreignId('pool_id')->nullable()->constrained()->onDelete('set null');
            $table->date('date');
            $table->datetime('start_time');
            $table->datetime('end_time');
            $table->enum('slot_type', ['available', 'blocked', 'maintenance', 'reserved', 'emergency'])->default('available');
            $table->enum('status', ['active', 'inactive', 'cancelled'])->default('active');
            $table->integer('capacity')->default(1);
            $table->integer('available_capacity');
            $table->boolean('is_recurring')->default(false);
            $table->json('recurring_pattern')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('parent_slot_id')->nullable()->constrained('vehicle_booking_slots')->onDelete('cascade');
            $table->timestamps();

            // Indexes
            $table->index(['vehicle_id', 'date']);
            $table->index(['pool_id', 'date']);
            $table->index(['date', 'start_time', 'end_time']);
            $table->index(['slot_type', 'status']);
            $table->index(['status', 'date']);
            $table->index('created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_booking_slots');
    }
};
