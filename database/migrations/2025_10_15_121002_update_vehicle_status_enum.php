<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // First, drop the existing check constraint
        DB::statement("ALTER TABLE vehicles DROP CONSTRAINT IF EXISTS vehicles_status_check");
        
        // Add new check constraint with additional status values
        DB::statement("
            ALTER TABLE vehicles 
            ADD CONSTRAINT vehicles_status_check 
            CHECK (status::text = ANY (ARRAY[
                'ACTIVE'::character varying, 
                'MAINTENANCE'::character varying, 
                'OUT_OF_SERVICE'::character varying, 
                'DISPOSED'::character varying,
                'assigned'::character varying,
                'available'::character varying
            ]::text[]))
        ");
        
        // Update existing ACTIVE vehicles to available (unless they have assignments)
        DB::statement("
            UPDATE vehicles 
            SET status = 'available' 
            WHERE status = 'ACTIVE' 
            AND id NOT IN (
                SELECT DISTINCT vehicle_id 
                FROM vehicle_assignments 
                WHERE status = 'active'
            )
        ");
    }

    public function down(): void
    {
        // Revert assigned and available back to ACTIVE
        DB::statement("UPDATE vehicles SET status = 'ACTIVE' WHERE status IN ('assigned', 'available')");
        
        // Restore original check constraint
        DB::statement("ALTER TABLE vehicles DROP CONSTRAINT IF EXISTS vehicles_status_check");
        DB::statement("
            ALTER TABLE vehicles 
            ADD CONSTRAINT vehicles_status_check 
            CHECK (status::text = ANY (ARRAY[
                'ACTIVE'::character varying, 
                'MAINTENANCE'::character varying, 
                'OUT_OF_SERVICE'::character varying, 
                'DISPOSED'::character varying
            ]::text[]))
        ");
    }
};