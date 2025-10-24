<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_instances', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_id');
            $table->foreignId('workflow_id')->constrained('approval_workflows');
            $table->enum('status', ['active', 'completed', 'cancelled', 'escalated'])->default('active');
            $table->integer('current_step')->default(1);
            $table->json('step_history'); // Track completed steps
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->json('metadata')->nullable(); // Additional workflow data
            $table->timestamps();

            $table->foreign('request_id')->references('id')->on('requests')->onDelete('cascade');
            $table->index(['request_id', 'status']);
            $table->index(['workflow_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_instances');
    }
};