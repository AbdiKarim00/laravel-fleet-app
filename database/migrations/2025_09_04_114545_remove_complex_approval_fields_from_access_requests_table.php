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
            // Remove complex approval fields - simplified to admin-only approval
            $table->dropColumn([
                'security_clearance_required',
                'background_check_required',
                'manager_approval_required',
                'security_team_approval_required',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('access_requests', function (Blueprint $table) {
            // Restore the columns if rollback is needed
            $table->enum('security_clearance_required', ['none', 'basic', 'confidential', 'secret', 'top_secret'])->default('none');
            $table->boolean('background_check_required')->default(false);
            $table->boolean('manager_approval_required')->default(true);
            $table->boolean('security_team_approval_required')->default(false);
        });
    }
};
