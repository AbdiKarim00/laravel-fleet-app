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
        // Check if service_providers table exists
        if (!Schema::hasTable('service_providers')) {
            return; // Skip if table doesn't exist yet
        }

        // Check if indexes exist before creating them
        $existingIndexes = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = 'service_providers'");
        $indexNames = array_column($existingIndexes, 'indexname');
        
        Schema::table('service_providers', function (Blueprint $table) use ($indexNames) {
            // Text search indexes
            if (!in_array('service_providers_name_index', $indexNames)) {
                $table->index('name');
            }
            if (!in_array('service_providers_contact_person_index', $indexNames)) {
                $table->index('contact_person');
            }
            if (!in_array('service_providers_email_index', $indexNames)) {
                $table->index('email');
            }
            if (!in_array('service_providers_phone_index', $indexNames)) {
                $table->index('phone');
            }
            if (!in_array('service_providers_location_index', $indexNames)) {
                $table->index('location');
            }
            
            // Performance metric indexes
            if (!in_array('service_providers_average_rating_index', $indexNames)) {
                $table->index('average_rating');
            }
            if (!in_array('service_providers_total_jobs_index', $indexNames)) {
                $table->index('total_jobs');
            }
            if (!in_array('service_providers_total_spent_index', $indexNames)) {
                $table->index('total_spent');
            }
            if (!in_array('service_providers_status_index', $indexNames)) {
                $table->index('status');
            }
            
            // Composite indexes for common queries
            if (!in_array('service_providers_status_average_rating_index', $indexNames)) {
                $table->index(['status', 'average_rating']);
            }
            if (!in_array('service_providers_status_total_jobs_index', $indexNames)) {
                $table->index(['status', 'total_jobs']);
            }
            if (!in_array('service_providers_status_created_at_index', $indexNames)) {
                $table->index(['status', 'created_at']);
            }
            if (!in_array('service_providers_location_status_index', $indexNames)) {
                $table->index(['location', 'status']);
            }
            
            // Date-based indexes
            if (!in_array('service_providers_created_at_index', $indexNames)) {
                $table->index('created_at');
            }
            if (!in_array('service_providers_updated_at_index', $indexNames)) {
                $table->index('updated_at');
            }
        });

        // Check if service_provider_work_orders table exists
        if (!Schema::hasTable('service_provider_work_orders')) {
            return; // Skip if table doesn't exist yet
        }

        // Check work orders table indexes
        $workOrderIndexes = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = 'service_provider_work_orders'");
        $workOrderIndexNames = array_column($workOrderIndexes, 'indexname');
        
        Schema::table('service_provider_work_orders', function (Blueprint $table) use ($workOrderIndexNames) {
            // Work order status indexes for filtering
            if (!in_array('service_provider_work_orders_service_provider_id_status_index', $workOrderIndexNames)) {
                $table->index(['service_provider_id', 'status']);
            }
            if (!in_array('service_provider_work_orders_status_created_at_index', $workOrderIndexNames)) {
                $table->index(['status', 'created_at']);
            }
            if (!in_array('service_provider_work_orders_status_updated_at_index', $workOrderIndexNames)) {
                $table->index(['status', 'updated_at']);
            }
            
            // Cost and performance indexes
            if (!in_array('service_provider_work_orders_actual_cost_index', $workOrderIndexNames)) {
                $table->index('actual_cost');
            }
            if (!in_array('service_provider_work_orders_quality_rating_index', $workOrderIndexNames)) {
                $table->index('quality_rating');
            }
            
            // Date-based indexes for monthly spending calculations
            if (!in_array('service_provider_work_orders_service_provider_id_created_at_index', $workOrderIndexNames)) {
                $table->index(['service_provider_id', 'created_at']);
            }
            if (!in_array('service_provider_work_orders_created_at_actual_cost_index', $workOrderIndexNames)) {
                $table->index(['created_at', 'actual_cost']);
            }
        });

        // Check if service_provider_documents table exists
        if (!Schema::hasTable('service_provider_documents')) {
            return; // Skip if table doesn't exist yet
        }

        // Check documents table indexes
        $documentIndexes = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = 'service_provider_documents'");
        $documentIndexNames = array_column($documentIndexes, 'indexname');
        
        Schema::table('service_provider_documents', function (Blueprint $table) use ($documentIndexNames) {
            // Document expiry indexes (using correct column name)
            if (!in_array('service_provider_documents_service_provider_id_expiry_date_index', $documentIndexNames)) {
                $table->index(['service_provider_id', 'expiry_date']);
            }
            if (!in_array('service_provider_documents_expiry_date_document_category_index', $documentIndexNames)) {
                $table->index(['expiry_date', 'document_category']);
            }
            
            // Document status and type indexes (using correct column name)
            if (!in_array('service_provider_documents_document_category_index', $documentIndexNames)) {
                // This index might already exist from the enhancement migration
                try {
                    $table->index('document_category');
                } catch (\Exception $e) {
                    // Index already exists, ignore
                }
            }
            if (!in_array('service_provider_documents_file_size_index', $documentIndexNames)) {
                $table->index('file_size');
            }
            if (!in_array('service_provider_documents_created_at_index', $documentIndexNames)) {
                $table->index('created_at');
            }
        });

        // Create full-text search indexes for better text searching
        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement('ALTER TABLE service_providers ADD FULLTEXT search_index (name, contact_person, email, address, location)');
            } catch (\Exception $e) {
                // Index might already exist, ignore error
            }
        } elseif (DB::getDriverName() === 'pgsql') {
            // For PostgreSQL, create GIN indexes for better text search
            try {
                DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS service_providers_search_gin_idx ON service_providers USING gin(to_tsvector(\'english\', name || \' \' || contact_person || \' \' || email || \' \' || COALESCE(address, \'\') || \' \' || COALESCE(location, \'\')))');
            } catch (\Exception $e) {
                // Index might already exist, ignore error
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_providers', function (Blueprint $table) {
            // Drop individual indexes
            $table->dropIndex(['name']);
            $table->dropIndex(['contact_person']);
            $table->dropIndex(['email']);
            $table->dropIndex(['phone']);
            $table->dropIndex(['location']);
            $table->dropIndex(['average_rating']);
            $table->dropIndex(['total_jobs']);
            $table->dropIndex(['total_spent']);
            $table->dropIndex(['status']);
            
            // Drop composite indexes
            $table->dropIndex(['status', 'average_rating']);
            $table->dropIndex(['status', 'total_jobs']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['location', 'status']);
            
            // Drop date indexes
            $table->dropIndex(['created_at']);
            $table->dropIndex(['updated_at']);
        });

        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            $table->dropIndex(['service_provider_id', 'status']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['status', 'updated_at']);
            $table->dropIndex(['actual_cost']);
            $table->dropIndex(['quality_rating']);
            $table->dropIndex(['service_provider_id', 'created_at']);
            $table->dropIndex(['created_at', 'actual_cost']);
        });

        Schema::table('service_provider_documents', function (Blueprint $table) {
            $table->dropIndex(['service_provider_id', 'expires_at']);
            $table->dropIndex(['expires_at', 'document_type']);
            $table->dropIndex(['document_type']);
            $table->dropIndex(['file_size']);
            $table->dropIndex(['created_at']);
        });

        // Drop full-text search index
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE service_providers DROP INDEX search_index');
        }
    }
};