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
        // First, let's add the missing essential columns to the maintenances table
        Schema::table('maintenances', function (Blueprint $table) {
            // Core relationship and identification
            if (!Schema::hasColumn('maintenances', 'vehicle_id')) {
                $table->foreignId('vehicle_id')->after('id')->constrained('vehicles')->onDelete('cascade');
            }
            
            if (!Schema::hasColumn('maintenances', 'maintenance_type')) {
                $table->enum('maintenance_type', [
                    'preventive', 'corrective', 'emergency', 'inspection', 
                    'oil_change', 'tire_replacement', 'brake_service', 
                    'engine_repair', 'transmission_service', 'electrical_repair',
                    'body_work', 'air_conditioning', 'suspension_repair'
                ])->after('vehicle_id');
            }
            
            if (!Schema::hasColumn('maintenances', 'title')) {
                $table->string('title')->after('maintenance_type');
            }
            
            if (!Schema::hasColumn('maintenances', 'description')) {
                $table->text('description')->nullable()->after('title');
            }
            
            // Mileage tracking
            if (!Schema::hasColumn('maintenances', 'mileage_at_service')) {
                $table->integer('mileage_at_service')->nullable()->after('description');
            }
            
            if (!Schema::hasColumn('maintenances', 'next_service_mileage')) {
                $table->integer('next_service_mileage')->nullable()->after('mileage_at_service');
            }
            
            // Workflow and assignment
            if (!Schema::hasColumn('maintenances', 'assigned_to')) {
                $table->foreignId('assigned_to')->nullable()->after('created_by')->constrained('users')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('maintenances', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('assigned_to')->constrained('users')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('maintenances', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            
            // Location and vendor information
            if (!Schema::hasColumn('maintenances', 'location')) {
                $table->string('location')->nullable()->after('service_provider');
            }
            
            if (!Schema::hasColumn('maintenances', 'vendor_invoice_number')) {
                $table->string('vendor_invoice_number')->nullable()->after('contact_phone');
            }
            
            // Quality and compliance
            if (!Schema::hasColumn('maintenances', 'quality_rating')) {
                $table->integer('quality_rating')->nullable()->comment('1-5 rating')->after('work_performed');
            }
            
            if (!Schema::hasColumn('maintenances', 'warranty_period_months')) {
                $table->integer('warranty_period_months')->nullable()->after('quality_rating');
            }
            
            if (!Schema::hasColumn('maintenances', 'warranty_expiry_date')) {
                $table->date('warranty_expiry_date')->nullable()->after('warranty_period_months');
            }
            
            // Compliance and documentation
            if (!Schema::hasColumn('maintenances', 'compliance_certificate')) {
                $table->string('compliance_certificate')->nullable()->after('warranty_expiry_date');
            }
            
            if (!Schema::hasColumn('maintenances', 'next_maintenance_due')) {
                $table->date('next_maintenance_due')->nullable()->after('compliance_certificate');
            }
        });
        
        // Create maintenance_parts table for parts tracking
        if (!Schema::hasTable('maintenance_parts')) {
            Schema::create('maintenance_parts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('maintenance_id')->constrained('maintenances')->onDelete('cascade');
                $table->string('part_name');
                $table->string('part_number')->nullable();
                $table->integer('quantity')->default(1);
                $table->decimal('unit_cost', 10, 2)->nullable();
                $table->decimal('total_cost', 10, 2)->nullable();
                $table->string('supplier')->nullable();
                $table->string('warranty_period')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                
                $table->index(['maintenance_id']);
            });
        }
        
        // Create maintenance_documents table for document management
        if (!Schema::hasTable('maintenance_documents')) {
            Schema::create('maintenance_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('maintenance_id')->constrained('maintenances')->onDelete('cascade');
                $table->string('document_type'); // invoice, receipt, warranty, certificate, photo
                $table->string('file_name');
                $table->string('file_path');
                $table->string('mime_type')->nullable();
                $table->integer('file_size')->nullable();
                $table->text('description')->nullable();
                $table->foreignId('uploaded_by')->constrained('users')->onDelete('cascade');
                $table->timestamps();
                
                $table->index(['maintenance_id', 'document_type']);
            });
        }
        
        // Create maintenance_schedules table for recurring maintenance
        if (!Schema::hasTable('maintenance_schedules')) {
            Schema::create('maintenance_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
                $table->string('schedule_name');
                $table->enum('maintenance_type', [
                    'preventive', 'inspection', 'oil_change', 'tire_rotation',
                    'brake_inspection', 'engine_service', 'transmission_service'
                ]);
                $table->enum('frequency_type', ['mileage', 'time', 'both']);
                $table->integer('frequency_value')->nullable(); // miles or days
                $table->integer('frequency_mileage')->nullable(); // for mileage-based
                $table->integer('frequency_days')->nullable(); // for time-based
                $table->date('last_performed')->nullable();
                $table->date('next_due_date')->nullable();
                $table->integer('next_due_mileage')->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('description')->nullable();
                $table->decimal('estimated_cost', 10, 2)->nullable();
                $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
                $table->timestamps();
                
                $table->index(['vehicle_id', 'is_active']);
                $table->index(['next_due_date']);
                $table->index(['next_due_mileage']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the new tables first
        Schema::dropIfExists('maintenance_schedules');
        Schema::dropIfExists('maintenance_documents');
        Schema::dropIfExists('maintenance_parts');
        
        // Remove added columns from maintenances table
        Schema::table('maintenances', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['assigned_to']);
            $table->dropForeign(['approved_by']);
            
            $table->dropColumn([
                'vehicle_id', 'maintenance_type', 'title', 'description',
                'mileage_at_service', 'next_service_mileage', 'assigned_to',
                'approved_by', 'approved_at', 'location', 'vendor_invoice_number',
                'quality_rating', 'warranty_period_months', 'warranty_expiry_date',
                'compliance_certificate', 'next_maintenance_due'
            ]);
        });
    }
};