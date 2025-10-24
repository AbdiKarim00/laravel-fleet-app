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
        Schema::create('system_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // cpu_high, memory_high, disk_full, maintenance, etc.
            $table->enum('severity', ['info', 'warning', 'error', 'critical']);
            $table->string('title');
            $table->text('message');
            $table->json('conditions')->nullable(); // Threshold conditions
            $table->boolean('active')->default(true);
            $table->boolean('auto_generated')->default(false); // System vs manual alerts
            $table->timestamp('triggered_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            
            $table->index(['type', 'active']);
            $table->index(['severity', 'active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_alerts');
    }
};
