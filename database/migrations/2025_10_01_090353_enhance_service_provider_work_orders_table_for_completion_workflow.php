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
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            // Add on_hold status to existing enum
            $table->dropColumn('status');
        });
        
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            $table->enum('status', ['assigned', 'in_progress', 'on_hold', 'completed', 'cancelled'])
                  ->default('assigned')->after('expected_completion_date');
        });
        
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            // Enhanced completion workflow fields
            $table->json('completion_photos')->nullable()->after('completion_notes');
            $table->text('performance_feedback')->nullable()->after('completion_photos');
            
            // Change quality_rating from enum to integer (1-5 stars)
            $table->dropColumn('quality_rating');
        });
        
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            $table->tinyInteger('quality_rating')->nullable()->comment('1-5 star rating')->after('actual_cost');
        });
        
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            // Add status change tracking
            $table->json('status_history')->nullable()->after('performance_feedback');
            
            // Add overdue tracking
            $table->boolean('is_overdue')->default(false)->after('status_history');
            
            // Add indexes for performance
            $table->index(['status', 'assigned_date']);
            $table->index(['is_overdue']);
            $table->index(['quality_rating']);
            $table->index(['expected_completion_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            // Drop new indexes
            $table->dropIndex(['status', 'assigned_date']);
            $table->dropIndex(['is_overdue']);
            $table->dropIndex(['quality_rating']);
            $table->dropIndex(['expected_completion_date']);
            
            // Remove new columns
            $table->dropColumn([
                'completion_photos',
                'performance_feedback',
                'status_history',
                'is_overdue',
                'quality_rating'
            ]);
        });
        
        // Restore original status enum
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            $table->dropColumn('status');
        });
        
        Schema::table('service_provider_work_orders', function (Blueprint $table) {
            $table->enum('status', ['assigned', 'in_progress', 'completed', 'cancelled'])
                  ->default('assigned')->after('expected_completion_date');
            
            // Restore original quality_rating enum
            $table->enum('quality_rating', ['good', 'average', 'poor'])->nullable()->after('actual_cost');
        });
    }
};
