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
        Schema::table('activity_log', function (Blueprint $table) {
            // Add comprehensive activity logging fields
            $table->string('activity_type')->after('id')->index(); // booking_created, booking_updated, approval_granted, etc.
            $table->string('model_type')->nullable()->after('activity_type')->index(); // VehicleBooking, Vehicle, Driver, etc.
            $table->unsignedBigInteger('model_id')->nullable()->after('model_type')->index();
            $table->unsignedBigInteger('user_id')->after('model_id')->nullable()->index();
            $table->string('user_name')->after('user_id')->nullable();
            $table->string('user_email')->after('user_name')->nullable();
            $table->text('description')->after('user_email')->nullable();
            $table->json('old_values')->nullable()->after('description');
            $table->json('new_values')->nullable()->after('old_values');
            $table->json('metadata')->nullable()->after('new_values');
            $table->string('ip_address')->nullable()->after('metadata')->index();
            $table->string('user_agent')->nullable()->after('ip_address');
            $table->string('session_id')->nullable()->after('user_agent')->index();
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium')->after('session_id')->index();
            $table->enum('status', ['success', 'failed', 'warning'])->default('success')->after('severity')->index();
            $table->string('reference_id')->nullable()->after('status')->index(); // booking_number, vehicle_registration, etc.
            $table->string('reference_type')->nullable()->after('reference_id')->index(); // booking, vehicle, driver, etc.
            $table->boolean('is_system_generated')->default(false)->after('reference_type')->index();
            $table->timestamp('processed_at')->nullable()->after('is_system_generated')->index();
            $table->json('tags')->nullable()->after('processed_at'); // For categorization and filtering

            // Performance and monitoring fields
            $table->decimal('execution_time_ms', 10, 2)->nullable()->after('tags');
            $table->integer('memory_usage_mb')->nullable()->after('execution_time_ms');
            $table->string('error_message')->nullable()->after('memory_usage_mb');
            $table->text('stack_trace')->nullable()->after('error_message');

            // Audit trail specific fields
            $table->boolean('requires_review')->default(false)->after('stack_trace')->index();
            $table->unsignedBigInteger('reviewed_by')->nullable()->after('requires_review');
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('review_notes')->nullable()->after('reviewed_at');

            // Data retention and compliance
            $table->boolean('is_sensitive')->default(false)->after('review_notes')->index();
            $table->string('data_classification')->nullable()->after('is_sensitive'); // public, internal, confidential, restricted
            $table->timestamp('retention_until')->nullable()->after('data_classification');
            $table->boolean('is_archived')->default(false)->after('retention_until')->index();

            // Foreign key constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('reviewed_by')->references('id')->on('users')->onDelete('set null');

            // Additional indexes for performance
            $table->index(['activity_type', 'created_at']);
            $table->index(['model_type', 'model_id']);
            $table->index(['user_id', 'created_at']);
            $table->index(['severity', 'status']);
            $table->index(['is_sensitive', 'created_at']);
            $table->index(['requires_review', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            // Drop foreign keys first
            $table->dropForeign(['user_id']);
            $table->dropForeign(['reviewed_by']);

            // Drop all added columns
            $table->dropColumn([
                'activity_type',
                'model_type',
                'model_id',
                'user_id',
                'user_name',
                'user_email',
                'description',
                'old_values',
                'new_values',
                'metadata',
                'ip_address',
                'user_agent',
                'session_id',
                'severity',
                'status',
                'reference_id',
                'reference_type',
                'is_system_generated',
                'processed_at',
                'tags',
                'execution_time_ms',
                'memory_usage_mb',
                'error_message',
                'stack_trace',
                'requires_review',
                'reviewed_by',
                'reviewed_at',
                'review_notes',
                'is_sensitive',
                'data_classification',
                'retention_until',
                'is_archived',
            ]);
        });
    }
};
