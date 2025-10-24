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
        Schema::create('driver_compliances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->onDelete('cascade');
            $table->string('category'); // licensing, medical, training, certifications, regulatory
            $table->string('requirement_type'); // specific requirement within category
            $table->enum('status', ['compliant', 'pending', 'expired', 'non_compliant'])->default('pending');
            $table->date('completion_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('document_path')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['driver_id', 'category']);
            $table->index(['driver_id', 'requirement_type']);
            $table->index(['status', 'expiry_date']);
            $table->index(['category', 'status']);
            $table->unique(['driver_id', 'requirement_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_compliances');
    }
};