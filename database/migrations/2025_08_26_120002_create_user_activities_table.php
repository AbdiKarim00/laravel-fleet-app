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
        Schema::create('user_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('activity_type', 100); // page_view, file_download, export, etc.
            $table->string('resource_type', 100)->nullable(); // user, vehicle, driver, etc.
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->string('action', 100)->nullable(); // view, create, update, delete, download
            $table->text('description');
            $table->string('url')->nullable(); // request URL
            $table->string('method', 10)->nullable(); // HTTP method
            $table->json('metadata')->nullable(); // request data, response info, etc.
            $table->ipAddress('ip_address');
            $table->text('user_agent')->nullable();
            $table->integer('duration_ms')->nullable(); // request duration
            $table->timestamp('created_at')->useCurrent();
            
            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes for performance
            $table->index(['user_id', 'created_at']);
            $table->index(['activity_type', 'created_at']);
            $table->index(['resource_type', 'resource_id']);
            $table->index(['ip_address', 'created_at']);
            $table->index(['created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_activities');
    }
};