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
            // Add inspection-related columns if they don't exist
            if (!Schema::hasColumn('vehicles', 'last_inspection_date')) {
                $table->date('last_inspection_date')->nullable()->after('next_maintenance_due');
            }
            
            if (!Schema::hasColumn('vehicles', 'next_inspection_due')) {
                $table->date('next_inspection_due')->nullable()->after('last_inspection_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            if (Schema::hasColumn('vehicles', 'last_inspection_date')) {
                $table->dropColumn('last_inspection_date');
            }
            
            if (Schema::hasColumn('vehicles', 'next_inspection_due')) {
                $table->dropColumn('next_inspection_due');
            }
        });
    }
};