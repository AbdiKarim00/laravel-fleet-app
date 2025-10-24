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
        Schema::table('system_configurations', function (Blueprint $table) {
            // Add the missing change_history column
            if (!Schema::hasColumn('system_configurations', 'change_history')) {
                $table->json('change_history')->nullable()->after('updated_by');
            }
            
            // Also add created_by if it's missing
            if (!Schema::hasColumn('system_configurations', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('sort_order');
            }
            
            // Add last_validated_at if it's missing
            if (!Schema::hasColumn('system_configurations', 'last_validated_at')) {
                $table->timestamp('last_validated_at')->nullable()->after('change_history');
            }
            
            // Add validation_errors if it's missing
            if (!Schema::hasColumn('system_configurations', 'validation_errors')) {
                $table->text('validation_errors')->nullable()->after('last_validated_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('system_configurations', function (Blueprint $table) {
            $table->dropColumn([
                'change_history',
                'created_by',
                'last_validated_at',
                'validation_errors'
            ]);
        });
    }
};