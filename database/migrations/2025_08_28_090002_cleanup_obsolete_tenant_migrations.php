<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * List of obsolete migration files that should be archived
     */
    private array $obsoleteMigrations = [
        '2014_10_12_000003_create_tenant_branding_system.php',
        '2025_01_08_121000_add_tenant_id_to_users_table.php', 
        '2025_08_11_182735_add_domain_fields_to_tenants_table.php',
        '2025_08_23_120004_create_tenant_branding_table.php'
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Log::info('Starting cleanup of obsolete tenant migration files');
        
        // Create archive directory if it doesn't exist
        $archiveDir = database_path('migrations/archived_tenant_migrations');
        if (!File::exists($archiveDir)) {
            File::makeDirectory($archiveDir, 0755, true);
        }

        $migrationsDir = database_path('migrations');
        $archivedCount = 0;

        foreach ($this->obsoleteMigrations as $migrationFile) {
            $sourcePath = $migrationsDir . '/' . $migrationFile;
            $archivePath = $archiveDir . '/' . $migrationFile;

            if (File::exists($sourcePath)) {
                // Copy to archive directory
                File::copy($sourcePath, $archivePath);
                
                // Remove from main migrations directory
                File::delete($sourcePath);
                
                $archivedCount++;
                Log::info("Archived obsolete migration: {$migrationFile}");
            }
        }

        // Create a README file in the archive directory
        $readmeContent = "# Archived Tenant System Migrations\n\n";
        $readmeContent .= "This directory contains migration files from the old multi-tenant system that was converted to single-tenant.\n\n";
        $readmeContent .= "**Archived on:** " . now()->toDateTimeString() . "\n";
        $readmeContent .= "**Reason:** Single-tenant conversion completed - these migrations are no longer needed\n\n";
        $readmeContent .= "## Archived Files:\n\n";
        
        foreach ($this->obsoleteMigrations as $file) {
            $readmeContent .= "- `{$file}` - Original tenant system migration\n";
        }
        
        $readmeContent .= "\n## Migration Process Files (Kept in main directory):\n\n";
        $readmeContent .= "- `2025_08_28_073315_create_tenant_data_backup_with_validation.php` - Data backup\n";
        $readmeContent .= "- `2025_08_28_074641_migrate_tenant_branding_to_system_branding.php` - Branding migration\n";
        $readmeContent .= "- `2025_08_28_075545_migrate_tenant_configurations_to_global.php` - Config migration\n";
        $readmeContent .= "- `2025_08_28_081645_remove_tenant_id_from_users_table.php` - User table cleanup\n";
        $readmeContent .= "- `2025_08_28_090000_drop_tenant_related_tables.php` - Table cleanup\n";
        $readmeContent .= "- `2025_08_28_090001_remove_remaining_tenant_id_columns.php` - Final cleanup\n";
        $readmeContent .= "- `2025_08_28_090002_cleanup_obsolete_tenant_migrations.php` - This cleanup migration\n\n";
        $readmeContent .= "These migration process files document the conversion from multi-tenant to single-tenant and should be kept for historical reference.\n";

        File::put($archiveDir . '/README.md', $readmeContent);

        Log::info("Cleanup completed: {$archivedCount} obsolete migration files archived");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Log::info('Restoring archived tenant migration files');
        
        $archiveDir = database_path('migrations/archived_tenant_migrations');
        $migrationsDir = database_path('migrations');
        $restoredCount = 0;

        if (File::exists($archiveDir)) {
            foreach ($this->obsoleteMigrations as $migrationFile) {
                $archivePath = $archiveDir . '/' . $migrationFile;
                $targetPath = $migrationsDir . '/' . $migrationFile;

                if (File::exists($archivePath)) {
                    File::copy($archivePath, $targetPath);
                    $restoredCount++;
                    Log::info("Restored migration file: {$migrationFile}");
                }
            }
        }

        Log::info("Restore completed: {$restoredCount} migration files restored");
    }
};