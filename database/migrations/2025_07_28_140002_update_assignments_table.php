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
        Schema::table('assignments', function (Blueprint $table) {
            // Add new columns for comprehensive assignment management
            $table->datetime('start_date')->nullable()->after('assigned_at');
            $table->datetime('end_date')->nullable()->after('unassigned_at');
            $table->datetime('expected_end_date')->nullable()->after('end_date');
            $table->string('purpose')->nullable()->after('expected_end_date');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent', 'emergency'])->default('normal')->after('purpose');
            $table->enum('status', ['active', 'ended', 'cancelled'])->default('active')->after('priority');
            $table->text('notes')->nullable()->after('status');
            $table->string('end_reason')->nullable()->after('notes');
            $table->text('end_notes')->nullable()->after('end_reason');
            $table->integer('initial_mileage')->nullable()->after('end_notes');
            $table->integer('final_mileage')->nullable()->after('initial_mileage');
            $table->integer('fuel_level_start')->nullable()->after('final_mileage');
            $table->integer('fuel_level_end')->nullable()->after('fuel_level_start');
            $table->text('condition_notes')->nullable()->after('fuel_level_end');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->onDelete('set null')->after('condition_notes');
            $table->foreignId('ended_by')->nullable()->constrained('users')->onDelete('set null')->after('assigned_by');

            // Add indexes for better performance
            $table->index(['status', 'start_date']);
            $table->index(['driver_id', 'status']);
            $table->index(['vehicle_id', 'status']);
            $table->index(['priority', 'status']);
            $table->index('expected_end_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn([
                'start_date',
                'end_date',
                'expected_end_date',
                'purpose',
                'priority',
                'status',
                'notes',
                'end_reason',
                'end_notes',
                'initial_mileage',
                'final_mileage',
                'fuel_level_start',
                'fuel_level_end',
                'condition_notes',
                'assigned_by',
                'ended_by',
            ]);
        });
    }
};