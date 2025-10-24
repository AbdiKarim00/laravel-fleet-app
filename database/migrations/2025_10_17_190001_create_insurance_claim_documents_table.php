<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_claim_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_claim_id')->constrained()->onDelete('cascade');
            $table->string('document_type'); // police_report, photos, estimates, etc.
            $table->string('document_name');
            $table->string('file_path');
            $table->string('file_type');
            $table->integer('file_size');
            $table->boolean('is_required')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->foreignId('uploaded_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index(['insurance_claim_id', 'document_type']);
            $table->index(['is_required', 'is_verified']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_claim_documents');
    }
};