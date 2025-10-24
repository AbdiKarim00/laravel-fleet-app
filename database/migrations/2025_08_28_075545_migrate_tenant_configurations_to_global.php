<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
// use App\Services\ConfigurationMigrationService; // Service removed after migration completion
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migration has already been completed and service removed
        Log::info('Tenant configuration migration - already completed in previous run');
        
        // Verify tenant_id column has been removed from system_configurations
        if (Schema::hasColumn('system_configurations', 'tenant_id')) {
            throw new Exception('tenant_id column still exists in system_configurations - migration may not have completed properly');
        }
        
        Log::info('Tenant configuration migration verification completed');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Add tenant_id column back to system_configurations table
        Log::info('Reversing tenant configuration migration');
        
        if (!Schema::hasColumn('system_configurations', 'tenant_id')) {
            Schema::table('system_configurations', function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->constrained()->onDelete('cascade');
                $table->index(['tenant_id', 'category', 'key']);
            });
        }
        
        Log::info('Added tenant_id column back to system_configurations table');
    }
};
