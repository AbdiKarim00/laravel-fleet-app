<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations - Add core database indexes for performance
     */
    public function up(): void
    {
        // Only add indexes that don't already exist from previous migrations
        
        // Vehicles table - only new indexes
        Schema::table('vehicles', function (Blueprint $table) {
            // Skip duplicates: condition, pool, project, created, year
            $table->index(['amount'], 'vehicles_amount_idx');
        });

        // Budget tables - only new indexes
        Schema::table('budgets', function (Blueprint $table) {
            // Skip duplicates: fiscal_year, status, date_range
            $table->index(['ministry_code'], 'budgets_ministry_idx');
        });

        // Check if budget_allocations table exists and add index
        if (Schema::hasTable('budget_allocations')) {
            try {
                Schema::table('budget_allocations', function (Blueprint $table) {
                    $table->index(['economic_code'], 'budget_alloc_economic_idx');
                });
            } catch (\Exception $e) {
                // Index might already exist, continue
            }
        }

        Schema::table('budget_transactions', function (Blueprint $table) {
            // Skip duplicates: budget, date, status, category
            $table->index(['department_id'], 'budget_trans_department_idx');
            $table->index(['project_id'], 'budget_trans_project_idx');
        });

        // Drivers table - only new indexes
        Schema::table('drivers', function (Blueprint $table) {
            // Skip duplicates: license_expiry, employment, department
            $table->index(['personal_number'], 'drivers_personal_number_idx');
        });

        // Alerts table - only new indexes
        Schema::table('alerts', function (Blueprint $table) {
            // Skip duplicates: type, status, created_at
            $table->index(['priority'], 'alerts_priority_idx');
        });

        // Users table additional indexes
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                try {
                    $table->index(['created_at'], 'users_created_idx');
                } catch (\Exception $e) {
                    // Index might already exist, continue
                }
                try {
                    $table->index(['personal_number'], 'users_personal_number_idx');
                } catch (\Exception $e) {
                    // Index might already exist, continue
                }
            });
        }

        // Projects table - check for existing indexes
        if (Schema::hasTable('projects')) {
            Schema::table('projects', function (Blueprint $table) {
                try {
                    $table->index(['name'], 'projects_name_idx');
                } catch (\Exception $e) {
                    // Index might already exist, continue
                }
                try {
                    $table->index(['created_at'], 'projects_created_idx');
                } catch (\Exception $e) {
                    // Index might already exist, continue
                }
            });
        }

        // Pools table
        if (Schema::hasTable('pools')) {
            Schema::table('pools', function (Blueprint $table) {
                try {
                    $table->index(['pool_type'], 'pools_type_idx');
                } catch (\Exception $e) {
                    // Index might already exist, continue
                }
                try {
                    $table->index(['is_active'], 'pools_active_idx');
                } catch (\Exception $e) {
                    // Index might already exist, continue
                }
            });
        }
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        Schema::table('pools', function (Blueprint $table) {
            $table->dropIndex('pools_type_idx');
            $table->dropIndex('pools_active_idx');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex('projects_name_idx');
            $table->dropIndex('projects_created_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_created_idx');
            $table->dropIndex('users_personal_number_idx');
        });

        Schema::table('alerts', function (Blueprint $table) {
            // Only drop indexes created in this migration
            $table->dropIndex('alerts_priority_idx');
        });

        Schema::table('drivers', function (Blueprint $table) {
            // Only drop indexes created in this migration
            $table->dropIndex('drivers_personal_number_idx');
        });

        Schema::table('budget_transactions', function (Blueprint $table) {
            $table->dropIndex('budget_trans_department_idx');
            $table->dropIndex('budget_trans_project_idx');
        });

        if (Schema::hasTable('budget_allocations')) {
            try {
                Schema::table('budget_allocations', function (Blueprint $table) {
                    $table->dropIndex('budget_alloc_economic_idx');
                });
            } catch (\Exception $e) {
                // Index might not exist, continue
            }
        }

        Schema::table('budgets', function (Blueprint $table) {
            $table->dropIndex('budgets_ministry_idx');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex('vehicles_amount_idx');
        });
    }
};