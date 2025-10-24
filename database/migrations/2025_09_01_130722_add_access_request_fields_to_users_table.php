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
            // Access request workflow fields (must_change_password already exists)
            $table->boolean('created_from_access_request')->default(false)->after('is_active');
            
            // Emergency access fields
            $table->timestamp('emergency_access_granted_at')->nullable()->after('created_from_access_request');
            $table->timestamp('emergency_access_expires_at')->nullable()->after('emergency_access_granted_at');
            $table->foreignId('original_role_id')->nullable()->constrained('roles')->onDelete('set null')->after('emergency_access_expires_at');
            
            // Additional user information (position and department might already exist, let's check)
            if (!Schema::hasColumn('users', 'position')) {
                $table->string('position')->nullable()->after('department');
            }
            if (!Schema::hasColumn('users', 'cost_center')) {
                $table->string('cost_center')->nullable()->after('position');
            }
            if (!Schema::hasColumn('users', 'employee_id')) {
                $table->string('employee_id')->nullable()->after('cost_center');
            }
            
            // Indexes for performance
            $table->index(['created_from_access_request']);
            $table->index(['emergency_access_expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['original_role_id']);
            $table->dropIndex(['created_from_access_request']);
            $table->dropIndex(['emergency_access_expires_at']);
            
            $table->dropColumn([
                'created_from_access_request',
                'emergency_access_granted_at',
                'emergency_access_expires_at',
                'original_role_id',
            ]);
            
            // Only drop these columns if they exist and were added by this migration
            if (Schema::hasColumn('users', 'position')) {
                $table->dropColumn('position');
            }
            if (Schema::hasColumn('users', 'cost_center')) {
                $table->dropColumn('cost_center');
            }
            if (Schema::hasColumn('users', 'employee_id')) {
                $table->dropColumn('employee_id');
            }
        });
    }
};