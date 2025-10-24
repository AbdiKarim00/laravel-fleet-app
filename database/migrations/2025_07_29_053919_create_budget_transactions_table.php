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
        Schema::create('budget_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained()->onDelete('cascade');
            $table->foreignId('budget_allocation_id')->constrained()->onDelete('cascade');
            $table->enum('transaction_type', ['expense', 'adjustment', 'transfer', 'refund', 'virement']);
            $table->string('category');
            $table->string('subcategory')->nullable();
            $table->decimal('amount', 12, 2);
            $table->date('transaction_date');
            $table->text('description');
            $table->string('reference_type')->nullable(); // vehicle, maintenance, fuel_log, etc.
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('pool_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('project_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('set null');
            $table->string('vendor_name')->nullable();
            $table->string('invoice_number')->nullable();
            $table->string('lpo_number')->nullable(); // Local Purchase Order
            $table->string('payment_voucher')->nullable(); // Government payment voucher
            $table->string('receipt_url')->nullable(); // For storing receipt/invoice files
            $table->string('economic_code')->nullable(); // GoK economic classification
            $table->string('item_code')->nullable(); // Specific item classification
            $table->enum('funding_source', ['exchequer', 'donor', 'internally_generated'])->default('exchequer');
            $table->enum('status', ['pending', 'approved', 'rejected', 'processed'])->default('pending');
            $table->enum('compliance_status', ['pending_review', 'compliant', 'non_compliant', 'requires_action'])->default('pending_review');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->json('metadata')->nullable(); // For additional transaction data
            $table->timestamps();
            
            $table->index(['budget_id', 'transaction_date']);
            $table->index(['budget_allocation_id', 'transaction_date']);
            $table->index(['category', 'transaction_date']);
            $table->index(['vehicle_id', 'transaction_date']);
            $table->index(['department_id', 'transaction_date']);
            $table->index(['project_id', 'transaction_date']);
            $table->index(['economic_code', 'item_code']);
            $table->index(['funding_source', 'status']);
            $table->index(['compliance_status', 'status']);
            $table->index(['lpo_number', 'payment_voucher']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budget_transactions');
    }
};
