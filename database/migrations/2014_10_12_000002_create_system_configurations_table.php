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
        Schema::create('system_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('category', 100); // general, security, integrations, notifications, branding, backup
            $table->string('key', 100);
            $table->json('value');
            $table->string('type', 50)->default('string'); // string, integer, boolean, array, object
            $table->text('description')->nullable();
            $table->boolean('is_sensitive')->default(false); // for passwords, API keys, etc.
            $table->boolean('requires_restart')->default(false); // if changing this setting requires system restart
            $table->foreignId('updated_by')->nullable();
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            
            // Unique constraint for category + key combination
            $table->unique(['category', 'key'], 'unique_category_key');
            
            // Indexes for performance
            $table->index(['category']);
            $table->index(['key']);
            $table->index(['is_sensitive']);
            $table->index(['updated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_configurations');
    }
};