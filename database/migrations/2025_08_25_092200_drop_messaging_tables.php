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
        // Drop messaging tables in correct order (foreign key dependencies)
        // First drop foreign key constraints, then drop tables
        
        if (Schema::hasTable('message_recipients')) {
            Schema::table('message_recipients', function (Blueprint $table) {
                $table->dropForeign(['message_id']);
                $table->dropForeign(['recipient_id']);
            });
        }
        
        if (Schema::hasTable('message_threads')) {
            Schema::table('message_threads', function (Blueprint $table) {
                $table->dropForeign(['last_message_id']);
            });
        }
        
        if (Schema::hasTable('messages')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropForeign(['sender_id']);
                $table->dropForeign(['thread_id']);
            });
        }
        
        // Now drop the tables
        Schema::dropIfExists('message_recipients');
        Schema::dropIfExists('message_threads');
        Schema::dropIfExists('messages');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate tables if needed (basic structure only)
        Schema::create('message_threads', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            $table->json('participants');
            $table->foreignId('last_message_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->integer('message_count')->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('subject')->nullable();
            $table->text('content');
            $table->foreignId('sender_id')->nullable();
            $table->string('priority')->default('normal');
            $table->string('status')->default('active');
            $table->json('metadata')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('message_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id');
            $table->foreignId('recipient_id');
            $table->string('recipient_type')->default('user');
            $table->string('status')->default('delivered');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }
};