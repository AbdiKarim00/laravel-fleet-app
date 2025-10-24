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
        Schema::create('safety_compliance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('driver_id')->nullable()->constrained()->onDelete('cascade');
            $table->enum('compliance_type', [
                'vehicle_inspection',
                'driver_medical',
                'license_verification',
                'safety_training',
                'equipment_check',
                'environmental_compliance',
                'insurance_verification',
                'registration_check'
            ]);
            $table->date('check_date');
            $table->date('next_check_date')->nullable();
            $table->enum('status', ['compliant', 'non_compliant', 'pending', 'expired', 'requires_action']);
            $table->foreignId('inspector_id')->constrained('users')->onDelete('cascade');
            $table->text('notes')->nullable();
            $table->json('compliance_data')->nullable();
            $table->string('certificate_number')->nullable();
            $table->date('certificate_expiry')->nullable();
            $table->json('remedial_actions')->nullable();
            $table->timestamps();

            $table->index(['compliance_type', 'status']);
            $table->index(['next_check_date', 'status']);
            $table->index(['certificate_expiry', 'status']);
            $table->index(['vehicle_id', 'compliance_type']);
            $table->index(['driver_id', 'compliance_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('safety_compliance');
    }
};