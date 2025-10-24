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
        // Only create enum for PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            // Check if enum already exists
            $exists = DB::select("SELECT 1 FROM pg_type WHERE typname = 'asset_condition_enum'");
            if (empty($exists)) {
                DB::statement("CREATE TYPE asset_condition_enum AS ENUM ('SERVICEABLE', 'UNSERVICEABLE', 'MARKED FOR DISPOSAL', 'UNKNOWN')");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("DROP TYPE IF EXISTS asset_condition_enum");
        }
    }
};
