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
        Schema::create('mail_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // Template identifier (e.g., 'access_request_confirmation')
            $table->string('display_name'); // Human-readable name
            $table->string('subject'); // Email subject template
            $table->longText('content'); // HTML email content
            $table->json('variables')->nullable(); // Available template variables
            $table->text('description')->nullable(); // Template description
            $table->string('category')->default('access_request'); // Template category
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index(['category', 'is_active']);
            $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_templates');
    }
};