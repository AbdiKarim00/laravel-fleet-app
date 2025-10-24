<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add indexes for driver compliance checks
        Schema::table('drivers', function (Blueprint $table) {
            $table->index(['is_active', 'license_expiry'], 'idx_drivers_active_license');
        });

        // Add indexes for vehicle compliance checks
        Schema::table('vehicles', function (Blueprint $table) {
            $table->index(['date_of_disposal', 'asset_condition'], 'idx_vehicles_active_condition');
        });

        // Add indexes for assignment compliance checks
        Schema::table('assignments', function (Blueprint $table) {
            $table->index(['status'], 'idx_assignments_status');
            $table->index(['driver_id'], 'idx_assignments_driver');
            $table->index(['vehicle_id'], 'idx_assignments_vehicle');
        });

        // Add indexes for document compliance checks
        Schema::table('driver_documents', function (Blueprint $table) {
            $table->index(['driver_id', 'type'], 'idx_driver_docs_driver_type');
            $table->index(['expires_at'], 'idx_driver_docs_expires');
        });

        if (Schema::hasTable('vehicle_documents')) {
            Schema::table('vehicle_documents', function (Blueprint $table) {
                $table->index(['vehicle_id', 'document_type'], 'idx_vehicle_docs_vehicle_type');
                $table->index(['expiry_date'], 'idx_vehicle_docs_expiry');
                $table->index(['status'], 'idx_vehicle_docs_status');
            });
        }

        // Create materialized views for common compliance queries
        if (DB::getDriverName() === 'pgsql') {
            // PostgreSQL materialized views
            DB::statement("
                CREATE MATERIALIZED VIEW IF NOT EXISTS driver_compliance_summary AS
                SELECT 
                    d.id as driver_id,
                    d.name,
                    d.license_expiry,
                    d.is_active,
                    COUNT(dd.id) as document_count,
                    COUNT(CASE WHEN dd.expires_at < NOW() THEN 1 END) as expired_documents
                FROM drivers d
                LEFT JOIN driver_documents dd ON d.id = dd.driver_id
                GROUP BY d.id, d.name, d.license_expiry, d.is_active
            ");

            // Only create vehicle compliance view if vehicle_documents table exists
            $vehicleDocumentsExists = Schema::hasTable('vehicle_documents');
            if ($vehicleDocumentsExists) {
                DB::statement("
                    CREATE MATERIALIZED VIEW IF NOT EXISTS vehicle_compliance_summary AS
                    SELECT 
                        v.id as vehicle_id,
                        v.registration_number,
                        v.date_of_disposal,
                        v.asset_condition,
                        COUNT(vd.id) as document_count,
                        COUNT(CASE WHEN vd.expiry_date < NOW() THEN 1 END) as expired_documents
                    FROM vehicles v
                    LEFT JOIN vehicle_documents vd ON v.id = vd.vehicle_id
                    GROUP BY v.id, v.registration_number, v.date_of_disposal, v.asset_condition
                ");
            }

            // Indexes for materialized views
            DB::statement('CREATE INDEX IF NOT EXISTS idx_driver_compliance_summary ON driver_compliance_summary(driver_id)');
            
            // Only create vehicle compliance index if the view was created
            if ($vehicleDocumentsExists) {
                DB::statement('CREATE INDEX IF NOT EXISTS idx_vehicle_compliance_summary ON vehicle_compliance_summary(vehicle_id)');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropIndex('idx_drivers_active_license');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex('idx_vehicles_active_condition');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropIndex('idx_assignments_status');
            $table->dropIndex('idx_assignments_driver');
            $table->dropIndex('idx_assignments_vehicle');
        });

        Schema::table('driver_documents', function (Blueprint $table) {
            $table->dropIndex('idx_driver_docs_driver_type');
            $table->dropIndex('idx_driver_docs_expires');
        });

        if (Schema::hasTable('vehicle_documents')) {
            Schema::table('vehicle_documents', function (Blueprint $table) {
                $table->dropIndex('idx_vehicle_docs_vehicle_type');
                $table->dropIndex('idx_vehicle_docs_expiry');
                $table->dropIndex('idx_vehicle_docs_status');
            });
        }

        // Drop materialized views
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP MATERIALIZED VIEW IF EXISTS driver_compliance_summary');
            DB::statement('DROP MATERIALIZED VIEW IF EXISTS vehicle_compliance_summary');
        }
    }
};