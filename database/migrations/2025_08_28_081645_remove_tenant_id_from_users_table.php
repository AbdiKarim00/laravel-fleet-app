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
            // Check if tenant_id column exists before trying to drop related constraints
            if (Schema::hasColumn('users', 'tenant_id')) {
                // Drop the index first if it exists
                if ($this->indexExists('users', 'users_tenant_id_is_active_index')) {
                    $table->dropIndex('users_tenant_id_is_active_index');
                }
                
                // Try to drop the foreign key constraint if it exists
                try {
                    $table->dropForeign(['tenant_id']);
                } catch (\Exception $e) {
                    // Foreign key might not exist, continue
                }
                
                // Drop the tenant_id column
                $table->dropColumn('tenant_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add back the tenant_id column if it doesn't exist
            if (!Schema::hasColumn('users', 'tenant_id')) {
                $table->foreignId('tenant_id')->nullable()->constrained()->onDelete('cascade');
                
                // Add back the index if it doesn't exist
                if (!$this->indexExists('users', 'users_tenant_id_is_active_index')) {
                    $table->index(['tenant_id', 'is_active']);
                }
            }
        });
    }
};