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
        Schema::table('system_configurations', function (Blueprint $table) {
            // Add missing columns that are expected by the application
            if (!Schema::hasColumn('system_configurations', 'group_name')) {
                $table->string('group_name', 100)->nullable()->after('description');
            }
            
            if (!Schema::hasColumn('system_configurations', 'data_type')) {
                $table->enum('data_type', ['string', 'integer', 'boolean', 'json', 'encrypted', 'file'])
                      ->default('string')->after('group_name');
            }
            
            if (!Schema::hasColumn('system_configurations', 'metadata')) {
                $table->json('metadata')->nullable()->after('data_type');
            }
            
            if (!Schema::hasColumn('system_configurations', 'is_readonly')) {
                $table->boolean('is_readonly')->default(false)->after('metadata');
            }
            
            if (!Schema::hasColumn('system_configurations', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('is_readonly');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('system_configurations', function (Blueprint $table) {
            $columnsToRemove = [];
            
            if (Schema::hasColumn('system_configurations', 'group_name')) {
                $columnsToRemove[] = 'group_name';
            }
            if (Schema::hasColumn('system_configurations', 'data_type')) {
                $columnsToRemove[] = 'data_type';
            }
            if (Schema::hasColumn('system_configurations', 'metadata')) {
                $columnsToRemove[] = 'metadata';
            }
            if (Schema::hasColumn('system_configurations', 'is_readonly')) {
                $columnsToRemove[] = 'is_readonly';
            }
            if (Schema::hasColumn('system_configurations', 'sort_order')) {
                $columnsToRemove[] = 'sort_order';
            }
            
            if (!empty($columnsToRemove)) {
                $table->dropColumn($columnsToRemove);
            }
        });
    }
};