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
        Schema::create('document_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_document_id')->constrained()->onDelete('cascade');
            $table->foreignId('driver_id')->constrained()->onDelete('cascade');
            $table->foreignId('notified_user_id')->constrained('users')->onDelete('cascade');
            
            $table->enum('notification_type', [
                'expiry_30_days',
                'expiry_7_days', 
                'expired',
                'status_change',
                'review_required'
            ]);
            
            $table->string('title');
            $table->text('message');
            $table->json('metadata')->nullable(); // Store additional data
            
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->boolean('is_read')->default(false);
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['driver_id', 'notification_type']);
            $table->index(['notified_user_id', 'is_read']);
            $table->index(['sent_at', 'notification_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_notifications');
    }
};