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
        Schema::create('fuel_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fuel_card_id');
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->timestamp('transaction_date');
            $table->enum('fuel_type', ['petrol', 'diesel', 'super_petrol'])->default('petrol');
            $table->decimal('quantity', 8, 2);
            $table->decimal('unit_price', 8, 2);
            $table->decimal('total_amount', 10, 2);
            $table->integer('odometer_reading')->nullable();
            $table->string('location')->nullable();
            $table->string('vendor')->nullable();
            $table->string('receipt_number')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'flagged'])->default('pending');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('fuel_card_id');
            $table->index('vehicle_id');
            $table->index('driver_id');
            $table->index('transaction_date');
            $table->index('fuel_type');
            $table->index('status');
            $table->index('vendor');
            $table->index('approved_by');
            $table->index(['fuel_card_id', 'transaction_date']);
            $table->index(['vehicle_id', 'transaction_date']);
            $table->index(['driver_id', 'transaction_date']);

            // Foreign key constraints
            $table->foreign('fuel_card_id')->references('id')->on('fuel_cards')->onDelete('cascade');
            $table->foreign('vehicle_id')->references('id')->on('vehicles')->onDelete('set null');
            $table->foreign('driver_id')->references('id')->on('drivers')->onDelete('set null');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fuel_transactions');
    }
};