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
        // Drop the existing constraint first
        DB::statement('ALTER TABLE assignments DROP CONSTRAINT IF EXISTS assignments_status_check');

        // Add new constraint with fleet management terminology including closure statuses
        DB::statement("ALTER TABLE assignments ADD CONSTRAINT assignments_status_check CHECK (status IN ('active', 'completed', 'requested', 'cancelled', 'planning', 'pending_closure', 'closed', 'requires_review'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the new constraint
        DB::statement('ALTER TABLE assignments DROP CONSTRAINT IF EXISTS assignments_status_check');

        // Restore original constraint
        DB::statement("ALTER TABLE assignments ADD CONSTRAINT assignments_status_check CHECK (status IN ('active', 'completed', 'requested', 'cancelled', 'planning'))");
    }
};
