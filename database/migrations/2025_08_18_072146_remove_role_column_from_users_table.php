<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Check if an index exists on a table
     */
    private function indexExists(string $table, string $index): bool
    {
        try {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            
            if ($driver === 'pgsql') {
                $result = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?", [$table, $index]);
                return count($result) > 0;
            } elseif ($driver === 'mysql') {
                $result = $connection->select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$index]);
                return count($result) > 0;
            } elseif ($driver === 'sqlite') {
                $result = $connection->select("SELECT name FROM sqlite_master WHERE type='index' AND name = ?", [$index]);
                return count($result) > 0;
            }
            
            return false;
        } catch (\Exception $e) {
            return false;
        }
    }
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Check if role column exists before trying to drop related indexes
            if (Schema::hasColumn('users', 'role')) {
                // Drop all indexes that reference the role column
                if ($this->indexExists('users', 'users_role_active_idx')) {
                    $table->dropIndex('users_role_active_idx');
                }
                
                if ($this->indexExists('users', 'users_role_idx')) {
                    $table->dropIndex('users_role_idx');
                }
                
                // Drop the default role index (Laravel creates this automatically)
                if ($this->indexExists('users', 'users_role_index')) {
                    $table->dropIndex('users_role_index');
                }
                
                // Drop the column
                $table->dropColumn('role');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role')->nullable(); // Re-add for rollback purposes
                
                // Re-create the indexes if they don't exist
                if (!$this->indexExists('users', 'users_role_active_idx')) {
                    $table->index(['role', 'is_active'], 'users_role_active_idx');
                }
                
                if (!$this->indexExists('users', 'users_role_idx')) {
                    $table->index(['role'], 'users_role_idx');
                }
                
                // Re-create the default role index
                if (!$this->indexExists('users', 'users_role_index')) {
                    $table->index(['role']);
                }
            }
        });
    }
};
