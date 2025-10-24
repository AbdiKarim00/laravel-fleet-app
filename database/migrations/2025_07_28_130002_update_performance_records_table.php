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
        Schema::table('performance_records', function (Blueprint $table) {
            // Add new columns for comprehensive performance tracking (only missing ones)
            $table->string('subcategory')->nullable()->after('category');
            $table->string('title')->after('type');
            $table->datetime('incident_date')->nullable()->after('date');
            $table->string('location')->nullable()->after('incident_date');
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('set null')->after('location');
            $table->text('witness_names')->nullable()->after('vehicle_id');
            $table->string('police_report_number')->nullable()->after('witness_names');
            $table->string('insurance_claim_number')->nullable()->after('police_report_number');
            $table->decimal('cost_impact', 10, 2)->nullable()->after('insurance_claim_number');
            $table->text('corrective_action')->nullable()->after('cost_impact');
            $table->boolean('follow_up_required')->default(false)->after('corrective_action');
            $table->date('follow_up_date')->nullable()->after('follow_up_required');
            $table->integer('performance_points')->default(0)->after('follow_up_date');
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open')->after('performance_points');
            $table->timestamp('resolved_at')->nullable()->after('status');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->onDelete('set null')->after('resolved_at');
            $table->text('resolution_notes')->nullable()->after('resolved_by');
            
            // Update recorded_by to be a foreign key
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->onDelete('set null')->after('resolution_notes');

            // Add indexes for better performance
            $table->index(['driver_id', 'category']);
            $table->index(['driver_id', 'severity']);
            $table->index(['incident_date', 'category']);
            $table->index(['status', 'follow_up_required']);
            $table->index('performance_points');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('performance_records', function (Blueprint $table) {
            $table->dropColumn([
                'subcategory',
                'title',
                'incident_date',
                'location',
                'vehicle_id',
                'witness_names',
                'police_report_number',
                'insurance_claim_number',
                'cost_impact',
                'corrective_action',
                'follow_up_required',
                'follow_up_date',
                'performance_points',
                'status',
                'resolved_at',
                'resolved_by',
                'resolution_notes',
                'recorded_by_id',
            ]);
        });
    }
};