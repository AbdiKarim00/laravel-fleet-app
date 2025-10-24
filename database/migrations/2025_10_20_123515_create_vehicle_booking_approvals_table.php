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
        Schema::create('vehicle_booking_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_booking_id')->constrained()->onDelete('cascade');
            $table->foreignId('approver_id')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['pending', 'approved', 'rejected', 'escalated'])->default('pending');
            $table->text('comments')->nullable();
            $table->datetime('approved_at')->nullable();
            $table->datetime('rejected_at')->nullable();
            $table->integer('approval_level')->default(1);
            $table->integer('required_level')->default(1);
            $table->boolean('auto_approved')->default(false);
            $table->json('approval_criteria')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['vehicle_booking_id', 'status']);
            $table->index(['approver_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index(['approval_level', 'status']);
            $table->unique(['vehicle_booking_id', 'approver_id', 'approval_level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_booking_approvals');
    }
};
