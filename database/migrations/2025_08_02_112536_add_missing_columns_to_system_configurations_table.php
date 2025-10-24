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
            // Check if columns exist before adding them
            if (!Schema::hasColumn('system_configurations', 'data_type')) {
                $table->enum('data_type', ['string', 'integer', 'boolean', 'json', 'encrypted', 'file'])
                      ->default('string')
                      ->after('value');
            }

            if (!Schema::hasColumn('system_configurations', 'is_sensitive')) {
                $table->boolean('is_sensitive')->default(false)->after('data_type');
            }

            if (!Schema::hasColumn('system_configurations', 'requires_restart')) {
                $table->boolean('requires_restart')->default(false)->after('is_sensitive');
            }

            if (!Schema::hasColumn('system_configurations', 'is_readonly')) {
                $table->boolean('is_readonly')->default(false)->after('requires_restart');
            }

            if (!Schema::hasColumn('system_configurations', 'description')) {
                $table->text('description')->nullable()->after('is_readonly');
            }

            if (!Schema::hasColumn('system_configurations', 'group_name')) {
                $table->string('group_name', 100)->nullable()->after('description');
            }

            if (!Schema::hasColumn('system_configurations', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('group_name');
            }

            if (!Schema::hasColumn('system_configurations', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('sort_order');
            }

            if (!Schema::hasColumn('system_configurations', 'updated_by')) {
                $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            }

            if (!Schema::hasColumn('system_configurations', 'change_history')) {
                $table->json('change_history')->nullable()->after('updated_by');
            }

            if (!Schema::hasColumn('system_configurations', 'last_validated_at')) {
                $table->timestamp('last_validated_at')->nullable()->after('change_history');
            }

            if (!Schema::hasColumn('system_configurations', 'validation_errors')) {
                $table->text('validation_errors')->nullable()->after('last_validated_at');
            }

            if (!Schema::hasColumn('system_configurations', 'metadata')) {
                $table->json('metadata')->nullable()->after('validation_errors');
            }
        });

        // Add indexes for better performance (skip if they already exist)
        try {
            Schema::table('system_configurations', function (Blueprint $table) {
                $table->unique(['category', 'key'], 'system_configurations_category_key_unique');
                $table->index('category', 'system_configurations_category_index');
                $table->index('group_name', 'system_configurations_group_name_index');
                $table->index('is_sensitive', 'system_configurations_is_sensitive_index');
            });
        } catch (\Exception $e) {
            // Indexes might already exist, continue
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('system_configurations', function (Blueprint $table) {
            // Only drop columns that exist
            $columns = [
                'data_type',
                'is_sensitive',
                'requires_restart',
                'is_readonly',
                'description',
                'group_name',
                'sort_order',
                'created_by',
                'updated_by',
                'change_history',
                'last_validated_at',
                'validation_errors',
                'metadata'
            ];

            $existingColumns = [];
            foreach ($columns as $column) {
                if (Schema::hasColumn('system_configurations', $column)) {
                    $existingColumns[] = $column;
                }
            }

            if (!empty($existingColumns)) {
                $table->dropColumn($existingColumns);
            }
        });
    }
};
