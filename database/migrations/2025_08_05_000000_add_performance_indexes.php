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
        // Add indexes for commonly slow queries

        // Users table indexes
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!$this->indexExists('users', 'users_created_active_idx')) {
                    $table->index(['created_at', 'is_active'], 'users_created_active_idx');
                }
                if (!$this->indexExists('users', 'users_role_active_idx')) {
                    $table->index(['role', 'is_active'], 'users_role_active_idx');
                }
                if (!$this->indexExists('users', 'users_last_login_idx')) {
                    $table->index(['last_login_at'], 'users_last_login_idx');
                }
            });
        }

        // User sessions indexes
        if (Schema::hasTable('user_sessions')) {
            Schema::table('user_sessions', function (Blueprint $table) {
                if (!$this->indexExists('user_sessions', 'user_sessions_last_activity_idx')) {
                    $table->index(['last_activity'], 'user_sessions_last_activity_idx');
                }
                if (!$this->indexExists('user_sessions', 'user_sessions_user_activity_idx')) {
                    $table->index(['user_id', 'last_activity'], 'user_sessions_user_activity_idx');
                }
            });
        }

        // Sessions table indexes
        if (Schema::hasTable('sessions')) {
            Schema::table('sessions', function (Blueprint $table) {
                if (!$this->indexExists('sessions', 'sessions_last_activity_idx')) {
                    $table->index(['last_activity'], 'sessions_last_activity_idx');
                }
                if (!$this->indexExists('sessions', 'sessions_user_id_idx')) {
                    $table->index(['user_id'], 'sessions_user_id_idx');
                }
            });
        }

        // System configurations indexes will be added in a later migration
        // after the table structure is fully updated

        // Security events indexes
        if (Schema::hasTable('security_events')) {
            Schema::table('security_events', function (Blueprint $table) {
                if (!$this->indexExists('security_events', 'security_events_created_resolved_idx')) {
                    $table->index(['created_at', 'resolved'], 'security_events_created_resolved_idx');
                }
                if (!$this->indexExists('security_events', 'security_events_type_severity_idx')) {
                    $table->index(['event_type', 'severity'], 'security_events_type_severity_idx');
                }
                if (!$this->indexExists('security_events', 'security_events_user_created_idx')) {
                    $table->index(['user_id', 'created_at'], 'security_events_user_created_idx');
                }
            });
        }

        // Audit logs indexes
        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                if (!$this->indexExists('audit_logs', 'audit_logs_created_idx')) {
                    $table->index(['created_at'], 'audit_logs_created_idx');
                }
                if (!$this->indexExists('audit_logs', 'audit_logs_user_created_idx')) {
                    $table->index(['user_id', 'created_at'], 'audit_logs_user_created_idx');
                }
                if (!$this->indexExists('audit_logs', 'audit_logs_action_success_idx')) {
                    $table->index(['action', 'success'], 'audit_logs_action_success_idx');
                }
            });
        }

        // Add indexes for any vehicle/driver tables if they exist
        if (Schema::hasTable('vehicles')) {
            Schema::table('vehicles', function (Blueprint $table) {
                // Check if index doesn't already exist before creating
                if (!$this->indexExists('vehicles', 'vehicles_condition_created_idx')) {
                    $table->index(['asset_condition', 'created_at'], 'vehicles_condition_created_idx');
                }
                if (!$this->indexExists('vehicles', 'vehicles_location_idx')) {
                    $table->index(['current_location'], 'vehicles_location_idx');
                }
            });
        }

        if (Schema::hasTable('drivers')) {
            Schema::table('drivers', function (Blueprint $table) {
                if (!$this->indexExists('drivers', 'drivers_license_expiry_idx')) {
                    $table->index(['license_expiry'], 'drivers_license_expiry_idx');
                }
                if (!$this->indexExists('drivers', 'drivers_dept_created_idx')) {
                    $table->index(['department', 'created_at'], 'drivers_dept_created_idx');
                }
            });
        }
    }

    /**
     * Check if an index exists on a table
     */
    private function indexExists(string $table, string $indexName): bool
    {
        try {
            $indexes = \Illuminate\Support\Facades\DB::select(
                "SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?",
                [$table, $indexName]
            );
            return count($indexes) > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the indexes safely
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if ($this->indexExists('users', 'users_created_active_idx')) {
                    $table->dropIndex('users_created_active_idx');
                }
                if ($this->indexExists('users', 'users_role_active_idx')) {
                    $table->dropIndex('users_role_active_idx');
                }
                if ($this->indexExists('users', 'users_last_login_idx')) {
                    $table->dropIndex('users_last_login_idx');
                }
            });
        }

        if (Schema::hasTable('user_sessions')) {
            Schema::table('user_sessions', function (Blueprint $table) {
                if ($this->indexExists('user_sessions', 'user_sessions_last_activity_idx')) {
                    $table->dropIndex('user_sessions_last_activity_idx');
                }
                if ($this->indexExists('user_sessions', 'user_sessions_user_activity_idx')) {
                    $table->dropIndex('user_sessions_user_activity_idx');
                }
            });
        }

        if (Schema::hasTable('sessions')) {
            Schema::table('sessions', function (Blueprint $table) {
                if ($this->indexExists('sessions', 'sessions_last_activity_idx')) {
                    $table->dropIndex('sessions_last_activity_idx');
                }
                if ($this->indexExists('sessions', 'sessions_user_id_idx')) {
                    $table->dropIndex('sessions_user_id_idx');
                }
            });
        }

        // System configurations indexes will be removed in a later migration

        if (Schema::hasTable('security_events')) {
            Schema::table('security_events', function (Blueprint $table) {
                if ($this->indexExists('security_events', 'security_events_created_resolved_idx')) {
                    $table->dropIndex('security_events_created_resolved_idx');
                }
                if ($this->indexExists('security_events', 'security_events_type_severity_idx')) {
                    $table->dropIndex('security_events_type_severity_idx');
                }
                if ($this->indexExists('security_events', 'security_events_user_created_idx')) {
                    $table->dropIndex('security_events_user_created_idx');
                }
            });
        }

        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                if ($this->indexExists('audit_logs', 'audit_logs_created_idx')) {
                    $table->dropIndex('audit_logs_created_idx');
                }
                if ($this->indexExists('audit_logs', 'audit_logs_user_created_idx')) {
                    $table->dropIndex('audit_logs_user_created_idx');
                }
                if ($this->indexExists('audit_logs', 'audit_logs_action_success_idx')) {
                    $table->dropIndex('audit_logs_action_success_idx');
                }
            });
        }

        if (Schema::hasTable('vehicles')) {
            Schema::table('vehicles', function (Blueprint $table) {
                if ($this->indexExists('vehicles', 'vehicles_condition_created_idx')) {
                    $table->dropIndex('vehicles_condition_created_idx');
                }
                if ($this->indexExists('vehicles', 'vehicles_location_idx')) {
                    $table->dropIndex('vehicles_location_idx');
                }
            });
        }

        if (Schema::hasTable('drivers')) {
            Schema::table('drivers', function (Blueprint $table) {
                if ($this->indexExists('drivers', 'drivers_license_expiry_idx')) {
                    $table->dropIndex('drivers_license_expiry_idx');
                }
                if ($this->indexExists('drivers', 'drivers_dept_created_idx')) {
                    $table->dropIndex('drivers_dept_created_idx');
                }
            });
        }
    }
};
