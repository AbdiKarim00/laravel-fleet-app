<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->enum('trigger_type', ['request_type', 'priority', 'amount', 'duration', 'custom']);
            $table->json('trigger_conditions'); // Conditions that activate this workflow
            $table->json('workflow_steps'); // Array of approval steps
            $table->integer('priority')->default(1); // Higher priority workflows take precedence
            $table->boolean('is_active')->default(true);
            $table->boolean('allow_parallel_approval')->default(false);
            $table->integer('escalation_hours')->nullable(); // Auto-escalate after X hours
            $table->json('escalation_rules')->nullable();
            $table->timestamps();

            $table->index(['trigger_type', 'is_active']);
            $table->index('priority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_workflows');
    }
};