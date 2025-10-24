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
        Schema::create('safety_investigations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safety_incident_id')->constrained()->onDelete('cascade');
            $table->foreignId('investigator_id')->constrained('users')->onDelete('cascade');
            $table->enum('investigation_type', ['preliminary', 'detailed', 'root_cause', 'follow_up']);
            $table->enum('status', ['active', 'completed', 'suspended', 'cancelled'])->default('active');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent']);
            $table->date('target_completion_date');
            $table->date('actual_completion_date')->nullable();
            $table->text('findings')->nullable();
            $table->text('root_cause_analysis')->nullable();
            $table->json('recommendations')->nullable();
            $table->text('notes')->nullable();
            $table->json('evidence_collected')->nullable();
            $table->json('interviews_conducted')->nullable();
            $table->timestamps();

            $table->index(['safety_incident_id', 'status']);
            $table->index(['investigator_id', 'status']);
            $table->index(['target_completion_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('safety_investigations');
    }
};