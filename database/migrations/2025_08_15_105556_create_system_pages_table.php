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
        Schema::create('system_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('url');
            $table->string('category')->default('settings');
            $table->text('description')->nullable();
            $table->json('keywords')->nullable(); // Searchable keywords
            $table->json('required_roles')->nullable(); // Roles that can access this page
            $table->json('required_permissions')->nullable(); // Specific permissions required
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->string('icon')->nullable(); // Icon class or name
            $table->timestamps();
            
            // Indexes for search performance
            $table->index(['title', 'is_active']);
            $table->index(['category', 'is_active']);
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_pages');
    }
};
