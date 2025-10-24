<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('asset_valuations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_disposal_id')->constrained()->onDelete('cascade');
            $table->foreignId('valuator_id')->constrained('users')->onDelete('cascade');
            $table->string('valuation_method'); // market_comparison, cost_approach, income_approach
            $table->decimal('book_value', 12, 2);
            $table->decimal('market_value', 12, 2);
            $table->decimal('salvage_value', 12, 2)->nullable();
            $table->decimal('scrap_value', 12, 2)->nullable();
            $table->json('market_comparisons')->nullable(); // similar vehicles data
            $table->json('depreciation_factors')->nullable();
            $table->text('valuation_notes');
            $table->string('confidence_level'); // high, medium, low
            $table->timestamp('valuation_date');
            $table->timestamp('valid_until');
            $table->string('status')->default('draft'); // draft, final, expired
            $table->timestamps();
            
            $table->index(['asset_disposal_id', 'status']);
            $table->index(['valuator_id', 'valuation_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('asset_valuations');
    }
};