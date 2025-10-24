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
        Schema::table('vehicles', function (Blueprint $table) {
            // Add status column if it doesn't exist
            if (!Schema::hasColumn('vehicles', 'status')) {
                $table->enum('status', ['ACTIVE', 'MAINTENANCE', 'OUT_OF_SERVICE', 'DISPOSED'])->default('ACTIVE');
            }
            
            // Add condition column if it doesn't exist
            if (!Schema::hasColumn('vehicles', 'condition')) {
                $table->enum('condition', ['EXCELLENT', 'GOOD', 'FAIR', 'POOR', 'UNKNOWN'])->default('UNKNOWN');
            }
            
            // Add other missing columns that might be needed
            if (!Schema::hasColumn('vehicles', 'last_maintenance_date')) {
                $table->date('last_maintenance_date')->nullable();
            }
            
            if (!Schema::hasColumn('vehicles', 'next_maintenance_due')) {
                $table->date('next_maintenance_due')->nullable();
            }
            
            if (!Schema::hasColumn('vehicles', 'current_mileage')) {
                $table->integer('current_mileage')->default(0);
            }
            
            if (!Schema::hasColumn('vehicles', 'next_service_mileage')) {
                $table->integer('next_service_mileage')->nullable();
            }
            
            if (!Schema::hasColumn('vehicles', 'fuel_type')) {
                $table->string('fuel_type')->nullable();
            }
            
            if (!Schema::hasColumn('vehicles', 'transmission_type')) {
                $table->string('transmission_type')->nullable();
            }
            
            if (!Schema::hasColumn('vehicles', 'color')) {
                $table->string('color')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // We don't want to drop columns in case other parts of the application depend on them
        // This is a safer approach to avoid breaking the application
        // If you need to rollback, you can create a new migration to remove these columns
    }
};
