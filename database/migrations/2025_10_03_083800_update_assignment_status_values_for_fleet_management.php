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

        // Update existing data to use new status values
        DB::table('assignments')->where('status', 'active')->update(['status' => 'assigned']);
        DB::table('assignments')->where('status', 'ended')->update(['status' => 'completed']);
        DB::table('assignments')->where('status', 'cancelled')->update(['status' => 'terminated']);
        DB::table('assignments')->where('status', 'requested')->update(['status' => 'pending']);
        DB::table('assignments')->where('status', 'planning')->update(['status' => 'pending']);

        // Add new constraint with fleet management terminology
        DB::statement("ALTER TABLE assignments ADD CONSTRAINT assignments_status_check CHECK (status IN ('assigned', 'completed', 'terminated', 'suspended', 'pending'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert data back to old status values
        DB::table('assignments')->where('status', 'assigned')->update(['status' => 'active']);
        DB::table('assignments')->where('status', 'completed')->update(['status' => 'ended']);
        DB::table('assignments')->where('status', 'terminated')->update(['status' => 'cancelled']);
        DB::table('assignments')->where('status', 'pending')->update(['status' => 'requested']);

        // Drop the new constraint
        DB::statement('ALTER TABLE assignments DROP CONSTRAINT IF EXISTS assignments_status_check');

        // Restore original constraint
        DB::statement("ALTER TABLE assignments ADD CONSTRAINT assignments_status_check CHECK (status IN ('active', 'ended', 'cancelled', 'requested', 'planning'))");
    }
};