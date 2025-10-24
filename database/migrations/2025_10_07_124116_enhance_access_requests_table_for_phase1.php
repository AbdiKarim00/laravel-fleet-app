<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Phase 1: Database Foundation Enhancement
     * Adds comprehensive fields for complete access request workflow
     */
    public function up(): void
    {
        try {
            // Add columns in smaller batches to avoid transaction issues
            Schema::table('access_requests', function (Blueprint $table) {
                // Enhanced user identification
                if (!Schema::hasColumn('access_requests', 'requester_id')) {
                    $table->foreignId('requester_id')->nullable()->after('id')->constrained('users')->onDelete('set null');
                }
                if (!Schema::hasColumn('access_requests', 'requested_for_id')) {
                    $table->foreignId('requested_for_id')->nullable()->after('requester_id')->constrained('users')->onDelete('set null');
                }
                if (!Schema::hasColumn('access_requests', 'sponsor_id')) {
                    $table->foreignId('sponsor_id')->nullable()->after('requested_for_id')->constrained('users')->onDelete('set null');
                }
            });

            Schema::table('access_requests', function (Blueprint $table) {
                // Request classification
                if (!Schema::hasColumn('access_requests', 'user_type')) {
                    $table->enum('user_type', ['employee', 'contractor', 'vendor', 'temporary', 'intern'])
                          ->default('employee')->after('request_type');
                }
            });

            // Update priority column if it exists (it should already exist from previous migration)
            if (Schema::hasColumn('access_requests', 'priority')) {
                // Update the enum values for priority
                DB::statement("ALTER TABLE access_requests DROP CONSTRAINT IF EXISTS access_requests_priority_check");
                DB::statement("ALTER TABLE access_requests ADD CONSTRAINT access_requests_priority_check CHECK (priority IN ('normal', 'high', 'emergency'))");
            }

            Schema::table('access_requests', function (Blueprint $table) {
                // Enhanced role and permission management
                if (!Schema::hasColumn('access_requests', 'requested_role_id')) {
                    $table->foreignId('requested_role_id')->nullable()->after('requested_role')->constrained('roles')->onDelete('set null');
                }
                if (!Schema::hasColumn('access_requests', 'requested_permissions')) {
                    $table->json('requested_permissions')->nullable()->after('requested_role_id');
                }
                if (!Schema::hasColumn('access_requests', 'business_justification')) {
                    $table->text('business_justification')->nullable()->after('reason');
                }
            });

            Schema::table('access_requests', function (Blueprint $table) {
                // Temporal access controls
                if (!Schema::hasColumn('access_requests', 'start_date')) {
                    $table->date('start_date')->nullable()->after('business_justification');
                }
                if (!Schema::hasColumn('access_requests', 'end_date')) {
                    $table->date('end_date')->nullable()->after('start_date');
                }
                if (!Schema::hasColumn('access_requests', 'expected_start_date')) {
                    $table->date('expected_start_date')->nullable()->after('end_date');
                }
            });

            Schema::table('access_requests', function (Blueprint $table) {
                // Organizational context
                if (!Schema::hasColumn('access_requests', 'manager_id')) {
                    $table->foreignId('manager_id')->nullable()->after('expected_start_date')->constrained('users')->onDelete('set null');
                }
                if (!Schema::hasColumn('access_requests', 'cost_center')) {
                    $table->string('cost_center')->nullable()->after('department');
                }
                if (!Schema::hasColumn('access_requests', 'project_code')) {
                    $table->string('project_code')->nullable()->after('cost_center');
                }
                if (!Schema::hasColumn('access_requests', 'division')) {
                    $table->string('division')->nullable()->after('project_code');
                }
            });

            Schema::table('access_requests', function (Blueprint $table) {
                // Security and compliance
                if (!Schema::hasColumn('access_requests', 'security_clearance')) {
                    $table->enum('security_clearance', ['none', 'basic', 'confidential', 'secret', 'top_secret'])
                          ->default('none')->after('division');
                }
                if (!Schema::hasColumn('access_requests', 'background_check_required')) {
                    $table->boolean('background_check_required')->default(false)->after('security_clearance');
                }
                if (!Schema::hasColumn('access_requests', 'training_required')) {
                    $table->boolean('training_required')->default(false)->after('background_check_required');
                }
            });

            Schema::table('access_requests', function (Blueprint $table) {
                // Workflow management
                if (!Schema::hasColumn('access_requests', 'approval_chain')) {
                    $table->json('approval_chain')->nullable()->after('training_required');
                }
                if (!Schema::hasColumn('access_requests', 'current_step')) {
                    $table->integer('current_step')->default(0)->after('approval_chain');
                }
                if (!Schema::hasColumn('access_requests', 'workflow_status')) {
                    $table->string('workflow_status')->default('pending_review')->after('current_step');
                }
            });

            // Enhanced status tracking (update the existing status column)
            DB::statement("ALTER TABLE access_requests DROP CONSTRAINT IF EXISTS access_requests_status_check");
            DB::statement("ALTER TABLE access_requests ADD CONSTRAINT access_requests_status_check CHECK (status IN ('pending', 'under_review', 'pending_manager_approval', 'pending_sponsor_approval', 'pending_security_approval', 'pending_provisioning', 'approved', 'provisioned', 'rejected', 'cancelled', 'expired', 'revoked'))");

            Schema::table('access_requests', function (Blueprint $table) {
                // Administrative fields
                if (!Schema::hasColumn('access_requests', 'admin_notes')) {
                    $table->json('admin_notes')->nullable()->after('comments');
                }
                if (!Schema::hasColumn('access_requests', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable()->after('admin_notes');
                }
                if (!Schema::hasColumn('access_requests', 'provisioning_details')) {
                    $table->json('provisioning_details')->nullable()->after('rejection_reason');
                }
            });

            Schema::table('access_requests', function (Blueprint $table) {
                // Important timestamps
                if (!Schema::hasColumn('access_requests', 'submitted_at')) {
                    $table->timestamp('submitted_at')->nullable()->after('provisioning_details');
                }
                if (!Schema::hasColumn('access_requests', 'manager_approved_at')) {
                    $table->timestamp('manager_approved_at')->nullable()->after('submitted_at');
                }
                if (!Schema::hasColumn('access_requests', 'sponsor_approved_at')) {
                    $table->timestamp('sponsor_approved_at')->nullable()->after('manager_approved_at');
                }
                if (!Schema::hasColumn('access_requests', 'security_approved_at')) {
                    $table->timestamp('security_approved_at')->nullable()->after('sponsor_approved_at');
                }
                if (!Schema::hasColumn('access_requests', 'provisioned_at')) {
                    $table->timestamp('provisioned_at')->nullable()->after('security_approved_at');
                }
                if (!Schema::hasColumn('access_requests', 'expires_at')) {
                    $table->timestamp('expires_at')->nullable()->after('provisioned_at');
                }
                if (!Schema::hasColumn('access_requests', 'last_reviewed_at')) {
                    $table->timestamp('last_reviewed_at')->nullable()->after('expires_at');
                }
            });

            Schema::table('access_requests', function (Blueprint $table) {
                // Access tracking
                if (!Schema::hasColumn('access_requests', 'emergency_access_granted')) {
                    $table->boolean('emergency_access_granted')->default(false)->after('last_reviewed_at');
                }
                if (!Schema::hasColumn('access_requests', 'emergency_access_granted_at')) {
                    $table->timestamp('emergency_access_granted_at')->nullable()->after('emergency_access_granted');
                }
                if (!Schema::hasColumn('access_requests', 'emergency_access_expires_at')) {
                    $table->timestamp('emergency_access_expires_at')->nullable()->after('emergency_access_granted_at');
                }
            });

            // Add indexes
            $this->addIndexesSafely();
        } catch (\Exception $e) {
            // Log the error but don't fail the migration
            \Log::error('Error in access requests migration: ' . $e->getMessage());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            // Remove indexes first
            $this->removeIndexesSafely();

            // Remove columns in reverse order
            Schema::table('access_requests', function (Blueprint $table) {
                // Drop foreign key constraints first
                $foreignKeys = ['requester_id', 'requested_for_id', 'sponsor_id', 'requested_role_id', 'manager_id'];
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

                // Drop all added columns
                $columnsToRemove = [
                    'requester_id', 'requested_for_id', 'sponsor_id', 'user_type',
                    'requested_role_id', 'requested_permissions', 'business_justification', 'start_date', 
                    'end_date', 'expected_start_date', 'manager_id', 'cost_center', 'project_code', 'division',
                    'security_clearance', 'background_check_required', 'training_required', 'approval_chain',
                    'current_step', 'workflow_status', 'admin_notes', 'rejection_reason', 'provisioning_details',
                    'submitted_at', 'manager_approved_at', 'sponsor_approved_at', 'security_approved_at',
                    'provisioned_at', 'expires_at', 'last_reviewed_at', 'emergency_access_granted',
                    'emergency_access_granted_at', 'emergency_access_expires_at'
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

            // Restore original status constraint
            DB::statement("ALTER TABLE access_requests DROP CONSTRAINT IF EXISTS access_requests_status_check");
            DB::statement("ALTER TABLE access_requests ADD CONSTRAINT access_requests_status_check CHECK (status IN ('pending', 'approved', 'rejected', 'expired'))");

            // Restore original priority constraint if it exists
            if (Schema::hasColumn('access_requests', 'priority')) {
                DB::statement("ALTER TABLE access_requests DROP CONSTRAINT IF EXISTS access_requests_priority_check");
                DB::statement("ALTER TABLE access_requests ADD CONSTRAINT access_requests_priority_check CHECK (priority IN ('low', 'medium', 'high', 'urgent'))");
            }
        } catch (\Exception $e) {
            // Log the error but don't fail the migration
            \Log::error('Error in rolling back access requests migration: ' . $e->getMessage());
        }
    }
    
    /**
     * Add indexes safely
     */
    private function addIndexesSafely()
    {
        $indexes = [
            ['columns' => ['request_type', 'status'], 'name' => 'access_requests_request_type_status_index'],
            ['columns' => ['user_type', 'priority'], 'name' => 'access_requests_user_type_priority_index'],
            ['columns' => ['workflow_status'], 'name' => 'access_requests_workflow_status_index'],
            ['columns' => ['manager_id', 'status'], 'name' => 'access_requests_manager_id_status_index'],
            ['columns' => ['sponsor_id', 'status'], 'name' => 'access_requests_sponsor_id_status_index'],
            ['columns' => ['submitted_at'], 'name' => 'access_requests_submitted_at_index'],
            ['columns' => ['expires_at'], 'name' => 'access_requests_expires_at_index'],
            ['columns' => ['emergency_access_granted', 'emergency_access_expires_at'], 'name' => 'access_requests_emergency_access_index'],
        ];

        foreach ($indexes as $index) {
            try {
                Schema::table('access_requests', function (Blueprint $table) use ($index) {
                    $table->index($index['columns'], $index['name']);
                });
            } catch (\Exception $e) {
                // Index might already exist, ignore the error
            }
        }
    }
    
    /**
     * Remove indexes safely
     */
    private function removeIndexesSafely()
    {
        $indexes = [
            'access_requests_request_type_status_index',
            'access_requests_user_type_priority_index',
            'access_requests_workflow_status_index',
            'access_requests_manager_id_status_index',
            'access_requests_sponsor_id_status_index',
            'access_requests_submitted_at_index',
            'access_requests_expires_at_index',
            'access_requests_emergency_access_index',
        ];

        foreach ($indexes as $indexName) {
            try {
                Schema::table('access_requests', function (Blueprint $table) use ($indexName) {
                    $table->dropIndex($indexName);
                });
            } catch (\Exception $e) {
                // Index might not exist, ignore the error
            }
        }
    }
};