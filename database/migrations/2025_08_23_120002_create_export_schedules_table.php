<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 200);
            $table->uuid('template_id');
            $table->string('cron_expression', 100);
            $table->boolean('is_active')->default(true);
            $table->enum('delivery_method', ['download', 'email', 'ftp', 's3']);
            $table->json('delivery_config')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            // Indexes for performance optimization
            $table->index(['next_run_at', 'is_active'], 'idx_schedules_next_run_active');
            $table->index('template_id', 'idx_schedules_template_id');
            $table->index('created_by', 'idx_schedules_created_by');
            $table->index('is_active', 'idx_schedules_is_active');

            // Foreign key constraints
            $table->foreign('template_id')->references('id')->on('export_templates')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_schedules');
    }
};