<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number')->unique();
            $table->uuid('incident_id');
            $table->foreign('incident_id')->references('id')->on('incidents')->onDelete('cascade');
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->foreignId('driver_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('reported_by')->constrained('users')->onDelete('cascade');
            
            // Insurance Details
            $table->string('insurance_provider');
            $table->string('policy_number');
            $table->date('policy_expiry_date');
            $table->decimal('policy_excess', 10, 2)->default(0);
            
            // Claim Information
            $table->enum('claim_type', [
                'collision',
                'comprehensive',
                'third_party',
                'theft',
                'vandalism',
                'natural_disaster',
                'fire',
                'other'
            ]);
            $table->enum('status', [
                'draft',
                'submitted',
                'under_review',
                'approved',
                'rejected',
                'settled',
                'closed'
            ])->default('draft');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            
            // Incident Details
            $table->datetime('incident_date');
            $table->string('incident_location');
            $table->text('incident_description');
            $table->text('damage_description');
            $table->decimal('estimated_damage_cost', 12, 2)->nullable();
            $table->decimal('actual_damage_cost', 12, 2)->nullable();
            
            // Third Party Information
            $table->json('third_party_details')->nullable(); // Name, contact, insurance, etc.
            $table->json('witnesses')->nullable(); // Witness information
            
            // Official Documentation
            $table->string('police_report_number')->nullable();
            $table->date('police_report_date')->nullable();
            $table->string('police_station')->nullable();
            $table->json('police_officers')->nullable(); // Officer details
            
            // Insurance Company Interaction
            $table->string('claim_reference_number')->nullable(); // Insurance company's reference
            $table->foreignId('adjuster_id')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('adjuster_assigned_at')->nullable();
            $table->datetime('inspection_scheduled_at')->nullable();
            $table->datetime('inspection_completed_at')->nullable();
            $table->text('adjuster_notes')->nullable();
            $table->decimal('adjuster_estimate', 12, 2)->nullable();
            
            // Settlement Information
            $table->decimal('settlement_amount', 12, 2)->nullable();
            $table->datetime('settlement_date')->nullable();
            $table->string('settlement_method')->nullable(); // bank_transfer, cheque, etc.
            $table->text('settlement_notes')->nullable();
            
            // Workflow Tracking
            $table->foreignId('assigned_to')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('submitted_at')->nullable();
            $table->datetime('approved_at')->nullable();
            $table->datetime('rejected_at')->nullable();
            $table->datetime('closed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            
            // Financial Impact
            $table->decimal('deductible_amount', 10, 2)->default(0);
            $table->decimal('recovery_amount', 12, 2)->default(0);
            $table->decimal('net_cost_to_government', 12, 2)->nullable();
            
            // Document Management
            $table->json('required_documents')->nullable();
            $table->json('submitted_documents')->nullable();
            $table->boolean('documents_complete')->default(false);
            
            // Compliance & Audit
            $table->json('compliance_checklist')->nullable();
            $table->boolean('legal_review_required')->default(false);
            $table->datetime('legal_review_completed_at')->nullable();
            $table->text('legal_notes')->nullable();
            
            // System Fields
            $table->json('automated_actions')->nullable();
            $table->json('communication_log')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for performance
            $table->index(['status', 'priority']);
            $table->index(['incident_id', 'status']);
            $table->index(['vehicle_id', 'status']);
            $table->index(['insurance_provider', 'status']);
            $table->index(['submitted_at', 'status']);
            $table->index(['incident_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_claims');
    }
};