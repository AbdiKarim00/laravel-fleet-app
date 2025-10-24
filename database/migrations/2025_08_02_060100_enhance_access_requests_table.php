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
        Schema::table('access_requests', function (Blueprint $table) {
            // Add user relationship
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->onDelete('cascade');
            $table->foreignId('requested_by')->nullable()->after('user_id')->constrained('users')->onDelete('cascade');
            
            // Add request type and priority
            $table->enum('request_type', ['role_change', 'permission_grant', 'temporary_access', 'system_access', 'resource_access'])
                  ->default('role_change')->after('requested_by');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium')->after('request_type');
            
            // Add role information
            $table->string('current_role')->nullable()->after('priority');
            
            // Add JSON fields for permissions and resources
            $table->json('current_permissions')->nullable()->after('current_role');
            $table->json('requested_permissions')->nullable()->after('current_permissions');
            $table->json('requested_resources')->nullable()->after('requested_permissions');
            
            // Add enhanced request details
            $table->string('title')->nullable()->after('requested_resources');
            $table->text('business_justification')->nullable()->after('title');
            $table->text('technical_requirements')->nullable()->after('business_justification');
            $table->json('access_scope')->nullable()->after('technical_requirements');
            
            // Add temporal access fields
            $table->timestamp('requested_start_date')->nullable()->after('access_scope');
            $table->timestamp('requested_end_date')->nullable()->after('requested_start_date');
            $table->boolean('is_temporary')->default(false)->after('requested_end_date');
            
            // Add approval workflow fields
            $table->foreignId('approved_by')->nullable()->after('is_temporary')->constrained('users');
            $table->foreignId('rejected_by')->nullable()->after('approved_by')->constrained('users');
            $table->text('approval_notes')->nullable()->after('rejected_by');
            $table->text('rejection_reason')->nullable()->after('approval_notes');
            $table->timestamp('approved_at')->nullable()->after('rejection_reason');
            $table->timestamp('rejected_at')->nullable()->after('approved_at');
            
            // Add security and compliance fields
            $table->enum('security_clearance_required', ['none', 'basic', 'confidential', 'secret', 'top_secret'])
                  ->default('none')->after('rejected_at');
            $table->boolean('background_check_required')->default(false)->after('security_clearance_required');
            $table->boolean('manager_approval_required')->default(true)->after('background_check_required');
            $table->boolean('security_team_approval_required')->default(false)->after('manager_approval_required');
            
            // Add monitoring and audit fields
            $table->json('access_history')->nullable()->after('security_team_approval_required');
            $table->timestamp('last_reviewed_at')->nullable()->after('access_history');
            $table->foreignId('last_reviewed_by')->nullable()->after('last_reviewed_at')->constrained('users');
            $table->integer('review_count')->default(0)->after('last_reviewed_by');
            
            // Add implementation tracking
            $table->boolean('is_implemented')->default(false)->after('review_count');
            $table->timestamp('implemented_at')->nullable()->after('is_implemented');
            $table->foreignId('implemented_by')->nullable()->after('implemented_at')->constrained('users');
            $table->text('implementation_notes')->nullable()->after('implemented_by');
            
            // For SQLite compatibility, we'll just add a new status column
            // and handle the old one in the down method
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            
            // Only modify status if it exists and we're not on SQLite
            if ($driver !== 'sqlite' && Schema::hasColumn('access_requests', 'status')) {
                $table->dropColumn('status');
            }
        });
        
        // Add the new status column with enhanced enum values
        Schema::table('access_requests', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            
            // Only add status column if it doesn't exist
            if (!Schema::hasColumn('access_requests', 'status')) {
                if ($driver === 'sqlite') {
                    // SQLite doesn't support enum, use string
                    $table->string('status')->default('pending')->after('implementation_notes');
                } else {
                    // PostgreSQL/MySQL: use proper enum
                    $table->enum('status', ['pending', 'approved', 'rejected', 'expired'])
                          ->default('pending')->after('implementation_notes');
                }
            }
        });
        
        // Add indexes for performance
        Schema::table('access_requests', function (Blueprint $table) {
            $table->index(['user_id', 'status']);
            $table->index(['requested_by', 'created_at']);
            $table->index(['status', 'priority']);
            $table->index(['request_type', 'status']);
            $table->index(['is_temporary', 'requested_end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();
        
        // Drop indexes first (with error handling for SQLite)
        Schema::table('access_requests', function (Blueprint $table) use ($driver) {
            try {
                if ($driver !== 'sqlite') {
                    // Only drop named indexes on non-SQLite databases
                    $table->dropIndex(['user_id', 'status']);
                    $table->dropIndex(['requested_by', 'created_at']);
                    $table->dropIndex(['status', 'priority']);
                    $table->dropIndex(['request_type', 'status']);
                    $table->dropIndex(['is_temporary', 'requested_end_date']);
                }
            } catch (\Exception $e) {
                // Ignore index drop errors for SQLite
            }
        });
        
        // Remove foreign key constraints
        Schema::table('access_requests', function (Blueprint $table) {
            $foreignKeys = [
                'user_id', 'requested_by', 'approved_by', 
                'rejected_by', 'last_reviewed_by', 'implemented_by'
            ];
            
            foreach ($foreignKeys as $foreignKey) {
                if (Schema::hasColumn('access_requests', $foreignKey)) {
                    try {
                        $table->dropForeign(['access_requests_' . $foreignKey . '_foreign']);
                    } catch (\Exception $e) {
                        try {
                            $table->dropForeign([$foreignKey]);
                        } catch (\Exception $e) {
                            // Ignore foreign key drop errors
                        }
                    }
                }
            }
        });
        
        // Remove added columns
        Schema::table('access_requests', function (Blueprint $table) {
            $columnsToRemove = [
                'user_id', 'requested_by', 'request_type', 'priority',
                'current_role', 'current_permissions', 'requested_permissions',
                'requested_resources', 'title', 'business_justification',
                'technical_requirements', 'access_scope', 'requested_start_date',
                'requested_end_date', 'is_temporary', 'approved_by',
                'rejected_by', 'approval_notes', 'rejection_reason',
                'approved_at', 'rejected_at', 'security_clearance_required',
                'background_check_required', 'manager_approval_required',
                'security_team_approval_required', 'access_history',
                'last_reviewed_at', 'last_reviewed_by', 'review_count',
                'is_implemented', 'implemented_at', 'implemented_by',
                'implementation_notes', 'status'
            ];
            
            foreach ($columnsToRemove as $column) {
                if (Schema::hasColumn('access_requests', $column)) {
                    try {
                        $table->dropColumn($column);
                    } catch (\Exception $e) {
                        // Continue with other columns if one fails
                    }
                }
            }
        });
        
        // Restore original status column
        Schema::table('access_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('access_requests', 'status')) {
                $table->string('status')->default('pending');
            }
        });
    }
};