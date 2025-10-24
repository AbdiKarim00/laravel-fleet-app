<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations - Add essential database indexes safely
     */
    public function up(): void
    {
        // Helper function to safely add index if it doesn't exist
        $safeAddIndex = function($table, $columns, $indexName = null) {
            try {
                if ($indexName) {
                    $exists = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?", [$table, $indexName]);
                    if (count($exists) > 0) {
                        return; // Index already exists
                    }
                }
                
                Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
                    if ($indexName) {
                        $blueprint->index($columns, $indexName);
                    } else {
                        $blueprint->index($columns);
                    }
                });
            } catch (Exception $e) {
                // Silently skip if index creation fails
                echo "Skipped index creation: " . $e->getMessage() . PHP_EOL;
            }
        };

        // Essential indexes for vehicles table
        $safeAddIndex('vehicles', ['asset_condition'], 'vehicles_condition_idx');
        $safeAddIndex('vehicles', ['pool_id'], 'vehicles_pool_idx');
        $safeAddIndex('vehicles', ['driver_id'], 'vehicles_driver_idx');
        $safeAddIndex('vehicles', ['created_at'], 'vehicles_created_idx');

        // Essential indexes for assignments table
        if (Schema::hasTable('assignments')) {
            $safeAddIndex('assignments', ['vehicle_id'], 'assignments_vehicle_idx');
            $safeAddIndex('assignments', ['driver_id'], 'assignments_driver_idx');
            $safeAddIndex('assignments', ['status'], 'assignments_status_idx');
            $safeAddIndex('assignments', ['created_at'], 'assignments_created_idx');
        }

        // Essential indexes for drivers table
        $safeAddIndex('drivers', ['name'], 'drivers_name_idx');
        $safeAddIndex('drivers', ['created_at'], 'drivers_created_idx');

        // Essential indexes for requests table
        $safeAddIndex('requests', ['status'], 'requests_status_idx');
        $safeAddIndex('requests', ['created_at'], 'requests_created_idx');

        // Essential indexes for users table
        $safeAddIndex('users', ['role'], 'users_role_idx');
        $safeAddIndex('users', ['is_active'], 'users_active_idx');
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        // Drop indexes safely
        $safeDrop = function($table, $indexName) {
            try {
                Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
                    $blueprint->dropIndex($indexName);
                });
            } catch (Exception $e) {
                // Silently skip if drop fails
            }
        };

        $safeDrop('users', 'users_role_idx');
        $safeDrop('users', 'users_active_idx');
        $safeDrop('requests', 'requests_status_idx');
        $safeDrop('requests', 'requests_created_idx');
        $safeDrop('drivers', 'drivers_name_idx');
        $safeDrop('drivers', 'drivers_created_idx');
        
        if (Schema::hasTable('assignments')) {
            $safeDrop('assignments', 'assignments_vehicle_idx');
            $safeDrop('assignments', 'assignments_driver_idx');
            $safeDrop('assignments', 'assignments_status_idx');
            $safeDrop('assignments', 'assignments_created_idx');
        }
        
        $safeDrop('vehicles', 'vehicles_condition_idx');
        $safeDrop('vehicles', 'vehicles_pool_idx');
        $safeDrop('vehicles', 'vehicles_driver_idx');
        $safeDrop('vehicles', 'vehicles_created_idx');
    }
};