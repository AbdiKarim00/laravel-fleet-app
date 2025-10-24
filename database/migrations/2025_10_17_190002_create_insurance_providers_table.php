<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique(); // Short code for provider
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('claims_hotline')->nullable();
            $table->string('claims_email')->nullable();
            $table->string('online_portal_url')->nullable();
            
            // Service Level Agreements
            $table->integer('response_time_hours')->default(24);
            $table->integer('inspection_time_days')->default(3);
            $table->integer('settlement_time_days')->default(30);
            
            // Performance Metrics
            $table->decimal('average_settlement_ratio', 5, 2)->default(100.00); // Percentage
            $table->integer('average_processing_days')->default(30);
            $table->decimal('customer_satisfaction_rating', 3, 2)->default(5.00);
            
            // Contract Information
            $table->date('contract_start_date')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('coverage_types')->nullable(); // Types of coverage offered
            $table->json('policy_terms')->nullable(); // Standard terms and conditions
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['is_active', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_providers');
    }
};