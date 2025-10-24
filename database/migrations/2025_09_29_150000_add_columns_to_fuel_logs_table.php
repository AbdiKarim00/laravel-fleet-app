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
        Schema::table('fuel_logs', function (Blueprint $table) {
            // Add missing columns to fuel_logs table
            if (!Schema::hasColumn('fuel_logs', 'vehicle_id')) {
                $table->foreignId('vehicle_id')->after('id')->constrained('vehicles')->onDelete('cascade');
            }
            
            if (!Schema::hasColumn('fuel_logs', 'driver_id')) {
                $table->foreignId('driver_id')->nullable()->after('vehicle_id')->constrained('drivers')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('fuel_logs', 'date')) {
                $table->date('date')->after('driver_id');
            }
            
            if (!Schema::hasColumn('fuel_logs', 'amount')) {
                $table->decimal('amount', 8, 2)->after('date')->comment('Fuel amount in liters');
            }
            
            if (!Schema::hasColumn('fuel_logs', 'cost')) {
                $table->decimal('cost', 10, 2)->after('amount')->comment('Total cost in currency');
            }
            
            if (!Schema::hasColumn('fuel_logs', 'odometer_reading')) {
                $table->integer('odometer_reading')->nullable()->after('cost')->comment('Vehicle odometer reading at time of fueling');
            }
            
            if (!Schema::hasColumn('fuel_logs', 'fuel_type')) {
                $table->enum('fuel_type', ['petrol', 'diesel', 'electric', 'hybrid'])->default('petrol')->after('odometer_reading');
            }
            
            if (!Schema::hasColumn('fuel_logs', 'station')) {
                $table->string('station')->nullable()->after('fuel_type')->comment('Fuel station name or location');
            }
            
            if (!Schema::hasColumn('fuel_logs', 'notes')) {
                $table->text('notes')->nullable()->after('station');
            }
            
            // Add indexes for better performance
            $table->index(['vehicle_id', 'date'], 'fuel_logs_vehicle_date_idx');
            $table->index(['date'], 'fuel_logs_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fuel_logs', function (Blueprint $table) {
            // Drop indexes first
            $table->dropIndex('fuel_logs_vehicle_date_idx');
            $table->dropIndex('fuel_logs_date_idx');
            
            // Drop foreign key constraints
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['driver_id']);
            
            // Drop columns
            $table->dropColumn([
                'vehicle_id',
                'driver_id', 
                'date',
                'amount',
                'cost',
                'odometer_reading',
                'fuel_type',
                'station',
                'notes'
            ]);
        });
    }
};