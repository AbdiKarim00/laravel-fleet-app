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
        Schema::table('audit_logs', function (Blueprint $table) {
            // Drop the foreign key constraint first
            $table->dropForeign(['user_id']);
            
            // Change user_id from foreignId to string to handle string user IDs like 'TRP001'
            $table->string('user_id', 50)->nullable()->change();
            
            // Re-add index for performance only if it doesn't exist
            if (!Schema::hasIndex('audit_logs', 'audit_logs_user_id_index')) {
                $table->index(['user_id']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            // Drop the index if it exists
            if (Schema::hasIndex('audit_logs', 'audit_logs_user_id_index')) {
                $table->dropIndex(['user_id']);
            }
            
            // Change back to foreignId
            $table->foreignId('user_id')->nullable()->change();
            
            // Re-add foreign key constraint
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }
};