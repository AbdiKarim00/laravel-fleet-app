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
        Schema::table('service_providers', function (Blueprint $table) {
            // Add indexes for filtering and search
            $table->index(['name']); // For name-based searches
            $table->index(['average_rating']); // For rating filters
            $table->index(['total_jobs']); // For performance metrics
            $table->index(['created_at']); // For date range filtering
            $table->index(['status', 'location']); // Composite index for common filters
        });
        
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            // Add indexes for advanced filtering
            $table->index(['actual_cost']); // For cost range filtering
            $table->index(['assigned_date', 'status']); // For date and status filtering
            $table->index(['service_provider_id', 'assigned_date']); // For provider timeline
            $table->index(['vehicle_id', 'status']); // For vehicle work order tracking
        });
        
        Schema::table('service_provider_documents', function (Blueprint $table) {
            // Add composite indexes for common queries
            $table->index(['service_provider_id', 'document_category', 'is_verified']);
            $table->index(['expiry_date', 'is_verified']); // For expiry notifications
            $table->index(['created_at']); // For document timeline
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_providers', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['average_rating']);
            $table->dropIndex(['total_jobs']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['status', 'location']);
        });
        
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            $table->dropIndex(['actual_cost']);
            $table->dropIndex(['assigned_date', 'status']);
            $table->dropIndex(['service_provider_id', 'assigned_date']);
            $table->dropIndex(['vehicle_id', 'status']);
        });
        
        Schema::table('service_provider_documents', function (Blueprint $table) {
            $table->dropIndex(['service_provider_id', 'document_category', 'is_verified']);
            $table->dropIndex(['expiry_date', 'is_verified']);
            $table->dropIndex(['created_at']);
        });
    }
};
