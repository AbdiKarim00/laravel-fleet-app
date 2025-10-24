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
        Schema::create('assignment_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->onDelete('cascade');
            $table->string('completion_status')->nullable();
            $table->integer('quality_rating')->nullable();
            $table->text('completion_notes')->nullable();
            $table->json('issues_encountered')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->string('fuel_level_end')->nullable();
            $table->decimal('mileage_end', 10, 2)->nullable();
            $table->string('vehicle_condition')->nullable();
            $table->text('driver_feedback')->nullable();
            $table->string('requester_satisfaction')->nullable();
            $table->string('closure_status')->default('pending');
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->timestamp('closed_at')->nullable();
            $table->string('verification_status')->default('pending');
            $table->text('verification_notes')->nullable();
            $table->decimal('quality_score_adjustment', 5, 2)->default(0);
            $table->boolean('follow_up_required')->default(false);
            $table->text('follow_up_notes')->nullable();
            $table->decimal('final_quality_rating', 5, 2)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            
            $table->index(['assignment_id']);
            $table->index(['closure_status']);
            $table->index(['verification_status']);
            $table->index(['closed_at']);
            $table->index(['verified_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignment_closures');
    }
};