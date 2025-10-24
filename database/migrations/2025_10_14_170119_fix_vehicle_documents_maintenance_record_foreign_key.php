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
        Schema::table('vehicle_documents', function (Blueprint $table) {
            // Drop the existing foreign key constraint
            $table->dropForeign(['maintenance_record_id']);
            
            // Add the correct foreign key constraint referencing maintenance_records table
            $table->foreign('maintenance_record_id')
                  ->references('id')
                  ->on('maintenance_records')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_documents', function (Blueprint $table) {
            // Drop the correct foreign key constraint
            $table->dropForeign(['maintenance_record_id']);
            
            // Add back the original foreign key constraint referencing maintenances table
            $table->foreign('maintenance_record_id')
                  ->references('id')
                  ->on('maintenances')
                  ->onDelete('cascade');
        });
    }
};