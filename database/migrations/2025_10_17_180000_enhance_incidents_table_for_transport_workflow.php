<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            // Link incidents to vehicles and assignments
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('assignment_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('trip_id')->nullable()->constrained()->onDelete('cascade');
            
            // Issue categorization
            $table->enum('category', [
                'mechanical',
                'fuel',
                'accident',
                'administrative',
                'logistical',
                'safety',
                'other'
            ])->default('other');
            
            // Transport Officer workflow fields
            $table->foreignId('transport_officer_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('maintenance_officer_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('escalated_at')->nullable();
            
            // Issue impact tracking
            $table->enum('impact_level', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->boolean('requires_backup_vehicle')->default(false);
            $table->foreignId('backup_vehicle_id')->nullable()->constrained('vehicles')->onDelete('set null');
            
            // Resolution tracking
            $table->text('transport_officer_notes')->nullable();
            $table->text('maintenance_notes')->nullable();
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->decimal('actual_cost', 10, 2)->nullable();
            $table->timestamp('repair_started_at')->nullable();
            $table->timestamp('repair_completed_at')->nullable();
            
            // Workflow automation flags
            $table->boolean('auto_updated_assignment')->default(false);
            $table->boolean('auto_updated_vehicle_status')->default(false);
            $table->json('automated_actions')->nullable();
            
            // Add indexes for performance
            $table->index(['vehicle_id', 'status']);
            $table->index(['assignment_id', 'status']);
            $table->index(['category', 'priority']);
            $table->index(['transport_officer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['assignment_id']);
            $table->dropForeign(['trip_id']);
            $table->dropForeign(['transport_officer_id']);
            $table->dropForeign(['maintenance_officer_id']);
            $table->dropForeign(['backup_vehicle_id']);
            
            $table->dropColumn([
                'vehicle_id',
                'assignment_id',
                'trip_id',
                'category',
                'transport_officer_id',
                'maintenance_officer_id',
                'acknowledged_at',
                'escalated_at',
                'impact_level',
                'requires_backup_vehicle',
                'backup_vehicle_id',
                'transport_officer_notes',
                'maintenance_notes',
                'estimated_cost',
                'actual_cost',
                'repair_started_at',
                'repair_completed_at',
                'auto_updated_assignment',
                'auto_updated_vehicle_status',
                'automated_actions'
            ]);
        });
    }
};