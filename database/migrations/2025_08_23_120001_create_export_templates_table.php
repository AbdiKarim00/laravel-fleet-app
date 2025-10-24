<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->string('report_type', 100);
            $table->json('configuration');
            $table->json('branding_options')->nullable();
            $table->string('version', 20)->default('1.0');
            $table->boolean('is_public')->default(false);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            // Indexes for performance optimization
            $table->index('report_type', 'idx_report_type');
            $table->index('created_by', 'idx_created_by');
            $table->index(['is_public', 'report_type'], 'idx_public_report_type');
            $table->index('name', 'idx_name');

            // Foreign key constraints
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_templates');
    }
};