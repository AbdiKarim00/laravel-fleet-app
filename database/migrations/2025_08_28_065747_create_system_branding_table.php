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
        Schema::create('system_branding', function (Blueprint $table) {
            $table->id();
            
            // Logo and image assets
            $table->string('primary_logo', 500)->nullable();
            $table->string('secondary_logo', 500)->nullable();
            $table->string('favicon', 500)->nullable();
            $table->string('login_background', 500)->nullable();
            
            // Color scheme
            $table->string('primary_color', 7)->nullable();
            $table->string('secondary_color', 7)->nullable();
            $table->string('accent_color', 7)->nullable();
            $table->string('success_color', 7)->nullable();
            $table->string('warning_color', 7)->nullable();
            $table->string('error_color', 7)->nullable();
            $table->string('neutral_color', 7)->nullable();
            
            // Typography
            $table->string('primary_font', 100)->nullable();
            $table->string('heading_font', 100)->nullable();
            $table->decimal('font_scale', 3, 2)->default(1.0)->nullable();
            
            // Theme settings
            $table->string('default_theme', 20)->default('light');
            $table->boolean('allow_theme_switching')->default(true);
            
            // Custom styling
            $table->text('custom_css')->nullable();
            $table->text('custom_js')->nullable();
            
            // Export-specific branding
            $table->string('export_logo_path', 500)->nullable();
            $table->string('export_watermark_path', 500)->nullable();
            $table->json('letterhead_config')->nullable();
            $table->json('watermark_config')->nullable();
            $table->json('export_font_settings')->nullable();
            
            // Additional metadata
            $table->json('metadata')->nullable();
            
            $table->timestamps();
            
            // Add indexes for performance
            $table->index('default_theme');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_branding');
    }
};
