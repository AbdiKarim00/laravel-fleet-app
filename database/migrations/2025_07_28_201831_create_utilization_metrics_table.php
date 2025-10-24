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
        Schema::create('utilization_metrics', function (Blueprint $table) {
            $table->id();
            $table->date('metric_date');
            $table->string('metric_type'); // daily, weekly, monthly
            $table->string('dimension'); // time_based, distance_based, purpose_based, etc.
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('pool_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('vehicle_type')->nullable();
            $table->decimal('utilization_rate', 5, 2);
            $table->integer('assignments_count')->default(0);
            $table->decimal('total_hours', 8, 2)->default(0);
            $table->decimal('total_distance', 10, 2)->nullable();
            $table->decimal('idle_hours', 8, 2)->default(0);
            $table->decimal('efficiency_score', 5, 2)->nullable();
            $table->json('additional_metrics')->nullable();
            $table->timestamps();
            
            $table->index(['metric_date', 'metric_type']);
            $table->index(['vehicle_id', 'metric_date']);
            $table->index(['pool_id', 'metric_date']);
            $table->index(['vehicle_type', 'metric_date']);
            $table->index('utilization_rate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('utilization_metrics');
    }
};
