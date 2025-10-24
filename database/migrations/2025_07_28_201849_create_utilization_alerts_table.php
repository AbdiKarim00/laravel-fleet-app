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
        Schema::create('utilization_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('alert_type'); // underutilization, overutilization, idle_time, etc.
            $table->enum('severity', ['low', 'medium', 'high', 'critical']);
            $table->string('title');
            $table->text('message');
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('pool_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('vehicle_type')->nullable();
            $table->decimal('threshold_value', 8, 2)->nullable();
            $table->decimal('actual_value', 8, 2)->nullable();
            $table->decimal('cost_impact', 10, 2)->nullable();
            $table->json('recommendations')->nullable();
            $table->enum('status', ['active', 'acknowledged', 'resolved', 'dismissed'])->default('active');
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            
            $table->index(['alert_type', 'severity']);
            $table->index(['status', 'created_at']);
            $table->index(['vehicle_id', 'status']);
            $table->index(['pool_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('utilization_alerts');
    }
};
