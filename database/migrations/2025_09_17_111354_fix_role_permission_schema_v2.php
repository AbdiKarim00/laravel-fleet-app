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
        // Drop existing pivot tables if they exist
        Schema::dropIfExists('model_has_permissions');
        
        // Drop existing model_has_roles table if it exists
        if (Schema::hasTable('model_has_roles')) {
            // First, drop any existing foreign key constraints
            try {
                DB::statement('ALTER TABLE model_has_roles DROP CONSTRAINT IF EXISTS model_has_roles_role_id_foreign');
            } catch (\Exception $e) {
                // Ignore if the constraint doesn't exist
            }
            
            // Drop the table to recreate it
            Schema::dropIfExists('model_has_roles');
        }
        
        // Create new model_has_roles table
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            
            $table->index(['model_id', 'model_type']);
            
            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->onDelete('cascade');
                
            $table->primary(['role_id', 'model_id', 'model_type']);
        });

        // Drop existing role_has_permissions table if it exists
        if (Schema::hasTable('role_has_permissions')) {
            // First, drop any existing foreign key constraints
            try {
                DB::statement('ALTER TABLE role_has_permissions DROP CONSTRAINT IF EXISTS role_has_permissions_role_id_foreign');
                DB::statement('ALTER TABLE role_has_permissions DROP CONSTRAINT IF EXISTS role_has_permissions_permission_id_foreign');
            } catch (\Exception $e) {
                // Ignore if the constraints don't exist
            }
            
            // Drop the table to recreate it
            Schema::dropIfExists('role_has_permissions');
        }
        
        // Create role_has_permissions table
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');

            $table->foreign('permission_id')
                ->references('id')
                ->on('permissions')
                ->onDelete('cascade');

            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->onDelete('cascade');

            $table->primary(['permission_id', 'role_id']);
        });
        
        // Create model_has_permissions table
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            
            $table->index(['model_id', 'model_type']);
            
            $table->foreign('permission_id')
                ->references('id')
                ->on('permissions')
                ->onDelete('cascade');
                
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
        
        // Add missing columns to roles table if they don't exist
        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table) {
                if (!Schema::hasColumn('roles', 'guard_name')) {
                    $table->string('guard_name')->default('web')->after('name');
                }
                
                if (!Schema::hasColumn('roles', 'created_at')) {
                    $table->timestamps();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the pivot tables in reverse order
        Schema::dropIfExists('model_has_permissions');
        
        // Drop role_has_permissions table
        if (Schema::hasTable('role_has_permissions')) {
            Schema::table('role_has_permissions', function (Blueprint $table) {
                $table->dropForeign(['role_id']);
                $table->dropForeign(['permission_id']);
            });
            Schema::dropIfExists('role_has_permissions');
        }
        
        // Drop model_has_roles table
        if (Schema::hasTable('model_has_roles')) {
            Schema::table('model_has_roles', function (Blueprint $table) {
                $table->dropForeign(['role_id']);
            });
            Schema::dropIfExists('model_has_roles');
        }
        
        // Recreate the original model_has_roles table structure
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
        
        // Recreate the original role_has_permissions table structure
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }
};
