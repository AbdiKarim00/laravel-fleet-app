<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;

class TestDataValidator
{
    /**
     * Generate checksums for data integrity validation
     */
    public function generateDataChecksums(): array
    {
        $checksums = [];
        
        // Generate checksums for critical tables
        $tables = [
            'users',
            'system_configurations', 
            'system_branding',
            'exports',
            'vehicles',
            'drivers',
            'projects',
            'pools'
        ];
        
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $checksums[$table] = $this->generateTableChecksum($table);
            }
        }
        
        return $checksums;
    }
    
    /**
     * Validate data integrity using checksums
     */
    public function validateDataIntegrity(array $beforeChecksums, array $afterChecksums): array
    {
        $results = [];
        
        foreach ($beforeChecksums as $table => $beforeChecksum) {
            $afterChecksum = $afterChecksums[$table] ?? null;
            
            $results[$table] = [
                'before' => $beforeChecksum,
                'after' => $afterChecksum,
                'integrity_maintained' => $this->compareChecksums($beforeChecksum, $afterChecksum, $table),
                'record_count_before' => $beforeChecksum['count'],
                'record_count_after' => $afterChecksum['count'] ?? 0
            ];
        }
        
        return $results;
    }
    
    /**
     * Validate foreign key constraints
     */
    public function validateForeignKeyConstraints(): array
    {
        $results = [];
        
        // Check for orphaned records after tenant removal
        $constraints = [
            'users' => [
                'role_id' => 'roles'
            ],
            'exports' => [
                'user_id' => 'users'
            ],
            'assignments' => [
                'user_id' => 'users',
                'vehicle_id' => 'vehicles',
                'driver_id' => 'drivers'
            ]
        ];
        
        foreach ($constraints as $table => $foreignKeys) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            
            foreach ($foreignKeys as $foreignKey => $referencedTable) {
                if (!Schema::hasTable($referencedTable)) {
                    continue;
                }
                
                $orphanedCount = DB::table($table)
                    ->leftJoin($referencedTable, "$table.$foreignKey", '=', "$referencedTable.id")
                    ->whereNotNull("$table.$foreignKey")
                    ->whereNull("$referencedTable.id")
                    ->count();
                
                $results["$table.$foreignKey"] = [
                    'orphaned_records' => $orphanedCount,
                    'constraint_valid' => $orphanedCount === 0
                ];
            }
        }
        
        return $results;
    }
    
    /**
     * Validate that tenant-related columns are removed
     */
    public function validateTenantColumnsRemoved(): array
    {
        $results = [];
        
        try {
            // Get table names based on database driver
            $connection = DB::connection();
            $driver = $connection->getDriverName();
            
            if ($driver === 'sqlite') {
                $tables = $connection->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
                $tableNames = array_map(function($table) {
                    return $table->name;
                }, $tables);
            } elseif ($driver === 'pgsql') {
                $tables = $connection->select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");
                $tableNames = array_map(function($table) {
                    return $table->tablename;
                }, $tables);
            } else {
                // MySQL/MariaDB
                $tables = Schema::getAllTables();
                $databaseName = config('database.connections.' . config('database.default') . '.database');
                $tableNames = array_map(function($table) use ($databaseName, $driver) {
                    if ($driver === 'mysql') {
                        return $table->{'Tables_in_' . $databaseName};
                    }
                    return $table->table_name ?? $table->TABLE_NAME;
                }, $tables);
            }
            
            foreach ($tableNames as $tableName) {
                try {
                    if (Schema::hasColumn($tableName, 'tenant_id')) {
                        $results[$tableName] = [
                            'has_tenant_id' => true,
                            'removal_required' => true
                        ];
                    } else {
                        $results[$tableName] = [
                            'has_tenant_id' => false,
                            'removal_required' => false
                        ];
                    }
                } catch (\Exception $e) {
                    // Skip tables that can't be checked
                    $results[$tableName] = [
                        'has_tenant_id' => false,
                        'removal_required' => false,
                        'error' => 'Could not check table: ' . $e->getMessage()
                    ];
                }
            }
        } catch (\Exception $e) {
            $results['error'] = 'Could not retrieve table list: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Validate that tenant-related tables are removed
     */
    public function validateTenantTablesRemoved(): array
    {
        $tenantTables = [
            'tenants',
            'tenant_branding',
            'tenant_assets',
            'tenant_features',
            'tenant_notification_templates'
        ];
        
        $results = [];
        
        foreach ($tenantTables as $table) {
            $results[$table] = [
                'exists' => Schema::hasTable($table),
                'should_be_removed' => true,
                'removal_successful' => !Schema::hasTable($table)
            ];
        }
        
        return $results;
    }
    
    /**
     * Generate checksum for a specific table
     */
    private function generateTableChecksum(string $table): array
    {
        $count = DB::table($table)->count();
        
        if ($count === 0) {
            return [
                'count' => 0,
                'checksum' => null,
                'sample_ids' => []
            ];
        }
        
        // Get sample of record IDs for validation
        $sampleIds = DB::table($table)
            ->select('id')
            ->orderBy('id')
            ->limit(10)
            ->pluck('id')
            ->toArray();
        
        // Generate simple checksum based on count and sample IDs
        $checksum = md5($count . implode(',', $sampleIds));
        
        return [
            'count' => $count,
            'checksum' => $checksum,
            'sample_ids' => $sampleIds
        ];
    }
    
    /**
     * Compare checksums allowing for expected changes
     */
    private function compareChecksums(array $before, array $after, string $table): bool
    {
        // For tables that should maintain exact data (like users, vehicles, etc.)
        $exactMatchTables = ['users', 'vehicles', 'drivers', 'projects', 'pools'];
        
        if (in_array($table, $exactMatchTables)) {
            return $before['checksum'] === $after['checksum'];
        }
        
        // For configuration tables, allow changes but validate count
        if ($table === 'system_configurations') {
            // Count might change due to deduplication, but should not be zero
            return $after['count'] > 0;
        }
        
        // For branding table, expect data migration
        if ($table === 'system_branding') {
            return $after['count'] >= 1; // Should have at least one global branding record
        }
        
        // Default: expect same count
        return $before['count'] === $after['count'];
    }
}