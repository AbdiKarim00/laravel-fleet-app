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
        Schema::create('access_request_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('access_request_id')->constrained('access_requests')->onDelete('cascade');
            $table->string('action'); // 'submitted', 'approved', 'rejected', 'duplicate_attempt', 'email_sent', 'email_failed', 'user_created'
            $table->foreignId('performed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->json('details')->nullable(); // Additional context data
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable(); // Extra data like email status, error messages, etc.
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['access_request_id', 'action']);
            $table->index(['performed_by']);
            $table->index(['action', 'created_at']);
            $table->index(['created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_request_audit_logs');
    }
};
