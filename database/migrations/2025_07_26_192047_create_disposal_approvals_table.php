<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('disposal_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_disposal_id')->constrained()->onDelete('cascade');
            $table->string('approval_level'); // transport_officer, department_head, admin
            $table->foreignId('approver_id')->constrained('users')->onDelete('cascade');
            $table->string('status'); // pending, approved, rejected, escalated
            $table->text('comments')->nullable();
            $table->json('conditions')->nullable(); // approval conditions
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('due_date')->nullable();
            $table->integer('sequence_order')->default(1);
            $table->timestamps();
            
            $table->index(['asset_disposal_id', 'approval_level']);
            $table->index(['approver_id', 'status']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('disposal_approvals');
    }
};