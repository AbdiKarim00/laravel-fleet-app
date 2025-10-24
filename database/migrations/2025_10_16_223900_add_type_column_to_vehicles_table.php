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
            if (!Schema::hasColumn('vehicles', 'type')) {
                $table->string('type')->nullable()->after('make_model');
            }
            
            // Also add service_interval_km if it doesn't exist
            if (!Schema::hasColumn('vehicles', 'service_interval_km')) {
                $table->integer('service_interval_km')->default(10000)->after('current_mileage');
            }
            
            // Add insurance_provider if it doesn't exist
            if (!Schema::hasColumn('vehicles', 'insurance_provider')) {
                $table->string('insurance_provider')->nullable()->after('fuel_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['type', 'service_interval_km', 'insurance_provider']);
        });
    }
};