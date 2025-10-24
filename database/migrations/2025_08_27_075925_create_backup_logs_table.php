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
        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // full, database, files, incremental
            $table->enum('status', ['pending', 'running', 'completed', 'failed', 'cancelled']);
            $table->bigInteger('size_bytes')->nullable(); // Backup size in bytes
            $table->integer('duration_seconds')->nullable(); // Duration in seconds
            $table->string('file_path')->nullable(); // Path to backup file
            $table->text('error_message')->nullable(); // Error details if failed
            $table->json('metadata')->nullable(); // Additional backup metadata
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'created_at']);
            $table->index(['type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
    }
};
