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
        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->onDelete('cascade');
            $table->date('review_period_start');
            $table->date('review_period_end');
            $table->decimal('overall_score', 5, 2);
            $table->json('category_scores')->nullable();
            $table->json('strengths')->nullable();
            $table->json('improvement_areas')->nullable();
            $table->json('goals')->nullable();
            $table->text('supervisor_comments')->nullable();
            $table->text('driver_comments')->nullable();
            $table->foreignId('reviewer_id')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['draft', 'completed', 'acknowledged'])->default('draft');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('driver_acknowledged_at')->nullable();
            $table->timestamps();

            $table->index(['driver_id', 'status']);
            $table->index(['reviewer_id', 'status']);
            $table->index('review_period_start');
            $table->index('overall_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_reviews');
    }
};