<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->enum('status', ['available', 'assigned', 'on_leave', 'suspended', 'terminated'])
                  ->default('available')
                  ->after('is_active');
            $table->foreignId('current_vehicle_id')->nullable()->constrained('vehicles')->onDelete('set null');
            $table->index(['status', 'is_active']);
            $table->index('current_vehicle_id');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropForeign(['current_vehicle_id']);
            $table->dropColumn(['status', 'current_vehicle_id']);
        });
    }
};