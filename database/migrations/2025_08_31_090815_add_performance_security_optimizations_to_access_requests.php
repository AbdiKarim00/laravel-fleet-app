<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add rate limiting tracking columns to access_requests
        Schema::table('access_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('access_requests', 'ip_address')) {
                $table->string('ip_address')->nullable()->after('comments');
            }
            if (!Schema::hasColumn('access_requests', 'user_agent')) {
                $table->string('user_agent')->nullable()->after('ip_address');
            }
            if (!Schema::hasColumn('access_requests', 'last_submission_attempt')) {
                $table->timestamp('last_submission_attempt')->nullable()->after('user_agent');
            }
            if (!Schema::hasColumn('access_requests', 'submission_attempts')) {
                $table->integer('submission_attempts')->default(1)->after('last_submission_attempt');
            }
        });

        // Add new indexes for rate limiting
        Schema::table('access_requests', function (Blueprint $table) {
            try {
                $table->index(['ip_address', 'created_at'], 'idx_access_requests_ip_created');
            } catch (\Exception $e) {
                // Index might already exist, skip
            }
            
            try {
                $table->index(['email', 'created_at'], 'idx_access_requests_email_created_new');
            } catch (\Exception $e) {
                // Index might already exist, skip
            }
        });

        // Optimize users table for access request queries
        Schema::table('users', function (Blueprint $table) {
            // Add index for password change tracking
            if (!Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false)->after('password');
            }
            if (!Schema::hasColumn('users', 'password_changed_at')) {
                $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
            }
            if (!Schema::hasColumn('users', 'created_from_access_request_id')) {
                $table->foreignId('created_from_access_request_id')->nullable()->after('password_changed_at');
            }
        });

        // Add indexes for user queries
        Schema::table('users', function (Blueprint $table) {
            $table->index(['email', 'created_at'], 'idx_users_email_created');
            $table->index(['must_change_password'], 'idx_users_password_change');
            $table->index(['created_from_access_request_id'], 'idx_users_access_request');
        });

        // Create rate limiting table
        Schema::create('access_request_rate_limits', function (Blueprint $table) {
            $table->id();
            $table->string('identifier'); // IP or email
            $table->string('type'); // 'ip' or 'email'
            $table->integer('attempts')->default(1);
            $table->timestamp('window_start');
            $table->timestamp('last_attempt');
            $table->timestamps();

            $table->index(['identifier', 'type', 'window_start'], 'idx_rate_limits_lookup');
            $table->index(['last_attempt'], 'idx_rate_limits_cleanup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_request_rate_limits');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_email_created');
            $table->dropIndex('idx_users_password_change');
            $table->dropIndex('idx_users_access_request');
            
            $table->dropColumn([
                'must_change_password',
                'password_changed_at', 
                'created_from_access_request_id'
            ]);
        });

        Schema::table('access_requests', function (Blueprint $table) {
            // Drop only the new indexes we created (if they exist)
            try {
                $table->dropIndex('idx_access_requests_ip_created');
            } catch (\Exception $e) {
                // Index might not exist, skip
            }
            
            try {
                $table->dropIndex('idx_access_requests_email_created_new');
            } catch (\Exception $e) {
                // Index might not exist, skip
            }
            
            // Drop the new columns we added
            $table->dropColumn([
                'ip_address',
                'user_agent',
                'last_submission_attempt',
                'submission_attempts'
            ]);
        });
    }
};