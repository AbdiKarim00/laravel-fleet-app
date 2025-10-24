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
        Schema::create('vehicle_disposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
            $table->date('disposal_date');
            $table->string('disposal_type'); // e.g., 'sale', 'scrap', 'transfer'
            $table->decimal('disposal_value', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('set null')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('approved_by')->constrained('users')->onDelete('set null')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('disposal_certificate_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_disposals');
    }
};
