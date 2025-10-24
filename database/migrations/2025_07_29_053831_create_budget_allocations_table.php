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
        Schema::create('budget_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained()->onDelete('cascade');
            $table->string('category'); // fuel, maintenance, vehicle_acquisition, insurance, etc.
            $table->string('subcategory')->nullable();
            $table->decimal('allocated_amount', 12, 2);
            $table->decimal('spent_amount', 12, 2)->default(0);
            $table->decimal('committed_amount', 12, 2)->default(0); // For pending/approved expenses
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('pool_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('project_id')->nullable()->constrained()->onDelete('set null');
            $table->string('vehicle_type')->nullable();
            $table->decimal('quarter_1_amount', 12, 2)->nullable();
            $table->decimal('quarter_2_amount', 12, 2)->nullable();
            $table->decimal('quarter_3_amount', 12, 2)->nullable();
            $table->decimal('quarter_4_amount', 12, 2)->nullable();
            $table->string('economic_code')->nullable(); // GoK economic classification
            $table->string('item_code')->nullable(); // Specific item classification
            $table->enum('funding_source', ['exchequer', 'donor', 'internally_generated'])->default('exchequer');
            $table->decimal('threshold_warning', 5, 2)->default(80.00); // Warning at 80%
            $table->decimal('threshold_critical', 5, 2)->default(95.00); // Critical at 95%
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['budget_id', 'category']);
            $table->index(['department_id', 'category']);
            $table->index(['pool_id', 'category']);
            $table->index(['project_id', 'category']);
            $table->index(['vehicle_type', 'category']);
            $table->index(['economic_code', 'item_code']);
            $table->index('funding_source');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budget_allocations');
    }
};
