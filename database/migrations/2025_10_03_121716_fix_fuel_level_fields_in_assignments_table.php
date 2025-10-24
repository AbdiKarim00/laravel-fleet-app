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
        Schema::table('assignments', function (Blueprint $table) {
            // Change fuel level fields from integer to string to support values like '1/4', '3/4', etc.
            $table->string('fuel_level_start')->nullable()->change();
            $table->string('fuel_level_end')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            // Revert back to integer (this might cause data loss if string values exist)
            $table->integer('fuel_level_start')->nullable()->change();
            $table->integer('fuel_level_end')->nullable()->change();
        });
    }
};