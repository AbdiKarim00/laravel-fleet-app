<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('disposal_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->foreignId('evaluator_id')->constrained('users')->onDelete('cascade');
            $table->string('evaluation_type')->default('routine'); // routine, emergency, scheduled
            $table->text('inspection_notes');
            $table->json('condition_assessment'); // detailed condition scores
            $table->decimal('estimated_repair_cost', 12, 2)->nullable();
            $table->decimal('current_market_value', 12, 2)->nullable();
            $table->string('recommendation'); // dispose, repair, continue_use
            $table->text('recommendation_reason');
            $table->json('supporting_documents')->nullable(); // file paths
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->timestamp('evaluation_date');
            $table->timestamp('next_evaluation_due')->nullable();
            $table->timestamps();
            
            $table->index(['vehicle_id', 'status']);
            $table->index(['evaluator_id', 'evaluation_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('disposal_evaluations');
    }
};