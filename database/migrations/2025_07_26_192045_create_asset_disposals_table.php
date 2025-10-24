<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('asset_disposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
            $table->string('disposal_type'); // sale, scrap, transfer, auction
            $table->string('status')->default('pending'); // pending, approved, rejected, completed
            $table->date('proposed_disposal_date');
            $table->date('actual_disposal_date')->nullable();
            $table->decimal('estimated_value', 15, 2)->nullable();
            $table->decimal('actual_disposal_value', 15, 2)->nullable();
            $table->text('reason_for_disposal');
            $table->text('disposal_method')->nullable();
            $table->string('buyer_details')->nullable();
            $table->foreignId('initiated_by')->constrained('users')->onDelete('set null');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['vehicle_id', 'status']);
            $table->index(['status', 'proposed_disposal_date']);
            $table->index(['initiated_by', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('asset_disposals');
    }
};