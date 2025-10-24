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
        Schema::create('compliance_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->onDelete('cascade');
            $table->string('type'); // expiring_requirement, overdue_training, expired_certification, etc.
            $table->string('category'); // licensing, medical, training, certifications, regulatory
            $table->string('requirement_type'); // specific requirement
            $table->enum('severity', ['low', 'medium', 'high'])->default('medium');
            $table->text('message');
            $table->date('due_date')->nullable();
            $table->enum('status', ['active', 'resolved', 'dismissed'])->default('active');
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('resolution_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['driver_id', 'status']);
            $table->index(['type', 'status']);
            $table->index(['category', 'status']);
            $table->index(['severity', 'status']);
            $table->index(['status', 'due_date']);
            $table->index('due_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compliance_alerts');
    }
};