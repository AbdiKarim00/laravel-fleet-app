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
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
            $table->foreignId('created_from_access_request_id')->nullable()->constrained('access_requests')->onDelete('set null')->after('password_changed_at');
            
            // Index for password change tracking queries
            $table->index(['must_change_password']);
            $table->index(['created_from_access_request_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['created_from_access_request_id']);
            $table->dropIndex(['must_change_password']);
            $table->dropIndex(['created_from_access_request_id']);
            $table->dropColumn(['must_change_password', 'password_changed_at', 'created_from_access_request_id']);
        });
    }
};
