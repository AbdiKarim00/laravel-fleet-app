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
        // First, remove any remaining foreign key constraints and indexes from other tables
        $this->removeRemainingTenantConstraints();
        
        // Then drop all tenant-related tables in the correct order (child tables first)
        $this->dropTenantTables();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate tenant tables in reverse order (parent tables first)
        $this->recreateTenantTables();
        
        // Recreate foreign key constraints and indexes
        $this->recreateTenantConstraints();
    }

    /**
     * Remove any remaining tenant-related foreign key constraints and indexes
     */
    private function removeRemainingTenantConstraints(): void
    {
        // Remove tenant_id from system_configurations if it still exists
        if (Schema::hasTable('system_configurations') && Schema::hasColumn('system_configurations', 'tenant_id')) {
            Schema::table('system_configurations', function (Blueprint $table) {
                // Drop index first
                $table->dropIndex(['tenant_id', 'category', 'key']);
                
                // Drop foreign key constraint
                $table->dropForeign(['tenant_id']);
                
                // Drop column
                $table->dropColumn('tenant_id');
            });
        }

        // Check for any other tables that might still have tenant_id references
        $tablesWithTenantId = $this->findTablesWithTenantId();
        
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
                    
                    // Drop foreign key constraint
                    try {
                        $table->dropForeign(['tenant_id']);
                    } catch (Exception $e) {
                        // Foreign key might not exist, continue
                    }
                    
                    // Drop column
                    $table->dropColumn('tenant_id');
                });
            }
        }
    }

    /**
     * Drop all tenant-related tables
     */
    private function dropTenantTables(): void
    {
        // First drop backup tables that might have dependencies
        $backupTables = [
            'backup_tenant_notification_templates',
            'backup_tenant_features',
            'backup_tenant_assets', 
            'backup_tenant_branding',
            'backup_tenants'
        ];

        foreach ($backupTables as $table) {
            if (Schema::hasTable($table)) {
                // Use CASCADE to drop dependent objects like sequences
                DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
            }
        }

        // Then drop child tables (tables with foreign keys to tenants)
        $childTables = [
            'tenant_notification_templates',
            'tenant_features', 
            'tenant_assets',
            'tenant_branding'
        ];

        foreach ($childTables as $table) {
            if (Schema::hasTable($table)) {
                // Use CASCADE to handle any remaining dependencies
                DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
            }
        }

        // Drop parent table last
        if (Schema::hasTable('tenants')) {
            DB::statement("DROP TABLE IF EXISTS tenants CASCADE");
        }
    }

    /**
     * Recreate tenant tables for rollback
     */
    private function recreateTenantTables(): void
    {
        // Recreate tenants table first (parent table)
        if (!Schema::hasTable('tenants')) {
            Schema::create('tenants', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('domain')->nullable();
                $table->string('subdomain')->nullable();
                $table->json('settings')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('trial_ends_at')->nullable();
                $table->timestamp('subscription_ends_at')->nullable();
                $table->timestamps();
                
                $table->index(['domain', 'is_active']);
                $table->index(['subdomain', 'is_active']);
            });
        }

        // Recreate child tables
        if (!Schema::hasTable('tenant_branding')) {
            Schema::create('tenant_branding', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
                
                // Logo and visual assets
                $table->string('primary_logo')->nullable();
                $table->string('secondary_logo')->nullable();
                $table->string('favicon')->nullable();
                $table->string('login_background')->nullable();
                
                // Color scheme
                $table->string('primary_color', 7)->default('#0066cc');
                $table->string('secondary_color', 7)->default('#666666');
                $table->string('accent_color', 7)->default('#0099ff');
                $table->string('success_color', 7)->default('#28a745');
                $table->string('warning_color', 7)->default('#ffc107');
                $table->string('error_color', 7)->default('#dc3545');
                $table->string('neutral_color', 7)->default('#6c757d');
                
                // Typography
                $table->string('primary_font', 100)->default('Inter');
                $table->string('heading_font', 100)->default('Inter');
                $table->decimal('font_scale', 3, 2)->default(1.00);
                
                // Theme settings
                $table->string('default_theme', 20)->default('light');
                $table->boolean('allow_theme_switching')->default(true);
                
                // Custom styling
                $table->text('custom_css')->nullable();
                $table->text('custom_js')->nullable();
                
                // Export branding
                $table->string('export_logo_path')->nullable();
                $table->string('export_watermark_path')->nullable();
                $table->json('letterhead_config')->nullable();
                $table->json('watermark_config')->nullable();
                $table->json('export_font_settings')->nullable();
                
                // Metadata
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tenant_assets')) {
            Schema::create('tenant_assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
                
                $table->string('name'); // Display name
                $table->string('file_path'); // Storage path
                $table->string('file_type'); // MIME type
                $table->bigInteger('file_size'); // Size in bytes
                $table->string('purpose'); // 'logo', 'background', 'export_template', etc.
                $table->json('metadata')->nullable(); // Additional file metadata
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                
                $table->index(['tenant_id', 'purpose', 'is_active']);
            });
        }

        if (!Schema::hasTable('tenant_features')) {
            Schema::create('tenant_features', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
                $table->string('feature_key'); // e.g., 'fleet_management', 'reporting', 'api_access'
                $table->boolean('is_enabled')->default(true);
                $table->json('configuration')->nullable(); // Feature-specific settings
                $table->timestamps();
                
                $table->unique(['tenant_id', 'feature_key']);
            });
        }

        if (!Schema::hasTable('tenant_notification_templates')) {
            Schema::create('tenant_notification_templates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
                $table->string('template_key'); // e.g., 'welcome_email', 'password_reset'
                $table->string('subject');
                $table->text('body_html');
                $table->text('body_text')->nullable();
                $table->json('variables')->nullable(); // Available template variables
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                
                $table->unique(['tenant_id', 'template_key']);
            });
        }
    }

    /**
     * Recreate tenant constraints for rollback
     */
    private function recreateTenantConstraints(): void
    {
        // Add tenant_id back to system_configurations if needed for rollback
        if (Schema::hasTable('system_configurations') && !Schema::hasColumn('system_configurations', 'tenant_id')) {
            Schema::table('system_configurations', function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->constrained()->onDelete('cascade');
                $table->index(['tenant_id', 'category', 'key']);
            });
        }
    }

    /**
     * Find tables that might still have tenant_id columns
     */
    private function findTablesWithTenantId(): array
    {
        // List of tables that might have tenant_id columns
        // This is based on the migration analysis
        return [
            'exports',
            'export_schedules',
            'export_templates',
            'export_audit_logs'
        ];
    }
};