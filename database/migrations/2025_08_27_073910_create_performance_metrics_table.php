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
        Schema::create('performance_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('metric_type'); // cpu, memory, disk, response_time, etc.
            $table->decimal('value', 10, 4);
            $table->string('unit', 20); // %, ms, MB, etc.
            $table->json('metadata')->nullable(); // Additional context data
            $table->timestamp('recorded_at');
            $table->timestamps();
            
            $table->index(['metric_type', 'recorded_at']);
            $table->index(['recorded_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_metrics');
    }
};
