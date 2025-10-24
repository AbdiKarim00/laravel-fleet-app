<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckSchemaSeeder extends Seeder
{
    public function run()
    {
        if (!Schema::hasTable('users')) {
            echo "Users table does not exist!\n";
            return;
        }

        // Check users table columns
        echo "\n=== Users Table Structure ===\n";
        $columns = DB::select('SELECT column_name, data_type, is_nullable, column_default 
                             FROM information_schema.columns 
                             WHERE table_name = ?', ['users']);
        
        foreach ($columns as $column) {
            echo sprintf("%-25s %-20s %-5s %s\n", 
                $column->column_name, 
                $column->data_type, 
                $column->is_nullable === 'YES' ? 'NULL' : 'NOT NULL',
                $column->column_default ? "DEFAULT {$column->column_default}" : ''
            );
        }

        // Check roles table if exists
        if (Schema::hasTable('roles')) {
            echo "\n=== Roles Table Structure ===\n";
            $columns = DB::select('SELECT column_name, data_type, is_nullable, column_default 
                                 FROM information_schema.columns 
                                 WHERE table_name = ?', ['roles']);
            
            foreach ($columns as $column) {
                echo sprintf("%-25s %-20s %-5s %s\n", 
                    $column->column_name, 
                    $column->data_type, 
                    $column->is_nullable === 'YES' ? 'NULL' : 'NOT NULL',
                    $column->column_default ? "DEFAULT {$column->column_default}" : ''
                );
            }
        }

        // Check model_has_roles table if exists
        if (Schema::hasTable('model_has_roles')) {
            echo "\n=== Model Has Roles Table Structure ===\n";
            $columns = DB::select('SELECT column_name, data_type, is_nullable, column_default 
                                 FROM information_schema.columns 
                                 WHERE table_name = ?', ['model_has_roles']);
            
            foreach ($columns as $column) {
                echo sprintf("%-25s %-20s %-5s %s\n", 
                    $column->column_name, 
                    $column->data_type, 
                    $column->is_nullable === 'YES' ? 'NULL' : 'NOT NULL',
                    $column->column_default ? "DEFAULT {$column->column_default}" : ''
                );
            }

            // Check foreign keys
            echo "\n=== Model Has Roles Foreign Keys ===\n";
            $fks = DB::select("
                SELECT
                    tc.constraint_name, 
                    kcu.column_name, 
                    ccu.table_name AS foreign_table_name,
                    ccu.column_name AS foreign_column_name 
                FROM 
                    information_schema.table_constraints AS tc 
                    JOIN information_schema.key_column_usage AS kcu
                      ON tc.constraint_name = kcu.constraint_name
                      AND tc.table_schema = kcu.table_schema
                    JOIN information_schema.constraint_column_usage AS ccu
                      ON ccu.constraint_name = tc.constraint_name
                      AND ccu.table_schema = tc.table_schema
                WHERE tc.constraint_type = 'FOREIGN KEY' AND tc.table_name = 'model_has_roles';
            ");

            foreach ($fks as $fk) {
                echo sprintf("%s.%s -> %s.%s\n", 
                    'model_has_roles',
                    $fk->column_name,
                    $fk->foreign_table_name,
                    $fk->foreign_column_name
                );
            }
        }

        // Check for role_user pivot table (common in Laravel)
        if (Schema::hasTable('role_user')) {
            echo "\n=== Role User Pivot Table Structure ===\n";
            $columns = DB::select('SELECT column_name, data_type, is_nullable, column_default 
                                 FROM information_schema.columns 
                                 WHERE table_name = ?', ['role_user']);
            
            foreach ($columns as $column) {
                echo sprintf("%-25s %-20s %-5s %s\n", 
                    $column->column_name, 
                    $column->data_type, 
                    $column->is_nullable === 'YES' ? 'NULL' : 'NOT NULL',
                    $column->column_default ? "DEFAULT {$column->column_default}" : ''
                );
            }
        }

        // Check for permissions tables
        if (Schema::hasTable('permissions')) {
            echo "\n=== Permissions Table Structure ===\n";
            $columns = DB::select('SELECT column_name, data_type, is_nullable, column_default 
                                 FROM information_schema.columns 
                                 WHERE table_name = ?', ['permissions']);
            
            foreach ($columns as $column) {
                echo sprintf("%-25s %-20s %-5s %s\n", 
                    $column->column_name, 
                    $column->data_type, 
                    $column->is_nullable === 'YES' ? 'NULL' : 'NOT NULL',
                    $column->column_default ? "DEFAULT {$column->column_default}" : ''
                );
            }
        }

        echo "\n=== Current Users ===\n";
        $users = DB::table('users')
            ->select('id', 'name', 'email', 'personal_number', 'role_id', 'is_active')
            ->get();
        
        if ($users->isEmpty()) {
            echo "No users found in the database.\n";
        } else {
            foreach ($users as $user) {
                $role = $user->role_id ? DB::table('roles')->find($user->role_id) : null;
                echo sprintf("%-5d %-25s %-30s %-10s %s\n", 
                    $user->id,
                    $user->name,
                    $user->email,
                    $user->personal_number ?: 'N/A',
                    $role ? $role->name : 'No Role'
                );
            }
        }

        echo "\n=== Current Roles ===\n";
        if (Schema::hasTable('roles')) {
            $roles = DB::table('roles')->get();
            if ($roles->isEmpty()) {
                echo "No roles found in the database.\n";
            } else {
                foreach ($roles as $role) {
                    echo sprintf("%-5d %-30s %s\n", 
                        $role->id,
                        $role->name,
                        $role->description ?: ''
                    );
                }
            }
        }
    }
}
