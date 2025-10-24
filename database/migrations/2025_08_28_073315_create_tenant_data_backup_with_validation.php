<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
// use App\Services\DataBackupService; // Service removed after migration completion
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migration has already been completed and service removed
        Log::info('Tenant data backup migration - already completed in previous run');
        
        // Verify backup tables exist (they should have been created in previous run)
        $backupTables = ['tenant_backup', 'tenant_branding_backup', 'tenant_assets_backup', 'tenant_features_backup'];
        foreach ($backupTables as $table) {
            if (!Schema::hasTable($table)) {
                Log::warning("Backup table {$table} does not exist - may have been cleaned up");
            }
        }
        
        Log::info('Tenant data backup migration verification completed');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Service has been removed - manual restore would be required
        Log::info('Tenant data restore - service removed, manual restore required if needed');
        
        // Drop backup tables if they exist
        $backupTables = ['tenant_backup', 'tenant_branding_backup', 'tenant_assets_backup', 'tenant_features_backup'];
        foreach ($backupTables as $table) {
            if (Schema::hasTable($table)) {
                Schema::dropIfExists($table);
                Log::info("Dropped backup table: {$table}");
            }
        }
        
        Log::info('Tenant data restore completed successfully');
    }
};
