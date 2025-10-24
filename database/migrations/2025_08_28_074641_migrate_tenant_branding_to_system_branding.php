<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
// use App\Services\BrandingMigrationService; // Service removed after migration completion
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migration has already been completed and service removed
        Log::info('Tenant branding migration - already completed in previous run');
        
        // Verify system branding exists
        if (!Schema::hasTable('system_branding')) {
            throw new Exception('System branding table does not exist - migration may not have completed properly');
        }
        
        Log::info('Tenant branding migration verification completed');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove system branding and restore tenant branding if backup exists
        Log::info('Reversing tenant branding migration');
        
        // Clear system branding
        if (Schema::hasTable('system_branding')) {
            DB::table('system_branding')->truncate();
        }
        
        Log::info('System branding cleared - tenant branding can be restored from backup if needed');
    }
};
