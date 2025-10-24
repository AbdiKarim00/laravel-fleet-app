<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pools', function (Blueprint $table) {
            $table->enum('pool_type', ['general', 'executive', 'delivery', 'maintenance', 'emergency'])
                  ->default('general')
                  ->after('location');
            $table->integer('capacity')->nullable()->after('pool_type');
            $table->enum('allocation_strategy', ['first_available', 'closest_location', 'fuel_efficient', 'newest_vehicle', 'load_balancing'])
                  ->default('first_available')
                  ->after('capacity');
            $table->integer('priority_level')->default(1)->after('allocation_strategy');
            $table->boolean('is_active')->default(true)->after('priority_level');
            $table->json('configuration')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('pools', function (Blueprint $table) {
            $table->dropColumn([
                'pool_type',
                'capacity',
                'allocation_strategy',
                'priority_level',
                'is_active',
                'configuration'
            ]);
        });
    }
};