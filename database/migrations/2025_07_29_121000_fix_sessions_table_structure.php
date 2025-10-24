<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations - Fix sessions table to match Laravel's expected structure
     */
    public function up(): void
    {
        // Drop the existing sessions table and recreate with proper Laravel structure
        Schema::dropIfExists('sessions');
        
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        // Restore the original custom sessions table structure
        Schema::dropIfExists('sessions');
        
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id');
            $table->timestamp('expires_at');
            $table->timestamp('last_accessed')->useCurrent();
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes
            $table->index(['user_id']);
            $table->index(['expires_at']);
            $table->index(['ip_address']);
        });
    }
};