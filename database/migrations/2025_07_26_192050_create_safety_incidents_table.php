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
        Schema::create('safety_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('incident_number')->unique();
            $table->date('incident_date');
            $table->time('incident_time');
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('driver_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('incident_type', [
                'vehicle_accident',
                'driver_injury',
                'property_damage',
                'near_miss',
                'equipment_failure',
                'policy_violation',
                'environmental_incident',
                'security_breach',
                'other'
            ]);
            $table->enum('severity', ['low', 'medium', 'high', 'critical']);
            $table->string('location');
            $table->text('description');
            $table->text('immediate_actions')->nullable();
            $table->json('witnesses')->nullable();
            $table->boolean('injuries_reported')->default(false);
            $table->text('injury_details')->nullable();
            $table->boolean('property_damage')->default(false);
            $table->text('damage_details')->nullable();
            $table->decimal('estimated_cost', 12, 2)->nullable();
            $table->boolean('police_involved')->default(false);
            $table->string('police_report_number', 100)->nullable();
            $table->boolean('insurance_notified')->default(false);
            $table->string('insurance_claim_number', 100)->nullable();
            $table->enum('status', ['open', 'under_investigation', 'pending_action', 'closed'])->default('open');
            $table->foreignId('reported_by')->constrained('users')->onDelete('cascade');
            $table->timestamp('reported_at');
            $table->foreignId('investigator_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('investigation_started_at')->nullable();
            $table->text('closure_notes')->nullable();
            $table->text('lessons_learned')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['incident_date', 'severity']);
            $table->index(['status', 'severity']);
            $table->index(['vehicle_id', 'incident_date']);
            $table->index(['driver_id', 'incident_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('safety_incidents');
    }
};