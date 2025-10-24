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
        Schema::table('maintenances', function (Blueprint $table) {
            $table->dateTime('scheduled_date')->nullable()->after('maintenance_type');
            $table->dateTime('completed_date')->nullable()->after('scheduled_date');
            $table->string('priority', 20)->default('medium')->after('status');
            $table->decimal('estimated_cost', 10, 2)->nullable()->after('priority');
            $table->decimal('actual_cost', 10, 2)->nullable()->after('estimated_cost');
            $table->integer('estimated_duration')->nullable()->after('actual_cost');
            $table->integer('actual_duration')->nullable()->after('estimated_duration');
            $table->text('notes')->nullable()->after('actual_duration');
            $table->string('service_provider', 255)->nullable()->after('notes');
            $table->string('contact_person', 255)->nullable()->after('service_provider');
            $table->string('contact_phone', 20)->nullable()->after('contact_person');
            $table->text('work_performed')->nullable()->after('contact_phone');
            $table->text('parts_replaced')->nullable()->after('work_performed');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenances', function (Blueprint $table) {
            $table->dropColumn([
                'scheduled_date',
                'completed_date',
                'priority',
                'estimated_cost',
                'actual_cost',
                'estimated_duration',
                'actual_duration',
                'notes',
                'service_provider',
                'contact_person',
                'contact_phone',
                'work_performed',
                'parts_replaced',
                'created_by'
            ]);
        });
    }
};
