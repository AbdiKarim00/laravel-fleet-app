<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('notification_type'); // Type of notification
            $table->json('channels'); // email, sms, in_app, push
            $table->boolean('is_enabled')->default(true);
            $table->json('settings')->nullable(); // Additional settings like frequency, quiet hours
            $table->timestamps();

            $table->unique(['user_id', 'notification_type']);
            $table->index('notification_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};