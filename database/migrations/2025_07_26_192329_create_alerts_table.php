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
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->nullable();
            $table->foreignId('driver_id')->nullable();
            $table->string('title');
            $table->text('description');
            $table->string('priority');
            $table->string('status')->default('active');
            $table->date('due_date')->nullable();
            $table->string('assigned_to')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->foreignId('acknowledged_by')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution')->nullable();
            $table->boolean('read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->string('type');
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('driver_id')->references('id')->on('drivers');
            $table->foreign('vehicle_id')->references('id')->on('vehicles');
            
            // Indexes
            $table->index(['created_by']);
            $table->index(['due_date']);
            $table->index(['status', 'priority']);
            $table->index(['type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
