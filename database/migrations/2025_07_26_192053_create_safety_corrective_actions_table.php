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
        Schema::create('safety_corrective_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safety_incident_id')->constrained()->onDelete('cascade');
            $table->string('action');
            $table->string('responsible_person');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->onDelete('set null');
            $table->date('due_date');
            $table->date('completion_date')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'verified', 'overdue', 'cancelled'])->default('pending');
            $table->enum('priority', ['low', 'medium', 'high', 'critical']);
            $table->text('description')->nullable();
            $table->json('progress_notes')->nullable();
            $table->string('verification_method')->nullable();
            $table->date('verification_date')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('effectiveness_review')->nullable();
            $table->timestamps();

            $table->index(['safety_incident_id', 'status']);
            $table->index(['assigned_to', 'status']);
            $table->index(['due_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('safety_corrective_actions');
    }
};