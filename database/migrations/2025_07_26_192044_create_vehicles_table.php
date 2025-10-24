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
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number')->unique();
            $table->string('engine_number')->nullable();
            $table->string('chassis_number')->nullable();
            $table->string('make_model')->nullable();
            $table->integer('year_of_purchase')->nullable();
            $table->string('financed_by')->nullable();
            $table->string('tag_number')->nullable();
            $table->string('pv_number')->nullable();
            $table->string('original_location')->nullable();
            $table->string('current_location')->nullable();
            $table->date('replacement_date')->nullable();
            $table->decimal('amount', 15, 2)->nullable();
            $table->decimal('depreciation_rate', 15, 2)->nullable();
            $table->decimal('annual_depreciation', 15, 2)->nullable();
            $table->decimal('accumulated_depreciation', 15, 2)->nullable();
            $table->decimal('net_book_value', 15, 2)->nullable();
            $table->date('date_of_disposal')->nullable();
            $table->decimal('disposal_value', 15, 2)->nullable();
            $table->string('responsible_officer')->nullable();
            $table->boolean('has_log_book')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('pool_id')->nullable();
            $table->foreignId('driver_id')->nullable();
            $table->foreignId('project_id')->nullable();
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('driver_id')->references('id')->on('drivers');
            $table->foreign('pool_id')->references('id')->on('pools');
            $table->foreign('project_id')->references('id')->on('projects');
            
            // Indexes
            $table->index(['project_id']);
        });
        
        // Add asset_condition column - enum for PostgreSQL, string for others
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE vehicles ADD COLUMN asset_condition asset_condition_enum DEFAULT \'UNKNOWN\'');
        } else {
            Schema::table('vehicles', function (Blueprint $table) {
                $table->string('asset_condition')->default('UNKNOWN');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
