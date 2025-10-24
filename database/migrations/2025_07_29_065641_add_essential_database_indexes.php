<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Check if an index exists on a table
     */
    private function indexExists(string $table, string $index): bool
    {
        try {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            
            if ($driver === 'pgsql') {
                $result = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?", [$table, $index]);
                return count($result) > 0;
            } elseif ($driver === 'mysql') {
                $result = $connection->select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$index]);
                return count($result) > 0;
            } elseif ($driver === 'sqlite') {
                $result = $connection->select("SELECT name FROM sqlite_master WHERE type='index' AND name = ?", [$index]);
                return count($result) > 0;
            }
            
            return false;
        } catch (\Exception $e) {
            return false;
        }
    }
    /**
     * Run the migrations - Add essential database indexes for performance
     */
    public function up(): void
    {
        // Vehicles table - most critical indexes
        Schema::table('vehicles', function (Blueprint $table) {
            $table->index(['asset_condition'], 'vehicles_condition_idx');
            $table->index(['pool_id'], 'vehicles_pool_idx');
            $table->index(['project_id'], 'vehicles_project_idx');
            $table->index(['created_at'], 'vehicles_created_idx');
            $table->index(['year_of_purchase'], 'vehicles_year_idx');
        });

        // Assignments table - critical for fleet operations (skip duplicates from previous migration)
        Schema::table('assignments', function (Blueprint $table) {
            $table->index(['status'], 'assignments_status_idx');
            // Skip vehicle_status and driver_status as they exist from previous migration
            $table->index(['start_date'], 'assignments_start_date_idx');
            $table->index(['end_date'], 'assignments_end_date_idx');
        });

        // Budget tables - for financial tracking (skip duplicates from previous migration)
        Schema::table('budgets', function (Blueprint $table) {
            $table->index(['fiscal_year'], 'budgets_fiscal_year_idx');
            // Skip status and date_range as they exist from previous migration
        });

        Schema::table('budget_allocations', function (Blueprint $table) {
            $table->index(['budget_id', 'category'], 'budget_alloc_budget_category_idx');
            $table->index(['department_id'], 'budget_alloc_department_idx');
            $table->index(['pool_id'], 'budget_alloc_pool_idx');
            $table->index(['project_id'], 'budget_alloc_project_idx');
        });

        Schema::table('budget_transactions', function (Blueprint $table) {
            $table->index(['budget_id'], 'budget_trans_budget_idx');
            $table->index(['transaction_date'], 'budget_trans_date_idx');
            $table->index(['status'], 'budget_trans_status_idx');
            $table->index(['category'], 'budget_trans_category_idx');
        });

        // Requests table - for vehicle requests
        Schema::table('requests', function (Blueprint $table) {
            $table->index(['status'], 'requests_status_idx');
            $table->index(['priority'], 'requests_priority_idx');
            $table->index(['user_id'], 'requests_user_idx');
            $table->index(['created_at'], 'requests_created_idx');
            $table->index(['type'], 'requests_type_idx');
        });

        // Drivers table (skip duplicates from previous migration)
        Schema::table('drivers', function (Blueprint $table) {
            // Skip license_expiry and employment_type as they exist from previous migration
            if (!$this->indexExists('drivers', 'drivers_department_idx')) {
                $table->index(['department'], 'drivers_department_idx');
            }
        });

        // Maintenance and fuel logs (only if columns exist)
        if (Schema::hasTable('maintenances') && Schema::hasColumn('maintenances', 'vehicle_id')) {
            Schema::table('maintenances', function (Blueprint $table) {
                $table->index(['vehicle_id'], 'maintenance_vehicle_idx');
                
                if (Schema::hasColumn('maintenances', 'maintenance_date')) {
                    $table->index(['maintenance_date'], 'maintenance_date_idx');
                }
                if (Schema::hasColumn('maintenances', 'status')) {
                    $table->index(['status'], 'maintenance_status_idx');
                }
            });
        }

        if (Schema::hasTable('fuel_logs') && Schema::hasColumn('fuel_logs', 'vehicle_id')) {
            Schema::table('fuel_logs', function (Blueprint $table) {
                $table->index(['vehicle_id'], 'fuel_logs_vehicle_idx');
                
                if (Schema::hasColumn('fuel_logs', 'fuel_date')) {
                    $table->index(['fuel_date'], 'fuel_logs_date_idx');
                }
            });
        }

        // Alerts table
        Schema::table('alerts', function (Blueprint $table) {
            $table->index(['type'], 'alerts_type_idx'); // Column is 'type', not 'alert_type'
            $table->index(['status'], 'alerts_status_idx');
            $table->index(['created_at'], 'alerts_created_idx');
        });
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->dropIndex('alerts_type_idx');
            $table->dropIndex('alerts_status_idx');
            $table->dropIndex('alerts_created_idx');
        });

        if (Schema::hasTable('fuel_logs') && Schema::hasColumn('fuel_logs', 'vehicle_id')) {
            Schema::table('fuel_logs', function (Blueprint $table) {
                $table->dropIndex('fuel_logs_vehicle_idx');
                
                if (Schema::hasColumn('fuel_logs', 'fuel_date')) {
                    $table->dropIndex('fuel_logs_date_idx');
                }
            });
        }

        if (Schema::hasTable('maintenances') && Schema::hasColumn('maintenances', 'vehicle_id')) {
            Schema::table('maintenances', function (Blueprint $table) {
                $table->dropIndex('maintenance_vehicle_idx');
                
                if (Schema::hasColumn('maintenances', 'maintenance_date')) {
                    $table->dropIndex('maintenance_date_idx');
                }
                if (Schema::hasColumn('maintenances', 'status')) {
                    $table->dropIndex('maintenance_status_idx');
                }
            });
        }

        Schema::table('drivers', function (Blueprint $table) {
            // Skip license_expiry and employment_type as they're from previous migration
            if ($this->indexExists('drivers', 'drivers_department_idx')) {
                $table->dropIndex('drivers_department_idx');
            }
        });

        Schema::table('requests', function (Blueprint $table) {
            $table->dropIndex('requests_status_idx');
            $table->dropIndex('requests_priority_idx');
            $table->dropIndex('requests_user_idx');
            $table->dropIndex('requests_created_idx');
            $table->dropIndex('requests_type_idx');
        });

        Schema::table('budget_transactions', function (Blueprint $table) {
            $table->dropIndex('budget_trans_budget_idx');
            $table->dropIndex('budget_trans_date_idx');
            $table->dropIndex('budget_trans_status_idx');
            $table->dropIndex('budget_trans_category_idx');
        });

        Schema::table('budget_allocations', function (Blueprint $table) {
            $table->dropIndex('budget_alloc_budget_category_idx');
            $table->dropIndex('budget_alloc_department_idx');
            $table->dropIndex('budget_alloc_pool_idx');
            $table->dropIndex('budget_alloc_project_idx');
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->dropIndex('budgets_fiscal_year_idx');
            // Skip status and date_range as they're from previous migration
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropIndex('assignments_status_idx');
            // Skip vehicle_status and driver_status as they're from previous migration
            $table->dropIndex('assignments_start_date_idx');
            $table->dropIndex('assignments_end_date_idx');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex('vehicles_condition_idx');
            $table->dropIndex('vehicles_pool_idx');
            $table->dropIndex('vehicles_project_idx');
            $table->dropIndex('vehicles_created_idx');
            $table->dropIndex('vehicles_year_idx');
        });
    }
};