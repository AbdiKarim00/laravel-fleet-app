<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Get tables that have tenant_id columns using database-agnostic approach
     */
    private function getTablesWithTenantId(): array
    {
        $tablesWithTenantId = [];
        
        // List of tables that might have tenant_id columns
        $potentialTables = [
            'users', 'roles', 'system_configurations', 'search_logs',
            'sessions', 'access_requests', 'email_logs', 'projects',
            'pools', 'drivers', 'vehicles', 'requests', 'alerts',
            'assignments', 'card_allocations', 'compliance_audits',
            'fuel_logs', 'maintenances', 'vehicle_financials',
            'performance_records', 'departments', 'settings',
            'audit_logs', 'reports', 'permissions', 'failed_jobs',
            'user_sessions', 'vehicle_condition_histories',
            'driver_emergency_contacts', 'driver_documents',
            'license_alerts', 'license_renewals', 'performance_reviews',
            'performance_improvements', 'driver_availabilities',
            'assignment_requests', 'driver_compliances',
            'driver_certifications', 'driver_trainings',
            'compliance_alerts', 'pool_alerts', 'pool_utilization_logs',
            'request_approvals', 'approval_workflows',
            'approval_delegations', 'workflow_instances',
            'scheduled_reports', 'report_templates', 'conflicts',
            'conflict_resolutions', 'utilization_metrics',
            'utilization_alerts', 'utilization_benchmarks',
            'notifications', 'notification_preferences',
            'notification_logs', 'budgets', 'budget_allocations',
            'budget_transactions', 'security_incidents',
            'security_events', 'login_attempts', 'access_changes',
            'user_activities', 'system_events', 'system_alerts',
            'slow_queries', 'performance_metrics', 'backup_logs',
            'system_branding', 'exports', 'export_templates',
            'export_schedules', 'export_audit_logs'
        ];
        
        foreach ($potentialTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tenant_id')) {
                $tablesWithTenantId[] = $tableName;
            }
        }
        
        return $tablesWithTenantId;
    }
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Remove tenant_id from users table if it still exists
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'tenant_id')) {
            // First drop any tenant-related indexes using raw SQL to handle exact names
            $tenantIndexes = DB::select("
                SELECT indexname 
                FROM pg_indexes 
                WHERE tablename = 'users' 
                AND indexname LIKE '%tenant%'
            ");
            
            foreach ($tenantIndexes as $index) {
                try {
                    DB::statement("DROP INDEX IF EXISTS {$index->indexname}");
                } catch (Exception $e) {
                    // Index might not exist, continue
                }
            }
            
            Schema::table('users', function (Blueprint $table) {
                // Drop the column
                $table->dropColumn('tenant_id');
            });
        }

        // Check for any other tables that might have tenant_id columns
        $this->removeRemainingTenantIdColumns();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Add tenant_id back to users table for rollback
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'tenant_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable();
                $table->index(['tenant_id', 'is_active']);
            });
        }
    }

    /**
     * Remove tenant_id columns from any remaining tables
     */
    private function removeRemainingTenantIdColumns(): void
    {
        // Get all tables that have tenant_id columns using database-agnostic approach
        $tablesWithTenantId = $this->getTablesWithTenantId();

        foreach ($tablesWithTenantId as $tableName) {
            
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tenant_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    // Try to drop common tenant_id indexes
                    try {
                        $table->dropIndex(['tenant_id']);
                    } catch (Exception $e) {
                        // Index might not exist, continue
                    }
                    
                    try {
                        $table->dropIndex(['tenant_id', 'is_active']);
                    } catch (Exception $e) {
                        // Index might not exist, continue
                    }
                    
                    try {
                        $table->dropIndex(['tenant_id', 'category', 'key']);
                    } catch (Exception $e) {
                        // Index might not exist, continue
                    }
                    
                    // Try to drop foreign key constraint
                    try {
                        $table->dropForeign(['tenant_id']);
                    } catch (Exception $e) {
                        // Foreign key might not exist, continue
                    }
                    
                    // Drop the column
                    $table->dropColumn('tenant_id');
                });
                
                echo "Removed tenant_id column from {$tableName} table\n";
            }
        }
    }
};