<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->string('report_type', 100);
            $table->string('format', 20);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->text('progress_message')->nullable();
            $table->string('file_path', 500)->nullable();
            $table->string('download_url', 500)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedInteger('record_count')->nullable();
            $table->json('options')->nullable();
            $table->uuid('template_id')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->unsignedTinyInteger('priority')->default(5);
            $table->timestamp('requested_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            // Indexes for performance optimization
            $table->index(['user_id', 'status'], 'idx_user_status');
            $table->index(['status', 'priority'], 'idx_status_priority');
            $table->index('expires_at', 'idx_expires_at');
            $table->index('requested_at', 'idx_requested_at');
            $table->index('template_id', 'idx_template_id');

            // Foreign key constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exports');
    }
};