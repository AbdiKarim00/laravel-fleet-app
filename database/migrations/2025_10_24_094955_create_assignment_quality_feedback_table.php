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
        Schema::create('assignment_quality_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->onDelete('cascade');
            $table->integer('service_rating')->nullable();
            $table->integer('driver_rating')->nullable();
            $table->integer('vehicle_rating')->nullable();
            $table->integer('overall_satisfaction')->nullable();
            $table->text('feedback_comments')->nullable();
            $table->text('improvement_suggestions')->nullable();
            $table->boolean('would_recommend')->default(false);
            $table->foreignId('submitted_by')->nullable()->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            
            $table->index(['assignment_id']);
            $table->index(['submitted_at']);
            $table->index(['overall_satisfaction']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignment_quality_feedback');
    }
};