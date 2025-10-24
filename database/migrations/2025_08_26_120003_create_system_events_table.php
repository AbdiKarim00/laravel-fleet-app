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
        Schema::create('system_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_type', 100); // system_startup, backup_completed, etc.
            $table->enum('category', [
                'system', 
                'security', 
                'maintenance', 
                'performance',
                'backup',
                'configuration',
                'database',
                'network'
            ])->default('system');
            $table->enum('severity', ['info', 'warning', 'error', 'critical'])->default('info');
            $table->string('title');
            $table->text('description');
            $table->json('metadata')->nullable(); // event details, stack traces, etc.
            $table->integer('affected_users_count')->default(0);
            $table->string('source')->nullable(); // component/service that generated the event
            $table->boolean('resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('resolved_by')->references('id')->on('users')->onDelete('set null');
            
            // Indexes for performance
            $table->index(['event_type', 'created_at']);
            $table->index(['category', 'severity']);
            $table->index(['severity', 'resolved']);
            $table->index(['resolved', 'created_at']);
            $table->index(['created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_events');
    }
};