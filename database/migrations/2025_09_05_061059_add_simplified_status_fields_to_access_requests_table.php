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
        Schema::table('access_requests', function (Blueprint $table) {
            // Add simplified status management fields
            $table->text('admin_notes')->nullable()->after('comments');
            $table->timestamp('processed_at')->nullable()->after('admin_notes');
            $table->foreignId('processed_by')->nullable()->after('processed_at')->constrained('users')->onDelete('set null');
            
            // Add index for processed_by for performance
            $table->index(['processed_by', 'processed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('access_requests', function (Blueprint $table) {
            // Drop the index first
            $table->dropIndex(['processed_by', 'processed_at']);
            
            // Drop foreign key constraint
            $table->dropForeign(['processed_by']);
            
            // Drop the columns
            $table->dropColumn(['admin_notes', 'processed_at', 'processed_by']);
        });
    }
};
