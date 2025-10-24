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
        Schema::create('security_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // ip_blocked, suspicious_activity, failed_login, etc.
            $table->string('ip_address')->nullable();
            $table->string('email')->nullable();
            $table->text('details')->nullable(); // JSON details
            $table->string('severity')->default('medium'); // low, medium, high, critical
            $table->boolean('resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['type', 'created_at']);
            $table->index(['ip_address', 'created_at']);
            $table->index(['email', 'created_at']);
            $table->index(['severity', 'resolved']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_incidents');
    }
};
