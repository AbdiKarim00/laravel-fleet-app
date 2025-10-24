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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique()->nullable();
            $table->text('description')->nullable();
            $table->string('funding_source')->nullable();
            $table->decimal('total_budget', 15, 2)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status')->default('active');
            $table->string('project_manager')->nullable();
            $table->string('implementing_agency')->nullable();
            $table->string('donor_agency')->nullable();
            $table->json('counties')->nullable();
            $table->text('objectives')->nullable();
            $table->string('project_category')->default('MAIN_PROGRAMME');
            $table->timestamps();
            
            // Indexes
            $table->index(['end_date']);
            $table->index(['status', 'start_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
