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
        Schema::table('users', function (Blueprint $table) {
            // Add indexes for search performance
            $table->index(['name'], 'users_name_index');
            $table->index(['email'], 'users_email_index');
            $table->index(['department'], 'users_department_index');
            $table->index(['personal_number'], 'users_personal_number_index');
            $table->index(['is_active'], 'users_is_active_index');
            
            // Composite index for common search patterns
            $table->index(['is_active', 'name'], 'users_active_name_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_name_index');
            $table->dropIndex('users_email_index');
            $table->dropIndex('users_department_index');
            $table->dropIndex('users_personal_number_index');
            $table->dropIndex('users_is_active_index');
            $table->dropIndex('users_active_name_index');
        });
    }
};