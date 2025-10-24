<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pool_utilization_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pool_id')->constrained()->onDelete('cascade');
            $table->date('log_date');
            $table->integer('total_vehicles');
            $table->integer('assigned_vehicles');
            $table->integer('available_vehicles');
            $table->integer('maintenance_vehicles');
            $table->decimal('utilization_rate', 5, 2);
            $table->decimal('efficiency_score', 5, 2)->nullable();
            $table->json('hourly_data')->nullable();
            $table->timestamps();

            $table->unique(['pool_id', 'log_date']);
            $table->index('log_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pool_utilization_logs');
    }
};