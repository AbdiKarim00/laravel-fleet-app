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
        Schema::create('fuel_cards', function (Blueprint $table) {
            $table->id();
            $table->string('card_number')->unique();
            $table->enum('card_type', ['vehicle', 'driver', 'pool'])->default('vehicle');
            $table->enum('status', ['active', 'inactive', 'suspended', 'lost', 'stolen', 'expired'])->default('active');
            $table->decimal('monthly_limit', 10, 2)->nullable();
            $table->decimal('current_balance', 10, 2)->default(0);
            $table->string('assigned_to_type')->nullable(); // vehicle, driver, or pool
            $table->unsignedBigInteger('assigned_to_id')->nullable();
            $table->date('issue_date');
            $table->date('expiry_date')->nullable();
            $table->timestamp('last_transaction_date')->nullable();
            $table->string('pin_number')->nullable();
            $table->string('provider')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('deactivated_by')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->text('deactivation_reason')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['assigned_to_type', 'assigned_to_id']);
            $table->index('status');
            $table->index('card_type');
            $table->index('provider');
            $table->index('expiry_date');
            $table->index('created_by');
            $table->index('deactivated_by');

            // Foreign key constraints
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('deactivated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fuel_cards');
    }
};