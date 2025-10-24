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
        Schema::create('driver_trainings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('driver_id')->constrained()->onDelete('cascade');
            $table->string('training_type');
            $table->string('institution')->nullable();
            $table->date('completion_date');
            $table->date('expiry_date')->nullable();
            $table->string('certificate_path')->nullable();
            $table->enum('status', ['completed', 'scheduled', 'expired', 'cancelled'])->default('completed');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_trainings');
    }
};
