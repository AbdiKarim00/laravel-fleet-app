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
        Schema::table('assignments', function (Blueprint $table) {
            // Add pool_id if it doesn't exist (for pool assignments)
            if (!Schema::hasColumn('assignments', 'pool_id')) {
                $table->foreignId('pool_id')->nullable()->constrained('pools')->onDelete('set null')->after('vehicle_id');
            }

            // Add assigned_at and unassigned_at if they don't exist
            if (!Schema::hasColumn('assignments', 'assigned_at')) {
                $table->timestamp('assigned_at')->nullable()->after('assigned_by');
            }
            if (!Schema::hasColumn('assignments', 'unassigned_at')) {
                $table->timestamp('unassigned_at')->nullable()->after('ended_by');
            }

            // Update fuel level columns to use string instead of integer for better UX
            if (Schema::hasColumn('assignments', 'fuel_level_start')) {
                $table->string('fuel_level_start', 10)->nullable()->change();
            }
            if (Schema::hasColumn('assignments', 'fuel_level_end')) {
                $table->string('fuel_level_end', 10)->nullable()->change();
            }
        });

        // Add workflow-specific indexes for better performance
        try {
            Schema::table('assignments', function (Blueprint $table) {
                $table->index(['status', 'expected_end_date'], 'assignments_status_expected_end_idx');
                $table->index(['assigned_at', 'unassigned_at'], 'assignments_duration_idx');
                $table->index(['priority', 'start_date'], 'assignments_priority_start_idx');
                $table->index(['created_at', 'status'], 'assignments_created_status_idx');
            });
        } catch (\Exception $e) {
            // Indexes might already exist, continue
        }

        // Update existing data to ensure consistency
        try {
            DB::statement("
                UPDATE assignments 
                SET assigned_at = COALESCE(assigned_at, start_date, created_at)
                WHERE assigned_at IS NULL
            ");
        } catch (\Exception $e) {
            // Continue if update fails
        }

        // Simple fuel level data conversion - only convert obvious integer values
        try {
            DB::statement("
                UPDATE assignments 
                SET fuel_level_start = CASE 
                    WHEN fuel_level_start = '100' THEN 'full'
                    WHEN fuel_level_start = '75' THEN '3/4'
                    WHEN fuel_level_start = '50' THEN '1/2'
                    WHEN fuel_level_start = '25' THEN '1/4'
                    WHEN fuel_level_start = '0' THEN 'empty'
                    ELSE fuel_level_start
                END
                WHERE fuel_level_start IS NOT NULL
            ");

            DB::statement("
                UPDATE assignments 
                SET fuel_level_end = CASE 
                    WHEN fuel_level_end = '100' THEN 'full'
                    WHEN fuel_level_end = '75' THEN '3/4'
                    WHEN fuel_level_end = '50' THEN '1/2'
                    WHEN fuel_level_end = '25' THEN '1/4'
                    WHEN fuel_level_end = '0' THEN 'empty'
                    ELSE fuel_level_end
                END
                WHERE fuel_level_end IS NOT NULL
            ");
        } catch (\Exception $e) {
            // Continue if conversion fails
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the new indexes
        try {
            Schema::table('assignments', function (Blueprint $table) {
                $table->dropIndex('assignments_status_expected_end_idx');
                $table->dropIndex('assignments_duration_idx');
                $table->dropIndex('assignments_priority_start_idx');
                $table->dropIndex('assignments_created_status_idx');
            });
        } catch (\Exception $e) {
            // Continue if drop fails
        }

        // Revert fuel level data back to integer format
        try {
            DB::statement("
                UPDATE assignments 
                SET fuel_level_start = CASE 
                    WHEN fuel_level_start = 'full' THEN '100'
                    WHEN fuel_level_start = '3/4' THEN '75'
                    WHEN fuel_level_start = '1/2' THEN '50'
                    WHEN fuel_level_start = '1/4' THEN '25'
                    WHEN fuel_level_start = 'empty' THEN '0'
                    ELSE fuel_level_start
                END
                WHERE fuel_level_start IS NOT NULL
            ");

            DB::statement("
                UPDATE assignments 
                SET fuel_level_end = CASE 
                    WHEN fuel_level_end = 'full' THEN '100'
                    WHEN fuel_level_end = '3/4' THEN '75'
                    WHEN fuel_level_end = '1/2' THEN '50'
                    WHEN fuel_level_end = '1/4' THEN '25'
                    WHEN fuel_level_end = 'empty' THEN '0'
                    ELSE fuel_level_end
                END
                WHERE fuel_level_end IS NOT NULL
            ");
        } catch (\Exception $e) {
            // Continue if conversion fails
        }

        Schema::table('assignments', function (Blueprint $table) {
            // Revert fuel level columns back to integer (if needed)
            if (Schema::hasColumn('assignments', 'fuel_level_start')) {
                $table->integer('fuel_level_start')->nullable()->change();
            }
            if (Schema::hasColumn('assignments', 'fuel_level_end')) {
                $table->integer('fuel_level_end')->nullable()->change();
            }
        });
    }
};
