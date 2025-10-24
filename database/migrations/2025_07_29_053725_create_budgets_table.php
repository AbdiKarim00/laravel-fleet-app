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
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->year('fiscal_year');
            $table->decimal('total_amount', 15, 2);
            $table->string('currency', 3)->default('KES'); // Kenyan Shilling
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['draft', 'active', 'closed', 'cancelled'])->default('draft');
            $table->enum('budget_type', ['operational', 'development', 'emergency'])->default('operational');
            $table->string('ministry_code')->default('STATE-DEPT');
            $table->string('vote_head')->nullable(); // Government vote head
            $table->string('program_code')->nullable(); // Government program code
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->json('metadata')->nullable(); // For additional budget parameters
            $table->timestamps();
            
            $table->index(['fiscal_year', 'status']);
            $table->index(['start_date', 'end_date']);
            $table->index(['ministry_code', 'vote_head']);
            $table->index('created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
