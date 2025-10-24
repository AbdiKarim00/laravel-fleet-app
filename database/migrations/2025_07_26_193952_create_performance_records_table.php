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
        Schema::create('performance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id');
            $table->date('date');
            $table->string('type', 50);
            $table->string('category', 50);
            $table->text('description');
            $table->string('recorded_by', 100);
            $table->string('severity', 20)->nullable();
            $table->boolean('resolved')->default(false);
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('driver_id')->references('id')->on('drivers')->onDelete('cascade');
            
            // Indexes
            $table->index(['driver_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_records');
    }
};
