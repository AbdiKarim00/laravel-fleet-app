<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations - Add essential database indexes for query optimization
     */
    public function up(): void
    {
        // Helper function to safely add index if it doesn't exist
        $safeAddIndex = function($table, $columns, $indexName) {
            try {
                $indexes = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?", [$table, $indexName]);
                if (count($indexes) == 0) {
                    Schema::table($table, function (Blueprint $table) use ($columns, $indexName) {
                        $table->index($columns, $indexName);
                    });
                }
            } catch (\Exception $e) {
                \Log::warning("Could not add index {$indexName} to {$table}: " . $e->getMessage());
            }
        };

        // Essential indexes for core tables only
        
        // Vehicles table - most critical queries
        if (Schema::hasTable('vehicles')) {
            $safeAddIndex('vehicles', ['asset_condition', 'created_at'], 'vehicles_condition_created_idx');
            if (Schema::hasColumn('vehicles', 'pool_id')) {
                $safeAddIndex('vehicles', ['pool_id', 'asset_condition'], 'vehicles_pool_condition_idx');
            }
        }

        // Assignments table - critical for dashboard
        if (Schema::hasTable('assignments')) {
            $safeAddIndex('assignments', ['status', 'start_date'], 'assignments_status_start_idx');
            $safeAddIndex('assignments', ['vehicle_id', 'status'], 'assignments_vehicle_status_idx');
            $safeAddIndex('assignments', ['driver_id', 'status'], 'assignments_driver_status_idx');
        }

        // Drivers table - essential queries
        if (Schema::hasTable('drivers')) {
            if (Schema::hasColumn('drivers', 'license_expiry')) {
                $safeAddIndex('drivers', ['license_expiry'], 'drivers_license_expiry_idx');
            }
            if (Schema::hasColumn('drivers', 'employment_type')) {
                $safeAddIndex('drivers', ['employment_type'], 'drivers_employment_idx');
            }
        }

        // Requests table - dashboard queries
        if (Schema::hasTable('requests')) {
            $safeAddIndex('requests', ['status', 'created_at'], 'requests_status_created_idx');
            $safeAddIndex('requests', ['user_id', 'status'], 'requests_user_status_idx');
            if (Schema::hasColumn('requests', 'priority')) {
                $safeAddIndex('requests', ['priority', 'status'], 'requests_priority_status_idx');
            }
        }

        // Conflicts table - dashboard alerts
        if (Schema::hasTable('conflicts')) {
            if (Schema::hasColumn('conflicts', 'severity') && Schema::hasColumn('conflicts', 'status')) {
                $safeAddIndex('conflicts', ['severity', 'status'], 'conflicts_severity_status_idx');
            }
        }

        // Performance records - dashboard metrics
        if (Schema::hasTable('performance_records')) {
            if (Schema::hasColumn('performance_records', 'driver_id')) {
                $safeAddIndex('performance_records', ['driver_id', 'created_at'], 'performance_driver_created_idx');
            }
        }

        // Maintenance table - if it exists with correct columns
        if (Schema::hasTable('maintenances') && Schema::hasColumn('maintenances', 'vehicle_id')) {
            if (Schema::hasColumn('maintenances', 'scheduled_date')) {
                $safeAddIndex('maintenances', ['scheduled_date', 'status'], 'maintenances_scheduled_status_idx');
            }
        }
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        // Helper function to safely drop index if it exists
        $safeDropIndex = function($table, $indexName) {
            try {
                $indexes = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?", [$table, $indexName]);
                if (count($indexes) > 0) {
                    Schema::table($table, function (Blueprint $table) use ($indexName) {
                        $table->dropIndex($indexName);
                    });
                }
            } catch (\Exception $e) {
                \Log::warning("Could not drop index {$indexName} from {$table}: " . $e->getMessage());
            }
        };

        // Drop indexes in reverse order
        if (Schema::hasTable('maintenances')) {
            $safeDropIndex('maintenances', 'maintenances_scheduled_status_idx');
        }

        if (Schema::hasTable('performance_records')) {
            $safeDropIndex('performance_records', 'performance_driver_created_idx');
        }

        if (Schema::hasTable('conflicts')) {
            $safeDropIndex('conflicts', 'conflicts_severity_status_idx');
        }

        if (Schema::hasTable('requests')) {
            $safeDropIndex('requests', 'requests_priority_status_idx');
            $safeDropIndex('requests', 'requests_user_status_idx');
            $safeDropIndex('requests', 'requests_status_created_idx');
        }

        if (Schema::hasTable('drivers')) {
            $safeDropIndex('drivers', 'drivers_employment_idx');
            $safeDropIndex('drivers', 'drivers_license_expiry_idx');
        }

        if (Schema::hasTable('assignments')) {
            $safeDropIndex('assignments', 'assignments_driver_status_idx');
            $safeDropIndex('assignments', 'assignments_vehicle_status_idx');
            $safeDropIndex('assignments', 'assignments_status_start_idx');
        }

        if (Schema::hasTable('vehicles')) {
            $safeDropIndex('vehicles', 'vehicles_pool_condition_idx');
            $safeDropIndex('vehicles', 'vehicles_condition_created_idx');
        }
    }
};