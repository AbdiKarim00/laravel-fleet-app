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
        Schema::create('utilization_benchmarks', function (Blueprint $table) {
            $table->id();
            $table->string('benchmark_type'); // industry, internal, target
            $table->string('category'); // vehicle_type, pool, overall
            $table->string('category_value')->nullable(); // specific vehicle type or pool name
            $table->decimal('target_utilization_min', 5, 2);
            $table->decimal('target_utilization_max', 5, 2);
            $table->decimal('warning_threshold_low', 5, 2);
            $table->decimal('warning_threshold_high', 5, 2);
            $table->decimal('critical_threshold_low', 5, 2);
            $table->decimal('critical_threshold_high', 5, 2);
            $table->decimal('industry_average', 5, 2)->nullable();
            $table->decimal('best_practice', 5, 2)->nullable();
            $table->text('description')->nullable();
            $table->json('calculation_parameters')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            
            $table->index(['benchmark_type', 'category']);
            $table->index(['category', 'category_value']);
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('utilization_benchmarks');
    }
};
