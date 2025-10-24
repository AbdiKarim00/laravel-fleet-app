<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('export_id');
            $table->unsignedBigInteger('user_id');
            $table->string('action', 50);
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // Indexes for performance optimization
            $table->index('export_id', 'idx_audit_export_id');
            $table->index(['user_id', 'action'], 'idx_audit_user_action');
            $table->index('created_at', 'idx_audit_created_at');
            $table->index('action', 'idx_audit_action');

            // Foreign key constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_audit_logs');
    }
};