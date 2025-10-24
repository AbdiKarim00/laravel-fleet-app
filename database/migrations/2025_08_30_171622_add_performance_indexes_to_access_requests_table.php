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
        Schema::table('access_requests', function (Blueprint $table) {
            // Composite indexes for duplicate checking (Requirements 1.1, 1.2, 1.3)
            $table->index(['email', 'status'], 'idx_access_requests_email_status');
            $table->index(['personal_number', 'status'], 'idx_access_requests_personal_number_status');
            
            // Index for admin dashboard filtering and sorting (Requirements 4.1, 4.6)
            $table->index(['status', 'created_at'], 'idx_access_requests_status_created');
            $table->index(['reviewed_by', 'reviewed_at'], 'idx_access_requests_reviewed');
            
            // Index for department-based filtering
            $table->index(['department', 'status'], 'idx_access_requests_department_status');
            
            // Index for role-based filtering
            $table->index(['requested_role', 'status'], 'idx_access_requests_role_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('access_requests', function (Blueprint $table) {
            $table->dropIndex('idx_access_requests_email_status');
            $table->dropIndex('idx_access_requests_personal_number_status');
            $table->dropIndex('idx_access_requests_status_created');
            $table->dropIndex('idx_access_requests_reviewed');
            $table->dropIndex('idx_access_requests_department_status');
            $table->dropIndex('idx_access_requests_role_status');
        });
    }
};
